<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\StoreProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\ProductService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $query = Product::query()->with(['category', 'variants']);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where('name', 'like', "%{$search}%");
        }

        $products = $query->latest()->paginate(15)->withQueryString();

        return view('workspace.products.index', compact('products'));
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();

        return view('workspace.products.form', [
            'product' => null,
            'categories' => $categories,
        ]);
    }

    public function store(StoreProductRequest $request, ProductService $service, TenantContext $context): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $data = $request->validated();
        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store("tenants/{$context->id()}/products", 'public');
        }

        $service->createProduct($data);

        return redirect()->route('workspace.products.index')->with('success', 'Product created successfully.');
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);
        $product->load('variants');
        $categories = Category::query()->orderBy('name')->get();

        return view('workspace.products.form', compact('product', 'categories'));
    }

    public function update(StoreProductRequest $request, Product $product, ProductService $service, TenantContext $context): RedirectResponse
    {
        $this->authorize('update', $product);

        $data = $request->validated();
        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store("tenants/{$context->id()}/products", 'public');
        }

        $service->updateProduct($product, $data);

        return redirect()->route('workspace.products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);
        $product->delete();

        return redirect()->route('workspace.products.index')->with('success', 'Product deleted.');
    }
}

