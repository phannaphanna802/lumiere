<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Key/value store settings backed by the "settings" table.
 * Everything is loaded with ONE cached query; the cache is flushed on write.
 */
class SettingsService
{
    public const CACHE_KEY = 'lumiere.settings';

    /** @var array<string, string|null>|null */
    protected ?array $loaded = null;

    /** @return array<string, string|null> */
    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        try {
            return $this->loaded = Cache::rememberForever(
                self::CACHE_KEY,
                fn () => Setting::query()->pluck('value', 'key')->all()
            );
        } catch (Throwable) {
            // Table not migrated yet (fresh install / artisan commands).
            return [];
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    public function bool(string $key, bool $default = false): bool
    {
        return filter_var($this->get($key, $default), FILTER_VALIDATE_BOOLEAN);
    }

    /** @param array<string, mixed> $values */
    public function setMany(array $values, string $group = 'general'): void
    {
        foreach ($values as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            Setting::updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
        }

        $this->flush();
    }

    public function set(string $key, mixed $value, string $group = 'general'): void
    {
        $this->setMany([$key => $value], $group);
    }

    public function flush(): void
    {
        $this->loaded = null;
        Cache::forget(self::CACHE_KEY);
    }
}
