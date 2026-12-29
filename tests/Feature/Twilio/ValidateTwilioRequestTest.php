<?php

namespace Tests\Feature\Twilio;

use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use Twilio\Security\RequestValidator;

class ValidateTwilioRequestTest extends TestCase
{
    use RefreshDatabase;

    private const AUTH_TOKEN = 'test_twilio_auth_token';

    private const PUBLIC_BASE = 'https://voice-ai-platform.hifenix.com';

    private string $flowId;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'twilio.auth_token' => self::AUTH_TOKEN,
            'twilio.webhook_base_url' => self::PUBLIC_BASE,
            'app.url' => 'https://voice-ai-platform.test',
        ]);

        $tenant = TenantFactory::new()->create();
        $flow = FlowModelFactory::new()
            ->withPhone('+14159309192')
            ->create(['tenant_id' => $tenant->id]);

        $this->flowId = $flow->id;
    }

    public function test_accepts_signature_for_public_url_when_host_mismatches(): void
    {
        $path = '/twilio/inbound?flow_id='.$this->flowId;
        $params = [
            'CallSid' => 'CA'.str_repeat('a', 32),
            'From' => '+15551234567',
            'To' => '+14159309192',
        ];

        $signature = $this->sign(self::PUBLIC_BASE.$path, $params);

        $response = $this->call(
            'POST',
            $path,
            $params,
            [],
            [],
            [
                'HTTP_HOST' => 'voice-ai-platform.test',
                'HTTP_X_TWILIO_SIGNATURE' => $signature,
            ],
        );

        $response->assertOk();
        $response->assertSee('<Say', false);
    }

    public function test_rejects_signature_computed_for_wrong_url(): void
    {
        $path = '/twilio/inbound?flow_id='.$this->flowId;
        $params = [
            'CallSid' => 'CA'.str_repeat('b', 32),
            'From' => '+15551234567',
            'To' => '+14159309192',
        ];

        $signature = $this->sign('https://voice-ai-platform.test'.$path, $params);

        $response = $this->call(
            'POST',
            $path,
            $params,
            [],
            [],
            [
                'HTTP_HOST' => 'voice-ai-platform.test',
                'HTTP_X_TWILIO_SIGNATURE' => $signature,
            ],
        );

        $response->assertForbidden();
    }

    public function test_rejects_missing_signature(): void
    {
        $response = $this->post('/twilio/inbound?flow_id='.$this->flowId, [
            'CallSid' => 'CA'.str_repeat('c', 32),
            'From' => '+15551234567',
            'To' => '+14159309192',
        ]);

        $response->assertForbidden();
    }

    public function test_unsigned_sms_is_rejected_and_not_stored(): void
    {
        $this->tenantWithNumber('+15005550001', 'tenant-token');

        $this->post('/twilio/sms/inbound', $this->sms('+15005550001'))->assertForbidden();

        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_sms_signed_by_the_platform_account_is_accepted(): void
    {
        $this->tenantWithNumber('+15005550001');

        $this->postSignedSms($this->sms('+15005550001'), self::AUTH_TOKEN)->assertOk();

        $this->assertDatabaseCount('sms_messages', 1);
    }

    public function test_sms_signed_by_the_number_owners_account_is_accepted(): void
    {
        $this->tenantWithNumber('+15005550001', 'tenant-token');

        $this->postSignedSms($this->sms('+15005550001'), 'tenant-token')->assertOk();

        $this->assertDatabaseCount('sms_messages', 1);
    }

    public function test_whatsapp_signed_by_the_number_owners_account_is_accepted(): void
    {
        $this->tenantWithNumber('+15005550001', 'tenant-token', 'whatsapp_phone_number');
        $params = [...$this->sms('whatsapp:+15005550001'), 'From' => 'whatsapp:+15557654321'];

        $this->postSignedSms($params, 'tenant-token')->assertOk();

        $this->assertDatabaseHas('sms_messages', ['channel' => 'whatsapp']);
    }

    public function test_one_tenant_cannot_sign_sms_for_another_tenants_number(): void
    {
        $this->tenantWithNumber('+15005550001', 'victim-token');
        $this->tenantWithNumber('+15005550002', 'attacker-token');
        $params = [...$this->sms('+15005550001'), 'From' => '+15005550002'];

        $this->postSignedSms($params, 'attacker-token')->assertForbidden();

        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_an_unset_platform_token_never_validates(): void
    {
        foreach ([null, ''] as $token) {
            config(['twilio.auth_token' => $token]);

            $this->postSignedSms($this->sms('+15005550009'), '')->assertForbidden();
        }
    }

    public function test_a_tenant_token_does_not_sign_voice_webhooks(): void
    {
        $this->tenantWithNumber('+15005550001', 'tenant-token');
        $params = ['CallSid' => 'CA'.str_repeat('d', 32), 'From' => '+15005550001', 'To' => '+14159309192'];

        $this->call('POST', '/twilio/inbound', $params, [], [], [
            'HTTP_X_TWILIO_SIGNATURE' => $this->sign(self::PUBLIC_BASE.'/twilio/inbound', $params, 'tenant-token'),
        ])->assertForbidden();
    }

    private function tenantWithNumber(string $number, ?string $token = null, string $field = 'twilio_phone_number'): void
    {
        TenantFactory::new()->create(['settings' => array_filter([
            $field => $number,
            'twilio_auth_token' => $token === null ? null : Crypt::encryptString($token),
        ])]);
    }

    /** @return array<string, string> */
    private function sms(string $to): array
    {
        return [
            'MessageSid' => 'SM'.str_repeat('1', 32),
            'From' => '+15557654321',
            'To' => $to,
            'Body' => 'Hi',
        ];
    }

    /** @param  array<string, string>  $params */
    private function postSignedSms(array $params, string $token): TestResponse
    {
        $path = '/twilio/sms/inbound';

        return $this->call('POST', $path, $params, [], [], [
            'HTTP_X_TWILIO_SIGNATURE' => $this->sign(self::PUBLIC_BASE.$path, $params, $token),
        ]);
    }

    /** @param  array<string, string>  $params */
    private function sign(string $url, array $params, string $token = self::AUTH_TOKEN): string
    {
        return (new RequestValidator($token))->computeSignature($url, $params);
    }
}
