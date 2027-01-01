<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\ServiceMonitor;

final class StatusController
{
    public function index(Request $request): void
    {
        if (!ServiceMonitor::publicEnabled()) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => '404'], 'layouts/blank');
            return;
        }
        $summary = ServiceMonitor::publicSummary();
        $format = (string) $request->query('format', '');
        if ($format === 'json') {
            Response::json(['code' => 200, 'msg' => 'OK', 'data' => $summary]);
        }
        if ($format === 'svg') {
            $this->renderBadge($summary);
        }
        View::render('status/index', [
            'pageTitle' => t('status.title'),
            'summary' => $summary,
            'bodyClass' => 'status-page',
        ], 'layouts/blank');
    }

    /** 生成可嵌入 README / 状态页的 SVG 状态徽章。 */
    private function renderBadge(array $summary): never
    {
        $overall = (string) ($summary['overall'] ?? 'unknown');
        $label = t('status.' . $overall);
        $left = 'SkyLark Host';
        $colors = [
            'operational' => '#16a34a',
            'degraded' => '#d97706',
            'outage' => '#dc2626',
            'unknown' => '#64748b',
        ];
        $right = $colors[$overall] ?? $colors['unknown'];
        $estimate = static function (string $text): float {
            $width = 0.0;
            foreach (mb_str_split($text) as $char) {
                $width += strlen($char) > 1 ? 11.5 : 6.1;
            }
            return $width;
        };
        $leftW = $estimate($left) + 20;
        $rightW = $estimate($label) + 22;
        $total = $leftW + $rightW;
        $esc = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . round($total) . '" height="24" role="img" aria-label="' . $esc($left . ': ' . $label) . '">'
            . '<linearGradient id="sky-bg" x2="0" y2="100%"><stop offset="0" stop-color="#3b3f47"/><stop offset="1" stop-color="#24292f"/></linearGradient>'
            . '<clipPath id="sky-r"><rect width="' . round($total) . '" height="24" rx="6" fill="#fff"/></clipPath>'
            . '<g clip-path="url(#sky-r)">'
            . '<rect width="' . round($leftW) . '" height="24" fill="url(#sky-bg)"/>'
            . '<rect x="' . round($leftW) . '" width="' . round($rightW) . '" height="24" fill="' . $right . '"/>'
            . '<text x="10" y="16" fill="#fff" font-family="Segoe UI,Roboto,Helvetica,Arial,sans-serif" font-size="11" font-weight="600">' . $esc($left) . '</text>'
            . '<circle cx="' . round($leftW + 10) . '" cy="12" r="3" fill="#fff" opacity=".85"/>'
            . '<text x="' . round($leftW + 18) . '" y="16" fill="#fff" font-family="Segoe UI,Roboto,Helvetica,Arial,sans-serif" font-size="11" font-weight="600">' . $esc($label) . '</text>'
            . '</g></svg>';
        header('Content-Type: image/svg+xml; charset=utf-8');
        header('Cache-Control: no-store, max-age=0');
        echo $svg;
        exit;
    }
}
