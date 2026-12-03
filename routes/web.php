<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{AuthController, PosController, PosApiController, AdminDashboardController, EmployeeController, CashRegisterController, ReportController, InventoryController, AuditLogController, ExpenseController};

// Health check endpoint for Render / load balancers (no auth, returns 200).
Route::get('/health', fn() => response()->json(['status' => 'ok', 'time' => now()->toIso8601String()]));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    /* ---------- POS cashier (employees + admins) ---------- */
    Route::get('/pos', [PosController::class, 'index'])->name('pos');
    Route::get('/', fn() => redirect()->route('pos'));

    Route::get('/api/pos/bootstrap', [PosApiController::class, 'bootstrap']);
    Route::post('/api/pos/orders', [PosApiController::class, 'storeOrder']);
    Route::get('/api/pos/orders/recent', [PosApiController::class, 'recentOrders']);
    Route::get('/api/pos/reports/{period}', [PosApiController::class, 'report'])->where('period','daily|weekly|monthly');
    Route::get('/api/pos/stickers/{order}', [PosApiController::class, 'stickers']);
    Route::post('/api/pos/print/mark', [PosApiController::class, 'markPrinted']);

    Route::get('/api/pos/printer', [PosApiController::class, 'getPrinter']);
    Route::post('/api/pos/printer', [PosApiController::class, 'savePrinter']);

    Route::post('/api/pos/sync/log', [PosApiController::class, 'logSyncEvent']);

    /* ---------- Cash register (both roles; session-based) ---------- */
    Route::get('/api/cash-register/session', [CashRegisterController::class, 'session']);
    Route::post('/api/cash-register/open', [CashRegisterController::class, 'open']);
    Route::post('/api/cash-register/close', [CashRegisterController::class, 'close']);
    Route::post('/api/cash-register/add', [CashRegisterController::class, 'add']);
    Route::post('/api/cash-register/withdraw', [CashRegisterController::class, 'withdraw']);
    Route::post('/api/cash-register/refund', [CashRegisterController::class, 'refund']);
    Route::post('/api/cash-register/correct', [CashRegisterController::class, 'correct']);
    Route::get('/api/cash-register/movements', [CashRegisterController::class, 'movements']);
    Route::get('/api/cash-register', [CashRegisterController::class, 'index'])->middleware('can:view-all-registers');

    /* ---------- Admin-only ---------- */
    Route::middleware('role:admin')->group(function () {
        // Dashboard
        Route::get('/admin', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/admin/employees', fn() => view('admin.employees'))->name('admin.employees');
        Route::get('/admin/menu', fn() => view('admin.menu'))->name('admin.menu');
        Route::get('/admin/sales', fn() => view('admin.sales'))->name('admin.sales');
        Route::get('/admin/expenses', fn() => view('admin.expenses'))->name('admin.expenses');
        Route::get('/admin/cash-register', fn() => view('admin.cash-register', ['employees' => \App\Models\User::where('role', 'cashier')->orderBy('name')->get(['id', 'name'])]))->name('admin.cash-register');
        Route::get('/admin/inventory', fn() => view('admin.inventory'))->name('admin.inventory');
        Route::get('/admin/audit', fn() => view('admin.audit'))->name('admin.audit');

        // Employee management
        Route::get('/api/admin/employees', [EmployeeController::class, 'index']);
        Route::post('/api/admin/employees', [EmployeeController::class, 'store']);
        Route::put('/api/admin/employees/{user}', [EmployeeController::class, 'update']);
        Route::post('/api/admin/employees/{user}/reset-password', [EmployeeController::class, 'resetPassword']);
        Route::post('/api/admin/employees/{user}/toggle', [EmployeeController::class, 'toggleActive']);

        // Menu management
        Route::get('/api/admin/categories', [PosApiController::class, 'indexCategories']);
        Route::post('/api/admin/categories', [PosApiController::class, 'storeCategory']);
        Route::put('/api/admin/categories/{category}', [PosApiController::class, 'updateCategory']);
        Route::post('/api/admin/products', [PosApiController::class, 'createProduct']);
        Route::put('/api/admin/products/{product}', [PosApiController::class, 'updateProduct']);

        // Expenses
        Route::get('/api/admin/expenses', [ExpenseController::class, 'index']);
        Route::post('/api/admin/expenses', [ExpenseController::class, 'store']);
        Route::put('/api/admin/expenses/{expense}', [ExpenseController::class, 'update']);
        Route::post('/api/admin/expenses/{expense}/void', [ExpenseController::class, 'void']);
        Route::get('/api/admin/expense-categories', [ExpenseController::class, 'categories']);

        // Reports
        Route::get('/api/reports/sales', [ReportController::class, 'sales']);
        Route::get('/api/reports/expenses', [ReportController::class, 'expenses']);
        Route::get('/api/reports/summary', [ReportController::class, 'summary']);
        Route::get('/api/reports/export/sales', [ReportController::class, 'exportSales']);
        Route::get('/api/reports/export/expenses', [ReportController::class, 'exportExpenses']);

        // Inventory
        Route::get('/api/inventory/ingredients', [InventoryController::class, 'ingredients']);
        Route::post('/api/inventory/ingredients', [InventoryController::class, 'storeIngredient']);
        Route::put('/api/inventory/ingredients/{ingredient}', [InventoryController::class, 'updateIngredient']);
        Route::get('/api/inventory/supplies', [InventoryController::class, 'supplies']);
        Route::post('/api/inventory/supplies', [InventoryController::class, 'storeSupply']);
        Route::put('/api/inventory/supplies/{supply}', [InventoryController::class, 'updateSupply']);
        Route::get('/api/inventory/recipes', [InventoryController::class, 'recipes']);
        Route::post('/api/inventory/recipes', [InventoryController::class, 'storeRecipe']);
        Route::delete('/api/inventory/recipes/{recipe}', [InventoryController::class, 'destroyRecipe']);
        Route::get('/api/inventory/low-stock', [InventoryController::class, 'lowStock']);
        Route::post('/api/inventory/adjust', [InventoryController::class, 'adjustStock']);
        Route::get('/api/inventory/adjustments', [InventoryController::class, 'adjustments']);

        // Audit trail
        Route::get('/api/admin/audit', [AuditLogController::class, 'index']);
    });
});
