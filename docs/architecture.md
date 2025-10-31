Purpose: Technical reference for understanding system design and development patterns
Last Updated: 2025-01-19 (Dimension-Based Financial Architecture Implementation Completed)

## Architecture Documentation Guidelines

### Document Purpose

This document describes the CURRENT WORKING STATE of the application architecture. It serves as:

- Technical reference for understanding how the system currently works
- Onboarding guide for new developers
- Design pattern documentation for consistent development
- Schema and data flow documentation reflecting actual implementation

### What TO Include

- **Current Technology Stack**: Technologies actually in use
- **Working Components**: Components that are implemented and functional
- **Actual Database Schema**: Tables, fields, and relationships as they exist
- **Implemented Data Flows**: How data actually moves through the system
- **Working API Endpoints**: Routes that are active and functional
- **Deployment Patterns**: How the system is actually deployed
- **Security Measures**: Security implementations that are active

### What NOT to Include

- **Issues or Bugs**: These belong in `MEMORY.md` with technical debt entries
- **Limitations or Problems**: Document what IS working, not what isn't
- **Future Plans**: Enhancement ideas belong in `backlog.md`
- **Deprecated Features**: Remove outdated information rather than marking as deprecated
- **Wishlist Items**: Planned features that aren't implemented yet

### Update Guidelines

- **Reflect Reality**: Always document the actual current state, not intended state
- **Schema Notes**: When database schema has unused fields, note them factually
- **Cross-Reference**: Link to other docs when appropriate, but don't duplicate content

### For AI Coding Agents

- **Investigate Before Updating**: Use codebase search to verify current implementation
- **Move Issues to Memory**: If you discover problems, document them in `MEMORY.md`
- **Factual Documentation**: Describe what exists, not what should exist

---

# Koperasi ERP System Architecture

## Project Overview

A comprehensive Enterprise Resource Planning (ERP) system designed specifically for Indonesian cooperatives (Koperasi). The system supports core cooperative business functions including member management, savings operations, loans, inventory management, procurement, accounting, reporting, and multi-branch operations with proper accounting integration.

## Technology Stack

- **Frontend**: Next.js 15 with TypeScript, Tailwind CSS, React Context API, Dark Mode Support with OKLCH Color System
- **Backend**: Laravel 12 with PHP 8.3, MySQL database
- **Authentication**: Laravel Sanctum for API token authentication
- **Authorization**: Spatie Laravel Permission for role-based access control
- **Audit Trail**: Spatie Laravel Activity Log for comprehensive logging
- **UI/UX**: Responsive design with dark/light theme toggle and professional Indonesian localization
- **Development**: Browser automation testing with Playwright
- **Form Validation**: React Hook Form with Zod schema validation
- **UI Components**: Shadcn/ui component library with Radix UI primitives

## Core Components

### Backend Architecture (Laravel)

**Models & Relationships**:

- `User` - System users with branch association and role management
- `Branch` - Multi-tenant branch/cabang management
- `Member` - Cooperative members with comprehensive profile data
- `SavingsType` - Configurable savings account types with interest rates
- `SavingsAccount` - Individual member savings accounts
- `SavingsTransaction` - Transaction history for all savings operations
- `LoanProduct` - Configurable loan products with terms and rates
- `LoanApplication` - Loan application workflow and approval process
- `Loan` - Approved and disbursed loans with installment tracking
- `LoanInstallment` - Individual loan payment schedules
- `LoanPayment` - Payment transaction records
- `ProductCategory` - Inventory product categorization
- `Product` - Inventory items with stock tracking
- `StockMovement` - Stock movement history and adjustments
- `Consignor` - External suppliers for consignment business
- `Consignment` - Consignment agreements and tracking
- `ConsignmentItem` - Individual items within consignments
- `ConsignmentSale` - Sales transactions for consignment items
- `Supplier` - Procurement supplier management
- `PurchaseOrder` - Purchase order management and approval workflow
- `GoodsReceipt` - Goods receipt notes and verification
- `ChartOfAccount` - Accounting chart of accounts hierarchy
- `JournalEntry` - Manual journal entries with double-entry validation
- `BankAccount` - Bank account management and transaction tracking

**Controllers**:

