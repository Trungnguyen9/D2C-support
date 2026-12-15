<?php

namespace Tests\Feature\Support;

use App\Models\Conversation;
use App\Models\CustomerProfile;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffInboxAndTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_take_over_conversation_reply_and_create_ticket(): void
    {
        $tenant = Tenant::create(['name' => 'Alpha', 'slug' => 'alpha', 'contact_email' => 'a@a.com', 'status' => 'active']);
        $staff = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $staff->id, 'role' => 'support_staff', 'is_active' => true]);

        $customer = User::factory()->create();
        $profile = CustomerProfile::create(['tenant_id' => $tenant->id, 'user_id' => $customer->id, 'full_name' => 'Nguyen C']);

        $conv = Conversation::create([
            'tenant_id' => $tenant->id,
            'customer_profile_id' => $profile->id,
            'status' => 'waiting_human',
            'handoff_reason' => 'Needs refund check',
            'last_message_at' => now(),
        ]);

        $this->actingAs($staff)->post("/workspace/inbox/{$conv->id}/takeover")->assertRedirect();
        $this->assertDatabaseHas('conversations', [
            'id' => $conv->id,
            'status' => 'human_active',
            'assigned_staff_id' => $staff->id,
        ]);

        $this->actingAs($staff)->postJson("/workspace/inbox/{$conv->id}/messages", [
            'body' => 'Chào bạn, mình đã tiếp nhận yêu cầu hoàn tiền nhé.',
        ])->assertOk();

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conv->id,
            'sender_type' => 'staff',
            'sender_user_id' => $staff->id,
        ]);

        $this->actingAs($staff)->post('/workspace/tickets', [
            'customer_profile_id' => $profile->id,
            'conversation_id' => $conv->id,
            'subject' => 'Refund request #1',
            'category' => 'refund',
            'priority' => 'high',
            'description' => 'Customer requested refund for damaged item.',
        ])->assertRedirect();

        $ticket = Ticket::withoutGlobalScope('tenant')->first();
        $this->assertNotNull($ticket);
        $this->assertSame('open', $ticket->status);

        $this->actingAs($staff)->post("/workspace/tickets/{$ticket->id}/messages", [
            'body' => 'Checked warehouse photo, approved.',
            'is_internal_note' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('ticket_messages', [
            'ticket_id' => $ticket->id,
            'is_internal_note' => true,
        ]);
    }
}

