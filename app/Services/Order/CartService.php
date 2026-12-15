<?php

namespace App\Services\Order;

use App\Models\ProductVariant;
use Illuminate\Http\Request;

class CartService
{
    private function key(int $tenantId): string
    {
        return "cart.tenant.{$tenantId}";
    }

    public function getItems(Request $request, int $tenantId): array
    {
        $raw = $request->session()->get($this->key($tenantId), []);
        if ($raw === []) {
            return [];
        }

        $variants = ProductVariant::query()
            ->with('product')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->whereIn('id', array_keys($raw))
            ->get()
            ->keyBy('id');

        $items = [];
        foreach ($raw as $variantId => $qty) {
            $variant = $variants->get((int) $variantId);
            if (! $variant || ! $variant->product?->is_active) {
                continue;
            }
            $quantity = max(1, (int) $qty);
            $items[] = [
                'variant' => $variant,
                'product' => $variant->product,
                'quantity' => $quantity,
                'subtotal' => $variant->price * $quantity,
            ];
        }

        return $items;
    }

    public function add(Request $request, int $tenantId, int $variantId, int $quantity): void
    {
        $cart = $request->session()->get($this->key($tenantId), []);
        $cart[$variantId] = ($cart[$variantId] ?? 0) + max(1, $quantity);
        $request->session()->put($this->key($tenantId), $cart);
    }

    public function updateQuantity(Request $request, int $tenantId, int $variantId, int $quantity): void
    {
        $cart = $request->session()->get($this->key($tenantId), []);
        if ($quantity <= 0) {
            unset($cart[$variantId]);
        } else {
            $cart[$variantId] = $quantity;
        }
        $request->session()->put($this->key($tenantId), $cart);
    }

    public function clear(Request $request, int $tenantId): void
    {
        $request->session()->forget($this->key($tenantId));
    }
}

