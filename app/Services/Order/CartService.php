<?php

namespace App\Services\Order;

use App\Models\CustomerAccount;
use App\Models\ProductVariant;
use Illuminate\Http\Request;

class CartService
{
    private function customerKey(int $tenantId, int $customerAccountId): string
    {
        return "cart:tenant:{$tenantId}:customer:{$customerAccountId}";
    }

    private function guestKey(int $tenantId): string
    {
        return "cart:tenant:{$tenantId}:guest";
    }

    private function migrateLegacyCart(Request $request, int $tenantId, string $targetKey): void
    {
        $legacyKey = "cart.tenant.{$tenantId}";
        $legacyCart = $request->session()->get($legacyKey, []);
        if (! is_array($legacyCart) || $legacyCart === []) {
            return;
        }

        $targetCart = $request->session()->get($targetKey, []);
        foreach ($legacyCart as $variantId => $quantity) {
            $targetCart[$variantId] = ($targetCart[$variantId] ?? 0) + max(1, (int) $quantity);
        }

        $request->session()->put($targetKey, $targetCart);
        $request->session()->forget($legacyKey);
    }

    private function key(Request $request, int $tenantId): string
    {
        $customer = auth('customer')->user();

        if ($customer instanceof CustomerAccount && (int) $customer->tenant_id === $tenantId) {
            $key = $this->customerKey($tenantId, $customer->id);
            $this->migrateLegacyCart($request, $tenantId, $key);

            return $key;
        }

        $key = $this->guestKey($tenantId);
        $this->migrateLegacyCart($request, $tenantId, $key);

        return $key;
    }

    public function mergeGuestCartIntoCustomer(Request $request, int $tenantId, CustomerAccount $customer): void
    {
        if ((int) $customer->tenant_id !== $tenantId) {
            return;
        }

        $guestKey = $this->guestKey($tenantId);
        $guestCart = $request->session()->get($guestKey, []);
        if ($guestCart === []) {
            return;
        }

        $customerKey = $this->customerKey($tenantId, $customer->id);
        $this->migrateLegacyCart($request, $tenantId, $customerKey);
        $customerCart = $request->session()->get($customerKey, []);

        foreach ($guestCart as $variantId => $quantity) {
            $customerCart[$variantId] = ($customerCart[$variantId] ?? 0) + max(1, (int) $quantity);
        }

        $request->session()->put($customerKey, $customerCart);
        $request->session()->forget($guestKey);
    }

    public function getItems(Request $request, int $tenantId): array
    {
        $raw = $request->session()->get($this->key($request, $tenantId), []);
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
        $key = $this->key($request, $tenantId);
        $cart = $request->session()->get($key, []);
        $cart[$variantId] = ($cart[$variantId] ?? 0) + max(1, $quantity);
        $request->session()->put($key, $cart);
    }

    public function updateQuantity(Request $request, int $tenantId, int $variantId, int $quantity): void
    {
        $key = $this->key($request, $tenantId);
        $cart = $request->session()->get($key, []);
        if ($quantity <= 0) {
            unset($cart[$variantId]);
        } else {
            $cart[$variantId] = $quantity;
        }
        $request->session()->put($key, $cart);
    }

    public function clear(Request $request, int $tenantId): void
    {
        $request->session()->forget($this->key($request, $tenantId));
    }
}

