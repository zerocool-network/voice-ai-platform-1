<?php

namespace Tests\Feature\Twilio;

use App\Http\Middleware\ValidateTwilioRequest;
use App\Infrastructure\Persistence\Eloquent\Sms\SmsCampaignModel;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Jobs\DownloadAndEncryptRecording;
use App\Jobs\SendSmsCampaign;
use App\Models\User;
use App\Services\TwilioPhoneService;
use Database\Factories\CallModelFactory;
use Database\Factories\SmsAutoReplyModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantTwilioCredentialsTest extends TestCase
{
    use RefreshDatabase;

    private TenantModel $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateTwilioRequest::class);

        config([
            'twilio.auth_token' => 'platform-token',
            'recordings.encryption_key' => base64_encode(random_bytes(32)),
        ]);
        Storage::fake('recordings');
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM1', 'available_phone_numbers' => []])]);
        $this->tenant = TenantFactory::new()->create(['settings' => [
            'twilio_account_sid' => 'ACtest',
            'twilio_auth_token' => Crypt::encryptString('tenant-token'),
            'twilio_phone_number' => '+15551234567',
        ]]);
    }

    public function test_phone_service_sends_the_decrypted_token(): void
    {
        TwilioPhoneService::forTenant($this->tenant)->searchAvailable();

        $this->assertTwilioReceivedTenantToken();
    }

    public function test_manual_sms_sends_the_decrypted_token(): void
    {
        $this->actingAs(User::factory()->create(['tenant_id' => $this->tenant->id]))
            ->post(route('sms.send'), ['to' => '+15557654321', 'body' => 'Hi', 'channel' => 'sms']);

        $this->assertTwilioReceivedTenantToken();
    }

    public function test_campaign_job_sends_the_decrypted_token(): void
    {
        $campaign = SmsCampaignModel::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Promo',
            'message' => 'Hi',
            'recipients' => ['+15557654321'],
            'status' => 'sending',
        ]);

        dispatch_sync(new SendSmsCampaign($campaign));

        $this->assertTwilioReceivedTenantToken();
    }

    public function test_auto_reply_sends_the_decrypted_token(): void
    {
        SmsAutoReplyModelFactory::new()->create([
            'tenant_id' => $this->tenant->id,
            'keyword' => 'info',
            'match_type' => 'exact',
            'is_active' => true,
        ]);

        $this->post('/twilio/sms/inbound', [
            'MessageSid' => 'SM'.str_repeat('1', 32),
            'From' => '+15557654321',
            'To' => '+15551234567',
            'Body' => 'info',
        ]);

        $this->assertTwilioReceivedTenantToken();
    }

    public function test_recording_download_sends_the_decrypted_token(): void
    {
        $call = CallModelFactory::new()->create(['tenant_id' => $this->tenant->id]);

        (new DownloadAndEncryptRecording($call, 'https://api.twilio.com/recording.wav'))->handle();

        $this->assertTwilioReceivedTenantToken();
    }

    private function assertTwilioReceivedTenantToken(): void
    {
        $this->assertNotEmpty(Http::recorded());

        foreach (Http::recorded() as [$request]) {
            $this->assertSame(['Basic '.base64_encode('ACtest:tenant-token')], $request->header('Authorization'));
        }
    }
}
