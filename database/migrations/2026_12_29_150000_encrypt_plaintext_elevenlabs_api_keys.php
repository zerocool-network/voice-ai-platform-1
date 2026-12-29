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
                    $key = is_array($settings) ? ($settings['elevenlabs_api_key'] ?? null) : null;

                    if (! is_string($key) || $key === '' || Encrypter::appearsEncrypted($key)) {
                        continue;
                    }

                    $settings['elevenlabs_api_key'] = Crypt::encryptString($key);

                    DB::table('tenants')->where('id', $tenant->id)->update(['settings' => json_encode($settings)]);
                }
            });
    }

    /**
     * Irreversible on purpose: rolling back would write API keys in plaintext again.
     */
    public function down(): void {}
};
