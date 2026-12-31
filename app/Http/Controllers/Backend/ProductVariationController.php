<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductVariationRequest;
use App\Http\Requests\UpdateProductVariationRequest;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Policies\ProductVariationPolicy;
use App\Services\Contracts\ProductVariationServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductVariationController extends Controller
{
    public function __construct(
        protected ProductVariationServiceInterface $variationService
    ) {}

    public function index(
        Request $request,
        Product $product
    ): View {
        Gate::authorize('viewAny', [
            ProductVariation::class,
            $product,
        ]);

        $variations = $this->variationService->getVariations(
            (int) $request->user()->restaurant_id,
            $product->id,
            $request->only([
                'search',
                'status',
                'is_default',
            ]),
            10
        );

        return view(
            'backend.product-variations.index',
            compact('product', 'variations')
        );
    }

    public function create(Product $product): View
    {
        Gate::authorize('create', [
            ProductVariation::class,
            $product,
        ]);

        return view(
            'backend.product-variations.create',
            compact('product')
        );
    }

    public function store(
        StoreProductVariationRequest $request,
        Product $product
    ): RedirectResponse {
        Gate::authorize('create', [
            ProductVariation::class,
            $product,
        ]);

        $this->variationService->createVariation(
            (int) $request->user()->restaurant_id,
            $product->id,
            $request->validated()
        );

        return redirect()
            ->route('admin.products.variations.index', $product)
            ->with('success', 'Product variation created successfully.');
    }

    public function show(
        Request $request,
        Product $product,
        ProductVariation $variation
    ): View {
        $this->ensureVariationBelongsToProduct(
            $product,
            $variation
        );

        Gate::authorize('view', $variation);

        $variation = $this->variationService->getVariation(
            (int) $request->user()->restaurant_id,
            $product->id,
            $variation->id
        );

        return view(
            'backend.product-variations.show',
            compact('product', 'variation')
        );
    }

    public function edit(
        Product $product,
        ProductVariation $variation
    ): View {
        $this->ensureVariationBelongsToProduct(
            $product,
            $variation
        );

        Gate::authorize('update', $variation);

        return view(
            'backend.product-variations.edit',
            compact('product', 'variation')
        );
    }

    public function update(
        UpdateProductVariationRequest $request,
        Product $product,
        ProductVariation $variation
    ): RedirectResponse {
        $this->ensureVariationBelongsToProduct(
            $product,
            $variation
        );

        Gate::authorize('update', $variation);

        $this->variationService->updateVariation(
            (int) $request->user()->restaurant_id,
            $product->id,
            $variation->id,
            $request->validated()
        );

        return redirect()
            ->route('admin.products.variations.index', $product)
            ->with('success', 'Product variation updated successfully.');
    }

    public function destroy(
        Request $request,
        Product $product,
        ProductVariation $variation
    ): RedirectResponse {
        $this->ensureVariationBelongsToProduct(
            $product,
            $variation
        );

        Gate::authorize('delete', $variation);

        $this->variationService->deleteVariation(
            (int) $request->user()->restaurant_id,
            $product->id,
            $variation->id
        );

        return redirect()
            ->route('admin.products.variations.index', $product)
            ->with('success', 'Product variation deleted successfully.');
    }

    private function ensureVariationBelongsToProduct(
        Product $product,
        ProductVariation $variation
    ): void {
        abort_unless(
            (int) $variation->product_id === (int) $product->id,
            404
        );
    }
}
