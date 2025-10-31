<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\SavingsAccount;
use App\Models\SavingsTransaction;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\Sale;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\PurchaseOrder;
use App\Models\GoodsReceipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    // Dashboard Overview Reports
    public function dashboardOverview(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $dateFrom = $request->get('date_from', now()->startOfMonth());
        $dateTo = $request->get('date_to', now()->endOfMonth());

        $overview = [
            'financial_summary' => $this->getFinancialSummary($branchId, $dateFrom, $dateTo),
            'member_summary' => $this->getMemberSummary($branchId),
            'loan_summary' => $this->getLoanSummary($branchId, $dateFrom, $dateTo),
            'sales_summary' => $this->getSalesSummary($branchId, $dateFrom, $dateTo),
            'inventory_summary' => $this->getInventorySummary($branchId),
            'procurement_summary' => $this->getProcurementSummary($branchId, $dateFrom, $dateTo),
        ];

        return response()->json($overview);
    }

    // Financial Reports
    public function balanceSheet(Request $request)
    {
        $branchId = $request->get('branch_id'); // Optional - null means consolidated
        $date = $request->get('date', now()->format('Y-m-d'));

        $assets = $this->getAccountBalancesByType('asset', $branchId, null, $date);
        $liabilities = $this->getAccountBalancesByType('liability', $branchId, null, $date);
        $equity = $this->getAccountBalancesByType('equity', $branchId, null, $date);

        $totalAssets = $assets->sum('balance');
        $totalLiabilities = $liabilities->sum('balance');
        $totalEquity = $equity->sum('balance');

        return response()->json([
            'date' => $date,
            'branch_id' => $branchId,
            'branch_name' => $branchId ? \App\Models\Branch::find($branchId)->name : 'Konsolidasi',
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity' => $totalEquity,
            'is_balanced' => abs($totalAssets - ($totalLiabilities + $totalEquity)) < 0.01,
        ]);
    }

    public function profitLoss(Request $request)
    {
        $branchId = $request->get('branch_id'); // Optional - null means consolidated
        $dateFrom = $request->get('date_from', now()->startOfMonth());
        $dateTo = $request->get('date_to', now()->endOfMonth());

        $revenue = $this->getAccountBalancesByType('revenue', $branchId, $dateFrom, $dateTo);
        $expenses = $this->getAccountBalancesByType('expense', $branchId, $dateFrom, $dateTo);

        $totalRevenue = $revenue->sum('balance');
        $totalExpenses = $expenses->sum('balance');
        $netIncome = $totalRevenue - $totalExpenses;

        return response()->json([
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'branch_id' => $branchId,
            'branch_name' => $branchId ? \App\Models\Branch::find($branchId)->name : 'Konsolidasi',
            'revenue' => $revenue,
            'expenses' => $expenses,
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'net_income' => $netIncome,
            'gross_profit_margin' => $totalRevenue > 0 ? ($netIncome / $totalRevenue) * 100 : 0,
        ]);
    }

    public function cashFlow(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $dateFrom = $request->get('date_from', now()->startOfMonth());
        $dateTo = $request->get('date_to', now()->endOfMonth());

        $cashFlow = [
            'operating_activities' => $this->getCashFlowOperating($branchId, $dateFrom, $dateTo),
            'investing_activities' => $this->getCashFlowInvesting($branchId, $dateFrom, $dateTo),
            'financing_activities' => $this->getCashFlowFinancing($branchId, $dateFrom, $dateTo),
        ];

        $netCashFlow = $cashFlow['operating_activities']['net_cash'] +
            $cashFlow['investing_activities']['net_cash'] +
            $cashFlow['financing_activities']['net_cash'];

        return response()->json([
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'cash_flow' => $cashFlow,
            'net_cash_flow' => $netCashFlow,
        ]);
    }

    // Member Analytics Reports
    public function memberAnalytics(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $dateFrom = $request->get('date_from', now()->startOfYear());
        $dateTo = $request->get('date_to', now()->endOfYear());

        return response()->json([
            'member_growth' => $this->getMemberGrowth($branchId, $dateFrom, $dateTo),
            'member_status' => $this->getMemberStatus($branchId),
            'savings_performance' => $this->getSavingsPerformance($branchId, $dateFrom, $dateTo),
            'member_demographics' => $this->getMemberDemographics($branchId),
        ]);
    }

    public function savingsReport(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $dateFrom = $request->get('date_from', now()->startOfMonth());
        $dateTo = $request->get('date_to', now()->endOfMonth());

        return response()->json([
            'savings_summary' => $this->getSavingsSummary($branchId, $dateFrom, $dateTo),
            'savings_transactions' => $this->getSavingsTransactions($branchId, $dateFrom, $dateTo),
            'top_savers' => $this->getTopSavers($branchId, $dateFrom, $dateTo),
        ]);
    }

    // Loan Performance Reports
    public function loanPerformance(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $dateFrom = $request->get('date_from', now()->startOfYear());
        $dateTo = $request->get('date_to', now()->endOfYear());

        return response()->json([
            'loan_summary' => $this->getLoanSummary($branchId, $dateFrom, $dateTo),
            'loan_portfolio' => $this->getLoanPortfolio($branchId),
            'payment_performance' => $this->getPaymentPerformance($branchId, $dateFrom, $dateTo),
            'risk_analysis' => $this->getRiskAnalysis($branchId),
        ]);
    }

    public function loanDelinquency(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $overdueDays = $request->get('overdue_days', 30);

        $delinquentLoans = Loan::where('branch_id', $branchId)
            ->where('status', 'active')
            ->with(['member', 'loanProduct'])
            ->get()
            ->filter(function ($loan) use ($overdueDays) {
                $lastPayment = $loan->payments()->latest()->first();
                if (!$lastPayment) {
                    return $loan->created_at->addDays($overdueDays)->isPast();
                }
                return $lastPayment->payment_date->addDays($overdueDays)->isPast();
            });

        return response()->json([
            'overdue_days' => $overdueDays,
            'delinquent_loans' => $delinquentLoans->values(),
            'total_delinquent_amount' => $delinquentLoans->sum('remaining_balance'),
            'delinquency_rate' => $this->calculateDelinquencyRate($branchId, $delinquentLoans->count()),
        ]);
    }

    // Sales & Inventory Reports
    public function salesReport(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $dateFrom = $request->get('date_from', now()->startOfMonth());
        $dateTo = $request->get('date_to', now()->endOfMonth());

        return response()->json([
            'sales_summary' => $this->getSalesSummary($branchId, $dateFrom, $dateTo),
            'sales_by_product' => $this->getSalesByProduct($branchId, $dateFrom, $dateTo),
            'sales_by_category' => $this->getSalesByCategory($branchId, $dateFrom, $dateTo),
            'sales_trends' => $this->getSalesTrends($branchId, $dateFrom, $dateTo),
            'top_products' => $this->getTopProducts($branchId, $dateFrom, $dateTo),
        ]);
    }

    public function inventoryReport(Request $request)
    {
        $branchId = auth()->user()->branch_id;

        return response()->json([
            'inventory_summary' => $this->getInventorySummary($branchId),
            'stock_movements' => $this->getStockMovements($branchId),
            'low_stock_products' => $this->getLowStockProducts($branchId),
            'fast_moving_products' => $this->getFastMovingProducts($branchId),
            'slow_moving_products' => $this->getSlowMovingProducts($branchId),
        ]);
    }

    // Procurement Reports
    public function procurementReport(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $dateFrom = $request->get('date_from', now()->startOfMonth());
        $dateTo = $request->get('date_to', now()->endOfMonth());

        return response()->json([
            'procurement_summary' => $this->getProcurementSummary($branchId, $dateFrom, $dateTo),
            'purchase_orders' => $this->getPurchaseOrderAnalysis($branchId, $dateFrom, $dateTo),
            'supplier_performance' => $this->getSupplierPerformance($branchId, $dateFrom, $dateTo),
            'goods_receipts' => $this->getGoodsReceiptAnalysis($branchId, $dateFrom, $dateTo),
        ]);
    }

    // Helper Methods
    private function getFinancialSummary($branchId, $dateFrom, $dateTo)
    {
        $totalAssets = ChartOfAccount::where('branch_id', $branchId)
            ->where('account_type', 'asset')
            ->get()
            ->sum('balance');

        $totalLiabilities = ChartOfAccount::where('branch_id', $branchId)
            ->where('account_type', 'liability')
            ->get()
            ->sum('balance');

        $totalEquity = ChartOfAccount::where('branch_id', $branchId)
            ->where('account_type', 'equity')
            ->get()
            ->sum('balance');

        $totalRevenue = ChartOfAccount::where('branch_id', $branchId)
            ->where('account_type', 'revenue')
            ->whereHas('journalEntryItems.journalEntry', function ($query) use ($dateFrom, $dateTo) {
                $query->where('status', 'posted')
                    ->whereBetween('entry_date', [$dateFrom, $dateTo]);
            })
            ->get()
            ->sum('balance');

        $totalExpenses = ChartOfAccount::where('branch_id', $branchId)
            ->where('account_type', 'expense')
            ->whereHas('journalEntryItems.journalEntry', function ($query) use ($dateFrom, $dateTo) {
                $query->where('status', 'posted')
                    ->whereBetween('entry_date', [$dateFrom, $dateTo]);
            })
            ->get()
            ->sum('balance');

        return [
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity' => $totalEquity,
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'net_income' => $totalRevenue - $totalExpenses,
        ];
    }

    private function getMemberSummary($branchId)
    {
        return [
            'total_members' => Member::where('branch_id', $branchId)->count(),
            'active_members' => Member::where('branch_id', $branchId)->where('status', 'active')->count(),
            'new_members_this_month' => Member::where('branch_id', $branchId)
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count(),
            'total_savings_accounts' => SavingsAccount::where('branch_id', $branchId)->count(),
        ];
    }

    private function getLoanSummary($branchId, $dateFrom, $dateTo)
    {
        $totalLoans = Loan::where('branch_id', $branchId)->count();
        $activeLoans = Loan::where('branch_id', $branchId)->where('status', 'active')->count();
        $totalLoanAmount = Loan::where('branch_id', $branchId)->sum('principal_amount');
        $totalOutstanding = Loan::where('branch_id', $branchId)->where('status', 'active')->sum('remaining_balance');

        $monthlyPayments = LoanPayment::whereHas('loan', function ($query) use ($branchId) {
            $query->where('branch_id', $branchId);
        })
            ->whereBetween('payment_date', [$dateFrom, $dateTo])
            ->sum('principal_amount') +
            LoanPayment::whereHas('loan', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })
            ->whereBetween('payment_date', [$dateFrom, $dateTo])
            ->sum('interest_amount');

        return [
            'total_loans' => $totalLoans,
            'active_loans' => $activeLoans,
            'total_loan_amount' => $totalLoanAmount,
            'total_outstanding' => $totalOutstanding,
            'monthly_payments' => $monthlyPayments,
        ];
    }

    private function getSalesSummary($branchId, $dateFrom, $dateTo)
    {
        $totalSales = Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->sum('total_amount');

        $totalTransactions = Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->count();

        $averageTransaction = $totalTransactions > 0 ? $totalSales / $totalTransactions : 0;

        return [
            'total_sales' => $totalSales,
            'total_transactions' => $totalTransactions,
            'average_transaction' => $averageTransaction,
        ];
    }

    private function getInventorySummary($branchId)
    {
        $totalProducts = Product::where('branch_id', $branchId)->count();
        $totalStockValue = Product::where('branch_id', $branchId)
            ->sum(DB::raw('current_stock * purchase_price'));
        $lowStockProducts = Product::where('branch_id', $branchId)
            ->whereRaw('current_stock <= min_stock_alert')
            ->count();

        return [
            'total_products' => $totalProducts,
            'total_stock_value' => $totalStockValue,
            'low_stock_products' => $lowStockProducts,
        ];
    }

    private function getProcurementSummary($branchId, $dateFrom, $dateTo)
    {
        $totalPurchaseOrders = PurchaseOrder::where('branch_id', $branchId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->count();

        $totalPurchaseAmount = PurchaseOrder::where('branch_id', $branchId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->sum('total_amount');

        $totalGoodsReceipts = GoodsReceipt::where('branch_id', $branchId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->count();

        return [
            'total_purchase_orders' => $totalPurchaseOrders,
            'total_purchase_amount' => $totalPurchaseAmount,
            'total_goods_receipts' => $totalGoodsReceipts,
        ];
    }

    private function getAccountBalancesByType($accountType, $branchId = null, $dateFrom = null, $dateTo = null)
    {
        // NO branch filtering on accounts - get all accounts
        $accounts = ChartOfAccount::where('account_type', $accountType)
            ->where('is_active', true)
            ->get();

        return $accounts->map(function ($account) use ($branchId, $dateFrom, $dateTo) {
            // Filter journal entries by branch
            $balance = $account->getBalanceByBranch($branchId, $dateFrom, $dateTo);

            return [
                'account_code' => $account->account_code,
                'account_name' => $account->account_name,
                'account_subtype' => $account->account_subtype,
                'balance' => $balance,
            ];
        })->filter(function ($account) {
            return $account['balance'] != 0;
        });
    }

    private function getCashFlowOperating($branchId, $dateFrom, $dateTo)
    {
        // Simplified operating cash flow calculation
        $sales = Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->sum('total_amount');

        $expenses = ChartOfAccount::where('branch_id', $branchId)
            ->where('account_type', 'expense')
            ->whereHas('journalEntryItems.journalEntry', function ($query) use ($dateFrom, $dateTo) {
                $query->where('status', 'posted')
                    ->whereBetween('entry_date', [$dateFrom, $dateTo]);
            })
            ->get()
            ->sum('balance');

        return [
            'cash_inflows' => $sales,
            'cash_outflows' => abs($expenses),
            'net_cash' => $sales - abs($expenses),
        ];
    }

    private function getCashFlowInvesting($branchId, $dateFrom, $dateTo)
    {
        // Simplified investing cash flow calculation
        $fixedAssetPurchases = ChartOfAccount::where('branch_id', $branchId)
            ->where('account_subtype', 'fixed_asset')
            ->whereHas('journalEntryItems.journalEntry', function ($query) use ($dateFrom, $dateTo) {
                $query->where('status', 'posted')
                    ->whereBetween('entry_date', [$dateFrom, $dateTo]);
            })
            ->get()
            ->sum('balance');

        return [
            'cash_inflows' => 0,
            'cash_outflows' => abs($fixedAssetPurchases),
            'net_cash' => -abs($fixedAssetPurchases),
        ];
    }

    private function getCashFlowFinancing($branchId, $dateFrom, $dateTo)
    {
        // Simplified financing cash flow calculation
        $memberSavings = SavingsTransaction::whereHas('savingsAccount', function ($query) use ($branchId) {
            $query->where('branch_id', $branchId);
        })
            ->where('transaction_type', 'deposit')
            ->whereBetween('transaction_date', [$dateFrom, $dateTo])
            ->sum('amount');

        $memberWithdrawals = SavingsTransaction::whereHas('savingsAccount', function ($query) use ($branchId) {
            $query->where('branch_id', $branchId);
        })
            ->where('transaction_type', 'withdrawal')
            ->whereBetween('transaction_date', [$dateFrom, $dateTo])
            ->sum('amount');

        return [
            'cash_inflows' => $memberSavings,
            'cash_outflows' => $memberWithdrawals,
            'net_cash' => $memberSavings - $memberWithdrawals,
        ];
    }

    private function getMemberGrowth($branchId, $dateFrom, $dateTo)
    {
        return Member::where('branch_id', $branchId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();
    }

    private function getMemberStatus($branchId)
    {
        return Member::where('branch_id', $branchId)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get();
    }

    private function getSavingsPerformance($branchId, $dateFrom, $dateTo)
    {
        $totalDeposits = SavingsTransaction::whereHas('savingsAccount', function ($query) use ($branchId) {
            $query->where('branch_id', $branchId);
        })
            ->where('transaction_type', 'deposit')
            ->whereBetween('transaction_date', [$dateFrom, $dateTo])
            ->sum('amount');

        $totalWithdrawals = SavingsTransaction::whereHas('savingsAccount', function ($query) use ($branchId) {
            $query->where('branch_id', $branchId);
        })
            ->where('transaction_type', 'withdrawal')
            ->whereBetween('transaction_date', [$dateFrom, $dateTo])
            ->sum('amount');

        return [
            'total_deposits' => $totalDeposits,
            'total_withdrawals' => $totalWithdrawals,
            'net_savings' => $totalDeposits - $totalWithdrawals,
        ];
    }

    private function getMemberDemographics($branchId)
    {
        return [
            'by_gender' => Member::where('branch_id', $branchId)
                ->selectRaw('gender, COUNT(*) as count')
                ->groupBy('gender')
                ->get(),
            'by_age_group' => Member::where('branch_id', $branchId)
                ->selectRaw('
                    CASE 
                        WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) < 25 THEN "18-24"
                        WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) BETWEEN 25 AND 34 THEN "25-34"
                        WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) BETWEEN 35 AND 44 THEN "35-44"
                        WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) BETWEEN 45 AND 54 THEN "45-54"
                        WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) BETWEEN 55 AND 64 THEN "55-64"
                        ELSE "65+"
                    END as age_group,
                    COUNT(*) as count
                ')
                ->groupBy('age_group')
                ->get(),
        ];
    }

    private function getSavingsSummary($branchId, $dateFrom, $dateTo)
    {
        $totalBalance = SavingsAccount::where('branch_id', $branchId)->sum('current_balance');
        $totalTransactions = SavingsTransaction::whereHas('savingsAccount', function ($query) use ($branchId) {
            $query->where('branch_id', $branchId);
        })
            ->whereBetween('transaction_date', [$dateFrom, $dateTo])
            ->count();

        return [
            'total_balance' => $totalBalance,
            'total_transactions' => $totalTransactions,
            'average_balance' => SavingsAccount::where('branch_id', $branchId)->avg('current_balance'),
        ];
    }

    private function getSavingsTransactions($branchId, $dateFrom, $dateTo)
    {
        return SavingsTransaction::whereHas('savingsAccount', function ($query) use ($branchId) {
            $query->where('branch_id', $branchId);
        })
            ->whereBetween('transaction_date', [$dateFrom, $dateTo])
            ->selectRaw('transaction_type, SUM(amount) as total_amount, COUNT(*) as count')
            ->groupBy('transaction_type')
            ->get();
    }

    private function getTopSavers($branchId, $dateFrom, $dateTo)
    {
        return SavingsAccount::where('branch_id', $branchId)
            ->with('member')
            ->orderBy('current_balance', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($account) {
                return [
                    'member_name' => $account->member->name,
                    'account_number' => $account->account_number,
                    'current_balance' => $account->current_balance,
                ];
            });
    }

    private function getLoanPortfolio($branchId)
    {
        return Loan::where('branch_id', $branchId)
            ->with('loanProduct')
            ->selectRaw('loan_product_id, COUNT(*) as count, SUM(principal_amount) as total_amount')
            ->groupBy('loan_product_id')
            ->get()
            ->map(function ($loan) {
                return [
                    'product_name' => $loan->loanProduct->name,
                    'count' => $loan->count,
                    'total_amount' => $loan->total_amount,
                ];
            });
    }

    private function getPaymentPerformance($branchId, $dateFrom, $dateTo)
    {
        $totalPayments = LoanPayment::whereHas('loan', function ($query) use ($branchId) {
            $query->where('branch_id', $branchId);
        })
            ->whereBetween('payment_date', [$dateFrom, $dateTo])
            ->count();

        $onTimePayments = LoanPayment::whereHas('loan', function ($query) use ($branchId) {
            $query->where('branch_id', $branchId);
        })
            ->whereBetween('payment_date', [$dateFrom, $dateTo])
            ->where('is_on_time', true)
            ->count();

        return [
            'total_payments' => $totalPayments,
            'on_time_payments' => $onTimePayments,
            'on_time_rate' => $totalPayments > 0 ? ($onTimePayments / $totalPayments) * 100 : 0,
        ];
    }

    private function getRiskAnalysis($branchId)
    {
        $totalLoans = Loan::where('branch_id', $branchId)->count();
        $overdueLoans = Loan::where('branch_id', $branchId)
            ->where('status', 'active')
            ->get()
            ->filter(function ($loan) {
                $lastPayment = $loan->payments()->latest()->first();
                if (!$lastPayment) {
                    return $loan->created_at->addDays(30)->isPast();
                }
                return $lastPayment->payment_date->addDays(30)->isPast();
            })
            ->count();

        return [
            'total_loans' => $totalLoans,
            'overdue_loans' => $overdueLoans,
            'risk_rate' => $totalLoans > 0 ? ($overdueLoans / $totalLoans) * 100 : 0,
        ];
    }

    private function calculateDelinquencyRate($branchId, $delinquentCount)
    {
        $totalActiveLoans = Loan::where('branch_id', $branchId)->where('status', 'active')->count();
        return $totalActiveLoans > 0 ? ($delinquentCount / $totalActiveLoans) * 100 : 0;
    }

    private function getSalesByProduct($branchId, $dateFrom, $dateTo)
    {
        return Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->with('salesItems.product')
            ->get()
            ->flatMap(function ($sale) {
                return $sale->salesItems->map(function ($item) {
                    return [
                        'product_name' => $item->product->name,
                        'quantity' => $item->quantity,
                        'total_amount' => $item->total_amount,
                    ];
                });
            })
            ->groupBy('product_name')
            ->map(function ($items) {
                return [
                    'total_quantity' => $items->sum('quantity'),
                    'total_amount' => $items->sum('total_amount'),
                ];
            });
    }

    private function getSalesByCategory($branchId, $dateFrom, $dateTo)
    {
        return Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->with('salesItems.product.productCategory')
            ->get()
            ->flatMap(function ($sale) {
                return $sale->salesItems->map(function ($item) {
                    return [
                        'category_name' => $item->product->productCategory->name,
                        'total_amount' => $item->total_amount,
                    ];
                });
            })
            ->groupBy('category_name')
            ->map(function ($items) {
                return [
                    'total_amount' => $items->sum('total_amount'),
                    'transaction_count' => $items->count(),
                ];
            });
    }

    private function getSalesTrends($branchId, $dateFrom, $dateTo)
    {
        return Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->selectRaw('DATE(sale_date) as date, SUM(total_amount) as total_sales, COUNT(*) as transaction_count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();
    }

    private function getTopProducts($branchId, $dateFrom, $dateTo)
    {
        return Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->with('salesItems.product')
            ->get()
            ->flatMap(function ($sale) {
                return $sale->salesItems->map(function ($item) {
                    return [
                        'product_name' => $item->product->name,
                        'quantity' => $item->quantity,
                        'total_amount' => $item->total_amount,
                    ];
                });
            })
            ->groupBy('product_name')
            ->map(function ($items) {
                return [
                    'total_quantity' => $items->sum('quantity'),
                    'total_amount' => $items->sum('total_amount'),
                ];
            })
            ->sortByDesc('total_amount')
            ->take(10);
    }

    private function getStockMovements($branchId)
    {
        return StockMovement::where('branch_id', $branchId)
            ->with('product')
            ->selectRaw('movement_type, COUNT(*) as count, SUM(quantity) as total_quantity')
            ->groupBy('movement_type')
            ->get();
    }

    private function getLowStockProducts($branchId)
    {
        return Product::where('branch_id', $branchId)
            ->whereRaw('current_stock <= min_stock_alert')
            ->with('productCategory')
            ->get()
            ->map(function ($product) {
                return [
                    'product_name' => $product->name,
                    'current_stock' => $product->current_stock,
                    'min_stock_alert' => $product->min_stock_alert,
                    'category_name' => $product->productCategory->name,
                ];
            });
    }

    private function getFastMovingProducts($branchId)
    {
        return StockMovement::where('branch_id', $branchId)
            ->where('movement_type', 'sale')
            ->where('created_at', '>=', now()->subDays(30))
            ->with('product')
            ->selectRaw('product_id, SUM(ABS(quantity)) as total_sold')
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->limit(10)
            ->get()
            ->map(function ($movement) {
                return [
                    'product_name' => $movement->product->name,
                    'total_sold' => $movement->total_sold,
                ];
            });
    }

    private function getSlowMovingProducts($branchId)
    {
        return StockMovement::where('branch_id', $branchId)
            ->where('movement_type', 'sale')
            ->where('created_at', '>=', now()->subDays(90))
            ->with('product')
            ->selectRaw('product_id, SUM(ABS(quantity)) as total_sold')
            ->groupBy('product_id')
            ->having('total_sold', '<', 10)
            ->orderBy('total_sold')
            ->limit(10)
            ->get()
            ->map(function ($movement) {
                return [
                    'product_name' => $movement->product->name,
                    'total_sold' => $movement->total_sold,
                ];
            });
    }

    private function getPurchaseOrderAnalysis($branchId, $dateFrom, $dateTo)
    {
        return PurchaseOrder::where('branch_id', $branchId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->selectRaw('status, COUNT(*) as count, SUM(total_amount) as total_amount')
            ->groupBy('status')
            ->get();
    }

    private function getSupplierPerformance($branchId, $dateFrom, $dateTo)
    {
        return PurchaseOrder::where('branch_id', $branchId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->with('supplier')
            ->selectRaw('supplier_id, COUNT(*) as order_count, SUM(total_amount) as total_amount')
            ->groupBy('supplier_id')
            ->orderByDesc('total_amount')
            ->limit(10)
            ->get()
            ->map(function ($order) {
                return [
                    'supplier_name' => $order->supplier->name,
                    'order_count' => $order->order_count,
                    'total_amount' => $order->total_amount,
                ];
            });
    }

    private function getGoodsReceiptAnalysis($branchId, $dateFrom, $dateTo)
    {
        return GoodsReceipt::where('branch_id', $branchId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->selectRaw('status, COUNT(*) as count, SUM(total_amount) as total_amount')
            ->groupBy('status')
            ->get();
    }
}
