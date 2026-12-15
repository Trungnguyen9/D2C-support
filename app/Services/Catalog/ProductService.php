<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function createProduct(array $data): Product
    {
        $tenantId = $this->tenantContext->id();

        return DB::transaction(function () use ($data, $tenantId): Product {
            $product = Product::create([
                'tenant_id' => $tenantId,
                'category_id' => $data['category_id'] ?? null,
                'name' => $data['name'],
                'slug' => $data['slug'] ?? Str::slug($data['name']) . '-' . Str::lower(Str::random(4)),
                'short_description' => $data['short_description'] ?? null,
                'description' => $data['description'] ?? null,
                'thumbnail_path' => $data['thumbnail_path'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            foreach ($data['variants'] ?? [] as $variantData) {
                ProductVariant::create([
                    'tenant_id' => $tenantId,
                    'product_id' => $product->id,
                    'sku' => $variantData['sku'],
                    'name' => $variantData['name'],
                    'price' => $variantData['price'],
                    'stock_qty' => $variantData['stock_qty'],
                    'is_active' => (bool) ($variantData['is_active'] ?? true),
                ]);
            }

            return $product->load('variants', 'category');
        });
    }

    public function updateProduct(Product $product, array $data): Product
    {
        $tenantId = $this->tenantContext->id();

        return DB::transaction(function () use ($product, $data, $tenantId): Product {
            $product->update([
                'category_id' => $data['category_id'] ?? null,
                'name' => $data['name'],
                'slug' => $data['slug'] ?? $product->slug,
                'short_description' => $data['short_description'] ?? null,
                'description' => $data['description'] ?? null,
                'thumbnail_path' => $data['thumbnail_path'] ?? $product->thumbnail_path,
                'is_active' => (bool) ($data['is_active'] ?? false),
            ]);

            if (isset($data['variants']) && is_array($data['variants'])) {
                $keptIds = [];
                foreach ($data['variants'] as $variantData) {
                    if (! empty($variantData['id'])) {
                        $variant = ProductVariant::query()
                            ->where('product_id', $product->id)
                            ->find($variantData['id']);
                        if ($variant) {
                            $variant->update([
                                'sku' => $variantData['sku'],
                                'name' => $variantData['name'],
                                'price' => $variantData['price'],
                                'stock_qty' => $variantData['stock_qty'],
                                'is_active' => (bool) ($variantData['is_active'] ?? true),
                            ]);
                            $keptIds[] = $variant->id;
                            continue;
                        }
                    }

                    $created = ProductVariant::create([
                        'tenant_id' => $tenantId,
                        'product_id' => $product->id,
                        'sku' => $variantData['sku'],
                        'name' => $variantData['name'],
                        'price' => $variantData['price'],
                        'stock_qty' => $variantData['stock_qty'],
                        'is_active' => (bool) ($variantData['is_active'] ?? true),
                    ]);
                    $keptIds[] = $created->id;
                }

                if ($keptIds !== []) {
                    ProductVariant::query()
                        ->where('product_id', $product->id)
                        ->whereNotIn('id', $keptIds)
                        ->delete();
                }
            }

            return $product->load('variants', 'category');
        });
    }

    public function searchForAi(int $tenantId, string $query, int $limit = 5): Collection
    {
        return Product::withoutGlobalScope('tenant')
            ->with(['variants' => fn ($q) => $q->where('is_active', true)])
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->where(function ($q) use ($query): void {
                $q->where('name', 'like', '%' . $query . '%')
                    ->orWhere('short_description', 'like', '%' . $query . '%')
                    ->orWhere('description', 'like', '%' . $query . '%');
            })
            ->limit($limit)
            ->get();
    }
}

