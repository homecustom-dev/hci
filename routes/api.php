<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\MobileAuthController;
use App\Http\Controllers\Api\DashboardController;

/*
|--------------------------------------------------------------------------
| ORGANIZATION
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Organization\AreaController;
use App\Http\Controllers\Api\Organization\BranchController;
use App\Http\Controllers\Api\Ecommerce\EcommerceStoreController;
use App\Http\Controllers\Api\Ecommerce\EcommerceDailyReportController;
use App\Http\Controllers\Api\Ecommerce\EcommerceDashboardController;

/*
|--------------------------------------------------------------------------
| HUMAN RESOURCES
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\HR\EmployeeController;
use App\Http\Controllers\Api\HR\PositionController;
use App\Http\Controllers\Api\HR\AreaAttendanceLocationController;
use App\Http\Controllers\Api\HR\BranchAttendanceLocationController;
use App\Http\Controllers\Api\HR\AttendanceController;
use App\Http\Controllers\Api\HR\AttendanceFaceController;
use App\Http\Controllers\Api\HR\ShiftController;
use App\Http\Controllers\Api\HR\AllowanceController;
use App\Http\Controllers\Api\HR\SalarySchemeController;
use App\Http\Controllers\Api\HR\EmployeePlacementHistoryController;
use App\Http\Controllers\Api\HR\WorkScheduleController;
use App\Http\Controllers\Api\HR\AttendanceRecordController;
use App\Http\Controllers\Api\HR\AttendanceCorrectionController;
use App\Http\Controllers\Api\HR\AttendanceRecapController;
use App\Http\Controllers\Api\HR\AttendanceRequestController;



use App\Http\Controllers\Api\Payroll\PayrollPeriodController;
use App\Http\Controllers\Api\Payroll\PayrollItemController;
use App\Http\Controllers\Api\Payroll\PayrollDeductionController;
use App\Http\Controllers\Api\Payroll\PayrollSettingController;
/*
|--------------------------------------------------------------------------
| INVENTORY
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Inventory\InventoryStockController;
use App\Http\Controllers\Api\Inventory\InventoryTransactionController;
use App\Http\Controllers\Api\Inventory\DeliveryNoteController;
use App\Http\Controllers\Api\Inventory\StockOpnameController;
use App\Http\Controllers\Api\Inventory\InventoryReportController;
use App\Http\Controllers\Api\Inventory\StockAdjustmentController;
use App\Http\Controllers\Api\Inventory\OpeningStockController;
use App\Http\Controllers\Api\Inventory\InventoryDashboardController;
use App\Http\Controllers\Api\Inventory\InventoryLocationController;
use App\Http\Controllers\Api\Inventory\InventoryProductController;

/*
|--------------------------------------------------------------------------
| FINANCE
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Finance\FinanceDashboardController;
use App\Http\Controllers\Api\Finance\FinanceAccountController;
use App\Http\Controllers\Api\Finance\FinanceCategoryController;
use App\Http\Controllers\Api\Finance\FinanceTransactionController;
use App\Http\Controllers\Api\Finance\InvoiceController;
use App\Http\Controllers\Api\Finance\CashAdvanceController;
use App\Http\Controllers\Api\Finance\ReimbursementController;

/*
|--------------------------------------------------------------------------
| USER & ROLE
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\RoleController;




use App\Http\Controllers\Api\Ecommerce\EcommerceOrderController;
use App\Http\Controllers\Api\Ecommerce\EcommerceProductCategoryController;
use App\Http\Controllers\Api\Ecommerce\EcommerceProductController;
use App\Http\Controllers\Api\Ecommerce\EcommerceOrderItemDesignController;





use App\Http\Controllers\Api\Mobile\MobileCashAdvanceController;





/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES
|--------------------------------------------------------------------------
*/

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');


/*
|--------------------------------------------------------------------------
| MOBILE AUTHENTICATION
|--------------------------------------------------------------------------
*/

Route::prefix('mobile')->group(function () {

    Route::post('/login', [MobileAuthController::class, 'login'])
        ->middleware('throttle:5,1');

});


/*
|--------------------------------------------------------------------------
| AUTHENTICATED ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    \App\Http\Middleware\EnsureUserIsActive::class,
])->group(function () {


    /*
    |--------------------------------------------------------------------------
    | AUTHENTICATION
    |--------------------------------------------------------------------------
    */

    Route::get('/me', [AuthController::class, 'me']);

    Route::post('/logout', [AuthController::class, 'logout']);


    /*
    |--------------------------------------------------------------------------
    | MOBILE AUTHENTICATION
    |--------------------------------------------------------------------------
    */

    Route::prefix('mobile')
        ->middleware('abilities:mobile')
        ->group(function () {

            Route::get('/me', [MobileAuthController::class, 'me']);

            Route::post('/logout', [MobileAuthController::class, 'logout']);

        });


        Route::middleware('auth:sanctum')
    ->prefix('mobile/cash-advances')
    ->group(function () {

        Route::get('/', [
            MobileCashAdvanceController::class,
            'index',
        ]);

        Route::post('/', [
            MobileCashAdvanceController::class,
            'store',
        ]);

        Route::get('/{cashAdvance}', [
            MobileCashAdvanceController::class,
            'show',
        ]);
    });

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view');


    /*
    |--------------------------------------------------------------------------
    | E-COMMERCE
    |--------------------------------------------------------------------------
    */
