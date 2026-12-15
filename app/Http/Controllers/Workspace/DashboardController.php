<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Order;
use App\Services\Analytics\TenantAnalyticsService;
use App\Support\Tenancy\TenantContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(TenantContext $context, TenantAnalyticsService $analytics): View
    {
        $stats = $analytics->summary($context->id());
        $escalatedConversations = Conversation::query()
            ->with('customerProfile')
            ->where('status', 'waiting_human')
            ->latest('handoff_at')
            ->limit(5)
            ->get();
        $recentOrders = Order::query()
            ->with('customerProfile')
            ->latest('placed_at')
            ->limit(5)
            ->get();

        return view('workspace.dashboard', compact('stats', 'escalatedConversations', 'recentOrders'));
    }
}

