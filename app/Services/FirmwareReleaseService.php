<?php

namespace App\Services;

class FirmwareReleaseService
{
    public const PAUSED_SENTINEL = '__PAUSED__';

    /**
     * Load all releases from Git-tracked firmware-releases/releases.json enriched with file metadata.
     *
     * @return array<int, array<string, mixed>>
     */
    public function allReleases(): array
    {
        $manifestPath = base_path('firmware-releases/releases.json');
        if (! is_file($manifestPath) || ! is_readable($manifestPath)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($manifestPath), true);
        if (! is_array($decoded)) {
            return [];
        }

        $override = $this->readActiveOverride();
        $paused = ($override === self::PAUSED_SENTINEL);
        $hasOverrideVersion = ($override !== null && ! $paused && $override !== '');

        $releases = [];
        foreach ($decoded as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $version = trim((string) ($entry['version'] ?? ''));
            if ($version === '') {
                continue;
            }

            $rawFile = $entry['file'] ?? null;
            $file = ($rawFile !== null && trim((string) $rawFile) !== '') ? basename(trim((string) $rawFile)) : null;
            $binPath = $file ? base_path('firmware-releases/'.$file) : null;
            $fileExists = $binPath !== null && is_file($binPath) && is_readable($binPath);
            $size = $fileExists ? (int) (filesize($binPath) ?: 0) : 0;
            $sha256 = ($fileExists && $size > 0) ? substr((string) hash_file('sha256', $binPath), 0, 12) : null;

            if ($paused) {
                $isActive = false;
            } elseif ($hasOverrideVersion) {
                $isActive = ($version === $override) && $fileExists;
            } else {
                $isActive = (bool) ($entry['active'] ?? false) && $fileExists;
            }

            $releases[] = [
                'version' => $version,
                'file' => $file,
                'path' => $binPath,
                'file_exists' => $fileExists,
                'size' => $size,
                'sha256' => $sha256,
                'released_at' => (string) ($entry['released_at'] ?? ''),
                'notes' => trim((string) ($entry['notes'] ?? '')),
                'changelog' => is_array($entry['changelog'] ?? null) ? array_values($entry['changelog']) : [],
                'is_active' => $isActive,
            ];
        }

        return $releases;
    }

    /**
     * Resolve the currently active downloadable OTA release, or null if paused/unavailable.
     *
     * @return array{version: string, file: string, path: string, size: int, notes: string, sha256: ?string}|null
     */
    public function activeRelease(): ?array
    {
        $override = $this->readActiveOverride();
        if ($override === self::PAUSED_SENTINEL) {
            return null;
        }

        // Support legacy hot-drop manifest at storage/app/firmware/latest.json when present.
        $legacy = $this->resolveLegacyLatest();
        if ($legacy !== null && $override === null) {
            return $legacy;
        }

        foreach ($this->allReleases() as $rel) {
            if ($rel['is_active'] && $rel['file_exists'] && $rel['file'] && $rel['path'] && $rel['size'] > 0) {
                return [
                    'version' => $rel['version'],
                    'file' => $rel['file'],
                    'path' => $rel['path'],
                    'size' => $rel['size'],
                    'notes' => $rel['notes'],
                    'sha256' => $rel['sha256'],
                ];
            }
        }

        return null;
    }

    /**
     * Resolve a specific release version (if requested) or the active release for binary download.
     *
     * @return array{version: string, file: string, path: string, size: int, notes: string, sha256: ?string}|null
     */
    public function resolveDownload(?string $version = null): ?array
    {
        $ver = trim((string) $version);
        if ($ver !== '') {
            foreach ($this->allReleases() as $rel) {
                if ($rel['version'] === $ver && $rel['file_exists'] && $rel['file'] && $rel['path'] && $rel['size'] > 0) {
                    return [
                        'version' => $rel['version'],
                        'file' => $rel['file'],
                        'path' => $rel['path'],
                        'size' => $rel['size'],
                        'notes' => $rel['notes'],
                        'sha256' => $rel['sha256'],
                    ];
                }
            }

            return null;
        }

        return $this->activeRelease();
    }

    /**
     * Activate a specific version for OTA, or pause OTA when null/empty.
     */
    public function setActiveVersion(?string $version): void
    {
        $dir = storage_path('app/firmware');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $val = trim((string) $version);
        $path = storage_path('app/firmware/active_version.txt');
        file_put_contents($path, $val === '' ? self::PAUSED_SENTINEL : $val);
    }

    public function clearActiveOverride(): void
    {
        $path = storage_path('app/firmware/active_version.txt');
        if (is_file($path)) {
            unlink($path);
        }
    }

    private function readActiveOverride(): ?string
    {
        $path = storage_path('app/firmware/active_version.txt');
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $val = trim((string) file_get_contents($path));

        return $val === '' ? null : $val;
    }

    /**
     * @return array{version: string, file: string, path: string, size: int, notes: string, sha256: ?string}|null
     */
    private function resolveLegacyLatest(): ?array
    {
        $manifestPath = storage_path('app/firmware/latest.json');
        if (! is_file($manifestPath) || ! is_readable($manifestPath)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($manifestPath), true);
        if (! is_array($data)) {
            return null;
        }

        $version = trim((string) ($data['version'] ?? ''));
        $file = basename(trim((string) ($data['file'] ?? '')));
        if ($version === '' || $file === '') {
            return null;
        }

        $binPath = storage_path('app/firmware/'.$file);
        if (! is_file($binPath) || ! is_readable($binPath)) {
            return null;
        }

        $size = filesize($binPath);
        if ($size === false || $size <= 0) {
            return null;
        }

        return [
            'version' => $version,
            'file' => $file,
            'path' => $binPath,
            'size' => (int) $size,
            'notes' => trim((string) ($data['notes'] ?? '')),
            'sha256' => substr((string) hash_file('sha256', $binPath), 0, 12),
        ];
    }
}