Route::delete(
    'ecommerce/orders/{order}/items/{item}/designs/{design}',
    [EcommerceOrderItemDesignController::class, 'destroy']
);
// MASTER TOKO
Route::apiResource(
    'ecommerce-stores',
    EcommerceStoreController::class
);

// MASTER KATEGORI
Route::apiResource(
    'ecommerce/product-categories',
    EcommerceProductCategoryController::class
);


// MASTER PRODUK
Route::apiResource(
    'ecommerce/products',
    EcommerceProductController::class
);

// ORDER
Route::post(
    'ecommerce/orders/import',
    [EcommerceOrderController::class, 'import']
);

Route::post(
    'ecommerce/orders/import-resi',
    [EcommerceOrderController::class, 'importResi']
);
Route::get(
    'ecommerce/orders/{order}/resi-pdf',
    [EcommerceOrderController::class, 'resiPdf']
);

Route::apiResource(
    'ecommerce/orders',
    EcommerceOrderController::class
)->only([
    'index',
    'show',
    'destroy',
]);
// CARI ULANG MASTER PRODUK UNTUK ORDER ITEM
Route::post(
    'ecommerce/orders/{order}/items/{item}/relink-product',
    [EcommerceOrderController::class, 'relinkProduct']
);

// DAFTAR SLOT DESAIN
Route::get(
    'ecommerce/orders/{order}/items/{item}/designs',
    [EcommerceOrderItemDesignController::class, 'index']
);

// SIMPAN / UPDATE SATU SLOT DESAIN
Route::post(
    'ecommerce/orders/{order}/items/{item}/designs',
    [EcommerceOrderItemDesignController::class, 'store']
);

// FINALISASI SEMUA SLOT
Route::post(
    'ecommerce/orders/{order}/items/{item}/designs/finalize',
    [EcommerceOrderItemDesignController::class, 'finalize']
);

// AMBIL GAMBAR SLOT
Route::get(
    'ecommerce/orders/{order}/items/{item}/designs/{design}/image',
    [EcommerceOrderItemDesignController::class, 'image']
);
// LAPORAN
Route::apiResource(
    'ecommerce-daily-reports',
    EcommerceDailyReportController::class
);

Route::get(
    '/ecommerce-dashboard',
    [EcommerceDashboardController::class, 'index']
);
Route::patch(
    'ecommerce/orders/{order}/items/{item}/production-status',
    [EcommerceOrderController::class, 'updateProductionStatus']
);
// BATALKAN ORDER
Route::post(
    'ecommerce/orders/{order}/cancel',
    [EcommerceOrderController::class, 'cancel']
);


    Route::prefix('attendance/requests')
    ->name('attendance.requests.')
    ->group(function () {


        Route::get('/my', [
            AttendanceRequestController::class,
            'my',
        ])->name('my');

        Route::get('/', [
            AttendanceRequestController::class,
            'index',
        ])->name('index');

        Route::post('/', [
            AttendanceRequestController::class,
            'store',
        ])->name('store');

        Route::get('/{attendanceRequest}', [
            AttendanceRequestController::class,
            'show',
        ])->name('show');

        Route::put('/{attendanceRequest}', [
            AttendanceRequestController::class,
            'update',
        ])->name('update');

        Route::delete('/{attendanceRequest}', [
            AttendanceRequestController::class,
            'destroy',
        ])->name('destroy');

        Route::post('/{attendanceRequest}/approve', [
            AttendanceRequestController::class,
            'approve',
        ])->name('approve');

        Route::post('/{attendanceRequest}/reject', [
            AttendanceRequestController::class,
            'reject',
        ])->name('reject');
    });






Route::prefix('payroll/periods')
    ->name('payroll.periods.')
    ->group(function () {

        Route::get('/', [
            PayrollPeriodController::class,
            'index',
        ])->name('index');

        Route::post('/', [
            PayrollPeriodController::class,
            'store',
        ])->name('store');

        Route::get('/{payrollPeriod}', [
            PayrollPeriodController::class,
            'show',
        ])->name('show');

        Route::put('/{payrollPeriod}', [
            PayrollPeriodController::class,
            'update',
        ])->name('update');

        Route::delete('/{payrollPeriod}', [
            PayrollPeriodController::class,
            'destroy',
        ])->name('destroy');
    });


