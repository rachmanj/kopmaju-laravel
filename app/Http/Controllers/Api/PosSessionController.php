<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PosSession;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PosSessionController extends Controller
{
    /**
     * Get current session status
     */
    public function getSessionStatus(): JsonResponse
    {
        try {
            $user = Auth::user();
            $branchId = $user->branch_id;

            $activeSession = PosSession::getActiveSession($user->id, $branchId);

            if ($activeSession) {
                $totals = $activeSession->calculateTotals();

                return response()->json([
                    'has_open_session' => true,
                    'session' => $activeSession,
                    'totals' => $totals,
                ]);
            }

            return response()->json([
                'has_open_session' => false,
                'session' => null,
                'totals' => null,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to get session status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Open a new POS session
     */
    public function openSession(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $branchId = $user->branch_id;

            // Check if user already has an active session
            $existingSession = PosSession::getActiveSession($user->id, $branchId);
            if ($existingSession) {
                return response()->json([
                    'message' => 'You already have an active session',
                ], 400);
            }

            $validated = $request->validate([
                'opening_balance' => 'required|numeric|min:0',
            ]);

            $session = PosSession::create([
                'session_number' => PosSession::generateSessionNumber($user->branch->code ?? 'BR'),
                'user_id' => $user->id,
                'branch_id' => $branchId,
                'open_time' => Carbon::now(),
                'opening_balance' => $validated['opening_balance'],
                'status' => 'open',
            ]);

            return response()->json([
                'message' => 'Session opened successfully',
                'session' => $session,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to open session',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Close the current POS session
     */
    public function closeSession(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $branchId = $user->branch_id;

            $activeSession = PosSession::getActiveSession($user->id, $branchId);
            if (!$activeSession) {
                return response()->json([
                    'message' => 'No active session found',
                ], 400);
            }

            $validated = $request->validate([
                'closing_balance' => 'required|numeric|min:0',
                'notes' => 'nullable|string|max:1000',
            ]);

            DB::beginTransaction();

            try {
                // Calculate totals
                $totals = $activeSession->calculateTotals();

                // Update session
                $activeSession->update([
                    'close_time' => Carbon::now(),
                    'closing_balance' => $validated['closing_balance'],
                    'expected_balance' => $totals['expected_balance'],
                    'difference_amount' => $validated['closing_balance'] - $totals['expected_balance'],
                    'total_transactions' => $totals['total_transactions'],
                    'total_sales' => $totals['total_sales'],
                    'total_cash_sales' => $totals['total_cash_sales'],
                    'total_card_sales' => $totals['total_card_sales'],
                    'total_transfer_sales' => $totals['total_transfer_sales'],
                    'total_credit_sales' => $totals['total_credit_sales'],
                    'status' => 'closed',
                    'notes' => $validated['notes'] ?? null,
                ]);

                DB::commit();

                return response()->json([
                    'message' => 'Session closed successfully',
                    'session' => $activeSession->fresh(),
                    'totals' => $totals,
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to close session',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get session history for the current user
     */
    public function getSessionHistory(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $branchId = $user->branch_id;

            $sessions = PosSession::where('user_id', $user->id)
                ->where('branch_id', $branchId)
                ->orderBy('open_time', 'desc')
                ->paginate(20);

            return response()->json($sessions);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to get session history',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get daily sales report for a specific session
     */
    public function getSessionReport(Request $request, int $sessionId): JsonResponse
    {
        try {
            $user = Auth::user();
            $branchId = $user->branch_id;

            $session = PosSession::where('id', $sessionId)
                ->where('user_id', $user->id)
                ->where('branch_id', $branchId)
                ->first();

            if (!$session) {
                return response()->json([
                    'message' => 'Session not found',
                ], 404);
            }

            $sales = Sale::where('pos_session_id', $sessionId)
                ->with(['member', 'items.product'])
                ->orderBy('sale_date', 'desc')
                ->get();

            $totals = $session->calculateTotals();

            return response()->json([
                'session' => $session,
                'sales' => $sales,
                'totals' => $totals,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to get session report',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