- `AuthController` - Handles login/logout and user authentication
- `UserController` - User profile management
- `MemberController` - Complete CRUD operations for member management
- `SavingsAccountController` - Savings account lifecycle management
- `SavingsTransactionController` - Transaction processing and history
- `LoanProductController` - Loan product configuration and management
- `LoanApplicationController` - Loan application workflow and approval
- `LoanController` - Active loan management and payment processing
- `ProductCategoryController` - Product category management
- `InventoryController` - Product and stock management
- `ConsignorController` - Consignor/supplier management
- `ConsignmentController` - Consignment agreement management
- `SavingsTypeController` - Savings product configuration and management
- `SupplierController` - Procurement supplier management
- `PurchaseOrderController` - Purchase order management and approval
- `GoodsReceiptController` - Goods receipt management and verification
- `ChartOfAccountController` - Chart of accounts management
- `JournalEntryController` - Journal entry management and posting
- `BankAccountController` - Bank account management
- `ReportController` - Comprehensive reporting and analytics

**Middleware**:

- `BranchScope` - Enforces data isolation between branches
- Authentication middleware for API protection

### Frontend Architecture (Next.js)

**Pages & Routing**:

- `/login` - Authentication page with demo credentials
- `/dashboard` - Main dashboard with module navigation, dark mode toggle, and loading state handling
- `/members` - Member management interface
- `/savings` - Savings account management
- `/savings/[id]` - Individual account detail view
- `/savings/transactions` - Savings transaction management and history
- `/savings/products` - Savings product configuration and management
- `/loans` - Loan management with products, applications, and active loans
- `/loans/applications` - Loan application workflow and approval interface
- `/loans/applications/new` - New loan application form
- `/consignment` - Consignment agreement management interface
- `/procurement/suppliers` - Supplier management interface
- `/procurement/purchase-orders` - Purchase order management interface
- `/procurement/goods-receipt` - Goods receipt management interface
- `/finance/chart-of-accounts` - Chart of accounts management interface
- `/finance/journals` - Manual journal entry interface
- `/finance/reports` - Financial reports interface (Balance Sheet, P&L, Cash Flow)
- `/finance/bank-accounts` - Bank account management interface
- `/reports` - Comprehensive reports dashboard with analytics
- `/inventory` - Inventory management interface
- `/pos` - Point of Sale interface with payment processing and tax calculation
- `/settings` - System settings including Koperasi profile, user management, and system configuration

**Context Management**:

- `AuthContext` - Centralized authentication state with cookie-based token storage
- `ThemeContext` - Dark/light theme management with system preference detection

**Components**:

- Responsive sidebar navigation with role-based menu items and mobile hamburger menu
- Dark mode toggle with theme persistence and OKLCH color system
- Professional table components with search and filtering
- Modal forms for data entry with dark mode support
- Professional UI with Indonesian localization
- Loan application forms with member and product selection
- Active loan management with payment processing
- POS interface with product search, cart management, and payment processing
- Payment modal with custom validation and optional tax calculation
- Receipt generation with transaction details
- POS shift management with cashier session tracking
- Cash drawer management with transaction logging
- Credit sales modal with member credit validation
- Salary deduction payment modal with eligibility validation
- Split payment modal for multiple payment methods
- Daily sales report component with export functionality
- Savings transaction management with comprehensive filtering
- Savings product configuration with interest rate management
- Loan application workflow with approval/rejection interface
- Consignment management with sales recording and commission tracking
- Procurement supplier management with comprehensive details
- Purchase order management with approval workflow
- Goods receipt management with verification interface
- Chart of accounts with hierarchical tree view
- Manual journal entries with double-entry validation
- Financial reports with Balance Sheet, P&L, and Cash Flow
- Bank account management with transaction history
- Comprehensive reports dashboard with analytics and export
- Settings interface with tabbed navigation for profile, users, and system settings

## Database Schema

### Core Tables

**users**

- `id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`
- `branch_id` (foreign key to branches)
- `is_active`, `last_login_at`
- `created_at`, `updated_at`

**branches**

- `id`, `name`, `code`, `address`, `phone`, `email`
- `is_active`, `created_at`, `updated_at`

**members**

- `id`, `member_number` (unique), `name`, `email` (unique), `phone`
- `address`, `id_card_number` (unique), `date_of_birth`, `gender`
- `occupation`, `company_name`, `monthly_income`
- `branch_id` (foreign key), `join_date`, `status`
- `notes`, `emergency_contact_*` fields
- `created_at`, `updated_at`, `deleted_at` (soft deletes)

**savings_types**

- `id`, `name` (unique), `code` (unique), `description`
- `interest_rate`, `interest_calculation_method`
- `is_active`, `requires_approval_for_withdrawal`
- `created_at`, `updated_at`

