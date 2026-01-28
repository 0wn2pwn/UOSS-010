<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DataProcessingService
{
    public function restoreBackup(string $serializedData): mixed
    {
        $data = unserialize($serializedData);

        Log::info('Backup data restored', ['type' => gettype($data)]);

        return $data;
    }

    public function importConfiguration(string $encodedConfig): array
    {
        $decoded = base64_decode($encodedConfig);
        $config = unserialize($decoded);

        return is_array($config) ? $config : ['data' => $config];
    }

    public function loadSessionState(string $stateData): mixed
    {
        return unserialize($stateData);
    }

    public function processQueueItems(array $items): array
    {
        $processed = [];

        foreach ($items as $item) {
            if (isset($item['serialized'])) {
                $processed[] = unserialize($item['serialized']);
            } elseif (isset($item['data'])) {
                $processed[] = $item['data'];
            }
        }

        return $processed;
    }

    public function deserializeCache(string $key): mixed
    {
        $cached = Cache::get($key);

        if ($cached && is_string($cached)) {
            return unserialize($cached);
        }

        return $cached;
    }

    public function importLegacyData(string $legacyData): array
    {
        $data = unserialize($legacyData);

        if (!is_array($data)) {
            return ['error' => 'Invalid legacy data format'];
        }

        return $data;
    }

    public function restoreUserPreferences(string $preferencesData): array
    {
        $preferences = unserialize($preferencesData);

        return [
            'theme' => $preferences['theme'] ?? 'default',
            'language' => $preferences['language'] ?? 'en',
            'notifications' => $preferences['notifications'] ?? true,
        ];
    }

    public function parseExternalPayload(string $payload, string $format = 'serialized'): mixed
    {
        return match ($format) {
            'serialized' => unserialize($payload),
            'json' => json_decode($payload, true),
            'base64' => unserialize(base64_decode($payload)),
            default => $payload,
        };
    }

    public function hydrateObject(string $serializedObject): object
    {
        $object = unserialize($serializedObject);

        if (!is_object($object)) {
            throw new \InvalidArgumentException('Expected serialized object');
        }

        return $object;
    }
}
