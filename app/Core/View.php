<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class View
{
    public static function render(string $view, array $data = [], string $layout = 'layouts/app'): void
    {
        $viewFile = BASE_PATH . '/app/Views/' . $view . '.php';
        if (!is_file($viewFile)) {
            throw new \RuntimeException('视图不存在：' . $view);
        }

        $data['siteName'] = setting('site_name', 'Skyline');
        $data['siteTagline'] = setting('site_tagline', '');
        $data['currentYear'] = date('Y');

        extract($data, EXTR_SKIP);
        ob_start();
        include $viewFile;
        $content = (string) ob_get_clean();

        if ($layout === '' || $layout === 'none') {
            echo $content;
            self::clearOld();
            return;
        }

        $layoutFile = BASE_PATH . '/app/Views/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            throw new \RuntimeException('布局不存在：' . $layout);
        }
        include $layoutFile;
        self::clearOld();
    }

    public static function partial(string $view, array $data = []): void
    {
        $file = BASE_PATH . '/app/Views/' . $view . '.php';
        if (!is_file($file)) {
            return;
        }
        extract($data, EXTR_SKIP);
        include $file;
    }

    public static function exists(string $view): bool
    {
        return is_file(BASE_PATH . '/app/Views/' . $view . '.php');
    }

    public static function capture(string $view, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        include BASE_PATH . '/app/Views/' . $view . '.php';
        return (string) ob_get_clean();
    }

    public static function errorPage(int $status, string $title, string $message): never
    {
        http_response_code($status);
        try {
            self::render('errors/generic', [
                'pageTitle' => $title,
                'statusCode' => $status,
                'title' => $title,
                'message' => $message,
            ], 'layouts/blank');
        } catch (Throwable) {
            echo $title . ' - ' . $message;
        }
        exit;
    }

    private static function clearOld(): void
    {
        unset($_SESSION['_old'], $_SESSION['_errors']);
    }
}
