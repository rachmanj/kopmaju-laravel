<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\SavingsAccountController;
use App\Http\Controllers\Api\SavingsTransactionController;
use App\Http\Controllers\Api\LoanProductController;
use App\Http\Controllers\Api\LoanApplicationController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\LoanPaymentController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\ProductCategoryController;
use App\Http\Controllers\Api\ConsignmentController;
use App\Http\Controllers\Api\ConsignorController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\PosController;
use App\Http\Controllers\Api\PosSessionController;
use App\Http\Controllers\Api\CashDrawerController;
use App\Http\Controllers\Api\SalaryDeductionController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\PurchaseOrderController;
use App\Http\Controllers\Api\GoodsReceiptController;
use App\Http\Controllers\Api\ChartOfAccountController;
use App\Http\Controllers\Api\JournalEntryController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\KoperasiProfileController;
use App\Http\Controllers\Api\BranchController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Authentication routes
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('profile', [AuthController::class, 'profile']);
    });
});

// User routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('user/profile', [UserController::class, 'profile']);
});

// Member routes
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('members', MemberController::class);
    Route::get('members-statistics', [MemberController::class, 'statistics']);
    Route::get('members/{member}/salary-deduction-info', [MemberController::class, 'getSalaryDeductionInfo']);
    Route::post('members/{member}/validate-salary-deduction', [MemberController::class, 'validateSalaryDeduction']);
    Route::get('members/{member}/credit-info', [MemberController::class, 'getCreditInfo']);
    Route::post('members/{member}/validate-credit', [MemberController::class, 'validateCredit']);
});

// Savings routes
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('savings-accounts', SavingsAccountController::class);
    Route::get('savings-accounts-statistics', [SavingsAccountController::class, 'statistics']);
    Route::get('savings-types', [SavingsAccountController::class, 'savingsTypes']);

    Route::apiResource('savings-transactions', SavingsTransactionController::class);
    Route::get('savings-transactions-statistics', [SavingsTransactionController::class, 'statistics']);
    Route::get('transaction-types', [SavingsTransactionController::class, 'transactionTypes']);
});

// Loan routes
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('loan-products', LoanProductController::class);
    Route::apiResource('loan-applications', LoanApplicationController::class);
    Route::apiResource('loans', LoanController::class);
    Route::apiResource('loan-payments', LoanPaymentController::class);

    // Additional loan endpoints
    Route::post('loan-applications/{loanApplication}/approve', [LoanApplicationController::class, 'approve']);
    Route::post('loan-applications/{loanApplication}/reject', [LoanApplicationController::class, 'reject']);
    Route::post('loan-applications/{loanApplication}/disburse', [LoanApplicationController::class, 'disburse']);
    Route::get('loans/{loan}/installments', [LoanController::class, 'installments']);
    Route::get('loans/{loan}/payments', [LoanController::class, 'paymentHistory']);
    Route::post('loans/{loan}/payments', [LoanController::class, 'processPayment']);
});

// Inventory routes
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('product-categories', ProductCategoryController::class);
    Route::apiResource('products', InventoryController::class);

    // Additional inventory endpoints
    Route::get('inventory/statistics', [InventoryController::class, 'statistics']);
    Route::get('products/{product}/stock-movements', [InventoryController::class, 'stockMovements']);
    Route::post('products/{product}/adjust-stock', [InventoryController::class, 'adjustStock']);
});

// Consignment routes
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('consignors', ConsignorController::class);
    Route::apiResource('consignments', ConsignmentController::class);

    // Additional consignment endpoints
    Route::get('consignments-statistics', [ConsignmentController::class, 'statistics']);
    Route::post('consignments/{consignment}/complete', [ConsignmentController::class, 'complete']);
    Route::get('consignors/{consignor}/statistics', [ConsignorController::class, 'statistics']);
});

// POS routes
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('sales', SaleController::class);

    // Additional POS endpoints
    Route::get('pos/statistics', [SaleController::class, 'statistics']);
    Route::get('pos/search-products', [SaleController::class, 'searchProducts']);
    Route::post('sales/{sale}/cancel', [SaleController::class, 'cancel']);

    // POS Session Management
    Route::post('pos/open-session', [PosSessionController::class, 'openSession']);
    Route::post('pos/close-session', [PosSessionController::class, 'closeSession']);
    Route::get('pos/session-status', [PosSessionController::class, 'getSessionStatus']);
    Route::get('pos/session-history', [PosSessionController::class, 'getSessionHistory']);
    Route::get('pos/session-report/{sessionId}', [PosSessionController::class, 'getSessionReport']);

    // Cash Drawer Management
    Route::get('cash-drawer/status', [CashDrawerController::class, 'getDrawerStatus']);
    Route::post('cash-drawer/open', [CashDrawerController::class, 'openDrawer']);
    Route::post('cash-drawer/close', [CashDrawerController::class, 'closeDrawer']);
    Route::post('cash-drawer/transaction', [CashDrawerController::class, 'recordTransaction']);
    Route::get('cash-drawer/transactions', [CashDrawerController::class, 'getTransactionHistory']);
    Route::get('cash-drawer/session-history', [CashDrawerController::class, 'getSessionHistory']);
    Route::get('cash-drawer/report/{sessionId}', [CashDrawerController::class, 'getDrawerReport']);

    // Daily Sales Report
    Route::get('pos/daily-sales-report', [SaleController::class, 'getDailySalesReport']);
    Route::get('pos/export-daily-sales-report', [SaleController::class, 'exportDailySalesReport']);
});

