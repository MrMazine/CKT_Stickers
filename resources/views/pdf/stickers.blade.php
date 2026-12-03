<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: xbriyaz, dejavusans, sans-serif;
            margin: 0;
            padding: 0;
            color: #0f172a;
        }
        .page-break {
            page-break-after: always;
        }
        .sheet-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 3mm;
        }
        .sticker-cell {
            vertical-align: top;
            padding: 0;
        }
        .cut-box {
            padding: 1mm;
            background-color: #ffffff;
            {{ $showCutGuides ? 'border: 0.3mm dashed #94a3b8;' : 'border: 0.3mm solid #ffffff;' }}
        }
        .outer-frame {
            border: 0.7mm solid #1e293b;
            padding: 1mm;
            background-color: #ffffff;
        }
        .inner-frame {
            border: 0.3mm solid #475569;
            padding: 2.5mm;
            background-color: #ffffff;
        }
        .modern-outer {
            border: 0.6mm solid #0f172a;
            border-radius: 2mm;
            padding: 3mm;
            background-color: #ffffff;
        }
        .header-text {
            font-weight: bold;
            line-height: 1.35;
            color: #0f172a;
            text-align: center;
        }
        .header-fr {
            font-size: 7.5pt;
            color: #334155;
            direction: ltr;
            text-align: center;
        }
        .banner {
            font-weight: bold;
            text-align: center;
            padding: 1.5mm 2mm;
            margin-top: 2mm;
            margin-bottom: 2mm;
        }
        .title-ar {
            font-weight: bold;
            color: #020617;
            text-align: center;
            line-height: 1.35;
        }
        .title-fr {
            font-weight: bold;
            color: #334155;
            text-align: center;
            direction: ltr;
            margin-top: 1mm;
        }
        .details-box {
            border: 0.3mm solid #cbd5e1;
            padding: 2mm;
            text-align: right;
            line-height: 1.4;
            margin-top: 2mm;
        }
        .meta-strip {
            font-size: 7.5pt;
            color: #334155;
            border-top: 0.25mm dashed #94a3b8;
            padding-top: 1.5mm;
            margin-top: 2mm;
            text-align: center;
        }
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2mm;
        }
        .year-badge {
            font-weight: bold;
            text-align: center;
            padding: 1.5mm;
        }
        .box-badge {
            font-weight: bold;
            text-align: center;
            padding: 1.5mm;
        }
    </style>