**savings_accounts**

- `id`, `account_number` (unique), `member_id`, `savings_type_id`
- `branch_id`, `balance`, `opened_at`, `closed_at`
- `status`, `notes`, `created_at`, `updated_at`

**savings_transactions**

- `id`, `transaction_number` (unique), `savings_account_id`
- `user_id`, `type` (deposit/withdrawal/interest/deduction)
- `amount`, `current_balance`, `payment_method`
- `notes`, `transaction_date`, `created_at`, `updated_at`

### Loan Management Tables

**loan_products**

- `id`, `name`, `code`, `description`, `type` (regular/productive/emergency)
- `min_amount`, `max_amount`, `interest_rate`, `interest_type` (flat_rate/declining_balance)
- `min_term_months`, `max_term_months`, `installment_frequency`
- `processing_fee_rate`, `late_payment_penalty_rate`
- `requires_guarantor`, `requires_collateral`, `is_active`
- `created_at`, `updated_at`

**loan_applications**

- `id`, `application_number` (unique), `member_id`, `loan_product_id`
- `branch_id`, `requested_amount`, `requested_term_months`
- `installment_frequency`, `status` (pending/approved/rejected/disbursed)
- `purpose`, `guarantor_*` fields, `rejection_reason`
- `approved_by`, `approved_at`, `disbursed_by`, `disbursed_at`
- `notes`, `created_at`, `updated_at`

**loans**

- `id`, `loan_number` (unique), `loan_application_id`, `member_id`
- `loan_product_id`, `branch_id`, `principal_amount`, `interest_rate`
- `interest_type`, `term_months`, `installment_frequency`
- `total_installments`, `total_interest`, `total_amount`
- `installment_amount`, `processing_fee`, `status`
- `approved_by`, `approved_at`, `disbursement_date`
- `maturity_date`, `notes`, `created_at`, `updated_at`

**loan_installments**

- `id`, `loan_id`, `installment_number`, `due_date`
- `principal_amount`, `interest_amount`, `total_amount`
- `paid_amount`, `outstanding_amount`, `penalty_amount`
- `status` (pending/paid/overdue/partial), `paid_date`
- `created_at`, `updated_at`

**loan_payments**

- `id`, `loan_id`, `installment_id`, `member_id`, `branch_id`
- `payment_amount`, `payment_date`, `payment_method`
- `notes`, `processed_by`, `created_at`, `updated_at`

### Inventory Management Tables

**product_categories**

- `id`, `name`, `code`, `description`, `branch_id`
- `is_active`, `created_at`, `updated_at`, `deleted_at`

**products**

- `id`, `name`, `sku`, `barcode`, `category_id`, `branch_id`
- `description`, `purchase_price`, `sale_price`, `current_stock`
- `min_stock_alert`, `unit`, `supplier`, `expiry_date`
- `notes`, `is_active`, `created_at`, `updated_at`, `deleted_at`

**stock_movements**

- `id`, `product_id`, `branch_id`, `movement_type`
- `quantity`, `reference_type`, `reference_id`, `notes`
- `processed_by`, `created_at`, `updated_at`

### Consignment Management Tables

**consignors**

- `id`, `name`, `company_name`, `email`, `phone`, `address`
- `contact_person`, `tax_id`, `bank_account`, `commission_rate`
- `payment_terms`, `notes`, `branch_id`, `is_active`
- `created_at`, `updated_at`, `deleted_at`

**consignments**

- `id`, `consignment_number` (unique), `consignor_id`, `branch_id`
- `consignment_date`, `expected_return_date`, `return_date`
- `commission_rate`, `total_value`, `total_items`
- `status` (active/completed/cancelled/returned), `notes`
- `created_by`, `created_at`, `updated_at`, `deleted_at`

**consignment_items**

- `id`, `consignment_id`, `product_name`, `description`
- `quantity`, `unit_price`, `total_value`, `remaining_quantity`
- `status` (available/sold/returned), `created_at`, `updated_at`

**consignment_sales**

- `id`, `consignment_id`, `consignment_item_id`, `member_id`
- `branch_id`, `quantity_sold`, `unit_price`, `total_amount`
- `sale_date`, `payment_method`, `notes`, `processed_by`
- `created_at`, `updated_at`

### POS System Tables

**sales**

