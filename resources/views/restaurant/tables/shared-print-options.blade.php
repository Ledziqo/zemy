<div style="margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
    <button type="button" id="open-shared-print" class="qr-save" style="background:#d22630;color:white;padding:12px 20px;border:0;border-radius:8px;font-weight:700;cursor:pointer;">Print QR cards</button>
</div>
<style>
.shared-print-dialog{width:min(94vw,900px);max-height:90vh;overflow:auto;border:1px solid #8885;border-radius:16px;padding:24px;background:#191b22;color:#f4f1ec}.shared-print-dialog::backdrop{background:#000a}.shared-print-dialog h2{font-size:22px;font-weight:700}.shared-print-dialog label{display:grid;gap:7px;font-size:13px;margin-top:16px}.shared-print-dialog select{background:#101116;color:#fff;border:1px solid #8886;border-radius:8px;padding:11px;width:100%}.shared-print-dialog fieldset{border:1px solid #8885;border-radius:10px;padding:0 16px 16px;margin-top:20px}.shared-print-dialog legend{padding:0 6px;font-weight:700}.shared-print-dialog p{font-size:12px;opacity:.75;margin-top:12px}.shared-print-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:24px}.shared-print-actions button{border:1px solid #8886;border-radius:8px;padding:11px 16px;background:transparent;color:inherit;cursor:pointer}.shared-print-actions button[type=submit]{background:#d22630;border-color:#d22630;color:white;font-weight:700}.shared-print-dialog [hidden]{display:none!important}
.shared-print-row{display:grid;grid-template-columns:140px 1fr;gap:20px;align-items:center}.shared-print-fields{display:grid;grid-template-columns:1.4fr 1fr .7fr;gap:12px}.shared-print-fields label{margin-top:8px}.shared-print-thumb{width:140px;height:140px;overflow:hidden;background:white;border-radius:8px;margin-top:12px}.shared-print-thumb iframe{width:600px;height:600px;border:0;transform:scale(.23333);transform-origin:top left;pointer-events:none}.shared-print-fields input{min-width:0;width:100%}@media(max-width:600px){.shared-print-row{grid-template-columns:100px 1fr;gap:12px}.shared-print-thumb{width:100px;height:125px}.shared-print-thumb iframe{transform:scale(.166667)}.shared-print-fields{grid-template-columns:1fr}.shared-print-fields label{margin-top:4px}.shared-print-dialog{padding:18px}.shared-print-dialog select{padding:8px}}
</style>
<dialog class="shared-print-dialog" id="shared-print-dialog" aria-labelledby="shared-print-title">
<form method="get" action="{{ route('restaurant.tables.index') }}" target="_blank" id="shared-print-form">
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
<h2 id="shared-print-title">Print QR cards</h2>
<a class="qr-save" href="{{ route('restaurant.tables.index', ['print' => 'sample']) }}" target="_blank" rel="noopener">Print sample</a>
</div>
<input type="hidden" name="print" value="shared-cards">

@if(!$restaurant->isMenuOnly())
<p>Each selected group prints a unique QR for every active table or room. The preview shows the first one.</p>
@endif
<p>Select the cards to include. Each has its own layout and size.</p>
<input type="hidden" name="print_card" id="shared-print-card" value="menu">
@php
    $printChoices = [];
    if ($restaurant->isMenuOnly()) {
        foreach ($restaurant->menus()->where('is_active', true)->get() as $printMenu) {
            $printChoices['menu_'.$printMenu->id] = $printMenu->name;
        }
    } else {
        foreach (['table' => 'Table cards', 'room' => 'Room cards'] as $kind => $title) {
            if (!empty($previewCards[$kind]['qr'])) $printChoices[$kind] = $title;
        }
    }
    foreach ($restaurant->namedQrCards() as $key => $name) {
        if ($restaurant->linkedMenu($key)?->is_active) $printChoices[$key] = $name;
    }
    if ($restaurant->informationCardEnabled()) $printChoices['information']='Information card';
    if ($restaurant->reviewCardEnabled()) $printChoices['review']='Review card';
@endphp
@foreach($printChoices as $purpose => $label)
@php($type = str_starts_with($purpose, 'menu_') ? 'table' : $purpose)
@php($printDesign = $qrMenuDesigns[$purpose] ?? $qrCardDesigns[$type])
@php($savedOrientation = $printDesign['preferred_orientation'])
@php($readyLayouts = collect($printDesign['orientations'])->filter(fn ($layout) => empty($layout['background_required']) || !empty($layout['background_url']))->keys())
<fieldset data-print-purpose="{{ $purpose }}" data-ready-layouts="{{ $readyLayouts->implode(' ') }}"><legend><label style="display:flex;align-items:center;gap:8px;margin:0;"><input type="checkbox" name="print_cards[]" data-include-card value="{{ $purpose }}" @checked($readyLayouts->contains($savedOrientation))> {{ $label }}</label></legend>
<div class="shared-print-row"><div class="shared-print-thumb"><iframe data-card-preview title="{{ $label }} print preview" tabindex="-1"></iframe></div><div><div class="shared-print-fields">
<label>Orientation<select name="print_options[{{ $purpose }}][orientation]" data-print-orientation><option value="portrait" @selected($savedOrientation === 'portrait')>Portrait</option><option value="landscape" @selected($savedOrientation === 'landscape')>Landscape</option></select></label>
<label>Card size<select name="print_options[{{ $purpose }}][size]" data-print-size>
@foreach(['small'=>'Small','medium'=>'Medium','large'=>'Large'] as $size=>$sizeLabel)<option value="{{ $size }}" @selected(($printDesign['orientations'][$savedOrientation]['card_size'] ?? 'large') === $size)>{{ $sizeLabel }}</option>@endforeach
</select></label><label>{{ in_array($purpose, ['table', 'room']) ? "Copies per $purpose" : "Copies" }}<input type="number" name="print_options[{{ $purpose }}][copies]" min="1" max="50" value="1" style="background:#101116;color:white;border:1px solid #8886;border-radius:8px;padding:11px"></label></div><p data-print-dimensions></p></div></div>
<label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="print_options[{{ $purpose }}][a4]" value="1" data-print-a4> Enlarge onto its own A4 portrait sheet</label>
</fieldset>
@endforeach
<p>Selected A4 cards each get a portrait sheet. Other cards are packed onto A4 sheets.</p>
<div class="shared-print-actions"><button type="button" id="close-shared-print">Cancel</button><button type="submit">Print / Save PDF</button></div>
</form></dialog>
<script>
(()=>{const dialog=document.getElementById('shared-print-dialog'),form=document.getElementById('shared-print-form'),choice=document.getElementById('shared-print-card');
const endpoint=@json(route('restaurant.tables.index'));
function update(){
 const checked=[...form.querySelectorAll('[data-include-card]:checked')];choice.value=checked.length===2?'both':(checked[0]?.value||'menu');
 let missingBackground=false;
 form.querySelectorAll('[data-print-purpose]').forEach(group=>{
  const included=group.querySelector('[data-include-card]').checked;group.querySelectorAll('select,input[type=number]').forEach(select=>select.disabled=!included);
  const a4=group.querySelector('[data-print-a4]').checked;
  group.querySelectorAll('[data-print-orientation],[data-print-size]').forEach(field=>field.disabled=!included||a4);
  const purpose=group.dataset.printPurpose,size=a4?'large':group.querySelector('[data-print-size]').value,orientation=a4?'portrait':group.querySelector('[data-print-orientation]').value,landscape=orientation==='landscape';const dims={small:[50,93.3],medium:[62.5,116.7],large:[75,140]}[size];group.querySelector('[data-print-dimensions]').textContent=a4?'A4 portrait · 210 × 297 mm':(landscape?[dims[1],dims[0]]:dims).join(' × ')+' mm';
  if(!group.dataset.readyLayouts.split(' ').includes(orientation)){
   if(included) missingBackground=true;
   group.querySelector('[data-print-dimensions]').textContent='Upload a '+orientation+' background in QR Studio before printing.';
  }
  const url=new URL(endpoint);url.searchParams.set('print','shared-cards');url.searchParams.append('print_cards[]',purpose);url.searchParams.set('preview','1');if(purpose==='information')url.searchParams.set('card','information');url.searchParams.set('print_options['+purpose+'][orientation]',orientation);url.searchParams.set('print_options['+purpose+'][size]',size);const frame=group.querySelector('[data-card-preview]');if(dialog.open&&frame.getAttribute('src')!==url.href)frame.src=url.href;
 });
 form.querySelector('button[type="submit"]').disabled=checked.length===0||missingBackground;
}
document.getElementById('open-shared-print').addEventListener('click',()=>{dialog.showModal();update();});document.getElementById('close-shared-print').addEventListener('click',()=>dialog.close());form.addEventListener('change',update);form.addEventListener('submit',()=>dialog.close());update();})();
</script>
