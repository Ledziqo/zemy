@include('restaurant.tables.card-style')
@php
    $fallbackLogoPath = $sticker['qr_logo_path'] ?? null;
    $fallbackLogoUrl = $fallbackLogoPath ? (\Illuminate\Support\Str::startsWith($fallbackLogoPath, ['http://', 'https://', 'uploads/']) ? (str_starts_with($fallbackLogoPath, 'uploads/') ? asset($fallbackLogoPath) : $fallbackLogoPath) : asset('storage/'.$fallbackLogoPath)) : null;
    $fallbackRestaurantLogoPath = $restaurant->logo_path;
    $fallbackRestaurantLogoUrl = $fallbackRestaurantLogoPath ? (\Illuminate\Support\Str::startsWith($fallbackRestaurantLogoPath, ['http://', 'https://', 'uploads/']) ? (str_starts_with($fallbackRestaurantLogoPath, 'uploads/') ? asset($fallbackRestaurantLogoPath) : $fallbackRestaurantLogoPath) : asset('storage/'.$fallbackRestaurantLogoPath)) : null;
    if (!isset($qrCardDesigns)) {
        $qrCardDesigns = [];
        foreach (['table' => ($restaurant->isMenuOnly() ? 'SCAN FOR MENU' : 'SCAN TO ORDER'), 'room' => 'SCAN FOR ROOM SERVICE', 'information' => 'SCAN FOR INFORMATION'] as $type => $text) {
            $variants = [];
            foreach (['portrait', 'landscape'] as $orientation) {
                $variants[$orientation] = array_merge($sticker, ['orientation' => $orientation, 'scan_text' => $sticker[$type.'_scan_text'] ?? $text, 'logo_url' => $fallbackLogoUrl, 'restaurant_logo_url' => $fallbackRestaurantLogoUrl]);
            }
            $qrCardDesigns[$type] = ['preferred_orientation' => $sticker['orientation'] ?? 'portrait', 'orientations' => $variants];
        }
    }
    $previewCards = $previewCards ?? ['table' => ['qr' => $previewQr ?? null, 'label' => $previewTable?->displayLabel() ?? 'Table 1'], 'room' => ['qr' => $previewQr ?? null, 'label' => 'Room 204']];
    $requestedDesignType = old('design_type', $designType ?? 'table');
    $designType = in_array($requestedDesignType, ['table', 'room', 'information', 'review'], true) ? $requestedDesignType : 'table';
    $designOrientation = old('orientation', $designOrientation ?? $sticker['orientation'] ?? 'portrait');
    $designOrientation = in_array($designOrientation, ['portrait', 'landscape'], true) ? $designOrientation : 'portrait';
    $sticker = $qrCardDesigns[$designType]['orientations'][$designOrientation] ?? $sticker;
    $needsBackground = !empty($sticker['background_required']) && empty($sticker['background_url']);