Route::prefix('payroll/items')
    ->name('payroll.items.')
    ->group(function () {

        // Generate payroll item
        Route::post('/generate', [
            PayrollItemController::class,
            'generate',
        ])->name('generate');

        // List payroll item
        Route::get('/', [
            PayrollItemController::class,
            'index',
        ])->name('index');

        // Create payroll item
        Route::post('/', [
            PayrollItemController::class,
            'store',
        ])->name('store');

        // Show payroll item
        Route::get('/{payrollItem}', [
            PayrollItemController::class,
            'show',
        ])->name('show');

        // Update payroll item
        Route::put('/{payrollItem}', [
            PayrollItemController::class,
            'update',
        ])->name('update');

        // Delete payroll item
        Route::delete('/{payrollItem}', [
            PayrollItemController::class,
            'destroy',
        ])->name('destroy');
    });


Route::prefix('payroll/deductions')
    ->name('payroll.deductions.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Generate Potongan Absensi
        |--------------------------------------------------------------------------
        | HARUS diletakkan sebelum route /{payrollDeduction}
        */
        Route::post(
            '/generate-attendance',
            [
                PayrollDeductionController::class,
                'generateAttendanceDeductions',
            ]
        )->name('generate-attendance');


        /*
        |--------------------------------------------------------------------------
        | Sync Payroll Item
        |--------------------------------------------------------------------------
        */
        Route::post(
            '/{payrollPeriod}/{employeeId}/sync',
            [
                PayrollDeductionController::class,
                'syncPayrollItem',
            ]
        )->name('sync');


        /*
        |--------------------------------------------------------------------------
        | Approve
        |--------------------------------------------------------------------------
        */
        Route::post(
            '/{payrollDeduction}/approve',
            [
                PayrollDeductionController::class,
                'approve',
            ]
        )->name('approve');


        /*
        |--------------------------------------------------------------------------
        | Reject
        |--------------------------------------------------------------------------
        */
        Route::post(
            '/{payrollDeduction}/reject',
            [
                PayrollDeductionController::class,
                'reject',
            ]
        )->name('reject');


        /*
        |--------------------------------------------------------------------------
        | List
        |--------------------------------------------------------------------------
        */
        Route::get('/', [
            PayrollDeductionController::class,
            'index',
        ])->name('index');


        /*
        |--------------------------------------------------------------------------
        | Create
        |--------------------------------------------------------------------------
        */
        Route::post('/', [
            PayrollDeductionController::class,
            'store',
        ])->name('store');


        /*
        |--------------------------------------------------------------------------
        | Show
        |--------------------------------------------------------------------------
        */
        Route::get('/{payrollDeduction}', [
            PayrollDeductionController::class,
            'show',
        ])->name('show');


        /*
        |--------------------------------------------------------------------------
        | Update
        |--------------------------------------------------------------------------
        */
        Route::put('/{payrollDeduction}', [
            PayrollDeductionController::class,
            'update',
        ])->name('update');


        /*
        |--------------------------------------------------------------------------
        | Delete
        |--------------------------------------------------------------------------
        */
        Route::delete('/{payrollDeduction}', [
            PayrollDeductionController::class,
            'destroy',
        ])->name('destroy');
    });


