<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\CustomerInvoice;
use App\Models\DeliveryOrder;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\Payment;
use App\Models\PosOrder;
use App\Models\PosSession;
use App\Models\ProductReturn;
use App\Models\StockReceipt;
use App\Models\User;
use App\Models\VendorBill;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingService
{
    /**
     * SR-17: Effective 11% VAT calculated per line and rounded half up to nearest IDR
     */
    public static function calculateTax(float $subtotal): float
    {
        return (float) round($subtotal * 0.11);
    }

    /**
     * Create a strictly balanced journal entry (SR-17).
     * Enforces idempotent posting (F-22): if identical source document and ref type already posted, returns existing.
     */
    public static function createJournalEntry(
        string $entryNumber,
        string $postingDate,
        string $sourceDocument,
        string $referenceType,
        string $description,
        array $lines,
        ?User $actor = null
    ): JournalEntry {
        // Idempotency check:
        $existing = JournalEntry::where('source_document', $sourceDocument)
            ->where('reference_type', $referenceType)
            ->where('status', 'posted')
            ->first();

        if ($existing) {
            AuditService::trail('DUPLICATE_POST_ATTEMPT_IGNORED', 'Accounting', 'JournalEntry', $sourceDocument, null, null, ['entry_number' => $existing->entry_number], "Percobaan posting ulang dicegah (idempotent). Jurnal {$existing->entry_number} sudah ada.", $actor);
            return $existing;
        }

        $totalDebit = 0;
        $totalCredit = 0;
        foreach ($lines as $line) {
            $totalDebit += (float) ($line['debit'] ?? 0);
            $totalCredit += (float) ($line['credit'] ?? 0);
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            throw new Exception("Jurnal tidak seimbang! Total Debit (Rp " . number_format($totalDebit, 0, ',', '.') . ") != Total Kredit (Rp " . number_format($totalCredit, 0, ',', '.') . ")");
        }

        return DB::transaction(function () use ($entryNumber, $postingDate, $sourceDocument, $referenceType, $description, $totalDebit, $totalCredit, $lines, $actor) {
            $entry = JournalEntry::create([
                'entry_number' => $entryNumber,
                'posting_date' => $postingDate,
                'source_document' => $sourceDocument,
                'reference_type' => $referenceType,
                'description' => $description,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'status' => 'posted',
            ]);

            foreach ($lines as $line) {
                JournalItem::create([
                    'journal_entry_id' => $entry->id,
                    'account_code' => $line['account_code'],
                    'description' => $line['description'] ?? $description,
                    'debit' => $line['debit'] ?? 0,
                    'credit' => $line['credit'] ?? 0,
                ]);
            }

            AuditService::trail('JOURNAL_POSTED', 'Accounting', 'JournalEntry', $entryNumber, 'status', null, ['status' => 'posted', 'total_debit' => $totalDebit, 'total_credit' => $totalCredit], "Jurnal {$entryNumber} berhasil diposting. Total: Rp " . number_format($totalDebit, 0, ',', '.'), $actor);

            return $entry;
        });
    }

    /**
     * Post COGS on Delivery Order (F-14, T-13, T-25)
     * Debit COGS (5000), Credit Inventory (1200)
     */
    public static function postDeliveryOrderCogs(DeliveryOrder $do, ?User $actor = null): JournalEntry
    {
        $existing = JournalEntry::where('source_document', $do->do_number)
            ->where('reference_type', 'DO_COGS')
            ->first();
        if ($existing) return $existing;

        $totalCost = 0;
        foreach ($do->lines as $line) {
            $qty = $line->done_qty > 0 ? $line->done_qty : $line->demand_qty;
            $cost = $line->standard_cost > 0 ? $line->standard_cost : ($line->product ? $line->product->cost_idr : 0);
            $totalCost += $qty * $cost;
        }

        $entryNumber = 'JE/' . date('Y') . '/' . str_pad($do->id + 10, 4, '0', STR_PAD_LEFT);

        $lines = [
            ['account_code' => '5000', 'description' => "HPP Penjualan {$do->do_number}", 'debit' => $totalCost, 'credit' => 0],
            ['account_code' => '1200', 'description' => "Pengurangan Persediaan {$do->do_number}", 'debit' => 0, 'credit' => $totalCost],
        ];

        $entry = self::createJournalEntry(
            $entryNumber,
            date('Y-m-d'),
            $do->do_number,
            'DO_COGS',
            "Pengakuan HPP atas pengiriman {$do->do_number}",
            $lines,
            $actor
        );

        $do->update(['journal_entry_id' => $entry->id]);
        return $entry;
    }

    /**
     * Post Customer Invoice (F-09, F-22, T-19)
     * Debit AR (1100), Credit Sales Revenue (4000), Credit VAT Output (2100)
     */
    public static function postCustomerInvoice(CustomerInvoice $invoice, ?User $actor = null): JournalEntry
    {
        if ($actor && !$actor->hasRole(['owner', 'finance', 'sales'])) {
            AuditService::trail('UNAUTHORIZED_ACTION', 'Accounting', 'CustomerInvoice', $invoice->invoice_number, null, ['role' => $actor->role], null, "Role {$actor->role} mencoba memposting Customer Invoice tanpa izin.", $actor);
            throw new Exception("Akses ditolak: Hanya Sales, Finance atau Owner yang berhak memposting Customer Invoice.");
        }

        $existing = JournalEntry::where('source_document', $invoice->invoice_number)
            ->where('reference_type', 'CUSTOMER_INVOICE')
            ->first();
        if ($existing) {
            return $existing;
        }

        $entryNumber = 'JE/' . date('Y') . '/INV' . str_pad($invoice->id, 4, '0', STR_PAD_LEFT);

        $lines = [
            ['account_code' => '1100', 'description' => "Piutang {$invoice->customer->name} ({$invoice->invoice_number})", 'debit' => $invoice->total_amount, 'credit' => 0],
            ['account_code' => '4000', 'description' => "Pendapatan Penjualan {$invoice->invoice_number}", 'debit' => 0, 'credit' => $invoice->subtotal],
            ['account_code' => '2100', 'description' => "PPN Keluaran 11% {$invoice->invoice_number}", 'debit' => 0, 'credit' => $invoice->tax_amount],
        ];

        $entry = self::createJournalEntry(
            $entryNumber,
            $invoice->invoice_date ? $invoice->invoice_date->format('Y-m-d') : date('Y-m-d'),
            $invoice->invoice_number,
            'CUSTOMER_INVOICE',
            "Faktur Penjualan {$invoice->invoice_number} kepada {$invoice->customer->name}",
            $lines,
            $actor
        );

        $invoice->update([
            'status' => 'Posted',
            'is_posted' => true,
            'journal_entry_id' => $entry->id,
            'residual_amount' => $invoice->total_amount - $invoice->paid_amount,
        ]);

        return $entry;
    }

    /**
     * Post Stock Receipt (GRNI Clearing)
     * Debit Inventory (1200), Credit GRNI (1290)
     */
    public static function postStockReceipt(StockReceipt $receipt, ?User $actor = null): JournalEntry
    {
        $existing = JournalEntry::where('source_document', $receipt->receipt_number)
            ->where('reference_type', 'STOCK_RECEIPT')
            ->first();
        if ($existing) return $existing;

        $entryNumber = 'JE/' . date('Y') . '/RC' . str_pad($receipt->id, 4, '0', STR_PAD_LEFT);

        $acceptedValue = $receipt->accepted_value;
        if ($acceptedValue <= 0) {
            foreach ($receipt->lines as $line) {
                $acceptedValue += $line->accepted_qty * $line->unit_cost;
            }
        }

        $lines = [
            ['account_code' => '1200', 'description' => "Penambahan Persediaan Barang Masuk ({$receipt->receipt_number})", 'debit' => $acceptedValue, 'credit' => 0],
            ['account_code' => '1290', 'description' => "Hutang Barang Belum Ditagih GRNI ({$receipt->receipt_number})", 'debit' => 0, 'credit' => $acceptedValue],
        ];

        $entry = self::createJournalEntry(
            $entryNumber,
            date('Y-m-d'),
            $receipt->receipt_number,
            'STOCK_RECEIPT',
            "Penerimaan Barang {$receipt->receipt_number}",
            $lines,
            $actor
        );

        $receipt->update([
            'status' => 'Done',
            'accepted_value' => $acceptedValue,
            'journal_entry_id' => $entry->id
        ]);
        return $entry;
    }

    /**
     * Post Vendor Bill (F-13, T-21)
     * Debit GRNI (1290), Debit VAT Input (2110), Credit Accounts Payable (2000)
     */
    public static function postVendorBill(VendorBill $bill, ?User $actor = null): JournalEntry
    {
        if ($actor && !$actor->hasRole(['owner', 'finance'])) {
            AuditService::trail('UNAUTHORIZED_ACTION', 'Accounting', 'VendorBill', $bill->bill_number, null, ['role' => $actor->role], null, "Role {$actor->role} mencoba memposting Vendor Bill tanpa izin.", $actor);
            throw new Exception("Akses ditolak: Hanya Finance atau Owner yang berhak memposting Vendor Bill.");
        }

        $existing = JournalEntry::where('source_document', $bill->bill_number)
            ->where('reference_type', 'VENDOR_BILL')
            ->first();
        if ($existing) {
            return $existing;
        }

        $entryNumber = 'JE/' . date('Y') . '/BILL' . str_pad($bill->id, 4, '0', STR_PAD_LEFT);

        $lines = [
            ['account_code' => '1290', 'description' => "Kliring GRNI Pembelian ({$bill->bill_number})", 'debit' => $bill->subtotal, 'credit' => 0],
            ['account_code' => '2110', 'description' => "PPN Masukan 11% ({$bill->bill_number})", 'debit' => $bill->tax_amount, 'credit' => 0],
            ['account_code' => '2000', 'description' => "Utang Usaha {$bill->vendor->name} ({$bill->bill_number})", 'debit' => 0, 'credit' => $bill->total_amount],
        ];

        $entry = self::createJournalEntry(
            $entryNumber,
            $bill->bill_date ? $bill->bill_date->format('Y-m-d') : date('Y-m-d'),
            $bill->bill_number,
            'VENDOR_BILL',
            "Tagihan Pemasok {$bill->bill_number} dari {$bill->vendor->name}",
            $lines,
            $actor
        );

        $bill->update([
            'status' => 'Posted',
            'is_posted' => true,
            'journal_entry_id' => $entry->id,
            'residual_amount' => $bill->total_amount - $bill->paid_amount,
        ]);

        return $entry;
    }

    /**
     * Register Payment (F-15, SR-12, T-23, T-24)
     * For Customer: Debit Bank/Cash (1010/1000), Credit AR (1100)
     * Prevents overpayment without advance payment scheme!
     */
    public static function registerPayment(array $data, ?User $actor = null): Payment
    {
        if ($actor && !$actor->hasRole(['owner', 'finance', 'cashier'])) {
            AuditService::trail('UNAUTHORIZED_ACTION', 'Accounting', 'Payment', 'NEW_PAYMENT', null, ['role' => $actor->role], null, "Role {$actor->role} mencoba mendaftarkan pembayaran tanpa izin.", $actor);
            throw new Exception("Akses ditolak: Anda tidak memiliki wewenang untuk mendaftarkan pembayaran.");
        }

        $amount = (float) $data['amount'];
        $paymentType = $data['payment_type'] ?? 'customer_invoice';
        $method = $data['payment_method'] ?? 'Bank';
        $accountCode = ($method === 'Cash') ? '1000' : '1010';

        if ($paymentType === 'customer_invoice') {
            $invoice = CustomerInvoice::findOrFail($data['customer_invoice_id']);

            // SR-12: Overpayment check
            if ($amount > (float)$invoice->residual_amount) {
                AuditService::trail('REJECT_OVERPAYMENT', 'Accounting', 'CustomerInvoice', $invoice->invoice_number, 'residual_amount', ['residual' => $invoice->residual_amount], ['payment_attempted' => $amount], "Pembayaran Rp " . number_format($amount, 0, ',', '.') . " melebihi sisa tagihan (SR-12).", $actor);
                throw new Exception("Pembayaran ditolak: Nominal (Rp " . number_format($amount, 0, ',', '.') . ") melebihi sisa tagihan (Rp " . number_format($invoice->residual_amount, 0, ',', '.') . ") tanpa skema uang muka terpisah (SR-12).");
            }

            // Idempotency: Prevent double-payment for same invoice+amount+date
            $paymentDate = $data['payment_date'] ?? date('Y-m-d');
            $existingPayment = Payment::where('customer_invoice_id', $invoice->id)
                ->where('amount', $amount)
                ->where('payment_date', $paymentDate)
                ->first();
            if ($existingPayment) {
                AuditService::trail('DUPLICATE_PAYMENT_PREVENTED', 'Accounting', 'Payment', $existingPayment->payment_number, null, null, null, "Percobaan pembayaran duplikat untuk {$invoice->invoice_number} dicegah.", $actor);
                return $existingPayment;
            }

            $paymentNumber = 'PAY/' . date('Y') . '/' . str_pad(Payment::count() + 1, 4, '0', STR_PAD_LEFT);
            $entryNumber = 'JE/' . date('Y') . '/PAY' . str_pad(Payment::count() + 1, 4, '0', STR_PAD_LEFT);

            $lines = [
                ['account_code' => $accountCode, 'description' => "Penerimaan Pembayaran {$paymentNumber} via {$method}", 'debit' => $amount, 'credit' => 0],
                ['account_code' => '1100', 'description' => "Pelunasan Piutang Invoice {$invoice->invoice_number}", 'debit' => 0, 'credit' => $amount],
            ];

            $je = self::createJournalEntry(
                $entryNumber,
                $data['payment_date'] ?? date('Y-m-d'),
                $paymentNumber,
                'PAYMENT_CUSTOMER',
                "Penerimaan pembayaran faktur {$invoice->invoice_number}",
                $lines,
                $actor
            );

            $payment = Payment::create([
                'payment_number' => $paymentNumber,
                'payment_type' => 'customer_invoice',
                'customer_invoice_id' => $invoice->id,
                'contact_id' => $invoice->customer_id,
                'payment_date' => $data['payment_date'] ?? date('Y-m-d'),
                'amount' => $amount,
                'payment_method' => $method,
                'memo' => $data['memo'] ?? "Pelunasan {$invoice->invoice_number}",
                'journal_entry_id' => $je->id,
            ]);

            $newPaid = (float)$invoice->paid_amount + $amount;
            $newResidual = (float)$invoice->total_amount - $newPaid;
            $status = ($newResidual <= 0.01) ? 'Paid' : 'Posted';

            $invoice->update([
                'paid_amount'     => $newPaid,
                'residual_amount' => max(0, $newResidual),
                'status'          => $status,
            ]);

            // Audit Trail: catat pembayaran invoice — data krusial finansial
            AuditService::trail(
                'INVOICE_PAYMENT_REGISTERED',
                'Accounting',
                'CustomerInvoice',
                $invoice->invoice_number,
                'residual_amount',
                ['residual_amount' => $invoice->getOriginal('residual_amount') ?? ($invoice->residual_amount + $amount), 'status' => 'Posted'],
                ['residual_amount' => max(0, $newResidual), 'status' => $status, 'payment_number' => $paymentNumber],
                "Pembayaran {$paymentNumber} Rp " . number_format($amount, 0, ',', '.') . " via {$method} untuk invoice {$invoice->invoice_number}",
                $actor
            );

            return $payment;
        }

        if ($paymentType === 'vendor_bill') {
            $bill = VendorBill::findOrFail($data['vendor_bill_id']);

            if ($amount > (float)$bill->residual_amount) {
                throw new Exception("Pembayaran ditolak: Nominal melebihi sisa tagihan bill (SR-12).");
            }

            $paymentNumber = 'PAY/' . date('Y') . '/' . str_pad(Payment::count() + 1, 4, '0', STR_PAD_LEFT);
            $entryNumber = 'JE/' . date('Y') . '/PAY' . str_pad(Payment::count() + 1, 4, '0', STR_PAD_LEFT);

            $lines = [
                ['account_code' => '2000', 'description' => "Pelunasan Utang Usaha Bill {$bill->bill_number}", 'debit' => $amount, 'credit' => 0],
                ['account_code' => $accountCode, 'description' => "Pengeluaran Kas/Bank {$paymentNumber}", 'debit' => 0, 'credit' => $amount],
            ];

            $je = self::createJournalEntry(
                $entryNumber,
                $data['payment_date'] ?? date('Y-m-d'),
                $paymentNumber,
                'PAYMENT_VENDOR',
                "Pembayaran tagihan pemasok {$bill->bill_number}",
                $lines,
                $actor
            );

            $payment = Payment::create([
                'payment_number' => $paymentNumber,
                'payment_type' => 'vendor_bill',
                'vendor_bill_id' => $bill->id,
                'contact_id' => $bill->vendor_id,
                'payment_date' => $data['payment_date'] ?? date('Y-m-d'),
                'amount' => $amount,
                'payment_method' => $method,
                'memo' => $data['memo'] ?? "Pembayaran {$bill->bill_number}",
                'journal_entry_id' => $je->id,
            ]);

            $newPaid = (float)$bill->paid_amount + $amount;
            $newResidual = (float)$bill->total_amount - $newPaid;
            $status = ($newResidual <= 0.01) ? 'Paid' : 'Posted';

            $bill->update([
                'paid_amount'     => $newPaid,
                'residual_amount' => max(0, $newResidual),
                'status'          => $status,
            ]);

            // Audit Trail: catat pembayaran vendor bill — data krusial finansial
            AuditService::trail(
                'VENDOR_BILL_PAYMENT_REGISTERED',
                'Accounting',
                'VendorBill',
                $bill->bill_number,
                'residual_amount',
                ['residual_amount' => $bill->getOriginal('residual_amount') ?? ($bill->residual_amount + $amount), 'status' => 'Posted'],
                ['residual_amount' => max(0, $newResidual), 'status' => $status, 'payment_number' => $paymentNumber],
                "Pembayaran {$paymentNumber} Rp " . number_format($amount, 0, ',', '.') . " via {$method} untuk vendor bill {$bill->bill_number}",
                $actor
            );

            return $payment;
        }

        throw new Exception("Jenis pembayaran tidak dikenali.");
    }

    /**
     * Post POS Sale Journal (F-16, T-27)
     * Revenue & Tax: Debit Cash/Bank (1000/1010), Credit Sales Revenue (4000), Credit VAT Output (2100)
     * COGS: Debit COGS (5000), Credit Inventory (1200)
     */
    public static function postPosOrderJournal(PosOrder $order, float $cogsAmount, ?User $actor = null): JournalEntry
    {
        $existing = JournalEntry::where('source_document', $order->order_number)
            ->where('reference_type', 'POS_SALE')
            ->first();
        if ($existing) return $existing;

        $entryNumber = 'JE/' . date('Y') . '/POS' . str_pad($order->id, 4, '0', STR_PAD_LEFT);
        $cashAccount = ($order->payment_method === 'Bank') ? '1010' : '1000';

        $lines = [
            ['account_code' => $cashAccount, 'description' => "Penerimaan POS {$order->order_number}", 'debit' => $order->total_amount, 'credit' => 0],
            ['account_code' => '4000', 'description' => "Penjualan Toko POS {$order->order_number}", 'debit' => 0, 'credit' => $order->subtotal],
            ['account_code' => '2100', 'description' => "PPN Keluaran 11% POS {$order->order_number}", 'debit' => 0, 'credit' => $order->tax_amount],
        ];

        if ($cogsAmount > 0) {
            $lines[] = ['account_code' => '5000', 'description' => "HPP Penjualan POS {$order->order_number}", 'debit' => $cogsAmount, 'credit' => 0];
            $lines[] = ['account_code' => '1200', 'description' => "Persediaan Keluar Toko POS {$order->order_number}", 'debit' => 0, 'credit' => $cogsAmount];
        }

        $entry = self::createJournalEntry(
            $entryNumber,
            date('Y-m-d'),
            $order->order_number,
            'POS_SALE',
            "Penjualan Kasir POS {$order->order_number}",
            $lines,
            $actor
        );

        $order->update(['journal_entry_id' => $entry->id]);
        return $entry;
    }

    /**
     * Post POS Session Close Journal with Cash Variance (SR-15, T-29, T-30)
     */
    public static function postPosSessionClosingJournal(PosSession $session, float $countedCash, string $notes = '', ?User $actor = null): ?JournalEntry
    {
        $recordedCash = (float) $session->recorded_cash_idr;
        $variance = $countedCash - $recordedCash;

        $session->update([
            'status' => 'Closed',
            'counted_cash_idr' => $countedCash,
            'cash_difference_idr' => $variance,
            'closing_notes' => $notes,
        ]);

        if (abs($variance) < 0.01) {
            AuditService::trail('POS_SESSION_CLOSED_BALANCED', 'POS', 'PosSession', $session->session_id, 'status', ['status' => 'Opened'], ['status' => 'Closed', 'counted_cash' => $countedCash, 'variance' => 0], "Sesi POS {$session->session_id} ditutup dengan kas cocok Rp " . number_format($countedCash, 0, ',', '.'), $actor);
            return null;
        }

        // Record Variance Journal Entry (SR-15, T-30)
        $entryNumber = 'JE/' . date('Y') . '/VAR' . str_pad($session->id, 4, '0', STR_PAD_LEFT);
        $absVariance = abs($variance);

        if ($variance < 0) {
            // Cash shortage: Debit 6100 Cash Variance, Credit 1000 Cash on Hand
            $lines = [
                ['account_code' => '6100', 'description' => "Selisih Kurang Kas Sesi {$session->session_id}", 'debit' => $absVariance, 'credit' => 0],
                ['account_code' => '1000', 'description' => "Penyesuaian Fisik Kas Toko {$session->session_id}", 'debit' => 0, 'credit' => $absVariance],
            ];
        } else {
            // Cash overage: Debit 1000 Cash on Hand, Credit 6100 Cash Variance
            $lines = [
                ['account_code' => '1000', 'description' => "Penyesuaian Fisik Kas Lebih Toko {$session->session_id}", 'debit' => $absVariance, 'credit' => 0],
                ['account_code' => '6100', 'description' => "Selisih Lebih Kas Sesi {$session->session_id}", 'debit' => 0, 'credit' => $absVariance],
            ];
        }

        $entry = self::createJournalEntry(
            $entryNumber,
            date('Y-m-d'),
            $session->session_id,
            'POS_SESSION_VARIANCE',
            "Rekonsiliasi Selisih Kas Sesi {$session->session_id}: " . ($variance < 0 ? 'Kurang' : 'Lebih') . " Rp " . number_format($absVariance, 0, ',', '.'),
            $lines,
            $actor
        );

        $session->update(['journal_entry_id' => $entry->id]);
        AuditService::trail('POS_SESSION_VARIANCE_RECORDED', 'POS', 'PosSession', $session->session_id, 'cash_difference_idr', ['variance' => 0], ['variance' => $variance, 'counted_cash' => $countedCash], "Selisih kas Rp " . number_format($variance, 0, ',', '.') . " dialokasikan ke Akun 6100 (SR-15).", $actor);

        return $entry;
    }

    /**
     * Post Product Return & Credit Note Journal (SR-11, T-31, T-32)
     */
    public static function postReturnJournal(ProductReturn $return, ?User $actor = null): JournalEntry
    {
        $existing = JournalEntry::where('source_document', $return->return_number)
            ->where('reference_type', 'RETURN_CREDIT_NOTE')
            ->first();
        if ($existing) return $existing;

        $entryNumber = 'JE/' . date('Y') . '/RET' . str_pad($return->id, 4, '0', STR_PAD_LEFT);

        // Reverse Revenue & VAT Output, refund cash (1000)
        $lines = [
            ['account_code' => '4010', 'description' => "Retur Penjualan {$return->return_number}", 'debit' => $return->untaxed_amount, 'credit' => 0],
            ['account_code' => '2100', 'description' => "Pembalikan PPN Keluaran {$return->return_number}", 'debit' => $return->vat_amount, 'credit' => 0],
            ['account_code' => '1000', 'description' => "Pengembalian Kas ke Pelanggan {$return->return_number}", 'debit' => 0, 'credit' => $return->refund_amount],
        ];

        // If Resellable, also reverse COGS & restore inventory
        if ($return->disposition === 'Resellable' && $return->cost_reversal > 0) {
            $lines[] = ['account_code' => '1200', 'description' => "Pengembalian Persediaan Layak Jual {$return->return_number}", 'debit' => $return->cost_reversal, 'credit' => 0];
            $lines[] = ['account_code' => '5000', 'description' => "Pembalikan HPP {$return->return_number}", 'debit' => 0, 'credit' => $return->cost_reversal];
        }

        $entry = self::createJournalEntry(
            $entryNumber,
            date('Y-m-d'),
            $return->return_number,
            'RETURN_CREDIT_NOTE',
            "Nota Kredit & Retur Barang {$return->return_number}",
            $lines,
            $actor
        );

        $return->update([
            'status' => 'Done',
            'journal_entry_id' => $entry->id,
        ]);

        return $entry;
    }
}