</head>
<body>
@foreach($pages as $pageIdx => $page)
    @php
        $fmt = $page['format'];
        $items = $page['items'];
        $isLast = $pageIdx === count($pages) - 1;
        $fullH = max(180, $printableHeightMm - 8);
        $halfH = max(100, (int) floor(($printableHeightMm - 14) / 2));
    @endphp

    <div class="{{ !$isLast ? 'page-break' : '' }}">
        @if($fmt === 'spine-wide' || $fmt === 'spine-narrow')
            @php
                $cols = $fmt === 'spine-narrow' ? 3 : 2;
                $colWidthPct = floor(100 / $cols);
                $titlePt = $fmt === 'spine-narrow' ? 12 : 16;
                $headerPt = $fmt === 'spine-narrow' ? 8 : 9.5;
                $detailsPt = $fmt === 'spine-narrow' ? 8 : 9.5;
                $qrMm = $fmt === 'spine-narrow' ? 14 : 18;
            @endphp
            <table class="sheet-table">
                <tr>
                    @foreach($items as $item)
                        @php
                            $t = $item['_theme'];
                            $lang = $item['language_mode'] ?? 'ar';
                            $isModern = ($item['style_theme'] ?? 'classic') === 'modern';
                            $location = implode(' / ', array_filter([$item['room'] ?? null, $item['cabinet'] ?? null, $item['shelf'] ?? null]));
                            $dispLabel = match($item['final_disposition'] ?? 'conservation') {
                                'elimination' => 'إتلاف قانوني',
                                'tri' => 'فرز وانتقاء',
                                default => 'حفظ دائم',
                            };
                        @endphp
                        <td class="sticker-cell" style="width: {{ $colWidthPct }}%;">
                            <div class="cut-box">
                                <div class="{{ $isModern ? 'modern-outer' : 'outer-frame' }}" style="border-color: {{ $t['border'] }};">
                                    <div class="{{ $isModern ? '' : 'inner-frame' }}" style="height: {{ $fullH }}mm; border-color: {{ $t['border'] }};">
                                        <!-- Header -->
                                        <div style="border-bottom: 0.5mm solid {{ $t['border'] }}; padding-bottom: 2mm; text-align: center;">
                                            @if($lang !== 'fr')
                                                <div class="header-text" style="font-size: {{ $headerPt }}pt;">{!! nl2br(e($item['header_ar'] ?? '')) !!}</div>
                                            @endif
                                            @if($lang === 'fr' || $lang === 'bi')
                                                <div class="header-fr">{!! nl2br(e($item['header_fr'] ?? '')) !!}</div>
                                            @endif
                                            @if(!empty($item['show_department']))
                                                <div style="margin-top: 1.5mm; font-size: {{ $headerPt - 0.5 }}pt; font-weight: bold; color: {{ $t['text'] }}; background: {{ $t['lightBg'] }}; border: 0.3mm solid {{ $t['border'] }}; padding: 1mm;">
                                                    {{ $lang === 'fr' ? ($item['department_fr'] ?? $item['department_ar'] ?? '') : ($item['department_ar'] ?? '') }}
                                                    @if($lang === 'bi' && !empty($item['department_fr']))
                                                        <br><span style="font-size: 7pt;">{{ $item['department_fr'] }}</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                        <!-- Banner -->
                                        <div class="banner" style="background-color: {{ $t['bg'] }}; color: {{ $t['bgText'] }}; border: 0.4mm solid {{ $t['border'] }}; font-size: {{ $fmt === 'spine-narrow' ? 8.5 : 10 }}pt;">
                                            {{ $lang === 'fr' ? 'ARCHIVES ADMINISTRATIVES' : 'سجل الأرشيف الإداري' }}
                                            @if(!empty($item['cote_archive']))
                                                • {{ $item['cote_archive'] }}
                                            @endif
                                        </div>

                                        <!-- Main Title & Details -->
                                        <div style="padding: 3mm 1mm;">
                                            @if($lang !== 'fr')
                                                <div class="title-ar" style="font-size: {{ $titlePt }}pt;">{{ $item['title_ar'] ?? '' }}</div>
                                            @endif
                                            @if(($lang === 'fr' || $lang === 'bi') && !empty($item['title_fr']))
                                                <div class="title-fr" style="font-size: {{ $titlePt - 2 }}pt;">{{ $item['title_fr'] }}</div>
                                            @endif

                                            @if(!empty($item['details']))
                                                <div class="details-box" style="background-color: {{ $t['lightBg'] }}; border-color: {{ $t['border'] }}; font-size: {{ $detailsPt }}pt;">
                                                    {!! nl2br(e($item['details'])) !!}
                                                </div>
                                            @endif
                                        </div>

                                        <!-- Law 69-99 + Location + QR -->
                                        <div class="meta-strip">
                                            @if($location)
                                                <div><strong>المكان:</strong> {{ $location }}</div>
                                            @endif
                                            @if(!empty($item['retention_years']))
                                                <div>DUA: {{ $item['retention_years'] }} سنة ({{ $dispLabel }})</div>
                                            @endif
                                            @if(!empty($item['_qr_uri']))
                                                <div style="margin-top: 2mm; text-align: center;">
                                                    <img src="{{ $item['_qr_uri'] }}" style="width: {{ $qrMm }}mm; height: {{ $qrMm }}mm;" alt="QR">
                                                    @if(!empty($item['archive_code']))
                                                        <div style="font-size: 7pt; font-weight: bold; direction: ltr;">{{ $item['archive_code'] }}</div>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                        <!-- Footer Year & Box -->
                                        <table class="footer-table" style="border-top: 0.5mm solid {{ $t['border'] }};">
                                            <tr>
                                                <td style="width: 48%; padding-top: 2mm; padding-left: 1mm;">
                                                    <div class="year-badge" style="background: {{ $t['lightBg'] }}; color: {{ $t['text'] }}; border: 0.4mm solid {{ $t['border'] }}; font-size: {{ $fmt === 'spine-narrow' ? 11 : 13 }}pt;">
                                                        {{ $item['year'] ?? '' }}
                                                    </div>
                                                </td>
                                                <td style="width: 52%; padding-top: 2mm; padding-right: 1mm;">
                                                    <div class="box-badge" style="background: {{ $t['badgeBg'] }}; color: {{ $t['badgeText'] }}; border: 0.4mm solid {{ $t['border'] }}; font-size: {{ $fmt === 'spine-narrow' ? 9 : 11 }}pt;">
                                                        {{ $item['box_label'] ?? '' }}
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </td>
                    @endforeach
                    @for($empty = count($items); $empty < $cols; $empty++)
                        <td style="width: {{ $colWidthPct }}%;"></td>
                    @endfor
                </tr>
            </table>
        @elseif($fmt === 'cover-a5' || $fmt === 'cover-full')
            @php
                $boxHeight = $fmt === 'cover-a5' ? $halfH : $fullH;
                $titlePt = $fmt === 'cover-a5' ? 15 : 22;
                $detailsPt = $fmt === 'cover-a5' ? 9.5 : 11.5;
            @endphp
            @foreach($items as $item)
                @php
                    $t = $item['_theme'];
                    $lang = $item['language_mode'] ?? 'ar';
                    $isModern = ($item['style_theme'] ?? 'classic') === 'modern';
                    $location = implode(' ← ', array_filter([$item['room'] ?? null, $item['cabinet'] ?? null, $item['shelf'] ?? null]));
                    $dispLabel = match($item['final_disposition'] ?? 'conservation') {
                        'elimination' => 'إتلاف قانوني',
                        'tri' => 'فرز وانتقاء',
                        default => 'حفظ دائم',
                    };
                @endphp
                <div class="cut-box" style="margin-bottom: 3mm;">
                    <div class="{{ $isModern ? 'modern-outer' : 'outer-frame' }}" style="border-color: {{ $t['border'] }};">
                        <div class="{{ $isModern ? '' : 'inner-frame' }}" style="height: {{ $boxHeight }}mm; border-color: {{ $t['border'] }};">
                            <table style="width: 100%; border-collapse: collapse; border-bottom: 0.5mm solid {{ $t['border'] }}; padding-bottom: 2mm;">
                                <tr>
                                    <td style="width: 65%; vertical-align: top; text-align: right;">
                                        @if($lang !== 'fr')
                                            <div style="font-size: 9.5pt; font-weight: bold; line-height: 1.35;">{!! nl2br(e($item['header_ar'] ?? '')) !!}</div>
                                        @endif
                                        @if($lang === 'fr' || $lang === 'bi')
                                            <div style="font-size: 7.5pt; color: #334155; direction: ltr; text-align: left;">{!! nl2br(e($item['header_fr'] ?? '')) !!}</div>
                                        @endif
                                        @if(!empty($item['show_department']))
                                            <div style="margin-top: 1.5mm; font-size: 9pt; font-weight: bold; color: {{ $t['text'] }};">
                                                {{ $item['department_ar'] ?? '' }}
                                                @if($lang === 'bi' && !empty($item['department_fr']))
                                                    — {{ $item['department_fr'] }}
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td style="width: 35%; vertical-align: top; text-align: left;">
                                        <div style="background: {{ $t['badgeBg'] }}; color: {{ $t['badgeText'] }}; border: 0.4mm solid {{ $t['border'] }}; padding: 1.5mm 3mm; font-weight: bold; font-size: 10pt; text-align: center; margin-bottom: 1.5mm;">
                                            {{ $item['box_label'] ?? '' }}
                                        </div>
                                        <div style="background: {{ $t['lightBg'] }}; color: {{ $t['text'] }}; border: 0.4mm solid {{ $t['border'] }}; padding: 1mm 3mm; font-weight: bold; font-size: 9.5pt; text-align: center;">
                                            برسم سنة {{ $item['year'] ?? '' }}
                                        </div>
                                        @if(!empty($item['cote_archive']))
                                            <div style="font-size: 8pt; font-weight: bold; color: #334155; text-align: center; margin-top: 1mm;">
                                                Cote: {{ $item['cote_archive'] }}
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            <div class="banner" style="background: {{ $t['bg'] }}; color: {{ $t['bgText'] }}; border: 0.4mm solid {{ $t['border'] }}; font-size: {{ $titlePt }}pt; padding: 2.5mm;">
                                @if($lang !== 'fr')
                                    {{ $item['title_ar'] ?? '' }}
                                @endif
                                @if(($lang === 'fr' || $lang === 'bi') && !empty($item['title_fr']))
                                    @if($lang === 'bi')<br>@endif
                                    <span style="font-size: {{ $titlePt - 3 }}pt;">{{ $item['title_fr'] }}</span>
                                @endif
                            </div>

                            @if(!empty($item['details']))
                                <div class="details-box" style="background: {{ $t['lightBg'] }}; border-color: {{ $t['border'] }}; font-size: {{ $detailsPt }}pt;">
                                    {!! nl2br(e($item['details'])) !!}
                                </div>
                            @endif

                            <table style="width: 100%; border-collapse: collapse; margin-top: 3mm; border-top: 0.3mm solid #94a3b8; padding-top: 1.5mm;">
                                <tr>
                                    <td style="font-size: 8pt; color: #334155; vertical-align: middle;">
                                        @if($location)
                                            <div><strong>الموقع:</strong> {{ $location }}</div>
                                        @endif
                                        <div>
                                            <strong>المرجع:</strong> {{ $item['archive_code'] ?? ($item['cote_archive'] ?? '—') }}
                                            • <strong>الحفظ (DUA):</strong> {{ $item['retention_years'] ?? 10 }} سنة ({{ $dispLabel }})
                                        </div>
                                    </td>
                                    @if(!empty($item['_qr_uri']))
                                        <td style="width: 22mm; text-align: left; vertical-align: middle;">
                                            <img src="{{ $item['_qr_uri'] }}" style="width: 17mm; height: 17mm;" alt="QR">
                                        </td>
                                    @endif
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            @endforeach
        @else
            @php
                $wMm = max(25, min(200, (int) ($page['custom_width_mm'] ?? 90)));
                $hMm = max(25, min(285, (int) ($page['custom_height_mm'] ?? 130)));
                $cols = max(1, (int) floor(($printableWidthMm + 3) / ($wMm + 3)));
            @endphp
            <table class="sheet-table">
                @foreach(array_chunk($items, $cols) as $rowItems)
                    <tr>
                        @foreach($rowItems as $item)
                            @php $t = $item['_theme']; @endphp
                            <td class="sticker-cell" style="width: {{ $wMm }}mm;">
                                <div class="cut-box" style="width: {{ $wMm }}mm; height: {{ $hMm }}mm;">
                                    <div class="outer-frame" style="border-color: {{ $t['border'] }}; height: {{ max(20, $hMm - 4) }}mm;">
                                        <div class="header-text" style="font-size: 7.5pt; border-bottom: 0.3mm solid {{ $t['border'] }}; padding-bottom: 1mm;">
                                            {!! nl2br(e($item['header_ar'] ?? '')) !!}
                                        </div>
                                        <div class="banner" style="background: {{ $t['bg'] }}; color: {{ $t['bgText'] }}; border: 0.3mm solid {{ $t['border'] }}; font-size: 8pt;">
                                            {{ $item['department_ar'] ?? '' }}
                                        </div>
                                        <div class="title-ar" style="font-size: 11pt; margin: 2mm 0;">{{ $item['title_ar'] ?? '' }}</div>
                                        @if(!empty($item['details']))
                                            <div style="font-size: 7.5pt; text-align: right;">{!! nl2br(e($item['details'])) !!}</div>
                                        @endif
                                        @if(!empty($item['_qr_uri']))
                                            <div style="text-align: center; margin-top: 1.5mm;">
                                                <img src="{{ $item['_qr_uri'] }}" style="width: 12mm; height: 12mm;" alt="QR">
                                            </div>
                                        @endif
                                        <div style="margin-top: 2mm; font-size: 8pt; font-weight: bold; text-align: center; border-top: 0.3mm solid {{ $t['border'] }}; padding-top: 1mm;">
                                            {{ $item['year'] ?? '' }} • {{ $item['box_label'] ?? '' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
@endforeach
</body>
</html>