@endphp
<style>
.qr-studio{margin-bottom:28px;border:1px solid #8884;border-radius:16px;overflow:hidden}.qr-studio > summary{list-style:none;cursor:pointer}.qr-studio > summary::-webkit-details-marker{display:none}.qr-studio > summary:after{content:'＋';float:right;font-size:24px;font-weight:400;line-height:1}.qr-studio[open] > summary:after{content:'−'}
.qr-studio-head{padding:22px;border-bottom:1px solid #8884}.qr-studio-head h2{font-size:22px;font-weight:800;margin:0}.qr-studio-head p{margin:6px 0 0;opacity:.75;font-size:14px}
.qr-studio-body{display:grid;grid-template-columns:minmax(0,1fr) minmax(330px,550px);gap:28px;padding:24px}
.qr-studio-toolbar{grid-column:1/-1;display:flex;align-items:center;gap:10px;flex-wrap:wrap}.qr-studio-toolbar select{border:1px solid #8886;border-radius:8px;padding:10px;min-width:12rem}.qr-studio-links{display:flex;gap:12px;flex-wrap:wrap}.qr-studio-links a{text-decoration:underline}.qr-studio-links [hidden]{display:none}.qr-advanced{margin:12px 0;padding:12px;border:1px solid #8886;border-radius:8px}.qr-advanced summary{cursor:pointer;font-weight:700}.qr-advanced[open] summary{margin-bottom:12px}
.qr-studio fieldset{margin:0 0 22px;padding:0;border:0}.qr-studio legend{font-size:12px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;margin-bottom:12px}
.qr-controls{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.qr-studio label{display:block;font-size:13px}.qr-studio input[type=color]{width:100%;height:38px;cursor:pointer;margin-top:6px;border:1px solid #8885;border-radius:6px;background:transparent}
.qr-studio input[type=range]{width:100%;margin-top:10px;accent-color:#d22630}.qr-studio input[type=text]{display:block;width:100%;margin-top:6px;padding:10px;border:1px solid #8886;border-radius:6px;background:transparent;color:inherit}
.qr-presets{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}.qr-presets button,.qr-preview select,.qr-reset{padding:8px 12px;border:1px solid #8886;border-radius:7px;background:transparent;color:inherit;cursor:pointer}
.qr-orientation{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.qr-orientation label{display:flex;align-items:center;gap:10px;padding:12px;border:1px solid #8886;border-radius:9px;cursor:pointer}.qr-orientation input{width:auto;accent-color:#d22630}.qr-orientation span{display:grid;gap:3px}.qr-orientation small{font-size:11px;opacity:.7}
.qr-studio select[name="card_size"]{display:block;width:100%;margin-top:7px;padding:10px;border:1px solid #8886;border-radius:7px;background:transparent;color:inherit}
.qr-preview{background:#d9d9d6;border-radius:12px;padding:20px 12px;color:#171717;align-self:start;display:flex;flex-direction:column;align-items:center;gap:14px;max-width:100%;overflow-x:auto}.qr-preview.is-landscape{align-items:flex-start}.qr-preview select{background:white}.qr-preview > p{font-size:12px;text-align:center;margin:0}.qr-preview-location{max-width:290px;padding:8px 12px;border:1px solid #17171733;border-radius:7px;background:#fff8;font-weight:600}.qr-save{background:#d22630;color:#fff;border:0;border-radius:8px;padding:12px 18px;font-weight:700;cursor:pointer}.qr-notice{font-size:12px;opacity:.75;margin:12px 0}
.qr-preview-workspace{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:12px;max-width:100%}.qr-preview-workspace[hidden]{display:none}.qr-preview-workspace .qr-nudge{flex:0 0 auto;margin:0;padding:10px;background:#fff8;border-radius:8px}
@media(max-width:1000px){.qr-studio-body{grid-template-columns:1fr}.qr-preview{width:100%}}@media(max-width:480px){.qr-studio-body{padding:12px}.qr-controls{grid-template-columns:1fr}.qr-preview{padding:12px 0;overflow:auto}}
#qr-sync-from-dialog{background:#fff;color:#171717;font:16px/1.5 Arial,Helvetica,sans-serif;color-scheme:light}
#qr-sync-from-dialog h3{font-size:20px;font-weight:700;color:#171717}
#qr-sync-from-dialog label{font-size:14px;font-weight:600;color:#171717}
#qr-sync-from-dialog select,#qr-sync-from-dialog option{background:#fff;color:#171717;font-size:16px;font-weight:400;opacity:1}
#qr-sync-from-dialog select{border:1px solid #8b929c;border-radius:8px;min-height:44px}
#qr-sync-from-dialog p{color:#454b55;font-size:14px;text-align:left}
#qr-sync-from-dialog .qr-reset{background:#fff;color:#171717;border-color:#8b929c}
#qr-sync-from-dialog::backdrop{background:rgb(0 0 0 / .55)}
#qr-background-dialog{width:min(90vw,420px);padding:24px;border:1px solid #8886;border-radius:14px;background:#fff;color:#171717}
#qr-background-dialog::backdrop{background:rgb(0 0 0 / .55)}

.qr-studio{background:#fff;color:#20232b;border-color:#e1e4ea;box-shadow:0 8px 32px #20232b08}
.qr-studio-body{grid-template-columns:minmax(0,1fr) 340px;gap:0;padding:0}
.qr-studio-toolbar{padding:18px 22px;background:#fff;border-bottom:1px solid #e5e7eb}
.qr-studio-links{margin-left:auto}.qr-studio-links a{color:#ac1030;text-decoration:none;font-size:13px}
.qr-studio-inspector{grid-column:2;grid-row:2;padding:22px;border-left:1px solid #e5e7eb;max-height:calc(100vh - 150px);overflow:auto;position:sticky;top:20px}
.qr-studio-inspector>h3{font-size:20px;font-weight:800;margin:0 0 20px}
.qr-preview,.qr-preview.is-landscape{grid-column:1;grid-row:2;min-height:650px;width:100%;border-radius:0;padding:28px 18px;align-items:center;background:#f4f5f7 radial-gradient(#cfd3db 1px,transparent 1px);background-size:18px 18px}
.qr-preview-workspace{width:100%;gap:20px;transform-origin:0 0}
.qr-preview.is-navigable{overflow:hidden;cursor:grab;touch-action:pan-y}
.qr-preview.is-panning{cursor:grabbing;user-select:none}
.qr-preview.is-navigable.pan-locked{cursor:default}
.qr-preview.pan-locked [data-layer]{cursor:move}
#qr-design-form[data-uploaded-artwork] .signature-art,
#qr-design-form[data-needs-background] .signature-art{display:none!important}
.qr-preview .qr-view-controls{flex-wrap:wrap;justify-content:center}
.qr-studio .qr-view-controls [data-pan-lock][aria-pressed=true]{background:#fff0f3;border-color:#efbac5;color:#ad092a}
.qr-controls label[hidden],.qr-view-controls[hidden]{display:none}
.qr-view-controls{align-self:center;z-index:2;display:flex;align-items:center;gap:8px;background:#f4f5f7;padding:4px;border-radius:8px;cursor:default}
.qr-preview .qr-nudge{background:#fff;border:1px solid #dfe2e8}
.qr-studio .qr-advanced{background:#fff;border:1px solid #e1e4ea;border-radius:12px;padding:14px}
.qr-studio label{line-height:1.5}.qr-studio-inspector>label{margin-bottom:15px}
.qr-studio input[type=text],.qr-studio input[type=number],.qr-studio select{background:#fff;color:#20232b;border:1px solid #d6d9e0;border-radius:8px;padding:10px;max-width:100%}
.qr-studio .qr-save{background:#bd082c;border-radius:9px}.qr-studio .qr-reset{background:#fff;color:#303541;border-color:#d6d9e0}
.qr-orientation label:has(input:checked){background:#fff0f3;border-color:#bd082c;color:#a30828}
.qr-studio .qr-notice{line-height:1.6;color:#626a78;opacity:1}
@media(max-width:800px){.qr-studio-body{display:flex;flex-direction:column}.qr-studio-toolbar{width:100%}.qr-preview{order:1;min-height:360px}.qr-studio-inspector{order:2;width:100%;position:static;max-height:none;border:0}.qr-studio-links{margin-left:0}}
.qr-card-picker{display:flex;flex:1 0 100%;gap:8px;overflow-x:auto;border-bottom:1px solid #e5e7eb}
.qr-card-picker[hidden],.qr-studio-toolbar [hidden]{display:none}
.qr-card-picker a{flex:none;display:flex;align-items:center;gap:9px;padding:12px 16px;margin-bottom:4px;border:0;border-radius:8px;background:#fff;color:#20232b;font-weight:700;cursor:pointer}
.qr-card-picker a[aria-current=true]{background:#fff0f3;color:#ad0b2e;box-shadow:inset 0 -3px #bd082c}
.qr-card-picker a:focus-visible{outline:2px solid #bd082c;outline-offset:-3px}
.qr-studio-body[data-needs-background] .qr-studio-inspector > :not(.qr-background-control):not([role="alert"]),.qr-studio-body[data-needs-background] #qr-sync-from,.qr-studio-body[data-needs-background] #qr-sync-all,.qr-studio-body[data-needs-background] .qr-view-controls{display:none}
.qr-background-control{margin-bottom:16px}
</style>
<section class="qr-studio">
@php
    $designSaveUrl = \Illuminate\Support\Facades\Route::has('restaurant.tables.design') ? route('restaurant.tables.design', [], false) : '/restaurant/tables/qr/design';
@endphp
<form method="post" action="{{ $designSaveUrl }}" id="qr-design-form" class="qr-studio-body" @if($needsBackground) data-needs-background @endif @if(!empty($sticker['background_url'])) data-uploaded-artwork @endif enctype="multipart/form-data">
@csrf @method('PATCH')
@if(isset($selectedMenu))
<input type="hidden" name="menu_id" value="{{ $restaurant->isMenuOnly() || request()->filled('menu_id') ? $selectedMenu->id : '' }}">
@endif
<input type="hidden" name="design_type" id="qr-design-type-value" value="{{ $designType }}">
<input type="hidden" name="qr_background_color" value="{{ old('qr_background_color',$sticker['qr_background_color']) }}">
@php
    $studioCards = [];
    $menuContext = $restaurant->isMenuOnly() || request()->filled('menu_id');
    $hasCustomMenuCard = !$restaurant->isMenuOnly() && $restaurant->menus()->whereNotNull('qr_design')->exists();
    $addStudioCard = function ($value, $label, $query = [], $icon = '▦') use (&$studioCards) {
        $studioCards[$value] = ['label' => $label, 'url' => route('restaurant.tables.index', $query), 'icon' => $icon];
    };
    if (!$menuContext) {
        $addStudioCard('table', 'Table cards');
        $addStudioCard('room', 'Room cards', ['card' => 'room'], '♨');
    }
    // Full hotel accounts edit their standard table and room cards here.
    // A standalone menu card is an optional, explicitly selected layout.
    if ($menuContext || request()->filled('menu_id') || $hasCustomMenuCard) {
        foreach ($restaurant->menus()->get() as $cardMenu) {
            $key = $menuContext && ($selectedMenu->id ?? null) === $cardMenu->id ? 'table' : 'menu_'.$cardMenu->id;
            $addStudioCard($key, $cardMenu->name.($menuContext ? '' : ' · Menu'), ['menu_id' => $cardMenu->id], stripos($cardMenu->name, 'room service') !== false ? '♨' : '▦');
        }
    }
    if (!$restaurant->isMenuOnly() && request()->filled('menu_id')) {
        $addStudioCard('studio_table', 'Table cards');
        $addStudioCard('studio_room', 'Room cards', ['card' => 'room'], '♨');
    }
    $cardContext = $menuContext && isset($selectedMenu) ? ['menu_id' => $selectedMenu->id] : [];
    if ($restaurant->informationCardEnabled()) {
        $addStudioCard('information', 'Hotel information', $cardContext + ['card' => 'information'], 'ⓘ');
    }
    if ($restaurant->reviewCardEnabled()) {
        $addStudioCard('review', 'Guest reviews', $cardContext + ['card' => 'review'], '☆');
    }
@endphp
<div class="qr-studio-toolbar">
<select id="qr-preview-type" aria-label="Choose card type to edit" hidden>
@foreach($studioCards as $value => $studioCard)
<option value="{{ $value }}" data-menu-url="{{ $studioCard['url'] }}" @selected($designType === $value)>{{ $studioCard['label'] }}</option>
@endforeach
</select>
<nav class="qr-card-picker" aria-label="Choose card type to edit">
@foreach($studioCards as $value => $studioCard)
<a href="{{ $studioCard['url'] }}" data-card-value="{{ $value }}" @if($designType === $value) aria-current="true" @endif>
<span aria-hidden="true">{{ $studioCard['icon'] }}</span>{{ $studioCard['label'] }}
</a>
@endforeach
</nav>
<button type="submit" name="sync_to_all" value="1" class="qr-save" id="qr-sync-all">Sync to all</button>
<button type="button" class="qr-reset" id="qr-sync-from">Sync from other</button>
<button type="button" class="qr-reset" id="qr-open-background">Upload design</button>
<button type="submit" name="remove_qr_background" value="1" class="qr-reset" id="qr-remove-background" formnovalidate>Remove uploaded design</button>
<button type="submit" name="reset_legacy_qr_layout" value="1" class="qr-reset" id="qr-reset-legacy-layout" formnovalidate>Reset this hotel’s saved card design</button>
<dialog id="qr-background-dialog" aria-labelledby="qr-background-title">
    <h3 class="mb-2 text-lg font-bold" id="qr-background-title">Upload your design</h3>
    <label>Background artwork (static SVG only)<input type="file" name="qr_background" accept=".svg,image/svg+xml" class="mt-2 block w-full"></label>
    @error('qr_background')<p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
    <p class="qr-notice" id="qr-background-dimensions">Illustrator artboard {{ $designOrientation === 'portrait' ? '75 × 140 mm' : '140 × 75 mm' }}. Background artwork only, up to 2 MB.</p>
    <p class="qr-notice">Applies to every card in the selected orientation at this hotel.</p>
    <div class="flex flex-wrap gap-2">
        <button type="submit" name="upload_qr_background" value="1" formnovalidate class="qr-save" id="qr-background-upload">{{ empty($sticker['background_url']) ? 'Upload background' : 'Replace background' }}</button>
        <button type="button" class="qr-reset" id="qr-close-background">Cancel</button>
    </div>
</dialog>
<div class="qr-studio-links">
@if(isset($selectedMenu) && ($restaurant->isMenuOnly() || request()->filled('menu_id')))
<a data-studio-action="table" @if($designType !== 'table') hidden @endif href="{{ $selectedMenu->publicUrl() }}" target="_blank" rel="noopener">Open menu</a>
@endif
@if($restaurant->reviewCardEnabled())
<a data-studio-action="review" @if($designType !== 'review') hidden @endif href="{{ route('reviews.show',$restaurant->slug) }}" target="_blank" rel="noopener">Open review page</a>
<a data-studio-action="review" @if($designType !== 'review') hidden @endif href="{{ route('restaurant.reviews.index') }}">View guest reviews</a>
@endif
</div>
</div>
<div class="qr-studio-inspector">
<h3>Card settings</h3><details class="qr-editor-controls qr-advanced"><summary>Element controls</summary>
<label>Selected element<select id="qr-layer"></select></label>
<button type="button" id="qr-find-zemtab-pill" class="qr-reset">Find / restore ZemTab pill</button>
<p>If the pill was moved off the card, restore brings it back and selects it so you can position it.</p>
<div class="qr-controls">
<label>Width %<input id="qr-layer-width" type="number" min="2" max="2000" step="1"></label>
<label>Height %<input id="qr-layer-height" type="number" min="2" max="2000" step="1"></label>
</div>
<label>Rotation °<input id="qr-layer-rotation" type="number" min="-360" max="360" step="1" value="0"></label>
<button type="button" id="qr-layer-reset" class="qr-reset">Reset selected element</button>
<button type="button" id="qr-layer-delete" class="qr-reset">Hide selected element</button>

<p>Drag an element to move it. Use the top handle or rotation control to turn it. Side handles resize width or height; the corner keeps the proportions.</p>
</details>
@if($errors->any())<p role="alert" class="mb-4 text-red-500">{{ $errors->first() }}</p>@endif
@unless(\Illuminate\Support\Facades\Route::has('qr.card-background'))
    <p role="alert" class="mb-4 text-red-700">Card backgrounds are temporarily unavailable. Ask a platform admin to clear the route cache in /setup.</p>
@endunless
<fieldset class="qr-background-control"><legend>Orientation</legend>
<div class="qr-orientation" role="radiogroup" aria-label="Card orientation">
<label><input type="radio" name="orientation" value="portrait" @checked($designOrientation === 'portrait')><span><strong>Portrait</strong><small>Tall card layout</small></span></label>
<label><input type="radio" name="orientation" value="landscape" @checked($designOrientation === 'landscape')><span><strong>Landscape</strong><small>Wide card layout</small></span></label>
</div><p class="qr-notice">{{ $restaurant->isMenuOnly() ? 'Choose the orientation for your shared menu card.' : 'Choose this independently for table/lobby cards and room cards. The setup pack follows each type’s saved orientation.' }}</p></fieldset>
<fieldset><legend>Card size</legend>
<label>Printed size for this layout<select name="card_size" required>
<option value="small" @selected(($sticker['card_size'] ?? 'large') === 'small')>Small · 50 × 93 mm</option>
<option value="medium" @selected(($sticker['card_size'] ?? 'large') === 'medium')>Medium · 62.5 × 116.7 mm</option>
<option value="large" @selected(($sticker['card_size'] ?? 'large') === 'large')>Large · 75 × 140 mm (current)</option>
</select></label><p class="qr-notice">Landscape cards use the same sizes rotated. Large keeps the current print size, including the existing landscape enlargement.</p></fieldset>
<label class="qr-headline-editor">Small text above headline (optional)<input type="text" name="kicker_text" maxlength="100" value="{{ old('kicker_text', array_key_exists('kicker_text', $sticker) ? $sticker['kicker_text'] : ($sticker['menu_name'] ?? 'AT YOUR SERVICE')) }}" placeholder="Leave blank to hide this text"></label>
<label class="qr-headline-editor">Card headline<input type="text" name="scan_text" required maxlength="40" value="{{ old('scan_text',$sticker['scan_text'] ?? $sticker[$designType.'_scan_text'] ?? '') }}" placeholder="e.g. SCAN FOR MENU"></label>
<label>Supporting text<input type="text" name="hint_text" required maxlength="80" value="{{ old('hint_text', $sticker['hint_text'] ?? ($designType === 'review' ? 'How was your experience?' : 'Scan. Tap. Enjoy.')) }}"></label>
<details class="qr-advanced">
<summary>Text colors</summary>
<label>Default text color<input type="color" name="text_color" value="{{ old('text_color', $sticker['text_color']) }}"></label>
<div class="qr-controls">
@foreach(['title_color'=>'Headline', 'kicker_color'=>'Small text above headline', 'hint_color'=>'Supporting text', 'location_color'=>'Room / table number'] as $key=>$label)
<div>
<label>{{ $label }}<input type="color" data-text-picker="{{ $key }}"></label>
<input type="hidden" name="{{ $key }}" value="{{ old($key, $sticker[$key] ?? 'match') }}">
<button type="button" class="qr-reset" data-text-reset="{{ $key }}">{{ $key === 'location_color' ? 'Use border color' : 'Use default' }}</button>
</div>
@endforeach
</div>
</details>
<button class="qr-save" id="qr-design-save">Save {{ $designOrientation }} {{ $designType === 'information' ? 'information' : ($restaurant->isMenuOnly() ? 'menu' : $designType) }} card design</button> <button type="button" class="qr-reset" id="qr-design-reset">Reset this layout</button>
<details class="qr-advanced" open>
<summary>QR appearance</summary>
<div class="qr-controls">
@foreach(['qr_module_shape' => ['Pattern shape', ['square' => 'Square', 'rounded' => 'Rounded', 'dots' => 'Dots']], 'qr_corner_shape' => ['Corner shape', ['square' => 'Square', 'rounded' => 'Rounded square', 'circle' => 'Circle']]] as $key => [$label, $options])
<label>{{ $label }}
<select name="{{ $key }}">
@foreach($options as $value => $caption)
<option value="{{ $value }}" @selected(old($key, $sticker[$key] ?? 'square') === $value)>{{ $caption }}</option>
@endforeach
</select>
</label>
@endforeach
<label>Pattern color<input type="color" name="qr_color" value="{{ old('qr_color', $sticker['qr_color']) }}"></label>
@foreach(['qr_corner_ring' => 'Corner ring color', 'qr_corner_center' => 'Corner center color', 'logo_backing' => 'ZemTab logo backing', 'center_backing' => 'QR center logo backing'] as $key => $label)
<div>
<label>{{ $label }}<input type="color" data-qr-color-for="{{ $key }}"></label>
<input type="hidden" name="{{ $key }}" value="{{ old($key, $sticker[$key] ?? 'match') }}">
<label><input type="checkbox" data-qr-match-for="{{ $key }}" @checked(old($key, $sticker[$key] ?? 'match') === 'match')> {{ str_ends_with($key, '_backing') ? 'Match QR background' : 'Match pattern color' }}</label>
</div>
@endforeach
</div>
<button type="submit" name="apply_qr_appearance_to_all" value="1" formnovalidate class="qr-reset mt-4">Sync QR appearance to all</button>
<p class="qr-notice">Applies the QR pattern, corners and logo backings to every card in both orientations.</p>
</details>
<details class="qr-advanced"><summary>Appearance and logo</summary>
<fieldset><legend>Colors</legend>
<input type="hidden" name="svg_palette" value="{{ old('svg_palette', $sticker['svg_palette'] ?? 'original') }}">
<div data-svg-panel hidden>
 <strong>Artwork colours</strong>
 <div class="qr-controls" data-svg-swatches></div>
 <button type="button" class="qr-reset" data-svg-reset>Restore artwork colours</button>
</div>
<div class="qr-presets"><button type="button" data-palette="signature">Signature</button><button type="button" data-palette="forest">Forest & cream</button><button type="button" data-palette="midnight">Midnight & gold</button><button type="button" data-palette="brand">Venue brand</button></div>
<div class="qr-controls">
@foreach(['background_color'=>'Card background','accent_color'=>'Abstract artwork','border_color'=>'Border & fine lines'] as $key=>$label)
<label><span data-label="{{ $key }}">{{ $label }}</span><input type="color" name="{{ $key }}" value="{{ old($key,$sticker[$key]) }}"></label></label>
@endforeach
</div></fieldset>
<button type="submit" name="apply_colors_to_all" value="1" formnovalidate class="qr-reset" id="qr-save-colors-all">Save these colours to all card layouts</button>
<p class="qr-notice">Applies to every menu and card in both orientations. Positions, sizes, text, and artwork shapes stay independent.</p>
<fieldset><legend>Size and detail</legend><div class="qr-controls">
@foreach(['logo_size'=>['Logo height',1,200,'mm'],'logo_width'=>['Logo width',1,200,'mm'],'text_size'=>['Headline size',14,22,'pt'],'qr_size'=>['QR size',38,50,'mm'],'detail_size'=>['Small text',6,9,'pt'],'footer_size'=>['Powered-by size',50,200,'%'],'art_opacity'=>['Artwork intensity',10,100,'%']] as $key=>[$label,$min,$max,$unit])
<label>{{ $label }} <output data-value="{{ $key }}"></output><input type="range" name="{{ $key }}" min="{{ $min }}" max="{{ $max }}" step="1" value="{{ old($key,$sticker[$key]) }}" data-unit="{{ $unit }}"></label>
@endforeach
</div></fieldset>
<fieldset><legend>Logo</legend>
<label class="qr-logo-upload">Insert a logo for the QR cards<input type="file" name="qr_logo" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="mt-2 block w-full rounded-md border border-zem-border bg-zem-bg px-3 py-2"></label>
<label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_qr_logo" value="1"> Remove the custom QR logo and use the hotel logo again</label>
<p class="qr-notice">The uploaded logo replaces the current logo on printed QR cards only. It does not change the hotel’s main logo. PNG, JPG, WEBP, or SVG up to 4 MB.</p>
</fieldset>
</details>
@foreach(['logo_x'=>37,'logo_y'=>18,'heading_x'=>0,'heading_y'=>0,'kicker_x'=>0,'kicker_y'=>0,'title_x'=>0,'title_y'=>0,'location_x'=>0,'location_y'=>0,'scan_x'=>0,'scan_y'=>-3,'frame_x'=>0,'frame_y'=>0,'hint_x'=>0,'hint_y'=>0,'footer_x'=>0,'footer_y'=>0] as $key=>$default)
<input type="hidden" name="{{ $key }}" value="{{ old($key,$sticker[$key] ?? $default) }}">
@endforeach
<p id="qr-design-status" class="qr-notice" role="status">Saved design preview.</p>
</div>
<aside class="qr-preview" tabindex="0" aria-label="Card preview">
<div class="qr-view-controls" hidden>
<button type="button" class="qr-reset" data-pan-lock aria-label="Lock canvas movement" aria-pressed="true">Unlock canvas</button>
<button type="button" class="qr-reset" data-view-reset title="Center the card at 100% zoom">Reset view</button>
<button type="button" id="qr-layer-undo" class="qr-reset" disabled>Undo</button>
<output data-view-zoom aria-label="Zoom level">100%</output>
</div>

@foreach(['logo','cross','line_left','line_right','kicker_text','title','location','frame','hint','stars','footer','art'] as $element)
@foreach(['x'=>0,'y'=>0,'sx'=>1,'sy'=>1,'r'=>0,'visible'=>true] as $dimension=>$default)
<input type="hidden" name="elements[{{ $element }}][{{ $dimension }}]" value="{{ old('elements.'.$element.'.'.$dimension,$sticker['elements'][$element][$dimension] ?? $default) }}">
@endforeach
@endforeach
<dialog id="qr-sync-from-dialog" style="padding:24px;border:1px solid #8886;border-radius:14px;max-width:420px;width:90%;">
<h3 style="margin:0 0 16px">Copy design from another card</h3>
<label>Source card<select id="qr-sync-source" style="display:block;width:100%;margin:8px 0 16px;padding:10px"></select></label>
<label>Source layout<select id="qr-sync-source-orientation" style="display:block;width:100%;margin:8px 0 16px;padding:10px"><option value="portrait">Portrait</option><option value="landscape">Landscape</option></select></label>
<p style="font-size:13px">Copies appearance into the current layout. Your headline, supporting text and QR destination are kept. Save the design to apply it to printouts.</p>
<div style="display:flex;gap:10px;margin-top:16px"><button type="button" class="qr-save" id="qr-sync-from-apply">Copy design</button><button type="button" class="qr-reset" id="qr-sync-from-cancel">Cancel</button></div>
</dialog>
<style>#qr-preview-type,#qr-preview-type option{background:#fff!important;color:#171717!important;color-scheme:light}.qr-headline-editor{display:grid;gap:6px;width:100%;max-width:480px;font:600 14px Arial,sans-serif;color:#171717}.qr-headline-editor input{background:#fff!important;color:#171717!important;border:1px solid #90959c;border-radius:8px;padding:11px 12px;width:100%;font:400 16px Arial,sans-serif}</style>
@php($fallbackQr = collect($previewCards)->pluck('qr')->filter()->first() ?? collect($qrMenuDesigns ?? [])->pluck('qr')->filter()->first())
@if($fallbackQr)
<div class="qr-preview-workspace" @if(empty($previewCards[$designType]['qr']) || $needsBackground) hidden @endif>
@include('restaurant.tables.card',['sticker'=>$sticker,'qrImage'=>$previewCards[$designType]['qr'] ?? $fallbackQr,'scanText'=>$sticker['scan_text'] ?? $sticker[$designType.'_scan_text'],'locationLabel'=>$previewCards[$designType]['label'],'editorPreview'=>true])
<div class="qr-nudge" aria-label="Nudge selected element">
<span>Tiny adjustments</span>
<button type="button" data-nudge="up" aria-label="Move selected element up">↑</button>
<button type="button" data-nudge="left" aria-label="Move selected element left">←</button>
<button type="button" data-nudge="down" aria-label="Move selected element down">↓</button>
<button type="button" data-nudge="right" aria-label="Move selected element right">→</button>
</div>
</div>
@if(!$restaurant->isMenuOnly() && !in_array($designType, ['information','review'], true))<p class="qr-preview-location" @if($needsBackground) hidden @endif><strong>Preview label:</strong> <span id="qr-preview-label">{{ $previewCards[$designType]['label'] }}</span></p>@endif
@endif
<p id="qr-preview-empty" @if(!empty($previewCards[$designType]['qr']) && !$needsBackground) hidden @endif>{{ $needsBackground ? 'Upload a background to start this layout.' : 'Add an active table or room to preview this card.' }}</p>
</aside>
</form></section>
<script src="{{ asset('assets/qr-editor.js') }}?v=17"></script>
<script>
(() => {
 window.addEventListener('pageshow', event => {
  if (event.persisted) window.location.reload();
 });
 const form=document.getElementById('qr-design-form'),card=form.querySelector('.signature-card'),preview=form.querySelector('.qr-preview'),type=document.getElementById('qr-preview-type'),typeValue=document.getElementById('qr-design-type-value'),status=document.getElementById('qr-design-status'),logoInput=form.elements.namedItem('qr_logo'),logoWrap=card?.querySelector('.signature-logo-wrap'),logoSizeInput=form.elements.namedItem('logo_size'),logoWidthInput=form.elements.namedItem('logo_width');
 const menuOnly=@json($restaurant->isMenuOnly() || request()->filled('menu_id'));
 const workspace = preview.querySelector('.qr-preview-workspace');
 const backgroundDialog = document.getElementById('qr-background-dialog');
 document.getElementById('qr-open-background').addEventListener('click', () => backgroundDialog.showModal());
 document.getElementById('qr-close-background').addEventListener('click', () => backgroundDialog.close());
 if (@json($errors->has('qr_background'))) backgroundDialog.showModal();
 const viewControls = preview.querySelector('.qr-view-controls');
 if (workspace) {
  let zoom = 1;
  let panX = 0;
  let panY = 0;
  let gesture = null;
  let spaceHeld = false;
  const lockButton = viewControls.querySelector('[data-pan-lock]');
  let panLocked = true;
  try { panLocked = localStorage.getItem('zemtab.qr.panLocked') !== 'false'; } catch {}
  function showPanMode() {
   preview.classList.toggle('pan-locked', panLocked);
   lockButton.setAttribute('aria-pressed', String(panLocked));
   lockButton.textContent = panLocked ? 'Unlock canvas' : 'Lock canvas';
   lockButton.title = panLocked ? 'Canvas fixed. Drag elements to edit, scroll to zoom.' : 'Drag the background to pan, scroll to zoom.';
  }
  showPanMode();
  lockButton.addEventListener('click', () => {
   panLocked = !panLocked;
   spaceHeld = false;
   showPanMode();
   try { localStorage.setItem('zemtab.qr.panLocked', String(panLocked)); } catch {}
  });
  const paintView = () => {
   workspace.style.transform = `translate(${panX}px, ${panY}px) scale(${zoom})`;
   form.updateQrOutline?.();
   viewControls.querySelector('[data-view-zoom]').textContent = `${Math.round(zoom * 100)}%`;
  };
  preview.classList.add('is-navigable');
  viewControls.hidden = false;
  viewControls.querySelector('[data-view-reset]').addEventListener('click', () => {
   zoom = 1;
   panX = panY = 0;
   paintView();
  });
  window.addEventListener('keydown', event => {
   if (panLocked || event.code !== 'Space' || event.target.closest?.('input,select,textarea,button,a,[contenteditable]')) return;
   if (!preview.matches(':hover') && !preview.contains(document.activeElement)) return;
   event.preventDefault();
   spaceHeld = true;
  });
  window.addEventListener('keyup', event => { if (event.code === 'Space') spaceHeld = false; });
  window.addEventListener('blur', () => { spaceHeld = false; });
  preview.addEventListener('pointerdown', event => {
   if (gesture || workspace.hidden || event.pointerType === 'touch' || (event.button !== 0 && event.button !== 1)) return;
   if (event.target.closest('button,a,input,select,textarea')) return;
   // The selection overlay sits above the layer and must receive repeat drags.
   const onElement = event.target.closest('[data-layer],.qr-selection');
   if (panLocked) {
    if (!onElement && event.button === 0 && !event.target.closest('.qr-view-controls')) form.clearQrSelection?.();
    return;
   }
   if (!spaceHeld && event.button !== 1 && onElement) return;
   event.preventDefault();
   event.stopPropagation();
   gesture = {
    id: event.pointerId,
    x: event.clientX - panX,
    y: event.clientY - panY,
    initialX: event.clientX,
    initialY: event.clientY,
    moved: false,
    clearsSelection: !spaceHeld && event.button === 0,
   };
   preview.setPointerCapture(gesture.id);
   preview.classList.add('is-panning');
  }, true);
  preview.addEventListener('pointermove', event => {
   if (event.pointerId !== gesture?.id) return;
   if (!gesture.moved && Math.hypot(event.clientX - gesture.initialX, event.clientY - gesture.initialY) < 4) return;
   gesture.moved = true;
   panX = event.clientX - gesture.x;
   panY = event.clientY - gesture.y;
   paintView();
  });
  preview.addEventListener('pointerup', event => {
   if (event.pointerId === gesture?.id && !gesture.moved && gesture.clearsSelection) form.clearQrSelection?.();
  });
  preview.addEventListener('click', event => {
   if (event.pointerType === 'touch' && !event.target.closest('[data-layer],.qr-selection,.qr-view-controls,button,a,input,select,textarea')) {
    form.clearQrSelection?.();
   }
  });
  preview.addEventListener('lostpointercapture', event => {
   if (event.pointerId !== gesture?.id) return;
   gesture = null;
   preview.classList.remove('is-panning');
  });
  preview.addEventListener('wheel', event => {
   if (workspace.hidden || event.target.closest('button,a,input,select,textarea')) return;
   event.preventDefault();
   if (gesture || !event.deltaY) return;
   const next = Math.min(3, Math.max(.35, zoom * (event.deltaY < 0 ? 1.12 : 1 / 1.12)));
   const bounds = workspace.getBoundingClientRect();
   panX += (event.clientX - bounds.left) * (1 - next / zoom);
   panY += (event.clientY - bounds.top) * (1 - next / zoom);
   zoom = next;
   paintView();
  }, {passive: false});
 }
 const designName=()=>type.value.startsWith('menu_')?'menu':type.value==='review'?'review':type.value==='information'?'information':(menuOnly?'menu':type.value);
 const designs=@json($qrCardDesigns),previewCards=@json($previewCards),fileDrafts={table:{portrait:null,landscape:null},room:{portrait:null,landscape:null},information:{portrait:null,landscape:null},review:{portrait:null,landscape:null}},fileDraftIds={table:{portrait:null,landscape:null},room:{portrait:null,landscape:null},information:{portrait:null,landscape:null},review:{portrait:null,landscape:null}},qrFileRegistry=new Map(),dirty=new Set();
 let activeOrientation=field('orientation').value;
 let logo=card?.querySelector('.signature-logo');
 const palettes={signature:['#F8F2E6','#39251B','#41291D','#B99349'],forest:['#FBF8F0','#173F35','#38715C','#B7C3B5'],midnight:['#15232D','#FFF7E7','#B99151','#57636A'],brand:['#FFFFFF','#171717',@json($restaurant->primary_color ?: '#D22630'),'#D6D0CA']};
 const keys=['background_color','text_color','accent_color','border_color'];
 const textPickers = [...form.querySelectorAll('[data-text-picker]')];
 const textKeys = textPickers.map(picker => picker.dataset.textPicker);
 function resetTextColors() {
  textKeys.forEach(key => field(key).value = 'match');
 }
 form.querySelectorAll('[data-text-reset]').forEach(button => button.addEventListener('click', () => {
  field(button.dataset.textReset).value = 'match';
  update();
 }));
 const scalarKeys=['svg_palette','orientation','card_size',...keys,...textKeys,'qr_module_shape','qr_corner_shape','qr_corner_ring','qr_corner_center','logo_backing','center_backing','qr_color','qr_background_color','logo_size','logo_width','logo_x','logo_y','heading_x','heading_y','kicker_x','kicker_y','title_x','title_y','location_x','location_y','scan_x','scan_y','frame_x','frame_y','hint_x','hint_y','footer_x','footer_y','text_size','qr_size','detail_size','footer_size','art_opacity','scan_text','hint_text','kicker_text'];
 function field(name){return form.elements.namedItem(name)}
 function activeDesign(cardType=type.value){return designs[cardType].orientations[activeOrientation]}
 function capture(cardType=type.value){const state={};scalarKeys.forEach(key=>{if(key==='orientation')state[key]=activeOrientation;else state[key]=field(key).value});state.elements={};['logo','cross','line_left','line_right','kicker_text','title','location','frame','hint','stars','footer','credit','zemtab','art'].forEach(name=>{state.elements[name]={};['x','y','sx','sy','r','visible'].forEach(d=>{const input=field(`elements[${name}][${d}]`);if(input)state.elements[name][d]=input.value})});state.background_url=activeDesign(cardType).background_url;state.background_required=activeDesign(cardType).background_required;state.menu_name=activeDesign(cardType).menu_name;state.menu_url=activeDesign(cardType).menu_url;state.qr_logo_path=activeDesign(cardType).qr_logo_path;state.logo_url=activeDesign(cardType).logo_url;state.restaurant_logo_url=activeDesign(cardType).restaurant_logo_url;state.qr_logo_draft_id=fileDraftIds[cardType][activeOrientation];state.remove_qr_logo=field('remove_qr_logo').checked;return state}
 function restoreFileInput(value){if(!logoInput)return;const transfer=new DataTransfer();if(value)transfer.items.add(value);logoInput.files=transfer.files}
 function applyDesign(state){
  scalarKeys.forEach(key=>{const input=field(key);if(input)input.value=state[key]??(key==='svg_palette'?'original':textKeys.includes(key)?'match':'')});
  form.querySelectorAll('input[name^="elements["]').forEach(input=>{
   const [,name,dimension]=input.name.match(/^elements\[([^\]]+)\]\[([^\]]+)\]$/);
   input.value=state.elements?.[name]?.[dimension]??(dimension==='visible'?1:['sx','sy'].includes(dimension)?1:0);
  });
  field('remove_qr_logo').checked=!!state.remove_qr_logo;
  fileDraftIds[type.value][activeOrientation]=state.qr_logo_draft_id??null;
  fileDrafts[type.value][activeOrientation]=qrFileRegistry.get(state.qr_logo_draft_id)||null;
  restoreFileInput(fileDrafts[type.value][activeOrientation]);update(false);form.refreshQrEditor?.();lastUndoSnapshot=JSON.stringify(capture());
 }
 const logoDraftUrls=new WeakMap();
 function logoDraftUrl(file){if(!logoDraftUrls.has(file))logoDraftUrls.set(file,URL.createObjectURL(file));return logoDraftUrls.get(file)}
 function setLogo(src){
  if(!card)return;
  if(!src){if(logo){logo.remove();logo=null}return}
  if(!logo){logo=document.createElement('img');logo.className='signature-logo';logo.dataset.layer='logo';logo.alt='QR logo';logo.setAttribute('data-print-resource','');logoWrap.appendChild(logo)}
  if(logo.getAttribute('src')!==src){
   logo.onload=()=>form.updateQrOutline?.();
   logo.src=src;
  }
  const dimension=(key,fallback)=>field(`elements[logo][${key}]`)?.value??fallback;
  logo.style.translate=`${dimension('x',0)}mm ${dimension('y',0)}mm`;
  logo.style.scale=`${dimension('sx',1)} ${dimension('sy',1)}`;
  logo.style.rotate=`${dimension('r',0)}deg`;
  logo.hidden=false;
 }
 function renderLocation(label){
 const el=card.querySelector('.signature-location'),parts=label.trim().split(/\s+(?=\S+$)/u);
 if(!el)return;
 el.style.display=!label||['information','review'].includes(type.value)?'none':'';
 el.replaceChildren();const name=document.createElement('span');name.textContent=parts[0];el.append(name);
 if(parts[1]){const number=document.createElement('strong');number.textContent=parts[1];el.append(number);}
 }
 const panel=form.querySelector('[data-svg-panel]');
 const swatches=panel.querySelector('[data-svg-swatches]');
 const paintPattern=/(\b(?:fill|stroke|stop-color)\s*(?:=\s*["']|:)\s*#)([a-f0-9]{6}|[a-f0-9]{3})(?![a-f0-9])/gi;
 const hex6=value=>value.toLowerCase().replace(/^(.)(.)(.)$/,'$1$1$2$2$3$3');
 let sourceUrl, sourceSvg, blobUrl, lastPalette, qrKey;
 function paintArtwork(){
  const palette=field('svg_palette').value;
  if(!sourceSvg || lastPalette===palette)return;
  lastPalette=palette;
  const map=new Map(palette.split(',').map(pair=>[pair.slice(0,6),pair.slice(6)]));
  for(const picker of swatches.querySelectorAll('input')){
   const original=picker.dataset.paint;
   picker.value='#'+(map.get(original)||original);
  }
  const svg=sourceSvg.replace(paintPattern,(all,prefix,hex)=>prefix+(map.get(hex6(hex))||hex));
  if(blobUrl)URL.revokeObjectURL(blobUrl);
  blobUrl=URL.createObjectURL(new Blob([svg],{type:'image/svg+xml'}));
  card.querySelector('.signature-background').src=blobUrl;
 }
 async function loadArtwork(image,url){
  if(url===sourceUrl)return paintArtwork();
  sourceUrl=url;
  sourceSvg=lastPalette=null;
  panel.hidden=true;
  swatches.replaceChildren();
  field('accent_color').closest('label').hidden=!!url;
  form.querySelector('[data-label="background_color"]').textContent=url?'QR background':'Card background';
  form.querySelector('[data-label="border_color"]').textContent=url?'QR border & details':'Border & fine lines';
  if(!url){image.removeAttribute('src');return}
  image.src=url;
  try{
   const response=await fetch(url);
   if(!response.ok || !response.headers.get('content-type')?.includes('image/svg+xml'))return;
   const text=await response.text();
   if(sourceUrl!==url)return;
   sourceSvg=text;
   const colors=new Set();
   const fills=new Set(Array.from(text.matchAll(paintPattern),([,prefix,hex])=>/stroke/i.test(prefix)?null:hex6(hex)));
   for(const [,,hex] of text.matchAll(paintPattern)){
    const original=hex6(hex);
    if(colors.has(original))continue;
    colors.add(original);
    const label=document.createElement('label'),picker=document.createElement('input');
    picker.type='color';
    picker.dataset.paint=original;
    label.append((fills.has(original)?'Fill':'Line')+' #'+original.toUpperCase(),picker);
    swatches.append(label);
    if(colors.size===32)break;
   }
   panel.hidden=!colors.size;
   paintArtwork();
  }catch(error){console.warn('Could not read artwork colours',error)}
 }
 panel.querySelector('[data-svg-reset]').onclick=()=>{field('svg_palette').value='original';update()};
 function renderQr(src){

 const ink = field('qr_color').value;
 const paper = field('qr_background_color').value;
 form.querySelectorAll('[data-qr-color-for]').forEach(picker => {
  const value = field(picker.dataset.qrColorFor).value;
  const matches = value === 'match';
  picker.value = /^#[0-9a-f]{6}$/i.test(value) ? value : (picker.dataset.qrColorFor.endsWith('_backing') ? paper : ink);
  picker.disabled = matches;
  form.querySelector(`[data-qr-match-for="${picker.dataset.qrColorFor}"]`).checked = matches;
 });
 const backing = key => field(key).value === 'match' ? paper : field(key).value;
 card.style.setProperty('--logo-backing', backing('logo_backing'));
 const nextKey=[ink,paper,...['qr_corner_ring','qr_corner_center','logo_backing','center_backing','qr_module_shape','qr_corner_shape'].map(key=>field(key).value)].join('|');
 if(nextKey===qrKey?.settings && src===qrKey.src)return;
 qrKey={settings:nextKey,src};
 const svg=new DOMParser().parseFromString(atob(src.split(',')[1]),'image/svg+xml');
 const module = svg.querySelector('defs rect');
 module.setAttribute('fill', ink);
 module.setAttribute('rx', Number(module.getAttribute('width')) * ({rounded: .22, dots: .5}[field('qr_module_shape').value] ?? 0));
 const cornerRadius = {rounded: .14, circle: .5}[field('qr_corner_shape').value] ?? 0;
 svg.documentElement.querySelectorAll(':scope > rect').forEach(rect => {
  const part = rect.getAttribute('data-qr-part');
  if (part === 'logo') {
   rect.setAttribute('fill', backing('center_backing'));
   return;
  }
  const color = ['ring', 'center'].includes(part) ? field('qr_corner_' + part).value : null;
  rect.setAttribute('fill', color === null ? paper : /^#[0-9a-f]{6}$/i.test(color) ? color : ink);
  if (part && part !== 'paper') rect.setAttribute('rx', Number(rect.getAttribute('width')) * cornerRadius);
 });
 card.querySelector('.signature-frame img').src='data:image/svg+xml;base64,'+btoa(new XMLSerializer().serializeToString(svg));
 }
 function update(markDirty=true){
  if(markDirty)trackUndo();
  field('qr_background_color').value=field('background_color').value;
  textPickers.forEach(picker => {
   const key = picker.dataset.textPicker;
   const value = field(key).value;
   const inherited = key === 'location_color' ? 'border_color' : 'text_color';
   picker.value = value === 'match' ? field(inherited).value : value;
   picker.closest('div').querySelector('[data-text-reset]').disabled = value === 'match';
   card?.style.setProperty('--'+key.replace('_','-'), picker.value);
  });
  const properties={background_color:'--card-bg',text_color:'--card-text',accent_color:'--card-accent',border_color:'--card-border',qr_background_color:'--qr-bg',logo_size:'--logo-size',logo_width:'--logo-width',logo_x:'--logo-x',logo_y:'--logo-y',heading_x:'--heading-x',heading_y:'--heading-y',kicker_x:'--kicker-x',kicker_y:'--kicker-y',title_x:'--title-x',title_y:'--title-y',location_x:'--location-x',location_y:'--location-y',scan_x:'--scan-x',scan_y:'--scan-y',frame_x:'--frame-x',frame_y:'--frame-y',hint_x:'--hint-x',hint_y:'--hint-y',footer_x:'--footer-x',footer_y:'--footer-y',text_size:'--text-size',qr_size:'--qr-size',detail_size:'--detail-size',footer_size:'--footer-scale',art_opacity:'--art-opacity'};
  Object.entries(properties).forEach(([key,property])=>{const input=form.elements.namedItem(key),unit=input.dataset.unit||(/_[xy]$/.test(key)?'mm':''),value=['art_opacity','footer_size'].includes(key)?Number(input.value)/100:input.value+unit;if(card)card.style.setProperty(property,value);const output=form.querySelector('[data-value="'+key+'"]');if(output)output.textContent=input.value+unit;});
  if(card){card.style.setProperty('--logo-half-width',(Number(logoWidthInput.value)/2)+'mm');card.style.setProperty('--logo-half-height',(Number(logoSizeInput.value)/2)+'mm');}
  const orientation=field('orientation').value;
  const sizeScale={small:2/3,medium:5/6,large:1}[field('card_size').value]||1;
  card?.style.setProperty('--card-size-scale',sizeScale);
  const sizeLabels={small:'50 × 93 mm',medium:'62.5 × 116.7 mm',large:'75 × 140 mm'};
  const sizeOption=field('card_size').selectedOptions[0];
  if(sizeOption)sizeOption.textContent=`${field('card_size').value[0].toUpperCase()+field('card_size').value.slice(1)} · ${orientation==='landscape'?sizeLabels[field('card_size').value].split(' × ').reverse().join(' × '):sizeLabels[field('card_size').value]}${field('card_size').value==='large'?' (current)':''}`;
  card?.classList.toggle('is-landscape',orientation==='landscape');
  preview?.classList.toggle('is-landscape',orientation==='landscape');
  const artwork=card?.querySelector('.signature-art');
  const {background_url: backgroundUrl, background_required: backgroundRequired} = activeDesign();
  const needsBackground = backgroundRequired && !backgroundUrl;
  form.toggleAttribute('data-needs-background', needsBackground);
  // Layer updates clear inline display styles. Keep legacy art hidden independently.
  form.toggleAttribute('data-uploaded-artwork', Boolean(backgroundUrl));
  document.getElementById('qr-background-title').textContent = backgroundUrl ? 'Card background' : 'Upload your design';
  document.getElementById('qr-background-upload').textContent = backgroundUrl ? 'Replace background' : 'Upload background';
  document.getElementById('qr-background-dimensions').textContent = `Illustrator artboard ${orientation==='portrait'?'75 × 140 mm':'140 × 75 mm'}. Background artwork only, up to 2 MB.`;
  const background = card?.querySelector('.signature-background');
  if(background) {
   background.hidden = !backgroundUrl;
   loadArtwork(background,backgroundUrl);
  }
  if(artwork) artwork.style.display = backgroundUrl || backgroundRequired ? 'none' : '';
  if(artwork){artwork.setAttribute('viewBox',orientation==='landscape'?'0 0 560 297':'0 0 297 560');card.querySelector('.signature-artwork-landscape')?.style.setProperty('display',orientation==='landscape'?'':'none');card.querySelector('.signature-artwork-portrait')?.style.setProperty('display',orientation==='portrait'?'':'none');}
  form.querySelectorAll('[data-studio-action]').forEach(link => { { const alternate = type.value.startsWith('menu_') && link.dataset.studioAction === 'table'; link.hidden = !alternate && link.dataset.studioAction !== type.value; if(alternate) link.href=activeDesign().menu_url; else if(link.dataset.studioAction==='table'&&activeDesign().menu_url) link.href=activeDesign().menu_url; } });
  const hasQr = Boolean(previewCards[type.value]?.qr);
  const workspace = form.querySelector('.qr-preview-workspace');
  if(workspace) workspace.hidden = !hasQr || needsBackground;
  const empty = form.querySelector('#qr-preview-empty');
  empty.hidden = hasQr && !needsBackground;
  empty.textContent = needsBackground ? 'Upload a background to start this layout.' : 'Add an active table or room to preview this card.';
  const previewLabel = document.getElementById('qr-preview-label');
  if(previewLabel) previewLabel.parentElement.hidden = !hasQr || needsBackground;
  if(card && hasQr){card.dataset.purpose=/room service/i.test(activeDesign().menu_name||'')?'room':typeValue.value;card.classList.toggle('is-review',type.value==='review');card.querySelector('.signature-hint').textContent=field('hint_text').value;card.querySelector('.signature-kicker-text').textContent=field('kicker_text').value;card.querySelector('.signature-title').textContent=field('scan_text').value;renderLocation(previewCards[type.value].label);renderQr(previewCards[type.value].qr);const label=document.getElementById('qr-preview-label');if(label){label.textContent=previewCards[type.value].label;label.parentElement.style.display=['information','review'].includes(type.value)?'none':'';}const uploaded=fileDrafts[type.value][activeOrientation];setLogo(uploaded?logoDraftUrl(uploaded):(field('remove_qr_logo').checked?activeDesign().restaurant_logo_url:(activeDesign().logo_url||activeDesign().restaurant_logo_url)));window.fitSignatureTitles(form);}
  if(markDirty){designs[type.value].orientations[activeOrientation]=capture();form.classList.add("has-edits");dirty.add(`${type.value}:${activeOrientation}`);status.textContent=`Unsaved ${activeOrientation} ${designName()} design — save to apply this exact layout to the print pack.`;}
 }
 const menuDesigns=@json($qrMenuDesigns ?? []);
 const originalMenuId=field('menu_id')?.value||'';
 let activeCard=type.value;
 for (const [key, menu] of Object.entries(menuDesigns)) {
  if (!menu.qr || !Array.from(type.options).some(option=>option.value===key)) continue;
  designs[key]=menu;
  previewCards[key]={qr:menu.qr,label:''};
  fileDrafts[key]={portrait:null,landscape:null};
  fileDraftIds[key]={portrait:null,landscape:null};
 }
 // If this hotel has a menu with its own saved card design, open that design
 // by default so the editor does not briefly show it then fall back to table.
 if(!originalMenuId && !@json($restaurant->isMenuOnly()) && type.value==='table'){
  const savedCard=Object.entries(menuDesigns).find(([key,menu])=>menu.has_custom_card&&designs[key]);
  if(savedCard){
   const [key,menu]=savedCard;
   type.value=key;
   typeValue.value='table';
   activeCard=key;
   if(field('menu_id'))field('menu_id').value=key.slice(5);
   activeOrientation=menu.preferred_orientation;
   form.querySelectorAll('input[name="orientation"]').forEach(input=>input.checked=input.value===activeOrientation);
   applyDesign(menu.orientations[activeOrientation]);
  }
 }
 const syncDialog=document.getElementById('qr-sync-from-dialog'),syncSource=document.getElementById('qr-sync-source'),syncOrientation=document.getElementById('qr-sync-source-orientation');
 document.getElementById('qr-sync-from').addEventListener('click',()=>{
  syncSource.replaceChildren();
  [...type.options].filter(option=>option.value!==type.value&&!option.value.startsWith('menu_')&&previewCards[option.value]).forEach(option=>{const item=document.createElement('option');item.value=option.value;item.textContent=option.textContent.replace(' design & preview','');syncSource.append(item)});
  Object.entries(menuDesigns).forEach(([key,design])=>{if(key===type.value || (key===@json('menu_'.($selectedMenu->id ?? ''))&&type.value==='table'))return;const item=document.createElement('option');item.value=key;item.textContent=design.name;syncSource.append(item)});
  syncOrientation.value=activeOrientation;document.getElementById('qr-sync-from-apply').disabled=!syncSource.options.length;syncDialog.showModal();
 });
 document.getElementById('qr-sync-from-cancel').addEventListener('click',()=>syncDialog.close());
 document.getElementById('qr-sync-from-apply').addEventListener('click',()=>{
  const sourceType=syncSource.value,sourceLayout=syncOrientation.value,source=(designs[sourceType]||menuDesigns[sourceType])?.orientations[sourceLayout];if(!source)return;
  const current=capture(),appearance=structuredClone(source);
  const next={...appearance,scan_text:current.scan_text,hint_text:current.hint_text,kicker_text:current.kicker_text,menu_name:current.menu_name,menu_url:current.menu_url,background_url:current.background_url,background_required:current.background_required,orientation:activeOrientation};
  designs[type.value].orientations[activeOrientation]=next;
  applyDesign(next);update();form.refreshQrEditor?.();syncDialog.close();
  status.textContent='Design copied. Your texts and QR destination are kept. Save to apply it to printouts.';
 });
 type.addEventListener('change',()=>{
  const next=type.value;
  if(!designs[next]){
   const destination=type.selectedOptions[0]?.dataset.menuUrl;
   if(!destination || (dirty.size&&!confirm('You have unsaved design changes. Leave this editor?'))){type.value=activeCard;return;}
   window.location.assign(destination);return;
  }
  designs[activeCard].orientations[activeOrientation]=capture(activeCard);
  if(logoInput?.files?.[0])fileDrafts[activeCard][activeOrientation]=logoInput.files[0];
  activeCard=next;
  field('qr_background').value = '';
  const menuCard=next.startsWith('menu_');
  typeValue.value=menuCard?'table':next;
  if(field('menu_id')) field('menu_id').value=menuCard?next.slice(5):originalMenuId;
  activeOrientation=designs[next].preferred_orientation;
  applyDesign(designs[next].orientations[activeOrientation]);
  clearUndo();
  document.getElementById('qr-design-save').textContent=`Save ${activeOrientation} ${designName()} card design`;
  status.textContent=`Editing ${activeOrientation} ${designName()} cards.`;
 });
 const cardLinks = form.querySelectorAll('[data-card-value]');
 const updateCardPicker = () => {
  cardLinks.forEach(link => {
   if (link.dataset.cardValue === type.value) link.setAttribute('aria-current', 'true');
   else link.removeAttribute('aria-current');
  });
 };
 cardLinks.forEach(link => link.addEventListener('click', event => {
  if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
  event.preventDefault();
  if (type.value === link.dataset.cardValue) return;
  type.value = link.dataset.cardValue;
  type.dispatchEvent(new Event('change', { bubbles: true }));
 }));
 type.addEventListener('change', updateCardPicker);
 updateCardPicker();
 form.querySelectorAll('input[name="orientation"]').forEach(input=>input.addEventListener('change',()=>{const next=input.value;if(next===activeOrientation)return;designs[type.value].orientations[activeOrientation]=capture();if(logoInput?.files?.[0])fileDrafts[type.value][activeOrientation]=logoInput.files[0];activeOrientation=next;field('qr_background').value='';applyDesign(designs[type.value].orientations[activeOrientation]);clearUndo();document.getElementById('qr-design-save').textContent=`Save ${activeOrientation} ${designName()} card design`;status.textContent=`Editing the independent ${activeOrientation} ${designName()} layout.`}));
 async function prepareLogo(file) {
  if (!file || !/^image\/(png|jpeg|webp)$/.test(file.type)) return file;
  const image=await createImageBitmap(file);
  try {
   const w=image.width,h=image.height;
   if(w*h>16000000)return file;
   const canvas=document.createElement('canvas');
   canvas.width=w;
   canvas.height=h;
   const ctx=canvas.getContext('2d');
   ctx.drawImage(image,0,0);
   const pixels=ctx.getImageData(0,0,w,h).data;
   const corners=[0,w-1,w*(h-1),w*h-1].map(n=>n*4);
   const white=i=>pixels[i]>=245 && pixels[i+1]>=245 && pixels[i+2]>=245;
   const transparent=corners.some(i=>pixels[i+3]<54);
   if(!transparent && !corners.every(white))return file;
   let left=w,top=h,right=-1,bottom=-1;
   for(let y=0,i=0;y<h;y++){
    for(let x=0;x<w;x++,i+=4){
     if(transparent ? pixels[i+3]<32 : white(i))continue;
     left=Math.min(left,x);
     top=Math.min(top,y);
     right=Math.max(right,x);
     bottom=Math.max(bottom,y);
    }
   }
   if(right<left)return file;
   left=Math.max(0,left-2);
   top=Math.max(0,top-2);
   canvas.width=Math.min(w,right+3)-left;
   canvas.height=Math.min(h,bottom+3)-top;
   ctx.drawImage(image,-left,-top);
   const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/png'));
   return blob && blob.size<=4194304 ? new File([blob],'logo.png',{type:'image/png'}) : file;
  } finally {
   image.close();
  }
 }
 logoInput?.addEventListener('change',async ()=>{
  const original=logoInput.files?.[0]||null;
  const key=type.value, orientation=activeOrientation;
  const file=await prepareLogo(original).catch(()=>original);
  if(key!==type.value || orientation!==activeOrientation || (logoInput.files?.[0]||null)!==original)return;
  if(file!==original)restoreFileInput(file);
  fileDrafts[key][orientation]=file;
  const id=file?Date.now()+'-'+Math.random():null;
  fileDraftIds[key][orientation]=id;
  if(id)qrFileRegistry.set(id,file);
  update();
 });
 form.elements.namedItem('remove_qr_logo').addEventListener('change',()=>update());
 form.addEventListener('submit',event=>{
 if(event.submitter?.name==='upload_qr_background'){
  const input=field('qr_background');
  if(!input.files.length){event.preventDefault();input.required=true;input.reportValidity();input.required=false;return;}
  if(dirty.size&&!confirm('Upload the background and discard unsaved layout edits?'))event.preventDefault();
  return;
 }
 if(event.submitter?.name==='remove_qr_background'){
  if(!confirm('Remove this hotel’s uploaded artwork from all card layouts? You can upload a new SVG right after.'))event.preventDefault();
  return;
 }
 if(event.submitter?.name==='reset_legacy_qr_layout'){
  if(!confirm('Reset this hotel’s saved card layouts and detach its current SVG backgrounds? The files will be kept, and you can upload a fresh SVG.'))event.preventDefault();
  return;
 }
 if(event.submitter?.name==='apply_qr_appearance_to_all'){
  if(dirty.size&&!confirm('Sync QR appearance to every card? Other unsaved edits will be discarded.'))event.preventDefault();
  return;
 }
 if(event.submitter?.name==='apply_colors_to_all'){
  if(dirty.size&&!confirm('Apply these colors to all cards? Only color changes will be saved.'))event.preventDefault();
  return;
 }if(event.submitter?.name==='sync_to_all')return;const current=`${type.value}:${activeOrientation}`,others=[...dirty].filter(key=>key!==current);if(others.length&&!confirm(`Only the ${activeOrientation} ${designName()} layout will be saved. Other unsaved card layouts will be discarded. Continue?`)){event.preventDefault();return}dirty.delete(current)});
 form.querySelectorAll('[data-palette]').forEach(button=>button.addEventListener('click',()=>{resetTextColors();keys.forEach((key,index)=>field(key).value=palettes[button.dataset.palette][index]);update()}));
 document.getElementById('qr-design-reset').addEventListener('click',()=>{resetTextColors();keys.forEach((key,index)=>field(key).value=palettes.signature[index]);Object.entries({orientation:activeOrientation,card_size:'large',qr_module_shape:'square',qr_corner_shape:'square',qr_corner_ring:'match',qr_corner_center:'match',logo_backing:'match',center_backing:'match',qr_color:'#111111',qr_background_color:palettes.signature[0],logo_size:24,logo_width:53,logo_x:37,logo_y:18,heading_x:0,heading_y:0,kicker_x:0,kicker_y:0,title_x:0,title_y:0,location_x:0,location_y:0,scan_x:0,scan_y:-3,frame_x:0,frame_y:0,hint_x:0,hint_y:0,footer_x:0,footer_y:0,text_size:18,qr_size:activeOrientation==='portrait'?50:46,detail_size:7,footer_size:100,art_opacity:100,hint_text:type.value==='review'?'Scan to leave a review':type.value==='information'?'Scan for hotel details':'Scan to view the menu',scan_text:type.value==='review'?'Share Your Experience':type.value==='information'?'Hotel Information':type.value==='room'?'Room Service Menu':(/^(main menu)?$/i.test(activeDesign().menu_name||'')?'Restaurant Menu':/^room service(?: menu)?$/i.test(activeDesign().menu_name)?'Room Service Menu':activeDesign().menu_name)}).forEach(([key,value])=>field(key).value=value);fileDrafts[type.value][activeOrientation]=null;fileDraftIds[type.value][activeOrientation]=null;restoreFileInput(null);field('remove_qr_logo').checked=false;logoWrap?.classList.remove('is-selected');update()});
 let colorTimer, paintFrame;
 function finishColor(){
  clearTimeout(colorTimer);
  colorTimer=null;
  update();
 }
 form.addEventListener('input', event => {
  if(event.target.dataset.paint){
   field('svg_palette').value=Array.from(swatches.querySelectorAll('input'))
    .filter(p=>p.dataset.paint!==p.value.slice(1))
    .map(p=>p.dataset.paint+p.value.slice(1)).join(',')||'original';
  }
  if (event.target.dataset.textPicker) field(event.target.dataset.textPicker).value = event.target.value;
  const colorField = event.target.dataset.qrColorFor;
  if (colorField) field(colorField).value = event.target.value;
  const matchField = event.target.dataset.qrMatchFor;
  if (matchField) {
   field(matchField).value = event.target.checked ? 'match' : field(matchField.endsWith('_backing') ? 'background_color' : 'qr_color').value;
  }
  if(event.target.type==='color'){
   if(event.target.dataset.paint){
    if(!paintFrame)paintFrame=requestAnimationFrame(()=>{paintFrame=null;paintArtwork()});
   }else if(!colorTimer){
    colorTimer=setTimeout(finishColor,50);
   }
   return;
  }
  if (event.target !== type && event.target.name !== 'orientation') update();
 });
 form.addEventListener('change',event=>{
  if(event.target.type==='color')finishColor()
 });
 field('card_size').addEventListener('change',()=>update());
 document.getElementById('qr-find-zemtab-pill').addEventListener('click',()=>{
  const pill=card?.querySelector('[data-layer="footer"]');
  if(!pill){status.textContent='Add a QR preview card before placing the ZemTab pill.';return}
  form.dispatchEvent(new CustomEvent('qr-editor-action-start'));
  for(const dimension of ['x','y'])field(`elements[footer][${dimension}]`).value='0';
  for(const dimension of ['sx','sy'])field(`elements[footer][${dimension}]`).value='1';
  field('elements[footer][r]').value='0';
  pill.style.setProperty('display','flex','important');
  pill.style.setProperty('visibility','visible','important');
  pill.style.setProperty('opacity','1','important');
  const layer=form.querySelector('#qr-layer');layer.value='footer';
  if(form.selectQrLayer)form.selectQrLayer('footer');else layer.dispatchEvent(new Event('change',{bubbles:true}));
  form.dispatchEvent(new Event('input',{bubbles:true}));
  form.dispatchEvent(new CustomEvent('qr-editor-action-end'));
  pill.style.outline='2px solid #1688ff';pill.style.outlineOffset='2mm';
  pill.scrollIntoView({behavior:'smooth',block:'center',inline:'center'});
  window.setTimeout(()=>{pill.style.outline='';pill.style.outlineOffset='';},1800);
  status.textContent='ZemTab pill restored, selected, and brought into view. Save to keep its position.';
 });
 // Selecting a layer must not rewrite or refit the headline. Layer edits
 // already update their values through the editor change/action events.
 card?.addEventListener('pointerup',()=>{form.refreshQrEditor?.();});
 update(false);
 const undoButton=form.querySelector('#qr-layer-undo'),undoStack=[];
 let lastUndoSnapshot=JSON.stringify(capture()),pendingUndoSnapshot=null,undoTimer=null,actionUndoSnapshot=null;
 function paintUndo(){undoButton.disabled=undoStack.length===0&&!pendingUndoSnapshot}
 function clearUndo(){clearTimeout(undoTimer);undoStack.length=0;pendingUndoSnapshot=null;lastUndoSnapshot=JSON.stringify(capture());paintUndo()}
 function commitUndo(snapshot){if(!snapshot)return;undoStack.push(snapshot);if(undoStack.length>60)undoStack.shift();paintUndo()}
 function flushUndo(){clearTimeout(undoTimer);if(pendingUndoSnapshot!==null){commitUndo(pendingUndoSnapshot);pendingUndoSnapshot=null}paintUndo()}
 form.addEventListener('focusin',flushUndo);
 form.addEventListener('click',event=>{if(event.target.closest('[data-palette],#qr-design-reset,#qr-layer-reset'))flushUndo()},true);
 function trackUndo(){const next=JSON.stringify(capture());if(actionUndoSnapshot!==null){lastUndoSnapshot=next;return}if(next===lastUndoSnapshot)return;if(pendingUndoSnapshot===null)pendingUndoSnapshot=lastUndoSnapshot;lastUndoSnapshot=next;clearTimeout(undoTimer);undoTimer=setTimeout(()=>{commitUndo(pendingUndoSnapshot);pendingUndoSnapshot=null;undoTimer=null;paintUndo()},450);paintUndo()}
 form.addEventListener('qr-editor-action-start',()=>{clearTimeout(undoTimer);if(pendingUndoSnapshot!==null){commitUndo(pendingUndoSnapshot);pendingUndoSnapshot=null}actionUndoSnapshot=JSON.stringify(capture())});
 form.addEventListener('qr-editor-action-end',()=>{const next=JSON.stringify(capture());if(actionUndoSnapshot&&next!==actionUndoSnapshot)commitUndo(actionUndoSnapshot);actionUndoSnapshot=null;lastUndoSnapshot=next;paintUndo()});
 undoButton.addEventListener('click',()=>{clearTimeout(undoTimer);if(pendingUndoSnapshot!==null){commitUndo(pendingUndoSnapshot);pendingUndoSnapshot=null}const previous=undoStack.pop();if(!previous)return;applyDesign(JSON.parse(previous));designs[type.value].orientations[activeOrientation]=capture();dirty.add(`${type.value}:${activeOrientation}`);status.textContent=`Undid the last change. Save to keep this ${activeOrientation} ${designName()} design.`;paintUndo()});
 form.addEventListener('qr-editor-change',()=>update());
 window.initQrEditor(form, card);
})();
</script>
