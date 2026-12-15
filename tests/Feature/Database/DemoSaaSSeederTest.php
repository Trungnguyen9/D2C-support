<?php

namespace Tests\Feature\Database;

use App\Models\Product;
use App\Models\Tenant;
use App\Models\TenantMembership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSaaSSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_four_tenants_with_two_staff_and_five_products_each(): void
    {
        $this->seed();

        $expectedSlugs = [
            'lumiere-skincare',
            'aura-atelier',
            'terra-botanics',
            'urban-nest',
        ];

        $this->assertSame(4, Tenant::count());

        foreach ($expectedSlugs as $slug) {
            $tenant = Tenant::where('slug', $slug)->firstOrFail();

            $this->assertSame(2, TenantMembership::where('tenant_id', $tenant->id)
                ->where('role', 'support_staff')
                ->count(), "Tenant {$slug} should have two support staff.");

            $this->assertSame(5, Product::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->count(), "Tenant {$slug} should have five products.");
        }

        $this->seed();

        $this->assertSame(4, Tenant::count(), 'Seeding twice should not duplicate tenants.');
        $this->assertSame(20, Product::withoutGlobalScope('tenant')->count(), 'Seeding twice should not duplicate products.');
    }
}
