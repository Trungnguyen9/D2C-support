<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request, Tenant $tenant): View
    {
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();

        $query = Product::query()
            ->with(['category', 'variants' => fn($q) => $q->where('is_active', true)])
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true);

        if ($categorySlug = $request->query('category')) {
            $query->whereHas('category', fn($q) => $q->where('slug', $categorySlug));
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        $products = $query->latest()->paginate(12)->withQueryString();

        return view('storefront.catalog.index', compact('tenant', 'categories', 'products'));
    }

    public function show(Tenant $tenant, Product $product): View
    {
        abort_unless(
            $product->tenant_id === $tenant->id && $product->is_active,
            404
        );

        $product->load([
            'category',
            'variants' => fn($q) => $q->where('is_active', true),
            'images',
        ]);

        return view('storefront.catalog.show', compact('tenant', 'product'));
    }
}
