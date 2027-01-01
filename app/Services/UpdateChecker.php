<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\Settings;

/**
 * 轻量更新检查器：读取 GitHub 上的 VERSION / Release / Tag / Commit 信息，
 * 结果缓存到 sky_settings.update_last_check，离线环境不会影响面板使用。
 */
final class UpdateChecker
{
    private const CACHE_KEY = 'update_last_check';
    private const CACHE_TTL = 21600; // 6 小时
    private const API_BASE = 'https://api.github.com/repos/xiaobocm/skylark-host';
    private const RAW_VERSION = 'https://raw.githubusercontent.com/xiaobocm/skylark-host/main/VERSION';

    public static function check(bool $force = false): array
    {
        if (!$force) {
            $cached = self::cached();
            if ($cached !== null) {
                return $cached;
            }
        }

        $result = [
            'ok' => false,
            'current' => App::VERSION,
            'latest' => null,
            'has_update' => false,
            'release_url' => App::REPOSITORY . '/releases',
            'release_name' => '',
            'notes' => '',
            'published_at' => '',
            'commit_sha' => '',
            'commit_message' => '',
            'commit_date' => '',
            'checked_at' => now(),
            'cached' => false,
            'error' => '',
        ];

        $versionRaw = self::fetchText(self::RAW_VERSION);
        if ($versionRaw !== null) {
            $parsed = self::parseVersion($versionRaw);
            if ($parsed !== null) {
                $result['latest'] = $parsed;
            }
        }

        $release = self::fetchJson(self::API_BASE . '/releases/latest');
        if (is_array($release) && !empty($release['tag_name'])) {
            $tag = self::parseVersion((string) $release['tag_name']);
            if ($tag !== null && ($result['latest'] === null || version_compare($tag, $result['latest'], '>'))) {
                $result['latest'] = $tag;
            }
            $result['release_name'] = (string) ($release['name'] ?? $release['tag_name'] ?? '');
            $result['notes'] = mb_substr((string) ($release['body'] ?? ''), 0, 8000);
            $result['published_at'] = (string) ($release['published_at'] ?? '');
            $result['release_url'] = (string) ($release['html_url'] ?? $result['release_url']);
        }

        if ($result['latest'] === null) {
            $tags = self::fetchJson(self::API_BASE . '/tags?per_page=1');
            if (is_array($tags) && !empty($tags[0]['name'])) {
                $tag = self::parseVersion((string) $tags[0]['name']);
                if ($tag !== null && ($result['latest'] === null || version_compare($tag, $result['latest'], '>'))) {
                    $result['latest'] = $tag;
                }
            }
        }

        $commits = self::fetchJson(self::API_BASE . '/commits?per_page=1');
        if (is_array($commits) && !empty($commits[0]['sha']) && is_array($commits[0]['commit'] ?? null)) {
            $commit = $commits[0];
            $result['commit_sha'] = substr((string) $commit['sha'], 0, 12);
            $result['commit_message'] = mb_substr(trim((string) ($commit['commit']['message'] ?? '')), 0, 500);
            $result['commit_date'] = (string) ($commit['commit']['author']['date'] ?? '');
            if ($result['notes'] === '') {
                $result['notes'] = $result['commit_message'];
            }
        }

        if ($result['latest'] !== null) {
            $result['ok'] = true;
            $result['has_update'] = version_compare($result['latest'], App::VERSION, '>');
        } else {
            $result['error'] = 'Unable to reach GitHub or no version metadata found.';
        }

        try {
            Settings::set(self::CACHE_KEY, json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable) {
        }

        return $result;
    }

    public static function cached(): ?array
    {
        try {
            $raw = (string) Settings::get(self::CACHE_KEY, '');
            if ($raw === '') {
                return null;
            }
            $data = json_decode($raw, true);
            if (!is_array($data) || empty($data['checked_at'])) {
                return null;
            }
            $checked = strtotime((string) $data['checked_at']);
            if ($checked === false || (time() - $checked) > self::CACHE_TTL) {
                return null;
            }
            $data['cached'] = true;
            $data['current'] = App::VERSION;
            if (!empty($data['latest']) && is_string($data['latest'])) {
                $data['has_update'] = version_compare($data['latest'], App::VERSION, '>');
                $data['ok'] = true;
            } else {
                $data['has_update'] = false;
            }
            return $data + ['ok' => false, 'error' => '', 'latest' => null, 'release_url' => App::REPOSITORY . '/releases', 'release_name' => '', 'notes' => '', 'commit_sha' => '', 'commit_message' => '', 'commit_date' => '', 'checked_at' => ''];
        } catch (\Throwable) {
            return null;
        }
    }

    public static function parseVersion(string $raw): ?string
    {
        if (preg_match('/v?(\d+\.\d+\.\d+)/i', trim($raw), $m)) {
            return $m[1];
        }
        return null;
    }

    private static function fetchText(string $url): ?string
    {
        $response = self::request($url, false);
        if ($response === null) {
            return null;
        }
        $body = trim($response);
        return $body === '' ? null : $body;
    }

    private static function fetchJson(string $url): ?array
    {
        $response = self::request($url, true);
        if ($response === null) {
            return null;
        }
        $decoded = json_decode($response, true);
        return is_array($decoded) ? $decoded : null;
    }

    private static function request(string $url, bool $json): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init($url);
        $headers = [
            'User-Agent: SkyLarkHost/' . App::VERSION,
            'Accept: ' . ($json ? 'application/vnd.github+json' : 'text/plain'),
        ];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 2,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => 4,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (!is_string($body) || $code < 200 || $code >= 300) {
            return null;
        }
        return $body;
    }
}
