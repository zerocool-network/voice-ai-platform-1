<?php

namespace Tests\Feature\Twilio;

use App\Infrastructure\Persistence\Eloquent\Call\CallModel;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Jobs\DownloadAndEncryptRecording;
use App\Services\UsageTrackingService;
use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use Twilio\Security\RequestValidator;

class TenantTwilioAccountCallTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://voice.example.test';

    private const OWNER_NUMBER = '+14155552001';

    private const RIVAL_NUMBER = '+14155552002';

    private TenantModel $owner;

    private TenantModel $rival;

    private string $flowId;

    private string $callSid;

    protected function setUp(): void
    {
        parent::setUp();

        config(['twilio.auth_token' => 'platform-token', 'twilio.webhook_base_url' => self::BASE]);
        $this->callSid = 'CA'.str_repeat('7', 32);
        $this->owner = $this->tenant('owner-token', self::OWNER_NUMBER);
        $this->rival = $this->tenant('rival-token', self::RIVAL_NUMBER);
        $this->flowId = $this->flow($this->owner, self::OWNER_NUMBER);
        $this->flow($this->rival, self::RIVAL_NUMBER);
    }

    public function test_a_call_signed_by_the_flow_owners_account_runs_end_to_end(): void
    {
        $this->inbound('owner-token')->assertOk();
        $this->send('/twilio/step', ['CallSid' => $this->callSid], 'owner-token')->assertOk();
        $this->send('/twilio/status', ['CallSid' => $this->callSid, 'CallStatus' => 'in-progress'], 'owner-token')->assertOk();

        $this->assertSame($this->owner->id, $this->storedCall()->tenant_id);
    }

    public function test_the_platform_account_still_works_for_every_tenant(): void
    {
        $this->inbound('platform-token')->assertOk();
        $this->send('/twilio/step', ['CallSid' => $this->callSid], 'platform-token')->assertOk();
    }

    public function test_the_dialled_number_identifies_the_owner_without_a_flow_id(): void
    {
        $this->send('/twilio/inbound', $this->callParams(), 'owner-token')->assertOk();
        $this->send('/twilio/inbound', $this->callParams(), 'rival-token')->assertForbidden();
    }

    public function test_another_tenant_cannot_start_or_drive_the_call(): void
    {
        $this->inbound('rival-token')->assertForbidden();
        $this->assertSame(0, CallModel::count());

        $this->inbound('owner-token')->assertOk();

        foreach (['step', 'gather', 'status', 'recording'] as $route) {
            $this->send('/twilio/'.$route, ['CallSid' => $this->callSid], 'rival-token')->assertForbidden();
        }
    }

    public function test_a_flow_id_in_the_body_cannot_borrow_another_owner(): void
    {
        $this->send('/twilio/inbound?flow_id='.$this->flowId, [
            ...$this->callParams(),
            'To' => self::RIVAL_NUMBER,
        ], 'rival-token')->assertForbidden();
    }

    public function test_a_tenant_cannot_charge_the_call_to_another(): void
    {
        $this->mock(UsageTrackingService::class)
            ->shouldReceive('incrementCallCount')->once()
            ->withArgs(fn (TenantModel $charged): bool => $charged->is($this->owner));

        $this->send('/twilio/inbound?flow_id='.$this->flowId, [
            ...$this->callParams(),
            'tenant_id' => $this->rival->id,
        ], 'owner-token')->assertForbidden();

        $this->send('/twilio/inbound?flow_id='.$this->flowId, [
            ...$this->callParams(),
            'To' => self::RIVAL_NUMBER,
        ], 'owner-token')->assertOk();

        $this->assertSame($this->owner->id, $this->storedCall()->tenant_id);
    }

    public function test_unknown_calls_and_blank_tokens_are_rejected(): void
    {
        $this->send('/twilio/step', ['CallSid' => 'CA'.str_repeat('0', 32)], 'owner-token')->assertForbidden();

        $this->owner->update(['settings' => ['twilio_auth_token' => Crypt::encryptString('')]]);
        $this->inbound('')->assertForbidden();
    }

    public function test_only_recordings_hosted_by_twilio_are_downloaded(): void
    {
        Queue::fake();
        $this->inbound('owner-token')->assertOk();
        $recording = ['CallSid' => $this->callSid, 'RecordingSid' => 'RE1', 'RecordingStatus' => 'completed'];

        foreach (['http://169.254.169.254/latest', 'https://eviltwilio.com/a', 'https://api.twilio.com@evil.test/a', 'http://api.twilio.com/a'] as $url) {
            $this->send('/twilio/recording', [...$recording, 'RecordingUrl' => $url], 'owner-token')->assertOk();
        }

        Queue::assertNotPushed(DownloadAndEncryptRecording::class);

        $this->send('/twilio/recording', [...$recording, 'RecordingUrl' => 'https://api.twilio.com/rec/RE1'], 'owner-token')->assertOk();

        Queue::assertPushed(DownloadAndEncryptRecording::class, 1);
    }

    private function tenant(string $token, string $number): TenantModel
    {
        return TenantFactory::new()->create(['settings' => [
            'twilio_auth_token' => Crypt::encryptString($token),
            'twilio_phone_number' => $number,
        ]]);
    }

    private function flow(TenantModel $tenant, string $number): string
    {
        return FlowModelFactory::new()->withPhone($number)->create(['tenant_id' => $tenant->id])->id;
    }

    private function storedCall(): CallModel
    {
        return CallModel::query()->where('call_sid', $this->callSid)->firstOrFail();
    }

    /** @return array<string, string> */
    private function callParams(): array
    {
        return ['CallSid' => $this->callSid, 'From' => '+15551234567', 'To' => self::OWNER_NUMBER];
    }

    private function inbound(string $token): TestResponse
    {
        return $this->send('/twilio/inbound?flow_id='.$this->flowId, $this->callParams(), $token);
    }

    /** @param array<string, string> $params */
    private function send(string $path, array $params, string $token): TestResponse
    {
        $signature = (new RequestValidator($token))->computeSignature(self::BASE.$path, $params);

        return $this->post($path, $params, ['X-Twilio-Signature' => $signature]);
    }
}
