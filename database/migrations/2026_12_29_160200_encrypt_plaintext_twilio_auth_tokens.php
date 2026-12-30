<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tenants')
            ->whereNotNull('settings')
            ->select(['id', 'settings'])
            ->chunkById(200, function ($tenants): void {
                foreach ($tenants as $tenant) {
                    $settings = json_decode($tenant->settings, true);
                    $token = is_array($settings) ? ($settings['twilio_auth_token'] ?? null) : null;

                    if (! is_string($token) || $token === '' || Encrypter::appearsEncrypted($token)) {
                        continue;
                    }

                    $settings['twilio_auth_token'] = Crypt::encryptString($token);

                    DB::table('tenants')->where('id', $tenant->id)->update(['settings' => json_encode($settings)]);
                }
            });
    }

    /**
     * Irreversible on purpose: rolling back would write tokens in plaintext again.
     */
    public function down(): void {}
};
