@php($grid=\App\Support\QrPrintLayout::grid($sticker))
<section class="qr-page{{ ($sticker['orientation'] ?? 'portrait') === 'landscape' ? ' is-landscape' : '' }}" data-paper-orientation="{{ $grid['orientation'] }}" data-card-type="{{ $type }}" data-card-size="{{ $sticker['card_size'] ?? 'large' }}" style="--sheet-width:{{ $grid['paperWidth'] }}mm;--sheet-height:{{ $grid['paperHeight'] }}mm;--card-width:{{ $grid['width'] }}mm;--card-height:{{ $grid['height'] }}mm;--columns:{{ $grid['columns'] }};--rows:{{ $grid['rows'] }}">
@foreach($tables as $table)
@include('restaurant.tables.card', ['qrImage'=>$qrImages[$table->id], 'scanText'=>$sticker[$type.'_scan_text'], 'locationLabel'=>$table->displayLabel()])
@endforeach
</section>
