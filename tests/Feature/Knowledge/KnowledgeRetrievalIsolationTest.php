<?php

namespace Tests\Feature\Knowledge;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\Knowledge\KnowledgeRetrievalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KnowledgeRetrievalIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_retrieval_returns_only_published_chunks_for_target_tenant(): void
    {
        $tenantA = Tenant::create(['name' => 'Alpha', 'slug' => 'alpha', 'contact_email' => 'a@a.com', 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'Beta', 'slug' => 'beta', 'contact_email' => 'b@b.com', 'status' => 'active']);

        $adminA = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenantA->id, 'user_id' => $adminA->id, 'role' => 'tenant_admin', 'is_active' => true]);

        $adminB = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenantB->id, 'user_id' => $adminB->id, 'role' => 'tenant_admin', 'is_active' => true]);

        $this->actingAs($adminA)->post('/workspace/knowledge', [
            'title' => 'Shipping Policy Alpha',
            'raw_content' => 'Alpha delivers nationwide within 2 to 3 business days via GHN.',
            'is_published' => '1',
        ])->assertRedirect('/workspace/knowledge');

        $this->actingAs($adminA)->post('/workspace/knowledge', [
            'title' => 'Internal Draft Policy',
            'raw_content' => 'Secret draft shipping fee calculation.',
            'is_published' => '0',
        ])->assertRedirect('/workspace/knowledge');

        $this->actingAs($adminB)->post('/workspace/knowledge', [
            'title' => 'Shipping Policy Beta',
            'raw_content' => 'Beta delivers in 7 days.',
            'is_published' => '1',
        ])->assertRedirect('/workspace/knowledge');

        /** @var KnowledgeRetrievalService $retrieval */
        $retrieval = app(KnowledgeRetrievalService::class);
        $results = $retrieval->search($tenantA->id, 'delivers nationwide');

        $this->assertCount(1, $results);
        $this->assertSame('Shipping Policy Alpha', $results->first()->title);
    }
}

