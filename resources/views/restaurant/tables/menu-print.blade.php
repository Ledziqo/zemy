@php
    $preview = request()->boolean('preview');
    $regular = array_filter($printCards, fn ($card) => empty($card['a4']));
    $regularIndices = array_keys($regular);
    $layout = !$preview && $regular ? \App\Support\QrPrintLayout::pack($regular) : null;
    $pages = [];
    if ($preview) {
        $pages[] = array_map(fn ($index) => ['index' => $index], array_keys($printCards));
    } else {
        foreach ($layout['pages'] ?? [] as $placements) {
            $pages[] = array_map(function ($placement) use ($regularIndices) {
                $placement['index'] = $regularIndices[$placement['index']];
                return $placement;
            }, $placements);
        }
        foreach ($printCards as $index => $card) {
            if (empty($card['a4'])) continue;
            [$width, $height] = \App\Support\QrPrintLayout::dimensions($card['sticker']);
            $scale = min(200 / $width, 287 / $height);
            $x = (210 - $width * $scale) / 2;
            $y = (297 - $height * $scale) / 2;
            $pages[] = [compact('index', 'width', 'height', 'scale', 'x', 'y')];
        }
    }
@endphp
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>{{ $restaurant->name }} QR cards</title>
@include('restaurant.tables.card-style')
<style>
@page { size: {{ $layout['paperWidth'] ?? 297 }}mm {{ $layout['paperHeight'] ?? 420 }}mm; margin: 0; }
@page qrA4 { size: A4 portrait; margin: 0; }
body{margin:0;font-family:Arial,sans-serif;background:#e9e9e7}
.print-actions{margin:20px}.print-actions button{padding:12px 20px;cursor:pointer}
.print-sheet{position:relative;box-sizing:border-box;width:{{ $layout['paperWidth'] ?? 297 }}mm;height:{{ $layout['paperHeight'] ?? 420 }}mm;margin:0 auto 20px;background:white;overflow:hidden;box-shadow:0 2px 12px #0002;break-after:page;page-break-after:always}
.print-sheet.is-a4{page:qrA4;width:210mm;height:297mm}
.print-sheet:last-child{break-after:auto;page-break-after:auto}
.print-slot{position:absolute;overflow:hidden}.print-card{break-inside:avoid;page-break-inside:avoid;margin:0}
@media print{html,body{margin:0!important;padding:0!important;background:white}.print-actions{display:none}.print-sheet{margin:0;box-shadow:none}*{print-color-adjust:exact;-webkit-print-color-adjust:exact}}
@if($preview)body{width:600px;min-height:600px;display:flex;align-items:center;justify-content:center;background:white}@endif
</style></head><body>
@unless($preview)<div class="print-actions"><button onclick="window.print()">Print / Save PDF</button><p>{{ count($pages) }} {{ count($pages) === 1 ? 'sheet' : 'sheets' }}. Print at 100% scale with background graphics enabled.</p></div>@endunless
@foreach($pages as $placements)
@unless($preview)<section class="print-sheet{{ isset($placements[0]['scale']) ? ' is-a4' : '' }}">@endunless
@foreach($placements as $placement)
@php($printCard = $printCards[$placement['index']])
@unless($preview)<div class="print-slot" style="left:{{ $placement['x'] }}mm;top:{{ $placement['y'] }}mm;width:{{ $placement['width'] }}mm;height:{{ $placement['height'] }}mm;@if(isset($placement['scale']))transform:scale({{ $placement['scale'] }});transform-origin:top left;@endif">@endunless
<div class="print-card">@include('restaurant.tables.card', ['sticker' => $printCard['sticker'], 'qrImage' => $printCard['qrImage'], 'scanText' => $printCard['sticker']['scan_text'], 'locationLabel' => $printCard['locationLabel'] ?? null])</div>
@unless($preview)</div>@endunless
@endforeach
@unless($preview)</section>@endunless
@endforeach
@unless($preview || request()->boolean('manual'))
<script>
window.addEventListener('load',async()=>{
 await Promise.all([...document.images].map(img=>img.decode?.().catch(()=>{})));
 if(document.fonts)await document.fonts.ready;
 window.fitSignatureTitles?.();
 requestAnimationFrame(()=>requestAnimationFrame(()=>window.print()));
});
</script>
@endunless
</body></html>
