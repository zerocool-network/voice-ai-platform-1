<?php

namespace App\Infrastructure\Persistence\Eloquent\Tenant;

use App\Infrastructure\Persistence\Eloquent\Call\CallModel;
use App\Infrastructure\Persistence\Eloquent\Flow\FlowModel;
use App\Infrastructure\Persistence\Eloquent\Knowledge\DocumentModel;
use App\Models\User;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Laravel\Cashier\Billable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property array<string, mixed>|null $settings
 * @property bool $is_active
 * @property string $plan
 * @property string|null $stripe_customer_id
 * @property string|null $encryption_key
 * @property-read string|null $elevenlabs_api_key Decrypted from settings.
 * @property-read string|null $twilio_auth_token Decrypted from settings.
 * @property array<string, mixed>|null $data_protection
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class TenantModel extends Model
{
    /** @use HasFactory<TenantFactory> */
    use Billable, HasFactory, HasUuids, LogsActivity;

    protected $table = 'tenants';

    protected static function newFactory(): TenantFactory
    {
        return TenantFactory::new();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'plan'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected $fillable = [
        'name',
        'slug',
        'settings',
        'encryption_key',
        'is_active',
        'plan',
        'stripe_customer_id',
        'stripe_id',
        'pm_type',
        'pm_last_four',
        'trial_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'is_active' => 'boolean',
            'plan' => 'string',
            'trial_ends_at' => 'datetime',
        ];
    }

    /** @return array<string, mixed> */
    public function getDataProtectionAttribute(mixed $value): array
    {
        return array_merge([
            'consent_required' => false,
            'retention_days' => 90,
            'consent_message' => 'This call may be recorded for quality and training purposes. By continuing, you consent to recording.',
            'consent_recordings' => true,
            'consent_transcripts' => true,
        ], is_array($value) ? $value : (json_decode($value ?? '{}', true) ?: []));
    }

    public function getElevenLabsApiKeyAttribute(): ?string
    {
        return $this->decryptSetting('elevenlabs_api_key');
    }

    public function getTwilioAuthTokenAttribute(): ?string
    {
        return $this->decryptSetting('twilio_auth_token');
    }

    private function decryptSetting(string $name): ?string
    {
        $value = $this->settings[$name] ?? null;
        if ($value === null) {
            return null;
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return null;
        }
    }

    public function setElevenLabsApiKey(?string $value): void
    {
        $settings = $this->settings ?? [];
        if ($value !== null && $value !== '') {
            $settings['elevenlabs_api_key'] = Crypt::encryptString($value);
        } else {
            unset($settings['elevenlabs_api_key']);
        }
        $this->settings = $settings;
    }

    /**
     * Tenant that receives an inbound SMS or WhatsApp message.
     */
    public static function findByMessagingNumber(string $from, string $to): ?self
    {
        $isWhatsApp = str_starts_with($from, 'whatsapp:') || str_starts_with($to, 'whatsapp:');
        $number = str_replace('whatsapp:', '', $to);

        if ($number === '') {
            return null;
        }

        return self::where($isWhatsApp ? 'settings->whatsapp_phone_number' : 'settings->twilio_phone_number', $number)->first();
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'tenant_id');
    }

    /** @return HasMany<FlowModel, $this> */
    public function flows(): HasMany
    {
        return $this->hasMany(FlowModel::class, 'tenant_id');
    }

    /** @return HasMany<CallModel, $this> */
    public function calls(): HasMany
    {
        return $this->hasMany(CallModel::class, 'tenant_id');
    }

    /** @return HasMany<DocumentModel, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(DocumentModel::class, 'tenant_id');
    }

    public function stripeEmail(): ?string
    {
        return null;
    }
}
