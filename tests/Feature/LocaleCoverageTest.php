<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Factories\TenantFactory;
use Database\Seeders\LanguageLinesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LocaleCoverageTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private const LOCALES = ['en', 'es', 'de', 'fr', 'it', 'pt'];

    public function test_every_english_catalog_key_exists_in_other_locales(): void
    {
        foreach (config('translation-loader.groups') as $group) {
            $english = $this->flatten(require lang_path('en/'.$group.'.php'));

            foreach (self::LOCALES as $locale) {
                if ($locale === 'en') {
                    continue;
                }

                $path = lang_path($locale.'/'.$group.'.php');
                $this->assertFileExists($path, "Missing {$locale}/{$group}.php");

                $translated = $this->flatten(require $path);
                $missing = array_keys(array_diff_key($english, $translated));

                $this->assertSame(
                    [],
                    $missing,
                    "{$locale}/{$group}.php is missing keys: ".implode(', ', $missing),
                );
            }
        }
    }

    public function test_frontend_translation_keys_exist_in_the_english_catalog(): void
    {
        $catalog = [];
        foreach (config('translation-loader.groups') as $group) {
            foreach ($this->flatten(require lang_path('en/'.$group.'.php')) as $key => $text) {
                $catalog[$group.'.'.$key] = $text;
            }
        }

        $missing = [];
        foreach (File::allFiles(resource_path('js')) as $file) {
            if (! in_array($file->getExtension(), ['js', 'jsx', 'ts', 'tsx'], true)) {
                continue;
            }

            $source = File::get($file->getPathname());
            preg_match_all('/\bt\(\s*[\'"]([a-z0-9_.-]+)[\'"]/', $source, $direct);
            preg_match_all('/labelKey:\s*[\'"]([a-z0-9_.-]+)[\'"]/', $source, $labels);
            preg_match_all('/titleKey:\s*[\'"]([a-z0-9_.-]+)[\'"]/', $source, $titles);
            preg_match_all('/placeholderKey:\s*[\'"]([a-z0-9_.-]+)[\'"]/', $source, $placeholders);

            foreach ([...$direct[1], ...$labels[1], ...$titles[1], ...$placeholders[1]] as $key) {
                if (! isset($catalog[$key])) {
                    $missing[$key][] = str_replace(resource_path('js').'/', '', $file->getPathname());
                }
            }
        }

        $this->assertSame([], $missing, 'Frontend keys missing from lang/en: '.json_encode($missing));
    }

    public function test_spanish_integrations_and_builder_copy_are_not_english(): void
    {
        $this->assertSame('Integraciones', trans('integrations.title', [], 'es'));
        $this->assertSame('Decir', trans('ui.node_say', [], 'es'));
        $this->assertSame('Capturar', trans('ui.node_gather', [], 'es'));
        $this->assertSame('Plataforma', trans('ui.welcome_nav_platform', [], 'es'));
        $this->assertSame('Conectar cuenta de Twilio', trans('ui.connect_twilio_account', [], 'es'));
        $this->assertSame('Alemán', trans('ui.locale_de', [], 'es'));
        $this->assertSame('Twilio-Konto verbinden', trans('ui.connect_twilio_account', [], 'de'));
        $this->assertSame('Agotado', trans('ui.dead', [], 'es'));
        $this->assertSame('Erschöpft', trans('ui.dead', [], 'de'));
        $this->assertNotSame(
            trans('ui.welcome_hero_lead', [], 'en'),
            trans('ui.welcome_hero_lead', [], 'es'),
        );
        $this->assertSame('Integrationen', trans('integrations.title', [], 'de'));
        $this->assertSame('Intégrations', trans('integrations.title', [], 'fr'));
        $this->assertSame('Integrazioni', trans('integrations.title', [], 'it'));
        $this->assertSame('Integrações', trans('integrations.title', [], 'pt'));
        $this->assertNotSame(
            trans('integrations.subtitle', [], 'en'),
            trans('integrations.subtitle', [], 'es'),
        );
    }

    public function test_seeded_spanish_dashboard_shares_translated_navigation(): void
    {
        (new LanguageLinesSeeder)->run();

        $tenant = TenantFactory::new()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        $this->actingAs($user)
            ->withSession(['locale' => 'es'])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('locale', 'es')
                ->where('translations.navigation.dashboard', trans('navigation.dashboard', [], 'es'))
                ->where('translations.integrations.title', 'Integraciones')
                ->where('translations.ui.node_say', 'Decir')
                ->where('translations.ui.node_gather', 'Capturar')
                ->where('translations.ui.welcome_nav_platform', 'Plataforma')
                ->where('translations.navigation.integrations', 'Integraciones')
            );
    }

    public function test_guest_spanish_welcome_shares_translated_marketing_copy(): void
    {
        (new LanguageLinesSeeder)->run();

        $this->withSession(['locale' => 'es'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Welcome')
                ->where('locale', 'es')
                ->where('translations.ui.welcome_nav_platform', 'Plataforma')
                ->where('translations.ui.welcome_hero_lead', trans('ui.welcome_hero_lead', [], 'es'))
                ->where('translations.ui.simulation_loop', 'Bucle detectado')
                ->where('translations.ui.simulation_knowledge', trans('ui.simulation_knowledge', [], 'es'))
            );
    }

    public function test_graph_error_translation_keys_exist_in_every_locale(): void
    {
        $keys = [
            'graph_error_step_not_object',
            'graph_error_unknown_type',
            'graph_error_agent_id_required',
            'graph_error_successor_missing',
            'graph_error_terminal_unreachable',
            'graph_error_missing_terminal',
            'graph_error_no_steps',
            'graph_error_missing_start',
            'graph_error_missing_steps',
            'graph_error_start_missing',
        ];

        foreach (self::LOCALES as $locale) {
            $lines = $this->flatten(require lang_path($locale.'/ui.php'));
            foreach ($keys as $key) {
                $this->assertArrayHasKey($key, $lines, "{$locale} missing {$key}");
                $this->assertNotSame('', $lines[$key]);
            }
        }

        $this->assertNotSame(
            trans('ui.graph_error_successor_missing', [], 'en'),
            trans('ui.graph_error_successor_missing', [], 'es'),
        );
    }

    public function test_simulator_translation_keys_exist_in_every_locale(): void
    {
        $source = File::get(app_path('Services/FlowSimulator.php'));
        preg_match_all("/'(ui\\.simulation_[a-z_]+)'/", $source, $matches);
        $keys = array_values(array_unique($matches[1]));

        $this->assertNotEmpty($keys);

        foreach ($keys as $key) {
            $translationKey = substr($key, 3);
            foreach (self::LOCALES as $locale) {
                $lines = $this->flatten(require lang_path($locale.'/ui.php'));
                $this->assertArrayHasKey($translationKey, $lines, "{$locale} missing {$key}");
                $this->assertNotSame('', $lines[$translationKey]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $lines
     * @return array<string, string>
     */
    private function flatten(array $lines, string $prefix = ''): array
    {
        $flat = [];

        foreach ($lines as $key => $value) {
            $full = $prefix === '' ? (string) $key : $prefix.'.'.$key;

            if (is_array($value)) {
                $flat = [...$flat, ...$this->flatten($value, $full)];

                continue;
            }

            if (is_string($value)) {
                $flat[$full] = $value;
            }
        }

        return $flat;
    }
}
