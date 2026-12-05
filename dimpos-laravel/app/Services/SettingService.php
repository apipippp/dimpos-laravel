<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

class SettingService
{
    /** @var array<string, string>|null */
    private ?array $cache = null;

    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            $this->cache = Setting::query()
                ->pluck('svalue', 'skey')
                ->map(fn ($v) => (string) ($v ?? ''))
                ->all();
        } catch (QueryException) {
            return [];
        }

        return $this->cache;
    }

    public function get(string $key, string $default = ''): string
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function set(string $key, ?string $value): void
    {
        $normalized = (string) ($value ?? '');

        Setting::updateOrCreate(
            ['skey' => $key],
            ['svalue' => $normalized]
        );

        if ($this->cache !== null) {
            $this->cache[$key] = $normalized;
        }
    }

    public function flushCache(): void
    {
        $this->cache = null;
    }
}
