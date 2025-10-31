<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\SalesItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\PosSession;
use App\Models\CashDrawerSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class SaleController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * Display a listing of sales.
     */
    public function index(Request $request)
    {
        $query = Sale::with(['member', 'user', 'items.product'])
            ->where('branch_id', auth()->user()->branch_id);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('sale_number', 'like', "%{$searchTerm}%")
                    ->orWhereHas('member', function ($memberQuery) use ($searchTerm) {
                        $memberQuery->where('name', 'like', "%{$searchTerm}%")
                            ->orWhere('member_number', 'like', "%{$searchTerm}%");
                    });
            });
        }

        // Filter by date range
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('sale_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('sale_date', '<=', $request->date_to);
        }

        // Filter by status
        if ($request->has('status') && $request->status && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filter by payment method
        if ($request->has('payment_method') && $request->payment_method && $request->payment_method !== 'all') {
            $query->where('payment_method', $request->payment_method);
        }

        $sales = $query->latest('sale_date')->paginate(15);

        return response()->json($sales);
    }

    /**
     * Store a newly created sale.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'member_id' => 'nullable|exists:members,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'amount_paid' => 'required|numeric|min:0',
            'payment_method' => ['required', Rule::in(['cash', 'card', 'transfer', 'credit', 'salary_deduction', 'split'])],
            'split_payments' => 'nullable|array',
            'split_payments.*.method' => 'required_with:split_payments|in:cash,card,transfer,credit,salary_deduction',
            'split_payments.*.amount' => 'required_with:split_payments|numeric|min:0',
            'split_payments.*.notes' => 'nullable|string|max:500',
            'credit_limit' => 'nullable|numeric|min:0',
            'credit_due_date' => 'nullable|date|after:today',
            'credit_notes' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            // Generate sale number
            $saleNumber = Sale::generateSaleNumber(auth()->user()->branch->code);

            // Calculate change amount
            $changeAmount = max(0, $request->amount_paid - $request->total_amount);

            // Handle credit sales
            $creditStatus = null;
            if ($request->payment_method === 'credit') {
                // For credit sales, validate member exists and check credit limit
                if (!$request->member_id) {
                    throw new \Exception('Member ID is required for credit sales');
                }

                $member = \App\Models\Member::findOrFail($request->member_id);
                $currentCredit = Sale::getMemberTotalCredit($member->id);
                $proposedCredit = $currentCredit + $request->total_amount;

                // Check if member has credit limit and if proposed credit exceeds it
                if ($member->credit_limit && $proposedCredit > $member->credit_limit) {
                    throw new \Exception("Credit limit exceeded. Current credit: {$currentCredit}, Limit: {$member->credit_limit}");
                }

                $creditStatus = 'approved'; // Auto-approve for now, can be changed to 'pending' for manual approval
            }

            // Handle salary deduction payments
            if ($request->payment_method === 'salary_deduction') {
                if (!$request->member_id) {
                    throw new \Exception('Member ID is required for salary deduction payments');
                }

                $member = \App\Models\Member::findOrFail($request->member_id);

                // Check if member has employment information for salary deduction
                if (!$member->company_name || !$member->monthly_income) {
                    throw new \Exception('Member employment information is required for salary deduction payments');
                }
            }

            // Get current POS session
            $posSession = \App\Models\PosSession::getActiveSession(auth()->id(), auth()->user()->branch_id);

            // Get current cash drawer session
            $cashDrawerSession = $posSession ?
                \App\Models\CashDrawerSession::getByPosSession($posSession->id) : null;

            // Create sale
            $sale = Sale::create([
                'sale_number' => $saleNumber,
                'member_id' => $request->member_id,
                'branch_id' => auth()->user()->branch_id,
                'user_id' => auth()->id(),
                'pos_session_id' => $posSession?->id,
                'subtotal' => $request->subtotal,
                'discount_amount' => $request->discount_amount ?? 0,
                'tax_amount' => $request->tax_amount ?? 0,
                'total_amount' => $request->total_amount,
                'amount_paid' => $request->amount_paid,
                'change_amount' => $changeAmount,
                'payment_method' => $request->payment_method,
                'credit_limit' => $request->credit_limit,
                'credit_due_date' => $request->credit_due_date,
                'credit_status' => $creditStatus,
                'credit_notes' => $request->credit_notes,
                'status' => 'completed',
                'notes' => $request->notes,
                'sale_date' => now(),
            ]);

            // Create sales items and update stock
            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);

                // Validate stock availability
                if ($product->current_stock < $item['quantity']) {
                    throw new \Exception("Insufficient stock for product: {$product->name}. Available: {$product->current_stock}, Requested: {$item['quantity']}");
                }

                // Create sales item
                $salesItem = SalesItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'unit_price' => $item['unit_price'],
                    'quantity' => $item['quantity'],
                    'discount_amount' => $item['discount_amount'] ?? 0,
                    'total_price' => ($item['unit_price'] * $item['quantity']) - ($item['discount_amount'] ?? 0),
                ]);

                // Update product stock
                $product->decrement('current_stock', $item['quantity']);

                // Record stock movement
                StockMovement::create([
                    'product_id' => $product->id,
                    'branch_id' => auth()->user()->branch_id,
                    'movement_type' => 'sale',
                    'quantity' => -$item['quantity'], // Negative for sale
                    'reference_type' => 'App\\Models\\Sale',
                    'reference_id' => $sale->id,
                    'notes' => "Sale: {$saleNumber}",
                    'processed_by' => auth()->id(),
                ]);
            }

            // Record cash drawer transaction if payment method is cash and drawer is open
            if ($request->payment_method === 'cash' && $cashDrawerSession) {
                $cashDrawerSession->recordTransaction(
                    'sale',
                    $request->amount_paid,
                    'App\\Models\\Sale',
                    $sale->id,
                    "Cash sale: {$saleNumber}",
                    auth()->id()
                );
            }

            // Create salary deduction payment record if applicable
            if ($request->payment_method === 'salary_deduction') {
                $salaryDeductionPayment = \App\Models\SalaryDeductionPayment::create([
                    'payment_number' => \App\Models\SalaryDeductionPayment::generatePaymentNumber(auth()->user()->branch->code),
                    'sale_id' => $sale->id,
                    'member_id' => $request->member_id,
                    'branch_id' => auth()->user()->branch_id,
                    'amount' => $request->total_amount,
                    'deduction_date' => now()->addMonth()->startOfMonth(), // Next month's payroll
                    'payroll_period_start' => now()->addMonth()->startOfMonth(),
                    'payroll_period_end' => now()->addMonth()->endOfMonth(),
                    'status' => 'pending',
                    'notes' => 'Salary deduction for purchase: ' . $saleNumber,
                    'created_by' => auth()->id(),
                ]);
            }

            // Create split payments if applicable
            if ($request->payment_method === 'split' && $request->split_payments) {
                foreach ($request->split_payments as $splitPaymentData) {
                    \App\Models\SplitPayment::create([
                        'sale_id' => $sale->id,
                        'payment_method' => $splitPaymentData['method'],
                        'amount' => $splitPaymentData['amount'],
                        'notes' => $splitPaymentData['notes'] ?? null,
                    ]);

                    // Create salary deduction payment record for salary deduction split payments
                    if ($splitPaymentData['method'] === 'salary_deduction') {
                        \App\Models\SalaryDeductionPayment::create([
                            'payment_number' => \App\Models\SalaryDeductionPayment::generatePaymentNumber(auth()->user()->branch->code),
                            'sale_id' => $sale->id,
                            'member_id' => $request->member_id,
                            'branch_id' => auth()->user()->branch_id,
                            'amount' => $splitPaymentData['amount'],
                            'deduction_date' => now()->addMonth()->startOfMonth(),
                            'payroll_period_start' => now()->addMonth()->startOfMonth(),
                            'payroll_period_end' => now()->addMonth()->endOfMonth(),
                            'status' => 'pending',
                            'notes' => 'Split payment salary deduction for purchase: ' . $saleNumber,
                            'created_by' => auth()->id(),
                        ]);
                    }
                }
            }

            DB::commit();
            return response()->json([
                'message' => 'Sale completed successfully',
                'sale' => $sale->load(['member', 'user', 'items.product', 'splitPayments'])
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to process sale',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified sale.
     */
    public function show(Sale $sale)
    {
        $this->authorize('view', $sale); // Assuming a policy for Sale

        return response()->json($sale->load(['member', 'user', 'items.product']));
    }

    /**
     * Cancel a sale (refund).
     */
    public function cancel(Request $request, Sale $sale)
    {
        $this->authorize('cancel', $sale); // Assuming a policy for Sale

        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            // Restore stock for each item
            foreach ($sale->items as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $product->increment('current_stock', $item->quantity);

                    // Record stock movement for refund
                    StockMovement::create([
                        'product_id' => $product->id,
                        'branch_id' => auth()->user()->branch_id,
                        'movement_type' => 'return',
                        'quantity' => $item->quantity,
                        'reference_type' => 'App\\Models\\Sale',
                        'reference_id' => $sale->id,
                        'notes' => "Sale cancellation: {$sale->sale_number}. Reason: {$request->reason}",
                        'processed_by' => auth()->id(),
                    ]);
                }
            }

            // Update sale status
            $sale->update([
                'status' => 'cancelled',
                'notes' => $sale->notes . "\nCancelled: " . $request->reason,
            ]);

            DB::commit();
            return response()->json(['message' => 'Sale cancelled successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to cancel sale',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get POS statistics.
     */
    public function statistics(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $dateFrom = $request->get('date_from', Carbon::now()->startOfDay());
        $dateTo = $request->get('date_to', Carbon::now()->endOfDay());

        $totalSales = Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->where('status', 'completed')
            ->sum('total_amount');

        $totalTransactions = Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->where('status', 'completed')
            ->count();

        $averageSaleAmount = $totalTransactions > 0 ? $totalSales / $totalTransactions : 0;

        $paymentMethods = Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->where('status', 'completed')
            ->selectRaw('payment_method, COUNT(*) as count, SUM(total_amount) as total')
            ->groupBy('payment_method')
            ->get();

        $topProducts = SalesItem::whereHas('sale', function ($query) use ($branchId, $dateFrom, $dateTo) {
            $query->where('branch_id', $branchId)
                ->whereBetween('sale_date', [$dateFrom, $dateTo])
                ->where('status', 'completed');
        })
            ->selectRaw('product_name, SUM(quantity) as total_quantity, SUM(total_price) as total_revenue')
            ->groupBy('product_name')
            ->orderBy('total_quantity', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'total_sales' => round($totalSales, 2),
            'total_transactions' => $totalTransactions,
            'average_sale_amount' => round($averageSaleAmount, 2),
            'payment_methods' => $paymentMethods,
            'top_products' => $topProducts,
        ]);
    }

    /**
     * Search products for POS.
     */
    public function searchProducts(Request $request)
    {
        $query = Product::where('branch_id', auth()->user()->branch_id)
            ->where('is_active', true)
            ->where('current_stock', '>', 0);

        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                    ->orWhere('sku', 'like', "%{$searchTerm}%")
                    ->orWhere('barcode', 'like', "%{$searchTerm}%");
            });
        }

        $products = $query->with('category')
            ->orderBy('name')
            ->limit(20)
            ->get();

        return response()->json($products);
    }

    /**
     * Get daily sales report
     */
    public function getDailySalesReport(Request $request)
    {
        try {
            $validated = $request->validate([
                'date' => 'required|date',
                'cashier_id' => 'nullable|integer|exists:users,id',
                'branch_id' => 'nullable|integer|exists:branches,id',
            ]);

            $date = Carbon::parse($validated['date']);
            $branchId = $validated['branch_id'] ?? auth()->user()->branch_id;
            $cashierId = $validated['cashier_id'] ?? null;

            // Build query for sales
            $salesQuery = Sale::where('branch_id', $branchId)
                ->whereDate('sale_date', $date);

            if ($cashierId) {
                $salesQuery->where('user_id', $cashierId);
            }

            $sales = $salesQuery->with(['member', 'user', 'items.product'])->get();

            // Calculate totals
            $totalSales = $sales->sum('total_amount');
            $totalTransactions = $sales->count();
            $averageSaleAmount = $totalTransactions > 0 ? $totalSales / $totalTransactions : 0;

            // Payment methods breakdown
            $paymentMethods = $sales->groupBy('payment_method')
                ->map(function ($group, $method) {
                    return [
                        'payment_method' => $method,
                        'count' => $group->count(),
                        'total' => $group->sum('total_amount'),
                    ];
                })->values();

            // Top products
            $topProducts = $sales->flatMap(function ($sale) {
                return $sale->items->map(function ($item) {
                    return [
                        'product_name' => $item->product_name,
                        'quantity' => $item->quantity,
                        'revenue' => $item->total_price,
                    ];
                });
            })->groupBy('product_name')
                ->map(function ($group, $productName) {
                    return [
                        'product_name' => $productName,
                        'total_quantity' => $group->sum('quantity'),
                        'total_revenue' => $group->sum('revenue'),
                    ];
                })
                ->sortByDesc('total_revenue')
                ->take(10)
                ->values();

            // Cashier performance
            $cashierPerformance = $sales->groupBy('user_id')
                ->map(function ($group, $userId) {
                    $cashier = $group->first()->user;
                    return [
                        'cashier_name' => $cashier ? $cashier->name : 'Unknown',
                        'total_sales' => $group->sum('total_amount'),
                        'total_transactions' => $group->count(),
                        'average_sale_amount' => $group->count() > 0 ? $group->sum('total_amount') / $group->count() : 0,
                    ];
                })->values();

            // Session summary
            $sessionQuery = PosSession::where('branch_id', $branchId)
                ->whereDate('open_time', $date);

            if ($cashierId) {
                $sessionQuery->where('user_id', $cashierId);
            }

            $sessions = $sessionQuery->get();
            $totalSessions = $sessions->count();
            $activeSessions = $sessions->where('status', 'open')->count();

            // Get total cash drawer amount
            $cashDrawerSessions = CashDrawerSession::whereIn('pos_session_id', $sessions->pluck('id'))
                ->get();
            $totalCashDrawerAmount = $cashDrawerSessions->sum('current_balance');

            $sessionSummary = [
                'total_sessions' => $totalSessions,
                'active_sessions' => $activeSessions,
                'total_cash_drawer_amount' => $totalCashDrawerAmount,
            ];

            return response()->json([
                'date' => $date->format('Y-m-d'),
                'total_sales' => $totalSales,
                'total_transactions' => $totalTransactions,
                'average_sale_amount' => $averageSaleAmount,
                'payment_methods' => $paymentMethods,
                'top_products' => $topProducts,
                'cashier_performance' => $cashierPerformance,
                'session_summary' => $sessionSummary,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to generate daily sales report',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Export daily sales report
     */
    public function exportDailySalesReport(Request $request)
    {
        try {
            $validated = $request->validate([
                'date' => 'required|date',
                'format' => 'required|in:pdf,excel',
                'cashier_id' => 'nullable|integer|exists:users,id',
                'branch_id' => 'nullable|integer|exists:branches,id',
            ]);

            // For now, return a simple response
            // In a real implementation, you would generate and return the actual file
            return response()->json([
                'message' => 'Report export functionality will be implemented with PDF/Excel libraries',
                'format' => $validated['format'],
                'date' => $validated['date'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to export report',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