- `id`, `sale_number` (unique), `member_id`, `branch_id`, `user_id`, `pos_session_id`
- `subtotal`, `discount_amount`, `tax_amount`, `total_amount`, `amount_paid`, `change_amount`
- `payment_method` (cash/card/transfer/credit/salary_deduction/split), `credit_limit`, `credit_due_date`, `credit_status`, `credit_notes`
- `sale_date`, `notes`, `status`, `created_at`, `updated_at`

**sales_items**

- `id`, `sale_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `discount_amount`, `total_price`
- `created_at`, `updated_at`

**pos_sessions**

- `id`, `session_number`, `user_id`, `branch_id`, `open_time`, `close_time`
- `opening_balance`, `closing_balance`, `expected_balance`, `difference_amount`
- `total_transactions`, `total_sales`, `total_cash_sales`, `total_card_sales`, `total_transfer_sales`, `total_credit_sales`
- `status`, `notes`, `created_at`, `updated_at`

**cash_drawer_sessions**

- `id`, `session_number`, `pos_session_id`, `user_id`, `branch_id`
- `open_time`, `close_time`, `opening_balance`, `closing_balance`, `current_balance`
- `expected_balance`, `variance_amount`, `total_cash_in`, `total_cash_out`, `total_transactions`
- `status`, `notes`, `created_at`, `updated_at`

**cash_drawer_transactions**

- `id`, `cash_drawer_session_id`, `transaction_type`, `amount`, `reference_type`, `reference_id`
- `description`, `processed_by`, `transaction_time`, `created_at`, `updated_at`

**split_payments**

- `id`, `sale_id`, `payment_method`, `amount`, `notes`, `created_at`, `updated_at`

### Procurement Management Tables

**suppliers**

- `id`, `name`, `company_name`, `email`, `phone`, `address`
- `contact_person`, `tax_id`, `bank_account`, `payment_terms`
- `notes`, `branch_id`, `is_active`
- `created_at`, `updated_at`, `deleted_at`

**purchase_orders**

- `id`, `po_number` (unique), `supplier_id`, `branch_id`
- `order_date`, `expected_delivery_date`, `status` (draft/pending/approved/rejected/received)
- `subtotal`, `tax_amount`, `total_amount`, `notes`
- `created_by`, `approved_by`, `approved_at`, `created_at`, `updated_at`

**purchase_order_items**

- `id`, `purchase_order_id`, `product_id`, `product_name`
- `quantity`, `unit_price`, `total_price`, `received_quantity`
- `created_at`, `updated_at`

**goods_receipts**

- `id`, `grn_number` (unique), `purchase_order_id`, `branch_id`
- `receipt_date`, `status` (pending/verified/rejected)
- `total_items`, `notes`, `verified_by`, `verified_at`
- `created_by`, `created_at`, `updated_at`

**goods_receipt_items**

- `id`, `goods_receipt_id`, `product_id`, `product_name`
- `quantity_ordered`, `quantity_received`, `unit_price`, `total_price`
- `condition`, `notes`, `created_at`, `updated_at`

### Accounting Management Tables

**chart_of_accounts** (Dimension-Based Architecture)

- `id`, `account_code` (globally unique), `account_name`, `description`
- `account_type`, `account_subtype`, `normal_balance` (debit/credit)
- `parent_account_id`, `is_active`, `is_system_account`, `notes`
- `created_at`, `updated_at`
- **Note**: Shared across all branches - no branch_id field

**journal_entries**

- `id`, `entry_number` (unique), `entry_date`, `description`
- `reference_type`, `reference_id`, `status` (draft/posted/reversed)
- `total_debit`, `total_credit`, `posted_by`, `posted_at`
- `branch_id` (transaction dimension), `created_by`, `created_at`, `updated_at`

**journal_entry_items**

- `id`, `journal_entry_id`, `chart_of_account_id`, `debit_amount`
- `credit_amount`, `description`, `created_at`, `updated_at`

**bank_accounts**

- `id`, `account_name`, `bank_name`, `account_number`
- `account_type`, `balance`, `is_active`, `notes`
- `branch_id`, `created_at`, `updated_at`

**bank_transactions**

- `id`, `bank_account_id`, `transaction_date`, `transaction_type`
- `amount`, `description`, `reference_type`, `reference_id`
- `balance_after`, `created_at`, `updated_at`

### Permission System Tables

- `roles`, `permissions`, `model_has_roles`, `model_has_permissions`
- `role_has_permissions`

### Audit Trail Tables

- `activity_log` - Comprehensive activity logging

## API Design

### Authentication Endpoints

- `POST /api/auth/login` - User authentication
- `POST /api/auth/logout` - User logout
- `GET /api/auth/profile` - Get user profile

### Member Management

- `GET /api/members` - List members with pagination and filtering
- `POST /api/members` - Create new member
- `GET /api/members/{id}` - Get member details
- `PUT /api/members/{id}` - Update member
- `DELETE /api/members/{id}` - Soft delete member
- `GET /api/members-statistics` - Member statistics

### Savings Management

- `GET /api/savings-accounts` - List savings accounts
- `POST /api/savings-accounts` - Create new savings account
- `GET /api/savings-accounts/{id}` - Get account details with transactions
- `PUT /api/savings-accounts/{id}` - Update account
- `DELETE /api/savings-accounts/{id}` - Delete account
- `GET /api/savings-types` - Get available savings types
- `GET /api/savings-accounts-statistics` - Account statistics

### Transaction Management

- `GET /api/savings-transactions` - List transactions
- `POST /api/savings-transactions` - Process new transaction
- `GET /api/savings-transactions/{id}` - Get transaction details
- `GET /api/savings-transactions-statistics` - Transaction statistics
- `GET /api/transaction-types` - Get available transaction types

### Loan Management

- `GET /api/loan-products` - List loan products
- `POST /api/loan-products` - Create loan product
- `GET /api/loan-products/{id}` - Get loan product details
- `PUT /api/loan-products/{id}` - Update loan product
- `DELETE /api/loan-products/{id}` - Delete loan product

- `GET /api/loan-applications` - List loan applications
- `POST /api/loan-applications` - Create loan application
- `GET /api/loan-applications/{id}` - Get application details
- `PUT /api/loan-applications/{id}` - Update application
- `DELETE /api/loan-applications/{id}` - Delete application
- `POST /api/loan-applications/{id}/approve` - Approve application
- `POST /api/loan-applications/{id}/reject` - Reject application

- `GET /api/loans` - List active loans
- `GET /api/loans/{id}` - Get loan details
- `GET /api/loans/{id}/installments` - Get loan installments
- `POST /api/loans/{id}/payments` - Process loan payment

### Inventory Management

- `GET /api/product-categories` - List product categories
- `POST /api/product-categories` - Create category
- `GET /api/product-categories/{id}` - Get category details
- `PUT /api/product-categories/{id}` - Update category
- `DELETE /api/product-categories/{id}` - Delete category

- `GET /api/products` - List products
- `POST /api/products` - Create product
- `GET /api/products/{id}` - Get product details
- `PUT /api/products/{id}` - Update product
- `DELETE /api/products/{id}` - Delete product
- `GET /api/products/{id}/stock-movements` - Get stock movements
- `POST /api/products/{id}/adjust-stock` - Adjust stock

- `GET /api/inventory/statistics` - Inventory statistics

### Consignment Management

- `GET /api/consignors` - List consignors
- `POST /api/consignors` - Create consignor
- `GET /api/consignors/{id}` - Get consignor details
- `PUT /api/consignors/{id}` - Update consignor
- `DELETE /api/consignors/{id}` - Delete consignor
- `GET /api/consignors/{id}/statistics` - Consignor statistics

- `GET /api/consignments` - List consignments
- `POST /api/consignments` - Create consignment
- `GET /api/consignments/{id}` - Get consignment details
- `PUT /api/consignments/{id}` - Update consignment
- `DELETE /api/consignments/{id}` - Delete consignment
- `POST /api/consignments/{id}/complete` - Complete consignment
- `GET /api/consignments-statistics` - Consignment statistics

### POS System

- `GET /api/products` - List products for POS
- `POST /api/sales` - Process new sale transaction
- `GET /api/sales/{id}` - Get sale details
- `GET /api/sales` - List sales with pagination
- `GET /api/members` - List members for POS member selection

### POS Session Management

- `GET /api/pos/session-status` - Get current session status
- `POST /api/pos/open-session` - Open new cashier session
- `POST /api/pos/close-session` - Close current session
- `GET /api/pos/session-history` - Get session history
- `GET /api/pos/session-report/{sessionId}` - Get session report

### Cash Drawer Management

- `GET /api/cash-drawer/status` - Get cash drawer status
- `POST /api/cash-drawer/open` - Open cash drawer
- `POST /api/cash-drawer/close` - Close cash drawer
- `POST /api/cash-drawer/transaction` - Record cash drawer transaction
- `GET /api/cash-drawer/transactions` - Get transaction history
- `GET /api/cash-drawer/session-history` - Get session history
- `GET /api/cash-drawer/report/{sessionId}` - Get drawer report

### Member Credit & Salary Deduction

- `GET /api/members/{member}/credit-info` - Get member credit information
- `POST /api/members/{member}/validate-credit` - Validate credit eligibility
- `GET /api/members/{member}/salary-deduction-info` - Get salary deduction info
- `POST /api/members/{member}/validate-salary-deduction` - Validate salary deduction

### Daily Sales Reports

- `GET /api/pos/daily-sales-report` - Get daily sales report
- `GET /api/pos/export-daily-sales-report` - Export daily sales report

### Procurement Management

- `GET /api/suppliers` - List suppliers
- `POST /api/suppliers` - Create supplier
- `GET /api/suppliers/{id}` - Get supplier details
- `PUT /api/suppliers/{id}` - Update supplier
- `DELETE /api/suppliers/{id}` - Delete supplier
- `GET /api/suppliers-statistics` - Supplier statistics

- `GET /api/purchase-orders` - List purchase orders
- `POST /api/purchase-orders` - Create purchase order
- `GET /api/purchase-orders/{id}` - Get purchase order details
- `PUT /api/purchase-orders/{id}` - Update purchase order
- `DELETE /api/purchase-orders/{id}` - Delete purchase order
- `POST /api/purchase-orders/{id}/approve` - Approve purchase order
- `POST /api/purchase-orders/{id}/reject` - Reject purchase order
- `GET /api/purchase-orders-statistics` - Purchase order statistics

- `GET /api/goods-receipts` - List goods receipts
- `POST /api/goods-receipts` - Create goods receipt
- `GET /api/goods-receipts/{id}` - Get goods receipt details
- `PUT /api/goods-receipts/{id}` - Update goods receipt
- `DELETE /api/goods-receipts/{id}` - Delete goods receipt
- `POST /api/goods-receipts/{id}/verify` - Verify goods receipt
- `POST /api/goods-receipts/{id}/reject` - Reject goods receipt
- `GET /api/goods-receipts-statistics` - Goods receipt statistics

### Accounting Management

- `GET /api/chart-of-accounts` - List chart of accounts
- `POST /api/chart-of-accounts` - Create chart of account
- `GET /api/chart-of-accounts/{id}` - Get chart of account details
- `PUT /api/chart-of-accounts/{id}` - Update chart of account
- `DELETE /api/chart-of-accounts/{id}` - Delete chart of account
- `GET /api/chart-of-accounts-types` - Get account types
- `GET /api/chart-of-accounts-balances` - Get account balances

- `GET /api/journal-entries` - List journal entries
- `POST /api/journal-entries` - Create journal entry
- `GET /api/journal-entries/{id}` - Get journal entry details
- `PUT /api/journal-entries/{id}` - Update journal entry
- `DELETE /api/journal-entries/{id}` - Delete journal entry
- `POST /api/journal-entries/{id}/post` - Post journal entry
- `POST /api/journal-entries/{id}/reverse` - Reverse journal entry
- `GET /api/journal-entries-statistics` - Journal entry statistics

- `GET /api/bank-accounts` - List bank accounts
- `POST /api/bank-accounts` - Create bank account
- `GET /api/bank-accounts/{id}` - Get bank account details
- `PUT /api/bank-accounts/{id}` - Update bank account
- `DELETE /api/bank-accounts/{id}` - Delete bank account
- `GET /api/bank-accounts/{id}/transactions` - Get bank account transactions
- `POST /api/bank-accounts/{id}/transactions` - Create bank transaction

### Reporting

- `GET /api/reports/dashboard-overview` - Dashboard overview statistics
- `GET /api/reports/financial/balance-sheet` - Balance sheet report
- `GET /api/reports/financial/profit-loss` - Profit & Loss report
- `GET /api/reports/financial/cash-flow` - Cash flow report
- `GET /api/reports/member-analytics` - Member analytics report
- `GET /api/reports/savings-report` - Savings report
- `GET /api/reports/loan-performance` - Loan performance report
- `GET /api/reports/sales-report` - Sales report
- `GET /api/reports/inventory-report` - Inventory report
- `GET /api/reports/procurement-report` - Procurement report

## Data Flow

```mermaid
graph TD
    A[User Login] --> B[AuthController]
    B --> C[Laravel Sanctum Token]
    C --> D[Frontend AuthContext]
    D --> E[API Requests with Bearer Token]

    E --> F[BranchScope Middleware]
    F --> G[Controller Methods]
    G --> H[Model Operations]
    H --> I[Database Updates]
    I --> J[Activity Logging]
    J --> K[API Response]
    K --> L[Frontend State Update]

    M[Member Creation] --> N[MemberController.store]
    N --> O[Member Model]
    O --> P[Generate Member Number]
    P --> Q[Database Insert]
    Q --> R[Activity Log]

    S[Savings Transaction] --> T[SavingsTransactionController.store]
    T --> U[Validate Account]
    U --> V[Update Balance]
    V --> W[Create Transaction Record]
    W --> X[Activity Log]

    Y[Loan Application] --> Z[LoanApplicationController.store]
    Z --> AA[Validate Member & Product]
    AA --> BB[Create Application Record]
    BB --> CC[Activity Log]

    DD[Loan Approval] --> EE[LoanApplicationController.approve]
    EE --> FF[Create Loan Record]
    FF --> GG[Generate Installments]
    GG --> HH[Update Application Status]
    HH --> II[Activity Log]

    JJ[Loan Payment] --> KK[LoanController.pay]
    KK --> LL[Update Installment]
    LL --> MM[Update Loan Balance]
    MM --> NN[Check Completion Status]
    NN --> OO[Activity Log]

    PP[Inventory Management] --> QQ[InventoryController]
    QQ --> RR[Product/Stock Operations]
    RR --> SS[Stock Movement Tracking]
    SS --> TT[Activity Log]

    UU[Consignment Management] --> VV[ConsignmentController]
    VV --> WW[Consignor/Consignment Operations]
    WW --> XX[Commission Tracking]
    XX --> YY[Activity Log]

    ZZ[POS Sale Transaction] e--> AAA[SaleController.store]
    AAA --> BBB[Validate Products & Member]
    BBB --> CCC[Calculate Totals & Tax]
    CCC --> DDD[Create Sale Record]
    DDD --> EEE[Create Sales Items]
    EEE --> FFF[Update Product Stock]
    FFF --> GGG[Activity Log]

    HHH[Procurement Management] --> III[SupplierController/PurchaseOrderController/GoodsReceiptController]
    III --> JJJ[Supplier/PO/GRN Operations]
    JJJ --> KKK[Inventory Integration]
    KKK --> LLL[Activity Log]

    MMM[Accounting Management] --> NNN[ChartOfAccountController/JournalEntryController/BankAccountController]
    NNN --> OOO[Account/Journal/Bank Operations]
    OOO --> PPP[Double-Entry Validation]
    PPP --> QQQ[Activity Log]

    RRR[Reporting] --> SSS[ReportController]
    SSS --> TTT[Data Aggregation]
    TTT --> UUU[Report Generation]
    UUU --> VVV[Export/Display]
