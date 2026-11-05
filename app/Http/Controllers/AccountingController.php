<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\CustomerInvoice;
use App\Models\JournalEntry;
use App\Models\Payment;
use App\Models\VendorBill;
use App\Services\AccountingService;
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

        return view('accounting.index', compact('entries', 'invoices', 'bills', 'payments', 'accounts', 'tab', 'search'));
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
