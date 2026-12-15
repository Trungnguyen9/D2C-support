<?php

namespace App\Services\Order;

use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public const ALLOWED_TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['shipping', 'cancelled'],
        'shipping' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function placeCodOrder(Tenant $tenant, CustomerProfile $profile, array $cartItems, array $shipping): Order
    {
        if ($cartItems === []) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        return DB::transaction(function () use ($tenant, $profile, $cartItems, $shipping): Order {
            $total = 0.0;
            $preparedLines = [];

            foreach ($cartItems as $item) {
                $variantId = $item['variant']->id;
                $quantity = (int) $item['quantity'];

                /** @var ProductVariant|null $lockedVariant */
                $lockedVariant = ProductVariant::withoutGlobalScope('tenant')
                    ->with('product')
                    ->where('tenant_id', $tenant->id)
                    ->where('id', $variantId)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedVariant || ! $lockedVariant->is_active) {
                    throw ValidationException::withMessages(['cart' => 'One of the selected variants is no longer available.']);
                }

                if ($lockedVariant->stock_qty < $quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "Insufficient stock for {$lockedVariant->product->name} ({$lockedVariant->name}). Available: {$lockedVariant->stock_qty}.",
                    ]);
                }

                $lockedVariant->decrement('stock_qty', $quantity);

                $subtotal = (float) $lockedVariant->price * $quantity;
                $total += $subtotal;

                $preparedLines[] = [
                    'variant' => $lockedVariant,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ];
            }

            $order = Order::create([
                'tenant_id' => $tenant->id,
                'customer_profile_id' => $profile->id,
                'order_number' => 'ORD-' . now()->format('ymd') . '-' . Str::upper(Str::random(5)),
                'status' => 'pending',
                'payment_method' => 'cod',
                'total_amount' => $total,
                'shipping_name' => $shipping['shipping_name'],
                'shipping_phone' => $shipping['shipping_phone'],
                'shipping_address' => $shipping['shipping_address'],
                'customer_note' => $shipping['customer_note'] ?? null,
                'placed_at' => now(),
            ]);

            foreach ($preparedLines as $line) {
                $v = $line['variant'];
                OrderItem::create([
                    'tenant_id' => $tenant->id,
                    'order_id' => $order->id,
                    'product_id' => $v->product_id,
                    'product_variant_id' => $v->id,
                    'product_name' => $v->product->name,
                    'variant_name' => $v->name,
                    'sku' => $v->sku,
                    'unit_price' => $v->price,
                    'quantity' => $line['quantity'],
                    'subtotal' => $line['subtotal'],
                    'created_at' => now(),
                ]);
            }

            $profile->update([
                'phone' => $profile->phone ?: $shipping['shipping_phone'],
                'default_address' => $profile->default_address ?: $shipping['shipping_address'],
            ]);

            return $order->load('items');
        });
    }

    public function updateStatus(Order $order, string $newStatus): Order
    {
        $allowed = self::ALLOWED_TRANSITIONS[$order->status] ?? [];
        if (! in_array($newStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => "Cannot transition order from {$order->status} to {$newStatus}.",
            ]);
        }

        $order->update(['status' => $newStatus]);

        return $order;
    }

    public function getCustomerOrdersForAi(int $tenantId, int $customerProfileId, int $limit = 5): Collection
    {
        return Order::withoutGlobalScope('tenant')
            ->with('items')
            ->where('tenant_id', $tenantId)
            ->where('customer_profile_id', $customerProfileId)
            ->latest('placed_at')
            ->limit($limit)
            ->get();
    }

    public function findCustomerOrderByNumberForAi(int $tenantId, int $customerProfileId, string $orderNumber): ?Order
    {
        return Order::withoutGlobalScope('tenant')
            ->with('items')
            ->where('tenant_id', $tenantId)
            ->where('customer_profile_id', $customerProfileId)
            ->where('order_number', $orderNumber)
            ->first();
    }
}