```

## Security Implementation

### Authentication

- Laravel Sanctum for stateless API authentication
- Token-based authentication with cookie storage
- Automatic token validation and refresh

### Authorization

- Role-based access control with Spatie Laravel Permission
- Branch-level data isolation via BranchScope middleware
- Permission-based feature access

### Data Protection

- Soft deletes for member data preservation
- Comprehensive audit logging for all operations
- Input validation and sanitization
- CORS configuration for frontend-backend communication

### Multi-tenancy

- Branch-based data segregation
- User branch association enforcement
- Cross-branch access prevention for non-super-admin users

## Deployment

### Development Environment

- Laravel backend: `http://localhost:8000`
- Next.js frontend: `http://localhost:3000`
- SQLite database for development
- Hot reloading enabled for both frontend and backend

### Production Considerations

- Environment variable configuration
- Database migration and seeding
- Permission cache management
- Activity log rotation
- CORS configuration for production domains

## Key Implementation Patterns

### Member Number Generation

- Format: `{BRANCH_CODE}{YEAR}{MONTH}{SEQUENCE}`
- Example: `HO2025100001` (HO branch, 2025, October, sequence 0001)

### Account Number Generation

- Format: `{BRANCH_CODE}-{SAVINGS_TYPE_CODE}-{YEAR}{MONTH}{SEQUENCE}`
- Example: `HO-REG-2025100001`

