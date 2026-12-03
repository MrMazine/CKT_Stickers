<?php

namespace App\Services;

use Mpdf\Mpdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class StickerPdfService
{
    public const COLOR_THEMES = [
        'emerald' => ['name' => 'أخضر ملكي', 'bg' => '#047857', 'lightBg' => '#ecfdf5', 'border' => '#065f46', 'text' => '#064e3b'],
        'blue'    => ['name' => 'أزرق رسمي', 'bg' => '#1e40af', 'lightBg' => '#eff6ff', 'border' => '#1e3a8a', 'text' => '#172554'],
        'red'     => ['name' => 'أحمر قاني', 'bg' => '#991b1b', 'lightBg' => '#fef2f2', 'border' => '#7f1d1d', 'text' => '#450a0a'],
        'amber'   => ['name' => 'ذهبي مغربي', 'bg' => '#b45309', 'lightBg' => '#fffbeb', 'border' => '#92400e', 'text' => '#78350f'],
        'teal'    => ['name' => 'أخضر تركوازي', 'bg' => '#0f766e', 'lightBg' => '#f0fdfa', 'border' => '#115e59', 'text' => '#134e4a'],
        'purple'  => ['name' => 'بنفسجي إداري', 'bg' => '#6b21a8', 'lightBg' => '#faf5ff', 'border' => '#581c87', 'text' => '#3b0764'],
        'slate'   => ['name' => 'رمادي فحمي', 'bg' => '#334155', 'lightBg' => '#f8fafc', 'border' => '#1e293b', 'text' => '#0f172a'],
        'black'   => ['name' => 'أسود كلاسيكي', 'bg' => '#171717', 'lightBg' => '#f5f5f5', 'border' => '#0a0a0a', 'text' => '#0a0a0a'],
    ];

    public function resolveTheme(array $item, bool $inkSaver = false): array
    {
        if ($inkSaver || ($item['style_theme'] ?? 'classic') === 'bw') {
            return [
                'bg' => '#ffffff',
                'bgText' => '#000000',
                'lightBg' => '#ffffff',
                'border' => '#000000',
                'text' => '#000000',
                'badgeBg' => '#ffffff',
                'badgeText' => '#000000',
            ];
        }

        if (($item['color'] ?? '') === 'custom' && !empty($item['custom_hex'])) {
            $hex = ltrim((string) $item['custom_hex'], '#');
            $r = hexdec(substr($hex, 0, 2)) ?: 15;
            $g = hexdec(substr($hex, 2, 2)) ?: 118;
            $b = hexdec(substr($hex, 4, 2)) ?: 110;
            $dr = max(0, (int) floor($r * 0.72));
            $dg = max(0, (int) floor($g * 0.72));
            $db = max(0, (int) floor($b * 0.72));
            $dark = sprintf('#%02x%02x%02x', $dr, $dg, $db);
            $light = sprintf('#%02x%02x%02x', min(255, (int) ($r + (255 - $r) * 0.90)), min(255, (int) ($g + (255 - $g) * 0.90)), min(255, (int) ($b + (255 - $b) * 0.90)));

            return [
                'bg' => '#' . $hex,
                'bgText' => '#ffffff',
                'lightBg' => $light,
                'border' => $dark,
                'text' => $dark,
                'badgeBg' => '#0f172a',
                'badgeText' => '#ffffff',
            ];
        }

        $base = self::COLOR_THEMES[$item['color'] ?? 'emerald'] ?? self::COLOR_THEMES['emerald'];
        return array_merge($base, [
            'bgText' => '#ffffff',
            'badgeBg' => '#0f172a',
            'badgeText' => '#ffffff',
        ]);
    }

    public function generateQrDataUri(string $content, int $size = 90): string
    {
        $svg = QrCode::format('svg')->size($size)->margin(0)->errorCorrection('M')->generate($content);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Paginate sticker payloads grouped by format so mixed formats never collide on the same sheet.
     */
    public function paginateItems(array $items, int $marginMm = 8): array
    {
        $groups = [];
        foreach ($items as $item) {
            $fmt = $item['format'] ?? 'spine-wide';
            $key = $fmt === 'custom'
                ? 'custom:' . ($item['custom_width_mm'] ?? 90) . 'x' . ($item['custom_height_mm'] ?? 130)
                : $fmt;
            $groups[$key][] = $item;
        }

        $pages = [];
        foreach ($groups as $groupItems) {
            $sample = $groupItems[0];
            $fmt = $sample['format'] ?? 'spine-wide';
            $perPage = match ($fmt) {
                'spine-narrow' => 3,
                'spine-wide' => 2,
                'cover-a5' => 2,
                'cover-full' => 1,
                'custom' => $this->customPerPage(
                    (int) ($sample['custom_width_mm'] ?? 90),
                    (int) ($sample['custom_height_mm'] ?? 130),
                    $marginMm
                ),
                default => 2,
            };

            foreach (array_chunk($groupItems, max(1, $perPage)) as $chunk) {
                $pages[] = [
                    'format' => $fmt,
                    'custom_width_mm' => (int) ($sample['custom_width_mm'] ?? 90),
                    'custom_height_mm' => (int) ($sample['custom_height_mm'] ?? 130),
                    'items' => $chunk,
                ];
            }
        }

        return $pages;
    }

    protected function customPerPage(int $wMm, int $hMm, int $marginMm): int
    {
        $wMm = max(25, min(200, $wMm));
        $hMm = max(25, min(285, $hMm));
        $printableW = max(40, 210 - $marginMm * 2);
        $printableH = max(40, 297 - $marginMm * 2);
        $cols = max(1, (int) floor(($printableW + 3) / ($wMm + 3)));
        $rows = max(1, (int) floor(($printableH + 3) / ($hMm + 3)));
        return $cols * $rows;
    }

    /**
     * Render exact-mm A4 Arabic/Bilingual PDF via mPDF (offline, native Arabic shaping).
     */
    public function renderPdfBinary(array $items, array $options = []): string
    {
        $marginMm = max(4, min(15, (int) ($options['margin_mm'] ?? 8)));
        $inkSaver = (bool) ($options['ink_saver'] ?? false);
        $showCutGuides = (bool) ($options['show_cut_guides'] ?? true);

        // Enrich each item with resolved theme and offline SVG QR data URI
        $enriched = array_map(function (array $item) use ($inkSaver) {
            $item['_theme'] = $this->resolveTheme($item, $inkSaver);
            $qrTarget = !empty($item['scan_url'])
                ? $item['scan_url']
                : (!empty($item['archive_code']) ? $item['archive_code'] : ($item['title_ar'] ?? 'CKT'));
            $item['_qr_uri'] = !empty($item['show_qr']) ? $this->generateQrDataUri((string) $qrTarget, 84) : null;
            return $item;
        }, $items);

        $pages = $this->paginateItems($enriched, $marginMm);

        $tempDir = storage_path('app/mpdf_tmp');
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => $marginMm,
            'margin_right' => $marginMm,
            'margin_top' => $marginMm,
            'margin_bottom' => $marginMm,
            'default_font' => 'xbriyaz',
            'tempDir' => $tempDir,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        $mpdf->SetDirectionality('rtl');
        $mpdf->SetTitle('ملصقات أرشيف جماعة قصبة تادلة');
        $mpdf->SetAuthor('CKT Archive & Stickers System');

        $html = view('pdf.stickers', [
            'pages' => $pages,
            'marginMm' => $marginMm,
            'inkSaver' => $inkSaver,
            'showCutGuides' => $showCutGuides,
            'printableHeightMm' => 297 - ($marginMm * 2),
            'printableWidthMm' => 210 - ($marginMm * 2),
        ])->render();

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }
}
