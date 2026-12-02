<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\Contact;
use App\Models\CustomerInvoice;
use App\Models\JournalEntry;
use App\Models\Payment;
use App\Models\VendorBill;
use App\Services\AccountingService;
use App\Services\AuditService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountingController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'journal');
        $search = $request->get('search');

        $journalQuery = JournalEntry::with('items.account')->latest();
        if ($search) {
            $journalQuery->where('entry_number', 'like', "%{$search}%")
                ->orWhere('source_document', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        }
        $entries = $journalQuery->get();

        $invoices = CustomerInvoice::with(['customer', 'lines.product', 'payments'])->latest()->get();
        $bills = VendorBill::with(['vendor', 'lines.product', 'payments'])->latest()->get();
        $payments = Payment::with(['invoice', 'bill', 'contact'])->latest()->get();
        $accounts = ChartOfAccount::with('journalItems')->get();
        $customers = Contact::where('type', 'customer')->orderBy('id')->get();

        return view('accounting.index', compact('entries', 'invoices', 'bills', 'payments', 'accounts', 'customers', 'tab', 'search'));
    }

    public function printBill(int $id)
    {
        // Finance, Owner, Procurement, Master Admin boleh lihat/print vendor bill
        if (!Auth::user()->isFinance() && !Auth::user()->isOwner() && !Auth::user()->isProcurement()) {
            abort(403, 'Akses ditolak: Hanya Finance, Owner, atau Procurement yang dapat melihat Vendor Bill.');
        }

        $bill = \App\Models\VendorBill::with(['vendor', 'lines.product', 'purchaseOrder', 'stockReceipt'])->findOrFail($id);
        return view('accounting.bill-print', compact('bill'));
    }

    public function registerPayment(Request $request)
    {
        $data = $request->validate([
            'payment_type' => 'required|in:customer_invoice,vendor_bill',
            'customer_invoice_id' => 'nullable|required_if:payment_type,customer_invoice|exists:customer_invoices,id',
            'vendor_bill_id' => 'nullable|required_if:payment_type,vendor_bill|exists:vendor_bills,id',
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|in:Bank,Cash',
            'payment_date' => 'required|date',
            'memo' => 'nullable|string',
        ]);

        try {
            $payment = AccountingService::registerPayment($data, Auth::user());
            $tab = $data['payment_type'] === 'customer_invoice' ? 'invoices' : 'bills';
            return redirect()->route('accounting.index', ['tab' => $tab])->with('success', "Pembayaran {$payment->payment_number} berhasil dicatat. Sisa saldo diperbarui.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function storeCustomer(Request $request)
    {
        $data = $request->validate([
            'id'               => 'required|string|max:10|unique:contacts,id',
            'name'             => 'required|string|max:100',
            'customer_type'    => 'nullable|in:B2B,Individual',
            'city'             => 'nullable|string|max:50',
            'payment_terms'    => 'required|string|max:20',
            'credit_limit_idr' => 'nullable|numeric|min:0',
        ]);

        try {
            Contact::create([
                'id'               => strtoupper($data['id']),
                'name'             => $data['name'],
                'type'             => 'customer',
                'customer_type'    => $data['customer_type'] ?? 'B2B',
                'city'             => $data['city'] ?? null,
                'payment_terms'    => $data['payment_terms'],
                'credit_limit_idr' => $data['credit_limit_idr'] ?? 0,
            ]);

            AuditService::trail('CUSTOMER_CREATED', 'Sales', 'Contact', strtoupper($data['id']), null, null,
                ['id' => strtoupper($data['id']), 'name' => $data['name'], 'type' => $data['customer_type'], 'payment_terms' => $data['payment_terms']],
                "Pelanggan baru {$data['name']} ditambahkan.", Auth::user()
            );

            return redirect()->route('accounting.index', ['tab' => 'customers'])->with('success', "Pelanggan {$data['name']} berhasil ditambahkan.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function updateCustomer(Request $request, string $id)
    {
        $customer = Contact::where('id', $id)->where('type', 'customer')->firstOrFail();

        $data = $request->validate([
            'name'             => 'required|string|max:100',
            'customer_type'    => 'nullable|in:B2B,Individual',
            'city'             => 'nullable|string|max:50',
            'payment_terms'    => 'required|string|max:20',
            'credit_limit_idr' => 'nullable|numeric|min:0',
        ]);

        $before = ['name' => $customer->name, 'city' => $customer->city, 'payment_terms' => $customer->payment_terms, 'credit_limit_idr' => $customer->credit_limit_idr];

        $customer->update($data);

        AuditService::trail('CUSTOMER_UPDATED', 'Sales', 'Contact', $id, null, $before,
            ['name' => $data['name'], 'city' => $data['city'], 'payment_terms' => $data['payment_terms'], 'credit_limit_idr' => $data['credit_limit_idr']],
            "Data pelanggan {$id} diperbarui.", Auth::user()
        );

        return redirect()->route('accounting.index', ['tab' => 'customers'])->with('success', "Pelanggan {$customer->name} berhasil diperbarui.");
    }

    public function deleteCustomer(string $id)
    {
        $customer = Contact::where('id', $id)->where('type', 'customer')->firstOrFail();

        $hasInvoice = CustomerInvoice::where('customer_id', $id)->exists();
        if ($hasInvoice) {
            return back()->with('error', "Pelanggan {$customer->name} tidak dapat dihapus karena masih memiliki invoice terkait.");
        }

        $name = $customer->name;
        AuditService::trail('CUSTOMER_DELETED', 'Sales', 'Contact', $id, null,
            ['id' => $id, 'name' => $name, 'city' => $customer->city, 'payment_terms' => $customer->payment_terms],
            null, "Pelanggan {$name} dihapus.", Auth::user()
        );

        $customer->delete();

        return redirect()->route('accounting.index', ['tab' => 'customers'])->with('success', "Pelanggan {$name} berhasil dihapus.");
    }

    public function storeManualJournal(Request $request)
    {
        $data = $request->validate([
            'posting_date' => 'required|date',
            'description' => 'required|string',
            'lines' => 'required|array|min:2',
            'lines.*.account_code' => 'required|exists:chart_of_accounts,account_code',
            'lines.*.description' => 'nullable|string',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
        ]);

        try {
            $entryNumber = 'JE/' . date('Y') . '/' . str_pad(JournalEntry::count() + 10, 4, '0', STR_PAD_LEFT);
            AccountingService::createJournalEntry(
                $entryNumber,
                $data['posting_date'],
                'MANUAL',
                'MANUAL_JOURNAL',
                $data['description'],
                $data['lines'],
                Auth::user()
            );

            return redirect()->route('accounting.index', ['tab' => 'journal'])->with('success', "Jurnal {$entryNumber} berhasil disimpan.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }
}