### Transaction Number Generation

- Format: `{ACCOUNT_NUMBER}-{TYPE}-{DATE}{SEQUENCE}`
- Example: `HO-REG-2025100001-deposit-202510170001`

### Branch Isolation

- All data operations filtered by user's branch_id
- Super admin users can access all branches
- Regular users restricted to their assigned branch

### Loan Number Generation

- Format: `{BRANCH_CODE}LOAN{YEAR}{MONTH}{SEQUENCE}`
- Example: `HOLOAN2025100001` (HO branch, 2025, October, sequence 0001)

### Consignment Number Generation

- Format: `{BRANCH_CODE}CONS{YEAR}{MONTH}{SEQUENCE}`
- Example: `HOCONS2025100001` (HO branch, 2025, October, sequence 0001)

### Product SKU Generation

- Format: `{CATEGORY_CODE}{SEQUENCE}-{BRANCH_CODE}-{TIMESTAMP}`
- Example: `FOOD1-HO-1734567890` (Food category, sequence 1, HO branch, timestamp)

### Purchase Order Number Generation

- Format: `{BRANCH_CODE}PO{YEAR}{MONTH}{SEQUENCE}`
- Example: `HOPO2025100001` (HO branch, 2025, October, sequence 0001)

### Goods Receipt Number Generation

