<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RestaurantTableController;

use App\Http\Controllers\Backend\BranchController;
use App\Http\Controllers\Backend\BranchSettingsController;
use App\Http\Controllers\Backend\BranchTaxRateController;
use App\Http\Controllers\Backend\CategoryController;
use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\Backend\IngredientController;
use App\Http\Controllers\Backend\InventoryItemController;
use App\Http\Controllers\Backend\InventoryStockController;
use App\Http\Controllers\Backend\InventoryTransactionController;
use App\Http\Controllers\Backend\KitchenController;
use App\Http\Controllers\Backend\LowStockAlertController;
use App\Http\Controllers\Backend\OrderController;
use App\Http\Controllers\Backend\PaymentController;
use App\Http\Controllers\Backend\PayWayCallbackController;
use App\Http\Controllers\Backend\ProductController;
use App\Http\Controllers\Backend\ProductVariationController;
use App\Http\Controllers\Backend\PurchaseController;
use App\Http\Controllers\Backend\PurchaseReceiptController;
use App\Http\Controllers\Backend\RecipeController;
use App\Http\Controllers\Backend\RecipeIngredientController;
use App\Http\Controllers\Backend\ReportController;
use App\Http\Controllers\Backend\RestaurantContextController;
use App\Http\Controllers\Backend\RestaurantSettingController;
use App\Http\Controllers\Backend\StaffController;
use App\Http\Controllers\Backend\StockAdjustmentController;
use App\Http\Controllers\Backend\StockTransferController;
use App\Http\Controllers\Backend\SupplierController;
use App\Http\Controllers\Backend\TableSessionController;
use App\Http\Controllers\Backend\TaxRateController;
use App\Http\Controllers\Backend\UnitController;
use App\Http\Controllers\Backend\UnitConversionController;
use App\Http\Controllers\Backend\WarehouseController;
use App\Http\Controllers\Frontend\CartController;
use App\Http\Controllers\Frontend\CheckoutController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\MenuController;
use App\Http\Controllers\Frontend\OrderTrackingController;
use App\Http\Controllers\Frontend\QrOrderingController;

/*
|--------------------------------------------------------------------------
| Public Restaurant Website
|--------------------------------------------------------------------------
*/

