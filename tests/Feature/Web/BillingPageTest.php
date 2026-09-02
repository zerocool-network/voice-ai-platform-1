<?php

namespace Tests\Feature\Web;

use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Models\User;
use Database\Factories\ConsumptionRecordModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingPageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $tenant = TenantFactory::new()->create();
        $this->user = User::factory()->create(['tenant_id' => $tenant->id]);
        $this->user->givePermissionTo(['billing.view', 'billing.manage']);
    }

    public function test_index_requires_authentication(): void
    {
        $this->get('/billing')->assertRedirect('/login');
    }

    public function test_index_renders(): void
    {
        $this->actingAs($this->user)
            ->get('/billing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Billing/Index')
                ->has('plans')
            );
    }

    public function test_index_shows_current_plan(): void
    {
        $response = $this->actingAs($this->user)->get('/billing');
        $response->assertSee('Free');
    }

    public function test_index_shows_all_plan_features(): void
    {
        $response = $this->actingAs($this->user)->get('/billing');

        $response->assertSee('Free');
        $response->assertSee('Pro');
        $response->assertSee('Enterprise');
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('plans')
            ->has('currentPlan')
        );
    }

    public function test_index_includes_consumption_summary(): void
    {
        $tenant = TenantModel::findOrFail($this->user->tenant_id);

        ConsumptionRecordModelFactory::new()->create([
            'tenant_id' => $tenant->id,
            'type' => 'minutes',
            'amount' => 12,
            'cost_cents' => 24,
        ]);
        ConsumptionRecordModelFactory::new()->create([
            'tenant_id' => $tenant->id,
            'type' => 'llm_output_tokens',
            'amount' => 500,
        ]);

        $this->actingAs($this->user)
            ->get('/billing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Billing/Index')
                ->has('consumption.by_type.minutes')
                ->where('consumption.by_type.minutes', 12)
                ->where('consumption.by_type.llm_output_tokens', 500)
            );
    }

    public function test_index_consumption_is_scoped_to_tenant(): void
    {
        $tenant = TenantModel::findOrFail($this->user->tenant_id);
        $otherTenant = TenantFactory::new()->create();

        ConsumptionRecordModelFactory::new()->create([
            'tenant_id' => $tenant->id,
            'type' => 'minutes',
            'amount' => 8,
        ]);
        ConsumptionRecordModelFactory::new()->create([
            'tenant_id' => $otherTenant->id,
            'type' => 'minutes',
            'amount' => 999,
        ]);

        $this->actingAs($this->user)
            ->get('/billing')
            ->assertInertia(fn ($page) => $page
                ->where('consumption.by_type.minutes', 8)
            );
    }

    public function test_update_plan(): void
    {
        $this->actingAs($this->user)
            ->patch('/billing/plan', ['plan' => 'pro'])
            ->assertRedirect('/billing');

        /** @var TenantModel $tenant */
        $tenant = TenantModel::find($this->user->tenant_id);
        $this->assertEquals('pro', $tenant->plan);
    }

    public function test_update_plan_shows_flash_message(): void
    {
        $this->actingAs($this->user)
            ->patch('/billing/plan', ['plan' => 'pro'])
            ->assertRedirect('/billing')
            ->assertSessionHas('success');
    }

    public function test_update_plan_validates(): void
    {
        $this->actingAs($this->user)
            ->patch('/billing/plan', ['plan' => 'invalid'])
            ->assertSessionHasErrors('plan');
    }

    public function test_update_plan_scoped_to_tenant(): void
    {
        $otherTenant = TenantFactory::new()->create(['plan' => 'free']);
        $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);
        $otherUser->givePermissionTo('billing.manage');

        $this->actingAs($otherUser)
            ->patch('/billing/plan', ['plan' => 'enterprise'])
            ->assertRedirect('/billing');

        $otherTenant->refresh();
        $this->assertEquals('enterprise', $otherTenant->plan);

        $firstTenant = TenantModel::find($this->user->tenant_id);
        $this->assertEquals('free', $firstTenant->plan);
    }

    public function test_downgrade_to_free(): void
    {
        $tenant = TenantFactory::new()->create(['plan' => 'pro']);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        $user->givePermissionTo('billing.manage');

        $this->actingAs($user)
            ->patch('/billing/plan', ['plan' => 'free'])
            ->assertRedirect('/billing');

        $tenant->refresh();
        $this->assertEquals('free', $tenant->plan);
    }

    public function test_update_plan_requires_authentication(): void
    {
        $this->patch('/billing/plan', ['plan' => 'pro'])->assertRedirect('/login');
    }
}
