<?php

namespace Tests\Feature\Infrastructure;

use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use Database\Factories\TenantFactory;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class EncryptElevenLabsKeysMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_encrypts_plaintext_keys_and_leaves_the_rest_untouched(): void
    {
        $ciphertext = Crypt::encryptString('already-encrypted');
        $plaintext = TenantFactory::new()->create(['settings' => ['elevenlabs_api_key' => 'plain-key', 'timezone' => 'Europe/Madrid']]);
        $encrypted = TenantFactory::new()->create(['settings' => ['elevenlabs_api_key' => $ciphertext]]);
        $foreign = TenantFactory::new()->create(['settings' => ['elevenlabs_api_key' => $this->ciphertextFromAnotherAppKey()]]);
        $without = TenantFactory::new()->create(['settings' => ['timezone' => 'UTC']]);
        $foreignValue = $foreign->settings['elevenlabs_api_key'];

        $migration = require database_path('migrations/2026_12_29_150000_encrypt_plaintext_elevenlabs_api_keys.php');
        $migration->up();
        $migration->up();

        $stored = TenantModel::findOrFail($plaintext->id);
        $this->assertNotSame('plain-key', $stored->settings['elevenlabs_api_key']);
        $this->assertSame('plain-key', $stored->elevenlabs_api_key);
        $this->assertSame('Europe/Madrid', $stored->settings['timezone']);
        $this->assertSame($ciphertext, TenantModel::findOrFail($encrypted->id)->settings['elevenlabs_api_key']);
        $this->assertSame($foreignValue, TenantModel::findOrFail($foreign->id)->settings['elevenlabs_api_key']);
        $this->assertSame(['timezone' => 'UTC'], TenantModel::findOrFail($without->id)->settings);
    }

    private function ciphertextFromAnotherAppKey(): string
    {
        return (new Encrypter(random_bytes(32), 'AES-256-CBC'))->encryptString('other');
    }
}