- Format: `{BRANCH_CODE}GRN{YEAR}{MONTH}{SEQUENCE}`
- Example: `HOGRN2025100001` (HO branch, 2025, October, sequence 0001)

### Journal Entry Number Generation

- Format: `{BRANCH_CODE}JE{YEAR}{MONTH}{SEQUENCE}`
- Example: `HOJE2025100001` (HO branch, 2025, October, sequence 0001)

### Dark Mode Implementation

- Theme persistence using localStorage
- System preference detection with manual override
- OKLCH color system for consistent theming across components
- CSS variables with comprehensive dark mode overrides
- Smooth transitions between light and dark modes
- Sidebar text readability improvements

### POS System Implementation

- Product search and cart management
- Optional tax calculation with user toggle
- Custom payment input validation (text input with number parsing)
- Member selection for sales
- Receipt generation with transaction details
- Stock movement tracking on sales

### POS System Enhancements

- **Shift Management**: Cashier session tracking with open/close functionality
- **Cash Drawer Tracking**: Comprehensive cash transaction logging and balance management
- **Credit Sales**: Member credit sales with limit validation and due date management
- **Salary Deduction**: Payment processing with member eligibility validation
- **Split Payments**: Multiple payment methods for single transactions
- **Daily Reports**: Comprehensive sales reporting with export functionality
- **Session Analytics**: Real-time performance tracking and variance reporting

