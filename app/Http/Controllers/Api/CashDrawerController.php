<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashDrawerSession;
use App\Models\CashDrawerTransaction;
use App\Models\PosSession;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CashDrawerController extends Controller
{
    /**
     * Get current cash drawer status
     */
    public function getDrawerStatus(): JsonResponse
    {
        try {
            $user = Auth::user();
            $branchId = $user->branch_id;

            $activePosSession = PosSession::getActiveSession($user->id, $branchId);
            $activeDrawerSession = $activePosSession ?
                CashDrawerSession::getByPosSession($activePosSession->id) : null;

            if ($activeDrawerSession) {
                $totals = $activeDrawerSession->calculateTotals();
                $currentBalance = $activeDrawerSession->getCurrentBalance();

                return response()->json([
                    'has_open_drawer' => true,
                    'session' => $activeDrawerSession,
                    'current_balance' => $currentBalance,
                    'totals' => $totals,
                ]);
            }

            return response()->json([
                'has_open_drawer' => false,
                'session' => null,
                'current_balance' => 0,
                'totals' => null,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to get drawer status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Open cash drawer session
     */
    public function openDrawer(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $branchId = $user->branch_id;

            // Check if user has an active POS session
            $activePosSession = PosSession::getActiveSession($user->id, $branchId);
            if (!$activePosSession) {
                return response()->json([
                    'message' => 'No active POS session found. Please open a POS session first.',
                ], 400);
            }

            // Check if drawer is already open
            $existingDrawerSession = CashDrawerSession::getByPosSession($activePosSession->id);
            if ($existingDrawerSession) {
                return response()->json([
                    'message' => 'Cash drawer is already open for this POS session',
                ], 400);
            }

            $validated = $request->validate([
                'opening_balance' => 'required|numeric|min:0',
            ]);

            DB::beginTransaction();

            try {
                $drawerSession = CashDrawerSession::create([
                    'session_number' => CashDrawerSession::generateSessionNumber($user->branch->code ?? 'BR'),
                    'pos_session_id' => $activePosSession->id,
                    'user_id' => $user->id,
                    'branch_id' => $branchId,
                    'open_time' => Carbon::now(),
                    'opening_balance' => $validated['opening_balance'],
                    'status' => 'open',
                ]);

                // Record opening transaction
                $drawerSession->recordTransaction(
                    'opening',
                    $validated['opening_balance'],
                    null,
                    null,
                    'Cash drawer opened',
                    $user->id
                );

                DB::commit();

                return response()->json([
                    'message' => 'Cash drawer opened successfully',
                    'session' => $drawerSession,
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to open cash drawer',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Close cash drawer session
     */
    public function closeDrawer(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $branchId = $user->branch_id;

            $activePosSession = PosSession::getActiveSession($user->id, $branchId);
            $activeDrawerSession = $activePosSession ?
                CashDrawerSession::getByPosSession($activePosSession->id) : null;

            if (!$activeDrawerSession) {
                return response()->json([
                    'message' => 'No active cash drawer session found',
                ], 400);
            }

            $validated = $request->validate([
                'closing_balance' => 'required|numeric|min:0',
                'notes' => 'nullable|string|max:1000',
            ]);

            DB::beginTransaction();

            try {
                $activeDrawerSession->closeSession(
                    $validated['closing_balance'],
                    $validated['notes'] ?? null
                );

                $totals = $activeDrawerSession->calculateTotals();

                DB::commit();

                return response()->json([
                    'message' => 'Cash drawer closed successfully',
                    'session' => $activeDrawerSession->fresh(),
                    'totals' => $totals,
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to close cash drawer',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Record cash transaction
     */
    public function recordTransaction(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $branchId = $user->branch_id;

            $activePosSession = PosSession::getActiveSession($user->id, $branchId);
            $activeDrawerSession = $activePosSession ?
                CashDrawerSession::getByPosSession($activePosSession->id) : null;

            if (!$activeDrawerSession) {
                return response()->json([
                    'message' => 'No active cash drawer session found',
                ], 400);
            }

            $validated = $request->validate([
                'transaction_type' => 'required|in:sale,refund,withdrawal,deposit,adjustment,transfer',
                'amount' => 'required|numeric|min:0.01',
                'reference_type' => 'nullable|string',
                'reference_id' => 'nullable|integer',
                'description' => 'nullable|string|max:500',
            ]);

            // Validate cash-out transactions
            if (
                in_array($validated['transaction_type'], ['refund', 'withdrawal', 'transfer']) &&
                $validated['amount'] > $activeDrawerSession->getCurrentBalance()
            ) {
                return response()->json([
                    'message' => 'Insufficient cash in drawer',
                ], 400);
            }

            $transaction = $activeDrawerSession->recordTransaction(
                $validated['transaction_type'],
                $validated['amount'],
                $validated['reference_type'] ?? null,
                $validated['reference_id'] ?? null,
                $validated['description'] ?? null,
                $user->id
            );

            return response()->json([
                'message' => 'Transaction recorded successfully',
                'transaction' => $transaction,
                'current_balance' => $activeDrawerSession->getCurrentBalance(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to record transaction',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get drawer transaction history
     */
    public function getTransactionHistory(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $branchId = $user->branch_id;

            $activePosSession = PosSession::getActiveSession($user->id, $branchId);
            $activeDrawerSession = $activePosSession ?
                CashDrawerSession::getByPosSession($activePosSession->id) : null;

            if (!$activeDrawerSession) {
                return response()->json([
                    'message' => 'No active cash drawer session found',
                ], 400);
            }

            $transactions = $activeDrawerSession->transactions()
                ->with('processedBy')
                ->orderBy('transaction_time', 'desc')
                ->get();

            return response()->json([
                'transactions' => $transactions,
                'summary' => CashDrawerTransaction::getSessionSummary($activeDrawerSession->id),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to get transaction history',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get drawer session history
     */
    public function getSessionHistory(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $branchId = $user->branch_id;

            $sessions = CashDrawerSession::where('user_id', $user->id)
                ->where('branch_id', $branchId)
                ->with(['posSession', 'transactions'])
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
     * Get drawer report for a specific session
     */
    public function getDrawerReport(Request $request, int $sessionId): JsonResponse
    {
        try {
            $user = Auth::user();
            $branchId = $user->branch_id;

            $session = CashDrawerSession::where('id', $sessionId)
                ->where('user_id', $user->id)
                ->where('branch_id', $branchId)
                ->with(['posSession', 'transactions.processedBy'])
                ->first();

            if (!$session) {
                return response()->json([
                    'message' => 'Session not found',
                ], 404);
            }

            $totals = $session->calculateTotals();
            $summary = CashDrawerTransaction::getSessionSummary($sessionId);

            return response()->json([
                'session' => $session,
                'totals' => $totals,
                'summary' => $summary,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to get drawer report',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