Route::middleware(['restaurant.domain'])->group(function () {

    Route::get('/', [HomeController::class, 'index'])->name('frontend.home');

    Route::post('/select-branch', [HomeController::class,'selectBranch',])->name('frontend.branch.select');

    Route::prefix('menu')->name('frontend.menu.')->group(function () {
        Route::get('/', [MenuController::class, 'index'])->name('index');
    });

        // Customer Cart
    Route::prefix('cart')->name('frontend.cart.')->group(function () {
        Route::get('/', [CartController::class, 'index'])
            ->name('index');

        Route::post('/items', [CartController::class, 'store'])
            ->name('store');

        Route::put('/items/{itemId}', [CartController::class, 'update'])
            ->whereNumber('itemId')
            ->name('update');

        Route::delete('/items/{itemId}', [CartController::class, 'destroy'])
            ->whereNumber('itemId')
            ->name('destroy');

        Route::delete('/clear', [CartController::class, 'clear'])
            ->name('clear');
    });

    // Customer Checkout
    Route::prefix('checkout')->name('frontend.checkout.')->group(function () {
            Route::get('/', [CheckoutController::class, 'index'])->name('index');
            Route::post('/', [CheckoutController::class, 'store'])->name('store');
            Route::get('/confirmation', [CheckoutController::class,'confirmation',])->name('confirmation');
    });

    Route::get('/q/{qrToken}', [QrOrderingController::class,'show',])->name('frontend.qr.show');
    Route::post('/q/{qrToken}/start', [QrOrderingController::class,'start',])->name('frontend.qr.start');
    Route::post('/q/{qrToken}/join', [QrOrderingController::class,'join',])->name('frontend.qr.join');
    Route::get('/q/{qrToken}/menu', [QrOrderingController::class,'menu',])->name('frontend.qr.menu');


    // Customer Order Tracking and My Orders
    Route::prefix('orders')->name('frontend.orders.')->group(function () {

        // My Orders History
        Route::get('/', [OrderTrackingController::class, 'history'])
            ->name('history');

        // Order Tracking
        Route::get('/track', [OrderTrackingController::class, 'index'])
            ->name('track');

        Route::post('/track', [OrderTrackingController::class, 'lookup'])
            ->name('track.lookup');

        Route::get('/track/{orderNumber}', [OrderTrackingController::class, 'show'])
            ->name('track.show');

        Route::post('/track/clear', [OrderTrackingController::class, 'clear'])
            ->name('track.clear');
    });

});


Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::prefix('restaurant-context')->name('restaurant-context.')->controller(RestaurantContextController::class)->group(function () {
                Route::post('/select', 'select')->name('select');
                Route::post('/clear', 'clear')->name('clear');
            });

        Route::resource('branches', BranchController::class);

        Route::resource('warehouses', WarehouseController::class);

        Route::resource('ingredients', IngredientController::class);

        Route::resource('units', UnitController::class);

        Route::resource('unit-conversions', UnitConversionController::class);

        Route::resource('products', ProductController::class);

        Route::resource('products.variations', ProductVariationController::class);

        Route::resource('recipes', RecipeController::class);

        Route::post('recipes/{recipe}/new-version', [RecipeController::class, 'newVersion'])
            ->whereNumber('recipe')
            ->name('recipes.new-version');

        Route::post('recipes/{recipe}/activate', [RecipeController::class, 'activate'])
            ->whereNumber('recipe')
            ->name('recipes.activate');

        Route::post('recipes/{recipe}/deactivate', [RecipeController::class, 'deactivate'])
            ->whereNumber('recipe')
            ->name('recipes.deactivate');

        Route::resource('recipes.ingredients', RecipeIngredientController::class)
            ->except(['show']);

        Route::resource('inventory-items', InventoryItemController::class);

        Route::get('inventory-stocks', [InventoryStockController::class, 'index'])
            ->name('inventory-stocks.index');

        Route::get('inventory-stocks/{inventoryStock}', [InventoryStockController::class, 'show'])
            ->whereNumber('inventoryStock')
            ->name('inventory-stocks.show');

        Route::get('inventory-transactions', [InventoryTransactionController::class, 'index'])
            ->name('inventory-transactions.index');

        Route::get('inventory-transactions/{inventoryTransaction}', [InventoryTransactionController::class, 'show'])
            ->whereNumber('inventoryTransaction')
            ->name('inventory-transactions.show');

        Route::get('low-stock-alerts', [LowStockAlertController::class, 'index'])
            ->name('low-stock-alerts.index');

        Route::resource('suppliers', SupplierController::class)
            ->except(['destroy']);

        Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])
            ->whereNumber('supplier')
            ->name('suppliers.destroy');

        Route::prefix('purchases')->name('purchases.')->controller(PurchaseController::class)->group(function () {
                Route::get('/create', 'create')->name('create');

                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');

                Route::get('/{purchase}', 'show')
                    ->whereNumber('purchase')
                    ->name('show');

                Route::get('/{purchase}/edit', 'edit')
                    ->whereNumber('purchase')
                    ->name('edit');

                Route::put('/{purchase}', 'update')
                    ->whereNumber('purchase')
                    ->name('update');

                Route::delete('/{purchase}', 'destroy')
                    ->whereNumber('purchase')
                    ->name('destroy');

                Route::post('/{purchase}/submit', 'submit')
                    ->whereNumber('purchase')
                    ->name('submit');

                Route::post('/{purchase}/approve', 'approve')
                    ->whereNumber('purchase')
                    ->name('approve');

                Route::post('/{purchase}/return-for-revision', 'returnForRevision')
                    ->whereNumber('purchase')
                    ->name('return-for-revision');

                Route::post('/{purchase}/cancel', 'cancel')
                    ->whereNumber('purchase')
                    ->name('cancel');
            });

        Route::prefix('purchase-receipts')->name('purchase-receipts.')->controller(PurchaseReceiptController::class)->group(function () {
                Route::get('/create', 'create')->name('create');

                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');

                Route::get('/{receipt}', 'show')
                    ->whereNumber('receipt')
                    ->name('show');

                Route::get('/{receipt}/edit', 'edit')
                    ->whereNumber('receipt')
                    ->name('edit');

                Route::put('/{receipt}', 'update')
                    ->whereNumber('receipt')
                    ->name('update');

                Route::delete('/{receipt}', 'destroy')
                    ->whereNumber('receipt')
                    ->name('destroy');

                Route::post('/{receipt}/complete', 'complete')
                    ->whereNumber('receipt')
                    ->name('complete');
            });

        Route::prefix('stock-adjustments')->name('stock-adjustments.')->controller(StockAdjustmentController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');

                Route::get('/item-stock', 'getItemStock')->name('item-stock');

                Route::get('/{adjustment}', 'show')
                    ->whereNumber('adjustment')
                    ->name('show');

                Route::get('/{adjustment}/edit', 'edit')
                    ->whereNumber('adjustment')
                    ->name('edit');

                Route::put('/{adjustment}', 'update')
                    ->whereNumber('adjustment')
                    ->name('update');

                Route::delete('/{adjustment}', 'destroy')
                    ->whereNumber('adjustment')
                    ->name('destroy');

                Route::post('/{adjustment}/approve', 'approve')
                    ->whereNumber('adjustment')
                    ->name('approve');
            });

        Route::prefix('stock-transfers')->name('stock-transfers.')->controller(StockTransferController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');

                Route::get('/{transfer}', 'show')
                    ->whereNumber('transfer')
                    ->name('show');

                Route::get('/{transfer}/edit', 'edit')
                    ->whereNumber('transfer')
                    ->name('edit');

                Route::put('/{transfer}', 'update')
                    ->whereNumber('transfer')
                    ->name('update');

                Route::delete('/{transfer}', 'destroy')
                    ->whereNumber('transfer')
                    ->name('destroy');

                Route::post('/{transfer}/dispatch', 'dispatch')
                    ->whereNumber('transfer')
                    ->name('dispatch');

                Route::post('/{transfer}/receive', 'receive')
                    ->whereNumber('transfer')
                    ->name('receive');
            });

        Route::resource('categories', CategoryController::class);

        Route::prefix('orders')
            ->name('orders.')
            ->controller(OrderController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');

                Route::get('/create', 'create')->name('create');

                // Must be before the dynamic {order} routes.
                Route::get('/products', 'products')->name('products');

                Route::post('/', 'store')->name('store');

                Route::get('/{order}/edit', 'edit')
                    ->whereNumber('order')
                    ->name('edit');

                Route::put('/{order}', 'update')
                    ->whereNumber('order')
                    ->name('update');

                Route::delete('/{order}', 'destroy')
                    ->whereNumber('order')
                    ->name('destroy');

                Route::post('/{order}/submit-to-kitchen', 'submitToKitchen')
                    ->whereNumber('order')
                    ->name('submit-to-kitchen');

                Route::post('/{order}/cancel', 'cancel')
                    ->whereNumber('order')
                    ->name('cancel');

                Route::get('/{order}', 'show')
                    ->whereNumber('order')
                    ->name('show');
            });

        Route::prefix('payments')
            ->name('payments.')
            ->controller(PaymentController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');

                Route::get('/{payment}', 'show')
                    ->whereNumber('payment')
                    ->name('show');

                Route::post('/{payment}/verify-aba', 'verifyAba')
                    ->whereNumber('payment')
                    ->name('verify-aba');

                Route::post('/{payment}/close-aba', 'closeAba')
                    ->whereNumber('payment')
                    ->name('close-aba');

                Route::get('/{payment}/refund', 'refund')
                    ->whereNumber('payment')
                    ->name('refund');

                Route::post('/{payment}/refund', 'storeRefund')
                    ->whereNumber('payment')
                    ->name('refund.store');
            });

        Route::prefix('orders/{order}/payments')
            ->name('orders.payments.')
            ->whereNumber('order')
            ->controller(PaymentController::class)
            ->group(function () {
                Route::get('/create', 'createForOrder')->name('create');

                Route::post('/', 'store')->name('store');

                Route::get('/cash', 'createCash')->name('cash.create');

                Route::post('/cash', 'recordCash')->name('cash');

                Route::post('/refund', 'storeOrderRefund')->name('refund.store');
            });

        Route::get('/refunds', [PaymentController::class, 'refunds'])
            ->name('refunds.index');


        /*
        |--------------------------------------------------------------------------
        | ABA PayWay Callback
        |--------------------------------------------------------------------------
        */

        Route::post('/payments/aba/callback', [PayWayCallbackController::class, 'handle'])
            ->name('payments.aba.callback');

        Route::prefix('kitchen')
            ->name('kitchen.')
            ->controller(KitchenController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');

                Route::get('/{kitchenItem}', 'show')
                    ->whereNumber('kitchenItem')
                    ->name('show');

                Route::patch('/{kitchenItem}/status', 'updateStatus')
                    ->whereNumber('kitchenItem')
                    ->name('status');

                Route::patch('/{kitchenItem}/assign', 'assignStaff')
                    ->whereNumber('kitchenItem')
                    ->name('assign');

                Route::patch('/{kitchenItem}/priority', 'updatePriority')
                    ->whereNumber('kitchenItem')
                    ->name('priority');

                Route::patch('/{kitchenItem}/notes', 'updateNotes')
                    ->whereNumber('kitchenItem')
                    ->name('notes');
            });

        Route::prefix('staff')
            ->name('staff.')
            ->controller(StaffController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');

                Route::get('/{staff}', 'show')
                    ->whereNumber('staff')
                    ->name('show');

                Route::get('/{staff}/edit', 'edit')
                    ->whereNumber('staff')
                    ->name('edit');

                Route::put('/{staff}', 'update')
                    ->whereNumber('staff')
                    ->name('update');

                Route::patch('/{staff}/toggle-status', 'toggleStatus')
                    ->whereNumber('staff')
                    ->name('toggle-status');
            });

        Route::prefix('settings')
            ->name('settings.')
            ->group(function () {
                Route::get('/restaurant', [RestaurantSettingController::class, 'index'])
                    ->name('restaurant.index');

                Route::put('/restaurant', [RestaurantSettingController::class, 'update'])
                    ->name('restaurant.update');
            });

        Route::prefix('branch-settings')
            ->name('branch-settings.')
            ->controller(BranchSettingsController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');

                Route::get('/{branch}/edit', 'edit')
                    ->whereNumber('branch')
                    ->name('edit');

                Route::put('/{branch}', 'update')
                    ->whereNumber('branch')
                    ->name('update');
            });

        Route::resource('tax-rates', TaxRateController::class)
            ->except(['destroy']);

        Route::delete('/tax-rates/{taxRate}', [TaxRateController::class, 'destroy'])
            ->whereNumber('taxRate')
            ->name('tax-rates.destroy');

        Route::prefix('tax-rates/{taxRate}/branches')
            ->name('tax-rates.branches.')
            ->whereNumber('taxRate')
            ->controller(BranchTaxRateController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');

                Route::get('/assignment/{assignment}/edit', 'edit')
                    ->whereNumber('assignment')
                    ->name('edit');

                Route::put('/assignment/{assignment}', 'update')
                    ->whereNumber('assignment')
                    ->name('update');

                Route::delete('/assignment/{assignment}', 'destroy')
                    ->whereNumber('assignment')
                    ->name('destroy');
            });

        Route::prefix('restaurant-tables')
            ->name('restaurant-tables.')
            ->controller(RestaurantTableController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');

                Route::get('/{restaurantTable}', 'show')
                    ->whereNumber('restaurantTable')
                    ->name('show');

                Route::get('/{restaurantTable}/edit', 'edit')
                    ->whereNumber('restaurantTable')
                    ->name('edit');

                Route::put('/{restaurantTable}', 'update')
                    ->whereNumber('restaurantTable')
                    ->name('update');

                Route::delete('/{restaurantTable}', 'destroy')
                    ->whereNumber('restaurantTable')
                    ->name('destroy');

                // QR Code
                Route::get('/{restaurantTable}/qr', 'qr')
                    ->whereNumber('restaurantTable')
                    ->name('qr');

                Route::get('/{restaurantTable}/qr/download', 'downloadQr')
                    ->whereNumber('restaurantTable')
                    ->name('qr.download');

                Route::post('/{restaurantTable}/qr/regenerate', 'regenerateQr')
                    ->whereNumber('restaurantTable')
                    ->name('qr.regenerate');

                Route::get(
                    '/branches/{branch}/qr/print',
                    'printBranchQrs'
                )->whereNumber('branch')->name('branch.qr.print');
            });

        Route::prefix('table-sessions')
            ->name('table-sessions.')
            ->controller(TableSessionController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');

                Route::post('/{session}/close', 'close')
                    ->whereNumber('session')
                    ->name('close');
            });

        Route::get('/reports', [ReportController::class, 'index'])
            ->name('reports.index');
    });

Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});


require __DIR__.'/auth.php';
