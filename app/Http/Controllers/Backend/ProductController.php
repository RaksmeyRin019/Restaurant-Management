<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use App\Services\Contracts\ProductServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        protected ProductServiceInterface $productService
    ) {}

    public function index(Request $request): View
    {
        $restaurantId = (int) $request->user()->restaurant_id;

        $products = $this->productService->getProducts(
            $restaurantId,
            $request->only([
                'search',
                'category_id',
                'product_type',
                'status',
            ])
        );

        return view('backend.products.index', compact('products'));
    }

    public function create(): View
    {
        return view('backend.products.create');
    }

    public function store(
        StoreProductRequest $request
    ): RedirectResponse {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')
                ->store('products', 'public');
        }

        $this->productService->createProduct(
            (int) $request->user()->restaurant_id,
            $data
        );

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product created successfully.');
    }

    public function show(
        Request $request,
        int $product
    ): View {
        $restaurantId = (int) $request->user()->restaurant_id;

        $product = $this->productService->getProduct(
            $restaurantId,
            $product
        );

        $this->authorize('view', $product);

        return view('backend.products.show', compact('product'));
    }

    public function edit(
        Request $request,
        int $product
    ): View {
        $restaurantId = (int) $request->user()->restaurant_id;

        $product = $this->productService->getProduct(
            $restaurantId,
            $product
        );

        $this->authorize('update', $product);

        return view('backend.products.edit', compact('product'));
    }

    public function update(
        UpdateProductRequest $request,
        int $product
    ): RedirectResponse {
        $restaurantId = (int) $request->user()->restaurant_id;

        $existingProduct = $this->productService->getProduct(
            $restaurantId,
            $product
        );

        $this->authorize('update', $existingProduct);

        $data = $request->validated();

        if ($request->hasFile('image')) {
            $newImage = $request->file('image')
                ->store('products', 'public');

            if ($existingProduct->image) {
                Storage::disk('public')->delete(
                    $existingProduct->image
                );
            }

            $data['image'] = $newImage;
        }

        $this->productService->updateProduct(
            $restaurantId,
            $product,
            $data
        );

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(
        Request $request,
        int $product
    ): RedirectResponse {
        $restaurantId = (int) $request->user()->restaurant_id;

        $existingProduct = $this->productService->getProduct(
            $restaurantId,
            $product
        );

        $this->authorize('delete', $existingProduct);

        $this->productService->deleteProduct(
            $restaurantId,
            $product
        );

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product deleted successfully.');
    }
}
