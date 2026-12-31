<?php

namespace App\Providers;

use App\Models\Branch;
use App\Models\BranchTaxRate;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\InventoryStock;
use App\Models\InventoryTransaction;
use App\Models\KitchenOrderItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Purchase;
use App\Models\PurchaseReceipt;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\StockAdjustment;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\TaxRate;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\User;
use App\Models\Warehouse;
use App\Policies\BranchPolicy;
use App\Policies\BranchTaxRatePolicy;
use App\Policies\IngredientPolicy;
use App\Policies\InventoryItemPolicy;
use App\Policies\InventoryStockPolicy;
use App\Policies\InventoryTransactionPolicy;
use App\Policies\KitchenOrderItemPolicy;
use App\Policies\LowStockAlertPolicy;
use App\Policies\OrderPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\ProductPolicy;
use App\Policies\ProductVariationPolicy;
use App\Policies\PurchasePolicy;
use App\Policies\PurchaseReceiptPolicy;
use App\Policies\RecipeIngredientPolicy;
use App\Policies\RecipePolicy;
use App\Policies\RestaurantSettingPolicy;
use App\Policies\RestaurantTablePolicy;
use App\Policies\StaffPolicy;
use App\Policies\StockAdjustmentPolicy;
use App\Policies\StockTransferPolicy;
use App\Policies\SupplierPolicy;
use App\Policies\TaxRatePolicy;
use App\Policies\UnitConversionPolicy;
use App\Policies\UnitPolicy;
use App\Policies\WarehousePolicy;
use App\Repositories\Contracts\Frontend\CartRepositoryInterface;
use App\Repositories\Eloquent\Frontend\CartRepository;
use App\Services\Contracts\Frontend\CartServiceInterface;
use App\Services\Frontend\CartService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Frontend Cart Repository
        $this->app->bind(
            CartRepositoryInterface::class,
            CartRepository::class
        );

        // Frontend Cart Service
        $this->app->bind(
            CartServiceInterface::class,
            CartService::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function ($user, string $ability) {
            return $user->hasRole('super_admin') ? true : null;
        });

        Gate::policy(RestaurantTable::class, RestaurantTablePolicy::class);

        Gate::policy(Branch::class,BranchPolicy::class);

        Gate::policy(Warehouse::class, WarehousePolicy::class);

        Gate::policy(Ingredient::class, IngredientPolicy::class);

        Gate::policy(Unit::class, UnitPolicy::class);

        Gate::policy(UnitConversion::class,UnitConversionPolicy::class);

        Gate::policy(Product::class, ProductPolicy::class);

        Gate::policy(ProductVariation::class,ProductVariationPolicy::class);

        Gate::policy(Recipe::class, RecipePolicy::class);

        Gate::policy(RecipeIngredient::class,RecipeIngredientPolicy::class);

        Gate::policy(InventoryItem::class, InventoryItemPolicy::class);

        Gate::policy(InventoryStock::class, InventoryStockPolicy::class);
        
        Gate::policy(InventoryTransaction::class,InventoryTransactionPolicy::class);

        Gate::policy(Supplier::class, SupplierPolicy::class);

        Gate::policy(Purchase::class, PurchasePolicy::class);

        Gate::policy(PurchaseReceipt::class, PurchaseReceiptPolicy::class);

        Gate::policy(StockAdjustment::class, StockAdjustmentPolicy::class);

        Gate::policy(StockTransfer::class,StockTransferPolicy::class);

        Gate::define('view-low-stock-alerts',[LowStockAlertPolicy::class, 'viewAny']);

        Gate::policy(Order::class, OrderPolicy::class);

        Gate::policy(Payment::class, PaymentPolicy::class);

        Gate::policy(KitchenOrderItem::class,KitchenOrderItemPolicy::class);

        Gate::policy(User::class, StaffPolicy::class);

        Gate::policy(Restaurant::class, RestaurantSettingPolicy::class);

        Gate::policy(TaxRate::class, TaxRatePolicy::class);

        Gate::policy(BranchTaxRate::class,BranchTaxRatePolicy::class);

        View::composer(
            'layouts.frontend.navigation',
            function ($view) {
                $cartSummary = app(CartServiceInterface::class)
                    ->getCartSummary();

                $view->with(
                    'frontendCartCount',
                    $cartSummary['item_count'] ?? 0
                );
            }
        );
        
        Schema::defaultStringLength(191);
    }
}
