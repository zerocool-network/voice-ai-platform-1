<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Spatie\TranslationLoader\LanguageLine;

class LanguageLinesSeeder extends Seeder
{
    /** @var list<string> */
    private const LOCALES = ['en', 'es', 'de', 'fr', 'it', 'pt'];

    public function run(): void
    {
        foreach (config('translation-loader.groups', []) as $group) {
            $this->syncGroupFromLangFiles($group);
        }
    }

    private function syncGroupFromLangFiles(string $group): void
    {
        /** @var array<string, array<string, string>> $byKey */
        $byKey = [];

        foreach (self::LOCALES as $locale) {
            $path = lang_path($locale.'/'.$group.'.php');
            if (! File::isReadable($path)) {
                continue;
            }

            /** @var mixed $lines */
            $lines = include $path;
            if (! is_array($lines)) {
                continue;
            }

            foreach ($this->flatten($lines) as $key => $text) {
                if (! is_string($text) || $text === '') {
                    continue;
                }
                $byKey[$key][$locale] = $text;
            }
        }

        foreach ($byKey as $key => $texts) {
            LanguageLine::updateOrCreate(
                ['group' => $group, 'key' => $key],
                ['text' => $texts],
            );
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
