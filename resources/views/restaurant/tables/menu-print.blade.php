@php
    $preview = request()->boolean('preview');
    $layout = $preview ? null : \App\Support\QrPrintLayout::pack($printCards);
    $pages = $preview ? [array_map(fn($index)=>['index'=>$index], array_keys($printCards))] : $layout['pages'];
@endphp
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>{{ $restaurant->name }} QR cards</title>
@include('restaurant.tables.card-style')
<style>
@page { size: {{ $layout['paperWidth'] ?? 297 }}mm {{ $layout['paperHeight'] ?? 420 }}mm; margin: 0; }
body{margin:0;font-family:Arial,sans-serif;background:#e9e9e7}
.print-actions{margin:20px}.print-actions button{padding:12px 20px;cursor:pointer}
.print-sheet{position:relative;box-sizing:border-box;width:{{ $layout['paperWidth'] ?? 297 }}mm;height:{{ $layout['paperHeight'] ?? 420 }}mm;margin:0 auto 20px;background:white;overflow:hidden;box-shadow:0 2px 12px #0002;break-after:page;page-break-after:always}
.print-sheet:last-child{break-after:auto;page-break-after:auto}
.print-slot{position:absolute;overflow:hidden}.print-card{break-inside:avoid;page-break-inside:avoid;margin:0}
@media print{html,body{margin:0!important;padding:0!important;background:white}.print-actions{display:none}.print-sheet{margin:0;box-shadow:none}*{print-color-adjust:exact;-webkit-print-color-adjust:exact}}
@if($preview)body{width:600px;min-height:600px;display:flex;align-items:center;justify-content:center;background:white}@endif
</style></head><body>
@unless($preview)<div class="print-actions"><button onclick="window.print()">Print / Save PDF</button><p>{{ count($pages) }} A3 {{ $layout['orientation'] }} {{ count($pages) === 1 ? 'sheet' : 'sheets' }} · Cards keep their selected sizes and orientations, with 3 mm gaps and 10 mm page margins. Print at 100% scale with background graphics enabled.</p></div>@endunless
@foreach($pages as $placements)
@unless($preview)<section class="print-sheet">@endunless
@foreach($placements as $placement)
@php($printCard = $printCards[$placement['index']])
@unless($preview)<div class="print-slot" style="left:{{ $placement['x'] }}mm;top:{{ $placement['y'] }}mm;width:{{ $placement['width'] }}mm;height:{{ $placement['height'] }}mm">@endunless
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
