@php
    $logoPath = $sticker['qr_logo_path'] ?? null;
    $logoUrl = array_key_exists('logo_url', $sticker)
        ? $sticker['logo_url']
        : ($logoPath ? (\Illuminate\Support\Str::startsWith($logoPath, ['http://', 'https://', 'uploads/']) ? (str_starts_with($logoPath, 'uploads/') ? asset($logoPath) : $logoPath) : asset('storage/'.$logoPath)) : null);
    $elementStyle = function ($key) use ($sticker) {
        $e = $sticker['elements'][$key] ?? [];
        return 'translate:'.(float)($e['x'] ?? 0).'mm '.(float)($e['y'] ?? 0).'mm;scale:'.(float)($e['sx'] ?? 1).' '.(float)($e['sy'] ?? 1).';rotate:'.(float)($e['r'] ?? 0).'deg;'.(array_key_exists('visible', $e) && !$e['visible'] ? 'display:none;' : '');
    };
    if (empty($sticker['headline_customized']) && $restaurant->isMenuOnly() && ($sticker['card_purpose'] ?? 'table') !== 'information' && in_array(strtoupper(trim($scanText ?? '')), ['SCAN TO ORDER', 'SCAN TO VIEW MENU'], true)) $scanText = 'SCAN FOR MENU';
    $locationLabel = $locationLabel ?? (($table ?? null)?->displayLabel());
    if ($restaurant->isMenuOnly() || in_array(($sticker['card_purpose'] ?? null), ['information','review'], true)) $locationLabel = null;
