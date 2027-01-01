<?php
declare(strict_types=1);

namespace App\Core;

final class Lang
{
    /** 支持的语言 */
    public const SUPPORTED = ['zh-CN', 'en'];
    private const FALLBACK = 'en';

    private static ?string $locale = null;
    /** @var array<string, array<string,string>> */
    private static array $lines = [];

    public static function locales(): array
    {
        return self::SUPPORTED;
    }

    /** 当前语言：URL/请求参数 > 会话 > 浏览器 Accept-Language > 默认 */
    public static function locale(): string
    {
        if (self::$locale !== null) {
            return self::$locale;
        }
        $candidate = null;

        // 1) 显式请求参数（?lang=en）
        if (isset($_GET['lang'])) {
            $candidate = (string) $_GET['lang'];
        }
        // 2) 会话记忆
        if ($candidate === null) {
            $candidate = $_SESSION['skylark_lang'] ?? null;
        }
        // 3) 浏览器语言
        if ($candidate === null) {
            $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
            $candidate = str_contains($accept, 'zh') ? 'zh-CN' : (str_contains($accept, 'en') ? 'en' : null);
        }
        // 4) 默认英文（全球版）
        self::$locale = in_array($candidate, self::SUPPORTED, true) ? $candidate : self::FALLBACK;
        if (isset($_SESSION)) {
            $_SESSION['skylark_lang'] = self::$locale;
        }
        return self::$locale;
    }

    public static function setLocale(string $locale): void
    {
        if (in_array($locale, self::SUPPORTED, true)) {
            self::$locale = $locale;
            if (isset($_SESSION)) {
                $_SESSION['skylark_lang'] = $locale;
            }
        }
    }

    /** 是否从右向左（暂无 RTL 语言，占位） */
    public static function isRtl(): bool
    {
        return false;
    }

    /** 翻译：支持 :placeholder 替换 */
    public static function trans(string $key, array $replace = []): string
    {
        $locale = self::locale();
        if (!isset(self::$lines[$locale])) {
            self::$lines[$locale] = self::load($locale);
        }
        $text = self::$lines[$locale][$key] ?? null;
        if ($text === null && $locale !== self::FALLBACK) {
            if (!isset(self::$lines[self::FALLBACK])) {
                self::$lines[self::FALLBACK] = self::load(self::FALLBACK);
            }
            $text = self::$lines[self::FALLBACK][$key] ?? null;
        }
        $text ??= $key;
        foreach ($replace as $k => $v) {
            $text = str_replace(':' . $k, (string) $v, $text);
        }
        return $text;
    }

    /** @return array<string,string> */
    private static function load(string $locale): array
    {
        $file = BASE_PATH . '/app/Lang/' . $locale . '.php';
        if (is_file($file)) {
            /** @var array<string,string> $lines */
            $lines = require $file;
            return is_array($lines) ? $lines : [];
        }
        return [];
    }
}
