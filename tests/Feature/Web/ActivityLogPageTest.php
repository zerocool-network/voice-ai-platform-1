<?php

namespace Tests\Feature\Web;

use App\Infrastructure\Persistence\Eloquent\Activity\ActivityModel;
use App\Models\User;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogPageTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $tenant = TenantFactory::new()->create();
        $this->owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'owner']);
        $this->member = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'member']);
    }

    public function test_owner_can_view_activity_log(): void
    {
        ActivityModel::create(['description' => 'Test event', 'log_name' => 'default', 'tenant_id' => $this->owner->tenant_id]);

        $this->actingAs($this->owner)
            ->get('/settings/activity')
            ->assertOk()
            ->assertSee('Test event');
    }

    public function test_member_cannot_view_activity_log(): void
    {
        $this->actingAs($this->member)
            ->get('/settings/activity')
            ->assertForbidden();
    }

    public function test_guest_redirected_to_login(): void
    {
        $this->get('/settings/activity')
            ->assertRedirect('/login');
    }

    public function test_displays_activity_entries(): void
    {
        ActivityModel::create([
            'description' => 'Test flow created',
            'log_name' => 'flow',
            'event' => 'created',
            'causer_id' => $this->owner->id,
            'causer_type' => User::class,
        ]);

        $this->actingAs($this->owner)
            ->get('/settings/activity')
            ->assertSee('Test flow created');
    }

    public function test_filters_by_log_name(): void
    {
        ActivityModel::create(['description' => 'Login event', 'log_name' => 'security', 'tenant_id' => $this->owner->tenant_id]);
        ActivityModel::create(['description' => 'Plan change', 'log_name' => 'billing', 'tenant_id' => $this->owner->tenant_id]);

        $response = $this->actingAs($this->owner)
            ->get('/settings/activity?log_name=security');

        $response->assertSee('Login event');
        $response->assertDontSee('Plan change');
    }

    public function test_empty_state_when_no_activities(): void
    {
        ActivityModel::query()->delete();

        $this->actingAs($this->owner)
            ->get('/settings/activity')
            ->assertOk();
    }

    public function test_filters_by_search(): void
    {
        ActivityModel::query()->delete();
        ActivityModel::create(['description' => 'Token revoked', 'log_name' => 'default', 'tenant_id' => $this->owner->tenant_id]);

        $response = $this->actingAs($this->owner)
            ->get('/settings/activity?search=Token');

        $response->assertOk();
        $response->assertSee('Token revoked');
    }

    public function test_owner_never_sees_another_tenants_activity(): void
    {
        $otherTenant = TenantFactory::new()->create(['name' => 'Rival Corp']);
        $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);
        activity('security')->causedBy($otherUser)->log('Foreign login');
        activity()->performedOn($otherTenant)->log('Foreign settings');
        ActivityModel::create(['description' => 'Foreign orphan', 'log_name' => 'security']);
        activity('security')->causedBy($this->owner)->log('Own login');

        foreach (['', '?log_name=security', '?search=o', '?from=2000-01-01&to=2100-01-01'] as $query) {
            $this->actingAs($this->owner)
                ->get('/settings/activity'.$query)
                ->assertOk()
                ->assertSee('Own login')
                ->assertDontSee('Foreign')
                ->assertDontSee('Rival Corp');
        }
    }

    public function test_user_without_tenant_sees_no_unattributed_activity(): void
    {
        ActivityModel::create(['description' => 'Orphan event']);
        $drifter = User::factory()->create(['tenant_id' => null, 'role' => 'owner']);

        $this->assertSame(0, ActivityModel::query()->forTenant($drifter->tenant_id)->count());
    }

    public function test_failed_login_is_attributed_to_the_known_users_tenant(): void
    {
        $this->post('/login', ['email' => $this->owner->email, 'password' => 'wrong']);
        $this->post('/login', ['email' => 'nobody@example.test', 'password' => 'wrong']);

        $this->assertSame(
            [$this->owner->tenant_id, null],
            ActivityModel::where('event', 'login_failed')->orderBy('id')->pluck('tenant_id')->unique()->values()->all(),
        );
    }

    public function test_each_session_event_is_logged_once(): void
    {
        $this->post('/login', ['email' => $this->owner->email, 'password' => 'wrong']);
        $this->post('/login', ['email' => $this->owner->email, 'password' => 'password']);
        $this->post('/logout');

        foreach (['login_failed', 'login', 'logout'] as $event) {
            $this->assertSame(1, ActivityModel::where('event', $event)->count(), $event);
        }
    }
}