@endphp
<article data-purpose="{{ preg_match('/room service/i', $sticker['menu_name'] ?? '') ? 'room' : ($sticker['card_purpose'] ?? 'table') }}" class="{{ ($sticker['card_purpose'] ?? null) === 'review' ? 'is-review ' : '' }}signature-card{{ ($sticker['orientation'] ?? 'portrait') === 'landscape' ? ' is-landscape' : '' }}" style="--card-size-scale:{{ match($sticker['card_size'] ?? 'large') {'small' => 0.666667, 'medium' => 0.833333, default => 1} }};@if(($sticker['logo_backing'] ?? 'match') !== 'match')--logo-backing:{{ $sticker['logo_backing'] }};@endif --qr-bg:{{ $sticker['qr_background_color'] ?? $sticker['background_color'] }};--card-bg:{{ $sticker['background_color'] }};--card-text:{{ $sticker['text_color'] }};@foreach(['title','kicker','hint','location'] as $part)@if(($sticker[$part.'_color'] ?? 'match') !== 'match')--{{ $part }}-color:{{ $sticker[$part.'_color'] }};@endif @endforeach --card-border:{{ $sticker['border_color'] }};--card-accent:{{ $sticker['accent_color'] }};--logo-size:{{ $sticker['logo_size'] }}mm;--logo-half-height:{{ ($sticker['logo_size'] ?? 24) / 2 }}mm;--logo-width:{{ $sticker['logo_width'] ?? 53 }}mm;--logo-half-width:{{ ($sticker['logo_width'] ?? 53) / 2 }}mm;--logo-x:{{ $sticker['logo_x'] ?? 37 }}mm;--logo-y:{{ $sticker['logo_y'] ?? 18 }}mm;--heading-x:{{ $sticker['heading_x'] ?? 0 }}mm;--heading-y:{{ $sticker['heading_y'] ?? 0 }}mm;--kicker-x:{{ $sticker['kicker_x'] ?? 0 }}mm;--kicker-y:{{ $sticker['kicker_y'] ?? 0 }}mm;--title-x:{{ $sticker['title_x'] ?? 0 }}mm;--title-y:{{ $sticker['title_y'] ?? 0 }}mm;--location-x:{{ $sticker['location_x'] ?? 0 }}mm;--location-y:{{ $sticker['location_y'] ?? 0 }}mm;--scan-x:{{ $sticker['scan_x'] ?? 0 }}mm;--scan-y:{{ $sticker['scan_y'] ?? -3 }}mm;--frame-x:{{ $sticker['frame_x'] ?? 0 }}mm;--frame-y:{{ $sticker['frame_y'] ?? 0 }}mm;--hint-x:{{ $sticker['hint_x'] ?? 0 }}mm;--hint-y:{{ $sticker['hint_y'] ?? 0 }}mm;--footer-x:{{ $sticker['footer_x'] ?? 0 }}mm;--footer-y:{{ $sticker['footer_y'] ?? 0 }}mm;--footer-scale:{{ ($sticker['footer_size'] ?? 100) / 100 }};--text-size:{{ $sticker['text_size'] }}pt;--qr-size:{{ $sticker['qr_size'] }}mm;--detail-size:{{ $sticker['detail_size'] }}pt;--art-opacity:{{ $sticker['art_opacity'] / 100 }};">
    @if(!empty($sticker['background_url']) || !empty($editorPreview))
        <img class="signature-background" @if(!empty($sticker['background_url'])) src="{{ $sticker['background_url'].(!empty($sticker['svg_palette']) && $sticker['svg_palette'] !== 'original' ? '?palette='.rawurlencode($sticker['svg_palette']) : '') }}" @else hidden @endif alt="" data-print-resource>
    @endif
    @if((empty($sticker['background_required']) && empty($sticker['background_url'])) || !empty($editorPreview))
    <svg class="signature-art" data-layer="art" @if(!empty($sticker['background_url']) || !empty($sticker['background_required'])) style="display:none" @else style="{{ $elementStyle('art') }}" @endif viewBox="{{ ($sticker['orientation'] ?? 'portrait') === 'landscape' ? '0 0 560 297' : '0 0 297 560' }}" preserveAspectRatio="none" aria-hidden="true">
        <g class="signature-artwork-landscape" @if(($sticker['orientation'] ?? 'portrait') !== 'landscape') style="display:none" @endif>
            <path d="M0 0H560V297H0Z" fill="var(--card-accent)"/>
            <path d="M0 0H428C347 36 307 96 335 158S370 267 310 297H0Z" fill="var(--card-border)"/>
            <path d="M0 0H407C340 39 302 98 330 158S363 269 291 297H0Z" fill="var(--card-bg)"/>
            <path d="M0 0H130Q44 13 0 80Z" fill="var(--card-border)"/>
            <path d="M0 0H109Q38 13 0 70Z" fill="var(--card-accent)"/>
        </g>
        <g class="signature-artwork-portrait" @if(($sticker['orientation'] ?? 'portrait') !== 'portrait') style="display:none" @endif>
            <path d="M0 0H297V560H0Z" fill="var(--card-bg)"/>
            <path d="M0 0H297V8C225 3 179 8 129 14S44 25 0 32Z" fill="var(--card-border)"/>
            <path d="M0 0H297V4C225 0 178 4 128 10S44 21 0 27Z" fill="var(--card-accent)"/>
            <path d="M-3 324C89 361 204 267 300 332V564H-3Z" fill="var(--card-accent)" stroke="var(--card-border)" stroke-width="4"/>
        </g>
    </svg>
    @endif
    <div class="signature-logo-slot" aria-hidden="true"></div>
    <div class="signature-logo-wrap">
        @if($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $restaurant->name }} logo" class="signature-logo" data-layer="logo" style="{{ $elementStyle('logo') }}" data-print-resource>@endif
        <span class="logo-resize-handle no-print" data-resize="width" title="Drag to resize logo width" aria-label="Drag to resize logo width"></span>
        <span class="logo-resize-handle no-print" data-resize="height" title="Drag to resize logo height" aria-label="Drag to resize logo height"></span>
        <span class="logo-resize-handle no-print" data-resize="both" title="Drag to resize logo width and height" aria-label="Drag to resize logo width and height"></span>
    </div>
    <div class="signature-heading">
        <p class="signature-kicker" data-layer="kicker_text" style="{{ $elementStyle('kicker_text') }}"><span class="signature-kicker-cross" data-layer="cross" style="{{ $elementStyle('cross') }}" aria-hidden="true">＋</span><span class="signature-kicker-line" aria-hidden="true"></span><span class="signature-kicker-text">{{ array_key_exists('kicker_text', $sticker) ? $sticker['kicker_text'] : ($sticker['menu_name'] ?? 'AT YOUR SERVICE') }}</span><span class="signature-kicker-line" aria-hidden="true"></span></p>
        <div class="signature-purpose-icon" data-layer="stars" style="{{ $elementStyle('stars') }}" aria-hidden="true">
            <svg viewBox="0 0 32 32" fill="currentColor" fill-rule="evenodd">
                @include('restaurant.tables.reference-icons')
            </svg>
        </div>
        <p class="signature-title" data-layer="title" style="{{ $elementStyle('title') }}">{{ $scanText }}</p>
        <p class="signature-hint" data-layer="hint" style="{{ $elementStyle('hint') }}">{{ $sticker['hint_text'] ?? '' }}</p>
    </div>
    @if(!empty($locationLabel) || (!empty($editorPreview) && !$restaurant->isMenuOnly()))
    <p class="signature-location" @if(empty($locationLabel)) hidden @endif data-layer="location" style="{{ $elementStyle('location') }}">@php($labelParts = preg_split('/\s+(?=\S+$)/u', trim($locationLabel ?? ''), 2))<span>{{ $labelParts[0] }}</span>@if(isset($labelParts[1]))<strong>{{ $labelParts[1] }}</strong>@endif</p>@endif
    <div class="signature-scan">
        <div class="signature-frame" data-layer="frame" style="{{ $elementStyle('frame') }}">
            <img src="{{ $qrImage }}" alt="QR code" width="500" height="500" data-print-resource>
        </div>
    </div>
    <div class="signature-footer" data-layer="footer" style="{{ $elementStyle('footer') }}"><img src="{{ asset('logo/zemtab-pantone-1795-c-icon-text-transparent.png') }}" alt="ZemTab" data-print-resource></div>
</article>