### Form Validation Implementation

- React Hook Form with Zod schema validation
- Comprehensive error handling and user feedback
- Real-time validation with debounced input
- Consistent validation patterns across all forms

### UI Component Library

- Shadcn/ui components with Radix UI primitives
- Consistent design system with dark mode support
- Responsive components with mobile-first approach
- Accessibility features and keyboard navigation
- Professional Indonesian localization

### Accounting System Implementation (Dimension-Based Architecture)

- **Shared Chart of Accounts**: Single COA across all branches with 51 standard Indonesian cooperative accounts
- **Branch Dimension**: Transaction-level branch tracking for flexible reporting
- **Double-Entry Bookkeeping**: Automatic validation with balanced journal entries
- **Hierarchical Structure**: Parent-child account relationships with proper account types
- **Manual Journal Entries**: Approval workflow with branch-specific transaction tracking
- **Bank Account Management**: Branch-specific bank accounts with transaction history
- **Financial Reporting**: Consolidated and branch-filtered reports (Balance Sheet, P&L, Cash Flow)
- **Branch Management**: Complete CRUD operations for branch master data

### Procurement System Implementation

- Supplier management with comprehensive details
- Purchase order workflow with approval process
- Goods receipt management with verification
- Inventory integration with automatic stock updates
- Purchase order tracking and status management

### Reporting System Implementation

- **Dashboard Overview**: Key metrics with branch-specific and consolidated views
- **Financial Reports**: Balance Sheet, P&L, Cash Flow with branch filtering capability
- **Member Analytics**: Performance tracking across branches
- **Sales and Inventory**: Branch-specific and consolidated reporting
- **Procurement Analytics**: Supplier performance and purchase analysis
- **Export Functionality**: PDF and Excel export for all reports
- **Branch Management**: Complete branch CRUD interface for super-admin users
- Comprehensive data visualization with charts and graphs
