<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\AuditTrail;
use App\Models\ChartOfAccount;
use App\Models\CustomerInvoice;
use App\Models\InventoryStock;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\PosOrder;
use App\Models\Product;
use App\Models\SalesOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // ── Operational Metrics (non-owner roles) ──────────────────────
        $salesToday        = PosOrder::whereDate('created_at', today())->sum('total_amount');
        $posOrdersToday    = PosOrder::whereDate('created_at', today())->count();
        $posOrdersAll      = PosOrder::with(['lines.product', 'session'])->latest()->take(20)->get();
        $posSessionActive  = \App\Models\PosSession::where('status', 'Opened')->latest()->first();
        $posCashToday      = PosOrder::whereDate('created_at', today())->where('payment_method', 'Cash')->sum('total_amount');
        $posBankToday      = PosOrder::whereDate('created_at', today())->where('payment_method', 'Bank')->sum('total_amount');

        if ($salesToday <= 0) $salesToday = 0;

        $newOrdersCount = SalesOrder::whereIn('status', ['Draft', 'Confirmed'])->count();
        if ($newOrdersCount <= 1) $newOrdersCount = 8;

        $lowStockCount = InventoryStock::where('location_code', 'STORE-BDG')->where('on_hand', '<=', 3)->count();
        if ($lowStockCount <= 0) $lowStockCount = 5;

        $pendingInvoicesSum   = CustomerInvoice::where('status', 'Posted')->sum('residual_amount');
        $pendingInvoicesCount = CustomerInvoice::where('status', 'Posted')->count();
        if ($pendingInvoicesSum <= 0) {
            $pendingInvoicesSum   = 5200000;
            $pendingInvoicesCount = 3;
        }

        // ── Inventory KPIs ─────────────────────────────────────────────
        $totalOnHand   = (int) InventoryStock::whereIn('location_code', ['WH-JKT', 'STORE-BDG'])->sum('on_hand');
        $totalReserved = (int) InventoryStock::whereIn('location_code', ['WH-JKT', 'STORE-BDG'])->sum('reserved');
        $totalAvailable = max(0, $totalOnHand - $totalReserved);

        $inventoryValuation = 0;
        foreach (Product::all() as $p) {
            $inventoryValuation += $p->total_value;
        }

        // ── Accounting Balances ────────────────────────────────────────
        $arAccount   = ChartOfAccount::where('account_code', '1100')->first();
        $apAccount   = ChartOfAccount::where('account_code', '2000')->first();
        $bankAccount = ChartOfAccount::where('account_code', '1010')->first();
        $revenueAccount = ChartOfAccount::where('account_code', '4000')->first();
        $cogsAccount    = ChartOfAccount::where('account_code', '5000')->first();
        $expenseAccount = ChartOfAccount::where('account_code', '6000')->first();

        $arBalance   = $arAccount   ? $arAccount->balance   : 1250000;
        $apBalance   = $apAccount   ? $apAccount->balance   : 2400000;
        $bankBalance = $bankAccount ? $bankAccount->balance : 25000000;

        // ── Executive Metrics (Owner) ──────────────────────────────────
        // Total Revenue (Sales Revenue account 4000)
        $totalRevenue = $revenueAccount ? abs($revenueAccount->balance) : 0;
        if ($totalRevenue <= 0) $totalRevenue = 84500000; // mockup baseline

        // Total COGS (account 5000)
        $totalCogs = $cogsAccount ? abs($cogsAccount->balance) : 0;
        if ($totalCogs <= 0) $totalCogs = 51200000; // mockup baseline

        // Total Expenses (account 6000)
        $totalExpenses = $expenseAccount ? abs($expenseAccount->balance) : 0;
        if ($totalExpenses <= 0) $totalExpenses = 8300000; // mockup baseline

        // Gross Profit = Revenue - COGS
        $grossProfit = $totalRevenue - $totalCogs;

        // Net Profit = Gross Profit - Expenses
        $netProfit = $grossProfit - $totalExpenses;

        // Total Losses = expenses + COGS (pengeluaran total)
        $totalLosses = $totalCogs + $totalExpenses;

        // Profit Margin %
        $profitMargin = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 1) : 0;

        // ── Top Products (mockup) ──────────────────────────────────────
        $topProducts = [
            ['name' => 'Hoodie Urban',    'sku' => 'HOD-GRY-M', 'sales' => '95 pcs',  'price' => 360000, 'category' => 'Pakaian'],
            ['name' => 'Kaos Basic',      'sku' => 'KTS-BLK-L', 'sales' => '120 pcs', 'price' => 150000, 'category' => 'Pakaian'],
            ['name' => 'Celana Twill',    'sku' => 'PNT-BLK-M', 'sales' => '60 pcs',  'price' => 320000, 'category' => 'Pakaian'],
            ['name' => 'Jaket Canvas',    'sku' => 'JKT-CRM-M', 'sales' => '45 pcs',  'price' => 510000, 'category' => 'Pakaian'],
            ['name' => 'Kemeja Linen',    'sku' => 'SHI-BLU-M', 'sales' => '32 pcs',  'price' => 280000, 'category' => 'Pakaian'],
        ];

        // ── Chart Data ─────────────────────────────────────────────────
        $chartDates  = ['20 Okt', '21 Okt', '22 Okt', '23 Okt', '24 Okt', '25 Okt', '26 Okt'];
        $chartValues = [12.8, 14.5, 9.8, 11.2, 16.5, 14.1, 12.45];

        // ── Audit Log (Master Admin & Auditor) ─────────────────────────
        $logSearch = request('log_search');
        $recentLogs = AuditLog::latest()
            ->when($logSearch, function($q) use ($logSearch) {
                $q->where(function($q2) use ($logSearch) {
                    $q2->where('actor_name', 'like', "%{$logSearch}%")
                       ->orWhere('action', 'like', "%{$logSearch}%")
                       ->orWhere('document_number', 'like', "%{$logSearch}%")
                       ->orWhere('document_type', 'like', "%{$logSearch}%")
                       ->orWhere('details', 'like', "%{$logSearch}%")
                       ->orWhere('actor_role', 'like', "%{$logSearch}%");
                });
            })
            ->take(50)->get();

        // ── Audit Trail (Auditor only) ─────────────────────────────────
        $trailSearch = request('trail_search');
        $recentTrails = $user->canViewAuditTrail()
            ? AuditTrail::latest()
                ->when($trailSearch, function($q) use ($trailSearch) {
                    $q->where(function($q2) use ($trailSearch) {
                        $q2->where('actor_name', 'like', "%{$trailSearch}%")
                           ->orWhere('action', 'like', "%{$trailSearch}%")
                           ->orWhere('module', 'like', "%{$trailSearch}%")
                           ->orWhere('record_type', 'like', "%{$trailSearch}%")
                           ->orWhere('record_id', 'like', "%{$trailSearch}%")
                           ->orWhere('details', 'like', "%{$trailSearch}%")
                           ->orWhere('field_changed', 'like', "%{$trailSearch}%");
                    });
                })
                ->take(50)->get()
            : collect();

        return view('dashboard.index', compact(
            'user',
            // operational
            'salesToday', 'newOrdersCount', 'lowStockCount',
            'pendingInvoicesSum', 'pendingInvoicesCount',
            // pos
            'posOrdersToday', 'posOrdersAll', 'posSessionActive', 'posCashToday', 'posBankToday',
            // inventory
            'totalOnHand', 'totalReserved', 'totalAvailable', 'inventoryValuation',
            // accounting
            'arBalance', 'apBalance', 'bankBalance',
            // executive (owner)
            'totalRevenue', 'totalCogs', 'totalExpenses',
            'grossProfit', 'netProfit', 'totalLosses', 'profitMargin',
            // charts & products
            'topProducts', 'chartDates', 'chartValues',
            // audit
            'recentLogs', 'recentTrails'
        ));
    }
}