Route::prefix('payroll/settings')
    ->name('payroll.settings.')
    ->group(function () {

        Route::get('/', [
            PayrollSettingController::class,
            'index',
        ])->name('index');

        Route::post('/', [
            PayrollSettingController::class,
            'store',
        ])->name('store');

        Route::get('/{payrollSetting}', [
            PayrollSettingController::class,
            'show',
        ])->name('show');

        Route::put('/{payrollSetting}', [
            PayrollSettingController::class,
            'update',
        ])->name('update');

        Route::delete('/{payrollSetting}', [
            PayrollSettingController::class,
            'destroy',
        ])->name('destroy');

        Route::patch('/{payrollSetting}/toggle', [
            PayrollSettingController::class,
            'toggle',
        ])->name('toggle');
    });
    /*
    |--------------------------------------------------------------------------
    | ATTENDANCE MANAGEMENT
    |--------------------------------------------------------------------------
    */

    Route::prefix('attendance')->group(function () {


        /*
        |--------------------------------------------------------------------------
        | LOKASI ABSENSI CABANG
        |--------------------------------------------------------------------------
        */

        Route::prefix('locations')->group(function () {

            Route::get(
                '/',
                [BranchAttendanceLocationController::class, 'index']
            );

            Route::post(
                '/',
                [BranchAttendanceLocationController::class, 'store']
            );

            Route::put(
                '/{location}',
                [BranchAttendanceLocationController::class, 'update']
            );

            Route::patch(
                '/{location}/toggle-status',
                [BranchAttendanceLocationController::class, 'toggleStatus']
            );

        });


        /*
        |--------------------------------------------------------------------------
        | LOKASI ABSENSI AREA
        |--------------------------------------------------------------------------
        */

        Route::prefix('area-locations')->group(function () {

            Route::get(
                '/',
                [AreaAttendanceLocationController::class, 'index']
            );

            Route::post(
                '/',
                [AreaAttendanceLocationController::class, 'store']
            );

            Route::put(
                '/{location}',
                [AreaAttendanceLocationController::class, 'update']
            );

            Route::patch(
                '/{location}/toggle-status',
                [AreaAttendanceLocationController::class, 'toggleStatus']
            );

        });


        /*
        |--------------------------------------------------------------------------
        | VALIDASI GPS
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/validate-location',
            [
                AttendanceController::class,
                'validateLocation'
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | FACE RECOGNITION
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/face/status',
            [
                AttendanceFaceController::class,
                'status'
            ]
        );

        Route::post(
            '/face/enroll',
            [
                AttendanceFaceController::class,
                'enroll'
            ]
        );

        Route::post(
            '/face/verify',
            [
                AttendanceFaceController::class,
                'verify'
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | CHECK-IN
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/check-in',
            [
                AttendanceController::class,
                'checkIn'
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | CHECK-OUT
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/check-out',
            [
                AttendanceController::class,
                'checkOut'
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | ABSENSI HARI INI
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/today',
            [
                AttendanceController::class,
                'today'
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | RIWAYAT ABSENSI
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/history',
            [
                AttendanceController::class,
                'history'
            ]
        );

        Route::get('/recap', [
            AttendanceRecapController::class,
            'index',
        ])->name('attendance.recap');

        Route::get('/recap/employee/{employee}', [
            AttendanceRecapController::class,
            'employeeDetail',
        ])->name('attendance.recap.employee');


    });


    /*
    |--------------------------------------------------------------------------
    | FINANCE MANAGEMENT
    |--------------------------------------------------------------------------
    */

    Route::prefix('finance')
        ->name('finance.')
        ->group(function () {


        /*
        |--------------------------------------------------------------------------
        | DASHBOARD FINANCE
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/dashboard',
            [
                FinanceDashboardController::class,
                'index'
            ]
        )->name('dashboard');


        /*
        |--------------------------------------------------------------------------
        | MASTER AKUN KEUANGAN
        |--------------------------------------------------------------------------
        */

Route::prefix('accounts')->group(function () {
    Route::get('/', [FinanceAccountController::class, 'index']);
    Route::post('/', [FinanceAccountController::class, 'store']);

    // Aktif / nonaktif
    Route::patch('/{financeAccount}/toggle', [FinanceAccountController::class, 'toggleStatus']);

    Route::get('/{financeAccount}', [FinanceAccountController::class, 'show']);
    Route::put('/{financeAccount}', [FinanceAccountController::class, 'update']);
});


        /*
        |--------------------------------------------------------------------------
        | MASTER KATEGORI KEUANGAN
        |--------------------------------------------------------------------------
        */

        Route::prefix('categories')
            ->name('categories.')
            ->group(function () {

                Route::get(
                    '/',
                    [FinanceCategoryController::class, 'index']
                )->name('index');

                // KHUSUS DROPDOWN KATEGORI PENGELUARAN
                Route::get(
                    '/expense-options',
                    [FinanceCategoryController::class, 'expenseOptions']
                )->name('expense-options');

                Route::post(
                    '/',
                    [FinanceCategoryController::class, 'store']
                )->name('store');

                Route::get(
                    '/{financeCategory}',
                    [FinanceCategoryController::class, 'show']
                )->name('show');

                Route::put(
                    '/{financeCategory}',
                    [FinanceCategoryController::class, 'update']
                )->name('update');

                Route::patch(
                    '/{financeCategory}/toggle-status',
                    [FinanceCategoryController::class, 'toggleStatus']
                )->name('toggle-status');

                Route::delete(
                    '/{financeCategory}',
                    [FinanceCategoryController::class, 'destroy']
                )->name('destroy');
            });


        /*
        |--------------------------------------------------------------------------
        | TRANSAKSI KEUANGAN
        |--------------------------------------------------------------------------
        */

        Route::prefix('transactions')
            ->name('transactions.')
            ->group(function () {

                Route::get(
                    '/',
                    [FinanceTransactionController::class, 'index']
                )->name('index');

                Route::post(
                    '/',
                    [FinanceTransactionController::class, 'store']
                )->name('store');

                Route::get(
                    '/{financeTransaction}',
                    [FinanceTransactionController::class, 'show']
                )->name('show');

                Route::put(
                    '/{financeTransaction}',
                    [FinanceTransactionController::class, 'update']
                )->name('update');

                Route::post(
                    '/{financeTransaction}/post',
                    [FinanceTransactionController::class, 'post']
                )->name('post');

                Route::post(
                    '/{financeTransaction}/cancel',
                    [FinanceTransactionController::class, 'cancel']
                )->name('cancel');

            });


        /*
        |--------------------------------------------------------------------------
        | INVOICE
        |--------------------------------------------------------------------------
        */

        Route::prefix('invoices')
            ->name('invoices.')
            ->group(function () {

                Route::get(
                    '/',
                    [InvoiceController::class, 'index']
                )->name('index');

                Route::post(
                    '/',
                    [InvoiceController::class, 'store']
                )->name('store');

                Route::get(
                    '/{invoice}',
                    [InvoiceController::class, 'show']
                )->name('show');

                Route::put(
                    '/{invoice}',
                    [InvoiceController::class, 'update']
                )->name('update');

                Route::post(
                    '/{invoice}/payment',
                    [InvoiceController::class, 'recordPayment']
                )->name('payment');

                Route::post(
                    '/{invoice}/cancel',
                    [InvoiceController::class, 'cancel']
                )->name('cancel');

            });


        /*
        |--------------------------------------------------------------------------
        | KASBON
        |--------------------------------------------------------------------------
        */

        Route::prefix('cash-advances')
            ->name('cash-advances.')
            ->group(function () {

                Route::get(
                    '/',
                    [CashAdvanceController::class, 'index']
                )->name('index');

                Route::post(
                    '/',
                    [CashAdvanceController::class, 'store']
                )->name('store');

                Route::get(
                    '/{cashAdvance}',
                    [CashAdvanceController::class, 'show']
                )->name('show');

                Route::post(
                    '/{cashAdvance}/approve',
                    [CashAdvanceController::class, 'approve']
                )->name('approve');

                Route::post(
                    '/{cashAdvance}/reject',
                    [CashAdvanceController::class, 'reject']
                )->name('reject');

                Route::post(
                    '/{cashAdvance}/disburse',
                    [CashAdvanceController::class, 'disburse']
                )->name('disburse');

            });


        /*
        |--------------------------------------------------------------------------
        | REMBESAN / REIMBURSEMENT
        |--------------------------------------------------------------------------
        */

        Route::prefix('reimbursements')
            ->name('reimbursements.')
            ->group(function () {

                Route::get(
                    '/',
                    [ReimbursementController::class, 'index']
                )->name('index');

                Route::post(
                    '/',
                    [ReimbursementController::class, 'store']
                )->name('store');

                Route::get(
                    '/{reimbursement}',
                    [ReimbursementController::class, 'show']
                )->name('show');

                Route::post(
                    '/{reimbursement}/approve',
                    [ReimbursementController::class, 'approve']
                )->name('approve');

                Route::post(
                    '/{reimbursement}/reject',
                    [ReimbursementController::class, 'reject']
                )->name('reject');

                Route::post(
                    '/{reimbursement}/pay',
                    [ReimbursementController::class, 'pay']
                )->name('pay');

            });

    });


    /*
    |--------------------------------------------------------------------------
    | INVENTORY MANAGEMENT
    |--------------------------------------------------------------------------
    */

    Route::prefix('inventory')->group(function () {


        /*
        |--------------------------------------------------------------------------
        | DASHBOARD INVENTORY
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/dashboard',
            [InventoryDashboardController::class, 'index']
        );


        /*
        |--------------------------------------------------------------------------
        | MASTER PRODUK
        |--------------------------------------------------------------------------
        */

        Route::apiResource(
            'products',
            InventoryProductController::class
        );


        /*
        |--------------------------------------------------------------------------
        | LOKASI DAN SALDO STOK
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/locations',
            [InventoryStockController::class, 'locations']
        );

        Route::get(
            '/stocks',
            [InventoryStockController::class, 'index']
        );

        Route::get(
            '/stocks/summary',
            [InventoryStockController::class, 'summary']
        );


        /*
        |--------------------------------------------------------------------------
        | MASTER GUDANG / LOKASI
        |--------------------------------------------------------------------------
        */

        Route::prefix('locations/manage')->group(function () {

            Route::get(
                '/',
                [InventoryLocationController::class, 'index']
            );

            Route::post(
                '/',
                [InventoryLocationController::class, 'store']
            );

            Route::get(
                '/{location}',
                [InventoryLocationController::class, 'show']
            );

            Route::put(
                '/{location}',
                [InventoryLocationController::class, 'update']
            );

            Route::delete(
                '/{location}',
                [InventoryLocationController::class, 'destroy']
            );

        });


        /*
        |--------------------------------------------------------------------------
        | STOK AWAL
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/opening-stocks',
            [OpeningStockController::class, 'index']
        );

        Route::post(
            '/opening-stocks',
            [OpeningStockController::class, 'store']
        );


        /*
        |--------------------------------------------------------------------------
        | TRANSAKSI BARANG MASUK
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/transactions/incoming',
            [
                InventoryTransactionController::class,
                'incomingIndex'
            ]
        );

        Route::post(
            '/transactions/incoming',
            [
                InventoryTransactionController::class,
                'storeIncoming'
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | TRANSAKSI BARANG KELUAR
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/transactions/outgoing',
            [
                InventoryTransactionController::class,
                'outgoingIndex'
            ]
        );

        Route::post(
            '/transactions/outgoing',
            [
                InventoryTransactionController::class,
                'storeOutgoing'
            ]
        );

        Route::post(
            '/transactions/{transaction}/post-outgoing',
            [
                InventoryTransactionController::class,
                'postOutgoing'
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | MUTASI ANTAR LOKASI
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/transactions/transfer',
            [
                InventoryTransactionController::class,
                'transferIndex'
            ]
        );

        Route::post(
            '/transactions/transfer',
            [
                InventoryTransactionController::class,
                'storeTransfer'
            ]
        );

        Route::post(
            '/transactions/{transaction}/dispatch',
            [
                InventoryTransactionController::class,
                'dispatchTransfer'
            ]
        );

        Route::post(
            '/transactions/{transaction}/receive',
            [
                InventoryTransactionController::class,
                'receiveTransfer'
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | DETAIL DAN POSTING TRANSAKSI
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/transactions/{transaction}/post',
            [
                InventoryTransactionController::class,
                'postIncoming'
            ]
        );

        Route::get(
            '/transactions/{transaction}/delivery-note',
            [
                DeliveryNoteController::class,
                'show'
            ]
        );

        Route::get(
            '/transactions/{transaction}',
            [
                InventoryTransactionController::class,
                'show'
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | STOCK OPNAME
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/stock-opnames',
            [
                StockOpnameController::class,
                'index'
            ]
        );

        Route::post(
            '/stock-opnames',
            [
                StockOpnameController::class,
                'store'
            ]
        );

        Route::get(
            '/stock-opnames/{stockOpname}',
            [
                StockOpnameController::class,
                'show'
            ]
        );

        Route::put(
            '/stock-opnames/{stockOpname}/items/{item}',
            [
                StockOpnameController::class,
                'updateItem'
            ]
        );

        Route::post(
            '/stock-opnames/{stockOpname}/submit',
            [
                StockOpnameController::class,
                'submit'
            ]
        );

        Route::post(
            '/stock-opnames/{stockOpname}/approve',
            [
                StockOpnameController::class,
                'approve'
            ]
        );

        Route::post(
            '/stock-opnames/{stockOpname}/reject',
            [
                StockOpnameController::class,
                'reject'
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | PENYESUAIAN STOK
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/adjustments',
            [
                StockAdjustmentController::class,
                'index'
            ]
        );

        Route::get(
            '/adjustments/{stockAdjustment}',
            [
                StockAdjustmentController::class,
                'show'
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | LAPORAN INVENTORY
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/reports/stock-summary',
            [
                InventoryReportController::class,
                'stockSummary'
            ]
        );

        Route::get(
            '/reports/stock-card',
            [
                InventoryReportController::class,
                'stockCard'
            ]
        );

        Route::get(
            '/reports/transactions',
            [
                InventoryReportController::class,
                'transactionReport'
            ]
        );

        Route::get(
            '/reports/stock-opnames',
            [
                InventoryReportController::class,
                'stockOpnameReport'
            ]
        );

    });


    /*
    |--------------------------------------------------------------------------
    | USER MANAGEMENT
    |--------------------------------------------------------------------------
    */

    Route::prefix('users')->group(function () {

        // Daftar pengguna
        Route::get(
            '/',
            [UserController::class, 'index']
        )->middleware('permission:users.view');


        // Daftar karyawan yang belum memiliki akun
        Route::get(
            '/employees-without-user',
            [UserController::class, 'employeesWithoutUser']
        )->middleware('permission:users.create');


        // Tambah pengguna
        Route::post(
            '/',
            [UserController::class, 'store']
        )->middleware('permission:users.create');


        // Reset password
        Route::put(
            '/{user}/reset-password',
            [UserController::class, 'resetPassword']
        )->middleware('permission:users.update');


        // Detail pengguna
        Route::get(
            '/{user}',
            [UserController::class, 'show']
        )->middleware('permission:users.view');


        // Edit pengguna
        Route::put(
            '/{user}',
            [UserController::class, 'update']
        )->middleware('permission:users.update');


        // Nonaktifkan pengguna
        Route::delete(
            '/{user}',
            [UserController::class, 'destroy']
        )->middleware('permission:users.delete');

    });


    /*
    |--------------------------------------------------------------------------
    | SHIFT MANAGEMENT
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/shifts',
        [ShiftController::class, 'index']
    )->middleware('permission:shifts.view');

    Route::post(
        '/shifts',
        [ShiftController::class, 'store']
    )->middleware('permission:shifts.create');

    Route::get(
        '/shifts/{shift}',
        [ShiftController::class, 'show']
    )->middleware('permission:shifts.view');

    Route::put(
        '/shifts/{shift}',
        [ShiftController::class, 'update']
    )->middleware('permission:shifts.update');

    Route::delete(
        '/shifts/{shift}',
        [ShiftController::class, 'destroy']
    )->middleware('permission:shifts.delete');

/*
|--------------------------------------------------------------------------
| ATTENDANCE CORRECTION
|--------------------------------------------------------------------------
*/

Route::prefix('attendance/corrections')
    ->name('attendance.corrections.')
    ->group(function () {

        Route::get('/', [
            AttendanceCorrectionController::class,
            'index',
        ])->name('index');

        Route::post('/', [
            AttendanceCorrectionController::class,
            'store',
        ])->name('store');

        Route::get('/{attendanceCorrection}', [
            AttendanceCorrectionController::class,
            'show',
        ])->name('show');

        Route::put('/{attendanceCorrection}', [
            AttendanceCorrectionController::class,
            'update',
        ])->name('update');

        Route::delete('/{attendanceCorrection}', [
            AttendanceCorrectionController::class,
            'destroy',
        ])->name('destroy');

        Route::post('/{attendanceCorrection}/approve', [
            AttendanceCorrectionController::class,
            'approve',
        ])->name('approve');

        Route::post('/{attendanceCorrection}/reject', [
            AttendanceCorrectionController::class,
            'reject',
        ])->name('reject');

});
    /*
    |--------------------------------------------------------------------------
    | EMPLOYEE MANAGEMENT
    |--------------------------------------------------------------------------
    */

    Route::prefix('employees')->group(function () {

        Route::get(
            '/',
            [EmployeeController::class, 'index']
        )->middleware('permission:employees.view');

        Route::post(
            '/',
            [EmployeeController::class, 'store']
        )->middleware('permission:employees.create');

        Route::get(
            '/{employee}',
            [EmployeeController::class, 'show']
        )->middleware('permission:employees.view');

        Route::put(
            '/{employee}',
            [EmployeeController::class, 'update']
        )->middleware('permission:employees.update');

        Route::delete(
            '/{employee}',
            [EmployeeController::class, 'destroy']
        )->middleware('permission:employees.delete');

    });


    /*
    |--------------------------------------------------------------------------
    | POSITION MANAGEMENT
    |--------------------------------------------------------------------------
    */

    Route::prefix('positions')->group(function () {

        // MASTER JABATAN
        Route::get(
            '/',
            [PositionController::class, 'index']
        )->middleware('permission:positions.view');

        Route::post(
            '/',
            [PositionController::class, 'store']
        )->middleware('permission:positions.create');

        // SKEMA GAJI BERDASARKAN STATUS
        Route::get(
            '/{position}/salary-scheme/{status}',
            [
                PositionController::class,
                'salaryScheme'
            ]
        );

        Route::get(
            '/{position}',
            [PositionController::class, 'show']
        )->middleware('permission:positions.view');

        Route::put(
            '/{position}',
            [PositionController::class, 'update']
        )->middleware('permission:positions.update');

        Route::delete(
            '/{position}',
            [PositionController::class, 'destroy']
        )->middleware('permission:positions.delete');

    });


    /*
    |--------------------------------------------------------------------------
    | SALARY SCHEME MANAGEMENT
    |--------------------------------------------------------------------------
    |
    | Sistem salary scheme baru:
    |
    | salary_schemes
    |      └── salary_scheme_allowances
    |               └── allowances
    |
    | Tunjangan bersifat DINAMIS.
    |
    */

    Route::apiResource(
        'position-salary-schemes',
        SalarySchemeController::class
    );


    /*
    |--------------------------------------------------------------------------
    | ALLOWANCE MANAGEMENT
    |--------------------------------------------------------------------------
    |
    | Master tunjangan yang dapat ditambahkan HR.
    |
    */

    Route::apiResource(
        'allowances',
        AllowanceController::class
    );

/*
|--------------------------------------------------------------------------
| EMPLOYEE PLACEMENT HISTORY
|--------------------------------------------------------------------------
*/

Route::apiResource(
    'employee-placement-histories',
    EmployeePlacementHistoryController::class
);
    /*
    |--------------------------------------------------------------------------
    | ROLE & PERMISSION MANAGEMENT
    |--------------------------------------------------------------------------
    */

    Route::prefix('roles')->group(function () {

        Route::get(
            '/',
            [RoleController::class, 'index']
        )->middleware('permission:roles.view');

        Route::get(
            '/permissions',
            [RoleController::class, 'permissions']
        )->middleware('permission:roles.view');

        Route::post(
            '/',
            [RoleController::class, 'store']
        )->middleware('permission:roles.create');

        Route::get(
            '/{role}',
            [RoleController::class, 'show']
        )->middleware('permission:roles.view');

        Route::put(
            '/{role}',
            [RoleController::class, 'update']
        )->middleware('permission:roles.update');

        Route::delete(
            '/{role}',
            [RoleController::class, 'destroy']
        )->middleware('permission:roles.delete');

    });


    /*
    |--------------------------------------------------------------------------
    | MASTER ORGANIZATION
    |--------------------------------------------------------------------------
    */

    Route::prefix('organization')
        ->name('organization.')
        ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | AREAS
        |--------------------------------------------------------------------------
        */

        Route::middleware('permission:areas.view')->group(function () {

            Route::get(
                '/areas',
                [AreaController::class, 'index']
            );

            Route::get(
                '/areas/{area}',
                [AreaController::class, 'show']
            );

        });

        Route::post(
            '/areas',
            [AreaController::class, 'store']
        )->middleware('permission:areas.create');

        Route::put(
            '/areas/{area}',
            [AreaController::class, 'update']
        )->middleware('permission:areas.update');

        Route::delete(
            '/areas/{area}',
            [AreaController::class, 'destroy']
        )->middleware('permission:areas.delete');


        /*
        |--------------------------------------------------------------------------
        | BRANCHES
        |--------------------------------------------------------------------------
        */

        Route::middleware('permission:branches.view')->group(function () {

            Route::get(
                '/branches',
                [BranchController::class, 'index']
            );

            Route::get(
                '/branches/{branch}',
                [BranchController::class, 'show']
            );

        });

        Route::post(
            '/branches',
            [BranchController::class, 'store']
        )->middleware('permission:branches.create');

        Route::put(
            '/branches/{branch}',
            [BranchController::class, 'update']
        )->middleware('permission:branches.update');

        Route::delete(
            '/branches/{branch}',
            [BranchController::class, 'destroy']
        )->middleware('permission:branches.delete');

    });


    /*
    |--------------------------------------------------------------------------
    | BRANCH MAPPING
    |--------------------------------------------------------------------------
    */

    Route::put(
        '/branches/{branch}/mapping',
        [BranchController::class, 'updateMapping']
    )->middleware('permission:branches.update');


    /*
    |--------------------------------------------------------------------------
    | HUMAN RESOURCES
    |--------------------------------------------------------------------------
    */

    Route::prefix('hr')
        ->name('hr.')
        ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | ATTENDANCE RECORD MANAGEMENT
        |--------------------------------------------------------------------------
        |
        | Endpoint khusus HR Web. React Native tetap menggunakan
        | endpoint /attendance/* untuk check-in/check-out mobile.
        |
        */

        Route::prefix('attendance')
            ->name('attendance.')
            ->group(function () {

                Route::get('/', [
                    AttendanceRecordController::class,
                    'index',
                ])->name('index');

                Route::post('/', [
                    AttendanceRecordController::class,
                    'store',
                ])->name('store');

                Route::get('/{attendance}', [
                    AttendanceRecordController::class,
                    'show',
                ])->name('show');

                Route::put('/{attendance}', [
                    AttendanceRecordController::class,
                    'update',
                ])->name('update');

                Route::delete('/{attendance}', [
                    AttendanceRecordController::class,
                    'destroy',
                ])->name('destroy');

            });


        /*
        |--------------------------------------------------------------------------
        | SHIFT MANAGEMENT
        |--------------------------------------------------------------------------
        */

        Route::prefix('shifts')
            ->name('shifts.')
            ->group(function () {

                Route::get('/', [
                    ShiftController::class,
                    'index',
                ])->middleware('permission:shifts.view');

                Route::post('/', [
                    ShiftController::class,
                    'store',
                ])->middleware('permission:shifts.create');

                Route::get('/{shift}', [
                    ShiftController::class,
                    'show',
                ])->middleware('permission:shifts.view');

                Route::put('/{shift}', [
                    ShiftController::class,
                    'update',
                ])->middleware('permission:shifts.update');

                Route::delete('/{shift}', [
                    ShiftController::class,
                    'destroy',
                ])->middleware('permission:shifts.delete');

            });


             Route::prefix('schedules')
            ->name('schedules.')
            ->group(function () {

                Route::get('/', [
                    WorkScheduleController::class,
                    'index',
                ])->middleware('permission:schedules.view')
                  ->name('index');

                Route::post('/', [
                    WorkScheduleController::class,
                    'store',
                ])->middleware('permission:schedules.create')
                  ->name('store');

                Route::post('/bulk', [
                    WorkScheduleController::class,
                    'bulkStore',
                ])->middleware('permission:schedules.create')
                  ->name('bulk');

                Route::get('/{schedule}', [
                    WorkScheduleController::class,
                    'show',
                ])->middleware('permission:schedules.view')
                  ->name('show');

                Route::put('/{schedule}', [
                    WorkScheduleController::class,
                    'update',
                ])->middleware('permission:schedules.update')
                  ->name('update');

                Route::delete('/{schedule}', [
                    WorkScheduleController::class,
                    'destroy',
                ])->middleware('permission:schedules.delete')
                  ->name('destroy');

                  Route::post('/bulk-weekly', [
    WorkScheduleController::class,
    'bulkWeekly',
])->middleware('permission:schedules.create')
  ->name('bulk-weekly');

            });

    });








    Route::middleware('auth:sanctum')->prefix('ecommerce')->group(function () {

// ORDER
Route::post(
    'ecommerce/orders/import',
    [EcommerceOrderController::class, 'import']
);

Route::post(
    'ecommerce/orders/import-resi',
    [EcommerceOrderController::class, 'importResi']
);

Route::get(
    'ecommerce/orders/{order}/resi-pdf',
    [EcommerceOrderController::class, 'resiPdf']
);

// ORDER HISTORY
Route::get(
    'orders/{order}/history',
    [EcommerceOrderController::class, 'history']
);

Route::apiResource(
    'ecommerce/orders',
    EcommerceOrderController::class
)->only([
    'index',
    'show',
    'destroy',
]);
// DAFTAR ITEM PROSES PRODUKSI
Route::get(
    'ecommerce/production-items',
    [EcommerceOrderController::class, 'productionItems']
);

});

});