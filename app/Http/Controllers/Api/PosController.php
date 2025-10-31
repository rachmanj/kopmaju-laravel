<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PosSession;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class PosController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * Open a new POS session
     */
    public function openSession(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'opening_balance' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $userId = auth()->id();
        $branchId = auth()->user()->branch_id;

        // Check if user already has an open session
        $existingSession = PosSession::getOpenSession($userId);
        if ($existingSession) {
            return response()->json([
                'message' => 'You already have an open session',
                'session' => $existingSession
            ], 409);
        }

        // Create new session
        $session = PosSession::create([
            'session_number' => PosSession::generateSessionNumber(auth()->user()->branch->code),
            'user_id' => $userId,
            'branch_id' => $branchId,
            'open_time' => now(),
            'opening_balance' => $request->opening_balance,
            'status' => 'open',
        ]);

        return response()->json([
            'message' => 'Session opened successfully',
            'session' => $session
        ], 201);
    }

    /**
     * Close the current POS session
     */
    public function closeSession(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'closing_balance' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $userId = auth()->id();
        $session = PosSession::getOpenSession($userId);

        if (!$session) {
            return response()->json([
                'message' => 'No open session found'
            ], 404);
        }

        $session->closeSession($request->closing_balance, $request->notes);

        return response()->json([
            'message' => 'Session closed successfully',
            'session' => $session->fresh()
        ], 200);
    }

    /**
     * Get current session status
     */
    public function getSessionStatus()
    {
        $userId = auth()->id();
        $session = PosSession::getOpenSession($userId);

        if (!$session) {
            return response()->json([
                'has_open_session' => false,
                'message' => 'No open session'
            ]);
        }

        $totals = $session->calculateTotals();

        return response()->json([
            'has_open_session' => true,
            'session' => $session,
            'totals' => $totals
        ]);
    }

    /**
     * Get session history
     */
    public function getSessionHistory(Request $request)
    {
        $userId = auth()->id();
        $branchId = auth()->user()->branch_id;

        $query = PosSession::with(['user'])
            ->where('user_id', $userId)
            ->where('branch_id', $branchId);

        // Filter by date range
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('open_time', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('open_time', '<=', $request->date_to);
        }

        // Filter by status
        if ($request->has('status') && $request->status && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $sessions = $query->latest('open_time')->paginate(15);

        return response()->json($sessions);
    }

    /**
     * Get daily sales report for current session
     */
    public function getDailySalesReport(Request $request)
    {
        $userId = auth()->id();
        $branchId = auth()->user()->branch_id;
        $date = $request->get('date', Carbon::now()->format('Y-m-d'));

        $session = PosSession::where('user_id', $userId)
            ->where('branch_id', $branchId)
            ->whereDate('open_time', $date)
            ->where('status', 'closed')
            ->first();

        if (!$session) {
            return response()->json([
                'message' => 'No closed session found for this date'
            ], 404);
        }

        $sales = Sale::with(['member', 'items.product'])
            ->where('user_id', $userId)
            ->where('branch_id', $branchId)
            ->whereBetween('sale_date', [$session->open_time, $session->close_time])
            ->where('status', 'completed')
            ->get();

        $paymentMethods = $sales->groupBy('payment_method')->map(function ($group) {
            return [
                'count' => $group->count(),
                'total_amount' => $group->sum('total_amount')
            ];
        });

        $topProducts = $sales->flatMap->items
            ->groupBy('product_name')
            ->map(function ($group) {
                return [
                    'product_name' => $group->first()->product_name,
                    'quantity_sold' => $group->sum('quantity'),
                    'total_revenue' => $group->sum('total_price')
                ];
            })
            ->sortByDesc('quantity_sold')
            ->take(10);

        return response()->json([
            'session' => $session,
            'sales_summary' => [
                'total_transactions' => $sales->count(),
                'total_sales' => $sales->sum('total_amount'),
                'payment_methods' => $paymentMethods,
                'top_products' => $topProducts->values(),
            ]
        ]);
    }

    /**
     * Get POS dashboard statistics
     */
    public function getDashboardStats(Request $request)
    {
        $userId = auth()->id();
        $branchId = auth()->user()->branch_id;
        $date = $request->get('date', Carbon::now()->format('Y-m-d'));

        // Current session stats
        $currentSession = PosSession::getOpenSession($userId);
        $currentSessionStats = null;

        if ($currentSession) {
            $currentSessionStats = $currentSession->calculateTotals();
        }

        // Today's closed sessions
        $todaySessions = PosSession::where('user_id', $userId)
            ->where('branch_id', $branchId)
            ->whereDate('open_time', $date)
            ->where('status', 'closed')
            ->get();

        $todayStats = [
            'total_sessions' => $todaySessions->count(),
            'total_sales' => $todaySessions->sum('total_sales'),
            'total_transactions' => $todaySessions->sum('total_transactions'),
            'total_cash_sales' => $todaySessions->sum('total_cash_sales'),
        ];

        // This month's performance
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();

        $monthlySessions = PosSession::where('user_id', $userId)
            ->where('branch_id', $branchId)
            ->whereBetween('open_time', [$monthStart, $monthEnd])
            ->where('status', 'closed')
            ->get();

        $monthlyStats = [
            'total_sessions' => $monthlySessions->count(),
            'total_sales' => $monthlySessions->sum('total_sales'),
            'total_transactions' => $monthlySessions->sum('total_transactions'),
            'average_session_sales' => $monthlySessions->count() > 0 ?
                $monthlySessions->sum('total_sales') / $monthlySessions->count() : 0,
        ];

        return response()->json([
            'current_session' => $currentSession,
            'current_session_stats' => $currentSessionStats,
            'today_stats' => $todayStats,
            'monthly_stats' => $monthlyStats,
        ]);
    }
}
