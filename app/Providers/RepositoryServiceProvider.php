<?php

namespace App\Providers;

use App\Http\Http\Repositories\Eloquent\EloquentBranchTaxRateRepository;
use App\Http\Repositories\Interfaces\BranchTaxRateRepositoryInterface;
use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\IngredientRepositoryInterface;
use App\Repositories\Contracts\InventoryItemRepositoryInterface;
use App\Repositories\Contracts\InventoryStockRepositoryInterface;
use App\Repositories\Contracts\InventoryTransactionRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\ProductVariationRepositoryInterface;
use App\Repositories\Contracts\PurchaseReceiptRepositoryInterface;
use App\Repositories\Contracts\PurchaseRepositoryInterface;
use App\Repositories\Contracts\RecipeIngredientRepositoryInterface;
use App\Repositories\Contracts\RecipeRepositoryInterface;
use App\Repositories\Contracts\ReportRepositoryInterface;
use App\Repositories\Contracts\RestaurantTableRepositoryInterface;
use App\Repositories\Contracts\StockAdjustmentRepositoryInterface;
use App\Repositories\Contracts\StockTransferRepositoryInterface;
use App\Repositories\Contracts\SupplierRepositoryInterface;
use App\Repositories\Contracts\TableSessionRepositoryInterface;
use App\Repositories\Contracts\UnitConversionRepositoryInterface;
use App\Repositories\Contracts\UnitRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\WarehouseRepositoryInterface;
use App\Repositories\Eloquent\EloquentBranchRepository;
use App\Repositories\Eloquent\EloquentCategoryRepository;
use App\Repositories\Eloquent\EloquentIngredientRepository;
use App\Repositories\Eloquent\EloquentInventoryItemRepository;
use App\Repositories\Eloquent\EloquentInventoryStockRepository;
use App\Repositories\Eloquent\EloquentInventoryTransactionRepository;
use App\Repositories\Eloquent\EloquentKitchenOrderItemRepository;
use App\Repositories\Eloquent\EloquentOrderRepository;
use App\Repositories\Eloquent\EloquentPaymentRepository;
use App\Repositories\Eloquent\EloquentProductRepository;
use App\Repositories\Eloquent\EloquentProductVariationRepository;
use App\Repositories\Eloquent\EloquentPurchaseReceiptRepository;
use App\Repositories\Eloquent\EloquentPurchaseRepository;
use App\Repositories\Eloquent\EloquentRecipeIngredientRepository;
use App\Repositories\Eloquent\EloquentRecipeRepository;
use App\Repositories\Eloquent\EloquentReportRepository;
use App\Repositories\Eloquent\EloquentRestaurantSettingRepository;
use App\Repositories\Eloquent\EloquentRestaurantTableRepository;
use App\Repositories\Eloquent\EloquentStockAdjustmentRepository;
use App\Repositories\Eloquent\EloquentStockTransferRepository;
use App\Repositories\Eloquent\EloquentSupplierRepository;
use App\Repositories\Eloquent\EloquentTableSessionRepository;
use App\Repositories\Eloquent\EloquentTaxRateRepository;
use App\Repositories\Eloquent\EloquentUnitConversionRepository;
use App\Repositories\Eloquent\EloquentUnitRepository;
use App\Repositories\Eloquent\EloquentUserRepository;
use App\Repositories\Eloquent\EloquentWarehouseRepository;
use App\Repositories\Eloquent\LowStockAlertRepository;
use App\Repositories\Interfaces\KitchenOrderItemRepositoryInterface;
use App\Repositories\Interfaces\LowStockAlertRepositoryInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Repositories\Interfaces\PaymentRepositoryInterface;
use App\Repositories\Interfaces\RestaurantSettingRepositoryInterface;
use App\Repositories\Interfaces\TaxRateRepositoryInterface;
use App\Services\BranchService;
use App\Services\BranchTaxRateService;
use App\Services\CategoryService;
use App\Services\Contracts\BranchServiceInterface;
use App\Services\Contracts\CategoryServiceInterface;
use App\Services\Contracts\IngredientServiceInterface;
use App\Services\Contracts\InventoryItemServiceInterface;
use App\Services\Contracts\InventoryStockServiceInterface;
use App\Services\Contracts\InventoryTransactionServiceInterface;
use App\Services\Contracts\ProductServiceInterface;
use App\Services\Contracts\ProductVariationServiceInterface;
use App\Services\Contracts\PurchaseReceiptServiceInterface;
use App\Services\Contracts\PurchaseServiceInterface;
use App\Services\Contracts\RecipeIngredientServiceInterface;
use App\Services\Contracts\RecipeServiceInterface;
use App\Services\Contracts\ReportServiceInterface;
use App\Services\Contracts\RestaurantTableServiceInterface;
use App\Services\Contracts\StockAdjustmentServiceInterface;
use App\Services\Contracts\StockTransferServiceInterface;
use App\Services\Contracts\SupplierServiceInterface;
use App\Services\Contracts\UnitConversionServiceInterface;
use App\Services\Contracts\UnitServiceInterface;
use App\Services\Contracts\UserServiceInterface;
use App\Services\Contracts\WarehouseServiceInterface;
use App\Services\IngredientService;
use App\Services\Interfaces\BranchTaxRateServiceInterface;
use App\Services\Interfaces\KitchenOrderItemServiceInterface;
use App\Services\Interfaces\LowStockAlertServiceInterface;
use App\Services\Interfaces\OrderServiceInterface;
use App\Services\Interfaces\PaymentServiceInterface;
use App\Services\Interfaces\RestaurantSettingServiceInterface;
use App\Services\Interfaces\TaxRateServiceInterface;
use App\Services\InventoryItemService;
use App\Services\InventoryStockService;
use App\Services\InventoryTransactionService;
use App\Services\KitchenOrderItemService;
use App\Services\LowStockAlertService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ProductService;
use App\Services\ProductVariationService;
use App\Services\PurchaseReceiptService;
use App\Services\PurchaseService;
use App\Services\RecipeIngredientService;
use App\Services\RecipeService;
use App\Services\ReportService;
use App\Services\RestaurantSettingService;
use App\Services\RestaurantTableService;
use App\Services\StockAdjustmentService;
use App\Services\StockTransferService;
use App\Services\SupplierService;
use App\Services\TaxRateService;
use App\Services\UnitConversionService;
use App\Services\UnitService;
use App\Services\UserService;
use App\Services\WarehouseService;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(
            UserRepositoryInterface::class,
            EloquentUserRepository::class
        );

        $this->app->bind(
            UserServiceInterface::class,
            UserService::class
        );

        $this->app->bind(
            RestaurantTableRepositoryInterface::class,
            EloquentRestaurantTableRepository::class
        );

        $this->app->bind(
            RestaurantTableServiceInterface::class,
            RestaurantTableService::class
        );

        $this->app->bind(
            BranchRepositoryInterface::class,
            EloquentBranchRepository::class
        );

        $this->app->bind(
            BranchServiceInterface::class,
            BranchService::class
        );


        $this->app->bind(
            WarehouseRepositoryInterface::class,
            EloquentWarehouseRepository::class
        );

        $this->app->bind(
            WarehouseServiceInterface::class,
            WarehouseService::class
        );

        $this->app->bind(
            IngredientRepositoryInterface::class,
            EloquentIngredientRepository::class
        );

        $this->app->bind(
            IngredientServiceInterface::class,
            IngredientService::class
        );

        $this->app->bind(
            UnitRepositoryInterface::class,
            EloquentUnitRepository::class
        );

        $this->app->bind(
            UnitServiceInterface::class,
            UnitService::class
        );

        $this->app->bind(
            UnitConversionRepositoryInterface::class,
            EloquentUnitConversionRepository::class
        );

        $this->app->bind(
            UnitConversionServiceInterface::class,
            UnitConversionService::class
        );

        $this->app->bind(
            ProductRepositoryInterface::class,
            EloquentProductRepository::class
        );

        $this->app->bind(
            ProductServiceInterface::class,
            ProductService::class
        );

        $this->app->bind(
            ProductVariationRepositoryInterface::class,
            EloquentProductVariationRepository::class
        );

        $this->app->bind(
            ProductVariationServiceInterface::class,
            ProductVariationService::class
        );

        $this->app->bind(
            RecipeRepositoryInterface::class,
            EloquentRecipeRepository::class
        );

        $this->app->bind(
            RecipeIngredientRepositoryInterface::class,
            EloquentRecipeIngredientRepository::class
        );

        $this->app->bind(
            RecipeServiceInterface::class,
            RecipeService::class
        );

        $this->app->bind(
            RecipeIngredientServiceInterface::class,
            RecipeIngredientService::class
        );

        $this->app->bind(
            InventoryItemRepositoryInterface::class,
            EloquentInventoryItemRepository::class
        );

        $this->app->bind(
            InventoryItemServiceInterface::class,
            InventoryItemService::class
        );

        $this->app->bind(
            InventoryStockRepositoryInterface::class,
            EloquentInventoryStockRepository::class
        );

        $this->app->bind(
            InventoryStockServiceInterface::class,
            InventoryStockService::class
        );

        $this->app->bind(
            InventoryTransactionRepositoryInterface::class,
            EloquentInventoryTransactionRepository::class
        );

        $this->app->bind(
            InventoryTransactionServiceInterface::class,
            InventoryTransactionService::class
        );

        $this->app->bind(
            SupplierRepositoryInterface::class,
            EloquentSupplierRepository::class
        );

        $this->app->bind(
            SupplierServiceInterface::class,
            SupplierService::class
        );

        $this->app->bind(
            PurchaseRepositoryInterface::class,
            EloquentPurchaseRepository::class
        );

        $this->app->bind(
            PurchaseServiceInterface::class,
            PurchaseService::class
        );

        // Purchase Receipt Repository
        $this->app->bind(
            PurchaseReceiptRepositoryInterface::class,
            EloquentPurchaseReceiptRepository::class
        );

        // Purchase Receipt Service
        $this->app->bind(
            PurchaseReceiptServiceInterface::class,
            PurchaseReceiptService::class
        );

        $this->app->bind(
            StockAdjustmentRepositoryInterface::class,
            EloquentStockAdjustmentRepository::class
        );

        $this->app->bind(
            StockAdjustmentServiceInterface::class,
            StockAdjustmentService::class
        );

        $this->app->bind(
            StockTransferRepositoryInterface::class,
            EloquentStockTransferRepository::class
        );

        $this->app->bind(
            StockTransferServiceInterface::class,
            StockTransferService::class
        );

        $this->app->bind(
            LowStockAlertRepositoryInterface::class,
            LowStockAlertRepository::class
        );

        $this->app->bind(
            LowStockAlertServiceInterface::class,
            LowStockAlertService::class
        );

        $this->app->bind(
            PaymentRepositoryInterface::class,
            EloquentPaymentRepository::class
        );

        $this->app->bind(
            PaymentServiceInterface::class,
            PaymentService::class
        );

        $this->app->bind(
            OrderServiceInterface::class,
            OrderService::class
        );

        $this->app->bind(
             OrderRepositoryInterface::class,
             EloquentOrderRepository::class
        );

        // Category Repository
        $this->app->bind(
            CategoryRepositoryInterface::class,
            EloquentCategoryRepository::class
        );

        // Category Service
        $this->app->bind(
            CategoryServiceInterface::class,
            CategoryService::class
        );

        $this->app->bind(
            KitchenOrderItemRepositoryInterface::class,
            EloquentKitchenOrderItemRepository::class
        );

        $this->app->bind(
            KitchenOrderItemServiceInterface::class,
            KitchenOrderItemService::class
        );

        // Report Repository
        $this->app->bind(
            ReportRepositoryInterface::class,
            EloquentReportRepository::class
        );

        // Report Service
        $this->app->bind(
            ReportServiceInterface::class,
            ReportService::class
        );

        $this->app->bind(
            RestaurantSettingRepositoryInterface::class,
            EloquentRestaurantSettingRepository::class
        );

        $this->app->bind(
            RestaurantSettingServiceInterface::class,
            RestaurantSettingService::class
        );

        $this->app->bind(
            TaxRateRepositoryInterface::class,
            EloquentTaxRateRepository::class
        );

        $this->app->bind(
            TaxRateServiceInterface::class,
            TaxRateService::class
        );

        $this->app->bind(
            BranchTaxRateRepositoryInterface::class,
            EloquentBranchTaxRateRepository::class
        );

        $this->app->bind(
            BranchTaxRateServiceInterface::class,
            BranchTaxRateService::class
        );

        $this->app->bind(
            TableSessionRepositoryInterface::class,
            EloquentTableSessionRepository::class
        );
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
