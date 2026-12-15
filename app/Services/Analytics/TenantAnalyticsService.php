<?php

namespace App\Services\Analytics;

use App\Models\AiUsageLog;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Ticket;

class TenantAnalyticsService
{
    public function summary(int $tenantId): array
    {
        $totalConversations = Conversation::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->count();
        $aiActive = Conversation::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->where('status', 'ai_active')->count();
        $waitingHuman = Conversation::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->where('status', 'waiting_human')->count();
        $openTickets = Ticket::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->whereIn('status', ['open', 'in_progress'])->count();
        $resolvedTickets = Ticket::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->whereIn('status', ['resolved', 'closed'])->count();
        $totalOrders = Order::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->count();
        $totalTokens = (int) AiUsageLog::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->sum('total_tokens');

        return compact(
            'totalConversations',
            'aiActive',
            'waitingHuman',
            'openTickets',
            'resolvedTickets',
            'totalOrders',
            'totalTokens'
        );
    }
}

