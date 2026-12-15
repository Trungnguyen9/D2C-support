<?php

namespace App\Services\AI;

use App\Models\AiRun;
use App\Models\AiToolCall;
use App\Models\Conversation;
use App\Services\Catalog\ProductService;
use App\Services\Order\OrderService;

class ToolExecutor
{
    public function __construct(
        private readonly ProductService $products,
        private readonly OrderService $orders,
        private readonly HumanHandoffService $handoff,
    ) {}

    public function execute(AiRun $run, Conversation $conversation, string $toolName, array $arguments): array
    {
        $start = hrtime(true);
        $status = 'success';

        try {
            $result = match ($toolName) {
                'search_products' => $this->handleSearchProducts($conversation, $arguments),
                'get_my_orders' => $this->handleGetMyOrders($conversation),
                'get_order_status' => $this->handleGetOrderStatus($conversation, $arguments, $status),
                'request_human_handoff' => $this->handleHandoff($conversation, $arguments),
                default => ['error' => 'Unknown tool', 'status' => $status = 'denied'],
            };
        } catch (\Throwable $e) {
            $status = 'error';
            $result = ['error' => 'Tool execution failed.'];
        }

        $durationMs = (int) ((hrtime(true) - $start) / 1_000_000);

        AiToolCall::create([
            'tenant_id' => $conversation->tenant_id,
            'ai_run_id' => $run->id,
            'tool_name' => $toolName,
            'arguments_json' => $arguments,
            'result_status' => $status,
            'duration_ms' => $durationMs,
            'created_at' => now(),
        ]);

        return $result;
    }

    private function handleSearchProducts(Conversation $conversation, array $arguments): array
    {
        $query = trim((string) ($arguments['query'] ?? ''));
        if ($query === '') {
            return ['products' => []];
        }

        $items = $this->products->searchForAi($conversation->tenant_id, $query);

        return [
            'products' => $items->map(fn ($p) => [
                'name' => $p->name,
                'short_description' => $p->short_description,
                'variants' => $p->variants->map(fn ($v) => [
                    'name' => $v->name,
                    'sku' => $v->sku,
                    'price' => $v->price,
                    'stock_qty' => $v->stock_qty,
                ])->values()->all(),
            ])->values()->all(),
        ];
    }

    private function handleGetMyOrders(Conversation $conversation): array
    {
        $orders = $this->orders->getCustomerOrdersForAi(
            $conversation->tenant_id,
            $conversation->customer_profile_id
        );

        return [
            'orders' => $orders->map(fn ($o) => [
                'order_number' => $o->order_number,
                'status' => $o->status,
                'total_amount' => $o->total_amount,
                'placed_at' => $o->placed_at?->toDateTimeString(),
            ])->values()->all(),
        ];
    }

    private function handleGetOrderStatus(Conversation $conversation, array $arguments, string &$status): array
    {
        $orderNumber = trim((string) ($arguments['order_number'] ?? ''));
        if ($orderNumber === '') {
            $status = 'denied';

            return ['error' => 'Order number is required.'];
        }

        // Strictly scoped to conversation->tenant_id and conversation->customer_profile_id
        $order = $this->orders->findCustomerOrderByNumberForAi(
            $conversation->tenant_id,
            $conversation->customer_profile_id,
            $orderNumber
        );

        if (! $order) {
            $status = 'denied';

            return ['error' => 'Order not found for your account.'];
        }

        return [
            'order_number' => $order->order_number,
            'status' => $order->status,
            'payment_method' => $order->payment_method,
            'total_amount' => $order->total_amount,
            'placed_at' => $order->placed_at?->toDateTimeString(),
            'items' => $order->items->map(fn ($i) => [
                'product' => $i->product_name,
                'variant' => $i->variant_name,
                'quantity' => $i->quantity,
                'subtotal' => $i->subtotal,
            ])->values()->all(),
        ];
    }

    private function handleHandoff(Conversation $conversation, array $arguments): array
    {
        $reason = trim((string) ($arguments['reason'] ?? 'Customer requested human assistance.'));
        $this->handoff->escalate($conversation, $reason);

        return ['escalated' => true, 'reason' => $reason];
    }
}