// Salary Deduction routes
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('salary-deduction-payments', SalaryDeductionController::class);

    // Additional salary deduction endpoints
    Route::get('salary-deduction-payments-statistics', [SalaryDeductionController::class, 'statistics']);
    Route::get('members/{member}/pending-salary-deductions', [SalaryDeductionController::class, 'getMemberPendingPayments']);
    Route::post('salary-deduction-payments/process', [SalaryDeductionController::class, 'processPayments']);
    Route::post('salary-deduction-payments/cancel', [SalaryDeductionController::class, 'cancelPayments']);
});

// Procurement routes
Route::middleware('auth:sanctum')->group(function () {
    // Goods Receipt routes
    Route::apiResource('goods-receipts', GoodsReceiptController::class);
    Route::post('goods-receipts/{goodsReceipt}/verify', [GoodsReceiptController::class, 'verify']);
    Route::post('goods-receipts/{goodsReceipt}/reject', [GoodsReceiptController::class, 'reject']);
    Route::get('goods-receipts-statistics', [GoodsReceiptController::class, 'statistics']);

    // Koperasi Profile routes
    Route::middleware('role:super-admin|branch-manager')->group(function () {
        Route::get('koperasi-profile', [KoperasiProfileController::class, 'index']);
        Route::post('koperasi-profile', [KoperasiProfileController::class, 'store']);
        Route::post('koperasi-profile/logo', [KoperasiProfileController::class, 'uploadLogo']);
        Route::delete('koperasi-profile/logo', [KoperasiProfileController::class, 'deleteLogo']);
    });

    // Public route for document printing
    Route::get('koperasi-profile/documents', [KoperasiProfileController::class, 'getForDocuments']);

    // Journal Entries routes
    Route::apiResource('journal-entries', JournalEntryController::class);
    Route::post('journal-entries/{journalEntry}/post', [JournalEntryController::class, 'post']);
    Route::post('journal-entries/{journalEntry}/reverse', [JournalEntryController::class, 'reverse']);
    Route::post('journal-entries/{journalEntry}/approve', [JournalEntryController::class, 'approve']);
    Route::get('journal-entries-statuses', [JournalEntryController::class, 'getStatuses']);
    Route::get('trial-balance', [JournalEntryController::class, 'getTrialBalance']);

    // Reporting routes
    Route::get('reports/dashboard-overview', [ReportController::class, 'dashboardOverview']);

    // Financial Reports
    Route::get('reports/balance-sheet', [ReportController::class, 'balanceSheet']);
    Route::get('reports/profit-loss', [ReportController::class, 'profitLoss']);
    Route::get('reports/cash-flow', [ReportController::class, 'cashFlow']);

    // Member Analytics
    Route::get('reports/member-analytics', [ReportController::class, 'memberAnalytics']);
    Route::get('reports/savings-report', [ReportController::class, 'savingsReport']);

    // Loan Performance
    Route::get('reports/loan-performance', [ReportController::class, 'loanPerformance']);
    Route::get('reports/loan-delinquency', [ReportController::class, 'loanDelinquency']);

    // Sales & Inventory
    Route::get('reports/sales-report', [ReportController::class, 'salesReport']);
    Route::get('reports/inventory-report', [ReportController::class, 'inventoryReport']);

    // Procurement
    Route::get('reports/procurement-report', [ReportController::class, 'procurementReport']);

    // Branch Management (for super-admin and branch filters)
    Route::get('branches', [BranchController::class, 'index']);
    Route::post('branches', [BranchController::class, 'store'])->middleware('role:super-admin');
    Route::get('branches/{branch}', [BranchController::class, 'show']);
    Route::put('branches/{branch}', [BranchController::class, 'update'])->middleware('role:super-admin');
    Route::delete('branches/{branch}', [BranchController::class, 'destroy'])->middleware('role:super-admin');
});

// Chart of Accounts routes (temporarily without auth for display)
Route::get('chart-of-accounts', [ChartOfAccountController::class, 'index']);
Route::get('chart-of-accounts-types', [ChartOfAccountController::class, 'getAccountTypes']);
Route::get('chart-of-accounts-hierarchy', [ChartOfAccountController::class, 'getHierarchy']);
Route::get('chart-of-accounts-balances', [ChartOfAccountController::class, 'getBalances']);

// Suppliers routes (temporarily without auth for testing)
Route::get('suppliers', [SupplierController::class, 'index']);
Route::post('suppliers', [SupplierController::class, 'store']);
Route::get('suppliers/{supplier}', [SupplierController::class, 'show']);
Route::put('suppliers/{supplier}', [SupplierController::class, 'update']);
Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy']);
Route::get('suppliers-statistics', [SupplierController::class, 'statistics']);

// Purchase Orders routes (temporarily without auth for testing)
Route::get('purchase-orders', [PurchaseOrderController::class, 'index']);
Route::post('purchase-orders', [PurchaseOrderController::class, 'store']);
Route::get('purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show']);
Route::put('purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'update']);
Route::delete('purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'destroy']);
Route::get('purchase-orders-statistics', [PurchaseOrderController::class, 'statistics']);
