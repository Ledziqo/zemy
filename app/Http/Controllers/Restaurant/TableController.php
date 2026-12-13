<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Support\ImageOptimizer;
use App\Support\PublicMenuCache;
use App\Support\PublicSitemapCache;
use App\Support\QrCardBackground;
use App\Support\QrSetupPackStore;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

class TableController extends Controller
{
    private ?\App\Models\Menu $selectedMenu = null;
    private bool $sharedMenuContext = false;
    private ?array $legacyQrPreset = null;

    private function restaurant(Request $request, bool $includeMenuPreviews = false) {
        $restaurant = $request->user()->restaurant;
        $this->selectedMenu = \App\Models\Menu::selected($request, $restaurant);
        $this->sharedMenuContext = $restaurant->isMenuOnly() || ($request->filled('menu_id') && $request->filled('print')) || $request->query('print') === 'shared-cards';
        view()->share('selectedMenu', $this->selectedMenu);
        view()->share('qrMenuDesigns', []);
        if (!$restaurant->isMenuOnly() || !$includeMenuPreviews) return $restaurant;
        $original=$this->selectedMenu; $menuDesigns=[]; $originalContext=$this->sharedMenuContext;
        $this->sharedMenuContext=true;
        foreach ($restaurant->menus()->get() as $menu) {
            $menu->setRelation('restaurant', $restaurant);
            $this->selectedMenu=$menu;
            $menuDesigns['menu_'.$menu->id]=['name'=>$menu->name, 'has_custom_card'=>!empty($menu->qr_design)]+$this->qrCardDesigns($restaurant)['table'];
            if ($includeMenuPreviews) {
                $design = $menuDesigns['menu_'.$menu->id];
                $layout = $design['orientations'][$design['preferred_orientation']];
                $menuDesigns['menu_'.$menu->id]['qr'] = 'data:image/svg+xml;base64,'.base64_encode($this->buildQr($restaurant, null, $layout));
            }
        }
        $this->selectedMenu=$original;
        $this->sharedMenuContext=$originalContext;
        view()->share('qrMenuDesigns',$menuDesigns);
        return $restaurant;
    }

    public function index(Request $request)
    {
        $restaurant = $this->restaurant($request, !$request->filled('download') && ! $request->filled('print') && ! $request->filled('preview_card'));
        $sample = $request->query('print') === 'sample';
        if ($sample || $request->query('print') === 'shared-cards') {
            $this->sharedMenuContext = $restaurant->isMenuOnly();
            $locations = $this->sharedMenuContext ? collect() : $restaurant->tables()
                ->where('is_active', true)->orderBy('id')->get()
                ->each(fn ($point) => $point->setRelation('restaurant', $restaurant))
                ->groupBy(fn ($point) => $point->isRoomServicePoint() ? 'room' : 'table');
            if ($sample) {
                $cards = $this->sharedMenuContext
                    ? $restaurant->menus()->where('is_active', true)->pluck('id')->map(fn ($id) => 'menu_'.$id)->all()
                    : $locations->keys()->all();
                foreach ($restaurant->namedQrCards() as $key => $name) {
                    if ($restaurant->linkedMenu($key)?->is_active) $cards[] = $key;
                }
                if ($restaurant->informationCardEnabled()) $cards[] = 'information';
                if ($restaurant->reviewCardEnabled()) $cards[] = 'review';
            }
            $options = $sample ? ['print_cards' => $cards] : $request->validate([
                'print_cards'=>['required','array','min:1','max:100'],
                'print_cards.*'=>['required','string','distinct'],
                'print_options'=>['sometimes','array'],
                'print_options.*'=>['array:orientation,size,copies,a4'],
                'print_options.*.orientation'=>['sometimes','in:portrait,landscape'],
                'print_options.*.size'=>['sometimes','in:small,medium,large'],
                'print_options.*.a4'=>['sometimes','boolean'],
                'print_options.*.copies'=>['sometimes','integer','min:1','max:50'],
                'menu_orientation'=>['sometimes','in:portrait,landscape'], 'menu_size'=>['sometimes','in:small,medium,large'],
                'information_orientation'=>['sometimes','in:portrait,landscape'], 'information_size'=>['sometimes','in:small,medium,large'],
                'review_orientation'=>['sometimes','in:portrait,landscape'], 'review_size'=>['sometimes','in:small,medium,large'],
            ]);
            $printCards=[]; $originalMenu=$this->selectedMenu;
            foreach ($options['print_cards'] as $key) {
                $purpose=$key;
                if (preg_match('/^menu_(\d+)$/', $key, $match)) {
                    $this->selectedMenu=$restaurant->menus()->findOrFail($match[1]);
                    $purpose='menu';
                } elseif (!isset($restaurant->namedQrCards()[$key]) && !in_array($key,['menu','information','review','table','room'],true)) abort(422, 'Unknown card.');
                abort_unless(match($purpose) {'menu'=>$this->sharedMenuContext, 'table','room'=>$locations->has($purpose), 'information'=>$restaurant->informationCardEnabled(), 'review'=>$restaurant->reviewCardEnabled(), default=>$restaurant->linkedMenu($key)?->is_active},403);
                $designs=$this->qrCardDesigns($restaurant);
                $type=$purpose==='menu'?'table':$purpose;
                $points = $locations->get($purpose, collect([null]));
                if ($sample) {
                    $point = $points->first();
                    foreach (['landscape', 'portrait'] as $orientation) {
                        $sticker = $designs[$type]['orientations'][$orientation];
                        if ($this->needsBackground($sticker)) continue;
                        $qrImage = 'data:image/svg+xml;base64,'.base64_encode($this->buildQr($restaurant, $point, $sticker));
                        foreach (['small', 'medium', 'large'] as $size) {
                            $printCards[] = ['sticker' => array_replace($sticker, ['card_size' => $size]), 'qrImage' => $qrImage, 'locationLabel' => $point?->displayLabel()];
                        }
                    }
                    $this->selectedMenu = $originalMenu;
                    continue;
                }
                $settings=$options['print_options'][$key]??[];
                $a4 = (bool) ($settings['a4'] ?? false);
                $orientation=$a4 ? 'portrait' : ($settings['orientation']??$options[$purpose.'_orientation']??$designs[$type]['preferred_orientation']);
                $sticker=$designs[$type]['orientations'][$orientation];
                if ($this->needsBackground($sticker) && $request->boolean('preview')) {
                    return response('Upload a background in QR Studio to preview this layout.');
                }
                $this->requirePrintBackground($sticker);
                $sticker['card_size']=$a4 ? 'large' : ($settings['size']??$options[$purpose.'_size']??$sticker['card_size']);
                if ($request->boolean('preview')) $points = $points->take(1);
                $copies = $settings['copies'] ?? 1;
                abort_if(count($printCards) + $points->count() * $copies > 200, 422, 'Print up to 200 cards at a time.');
                foreach ($points as $point) {
                    $qrImage = 'data:image/svg+xml;base64,'.base64_encode($this->buildQr($restaurant, $point, $sticker));
                    for ($copy = 0; $copy < $copies; $copy++) {
                        $printCards[] = compact('a4', 'sticker', 'qrImage') + ['locationLabel' => $point?->displayLabel()];
                    }
                }
                $this->selectedMenu=$originalMenu;
            }
            abort_if($printCards === [], 422, 'Upload a card background in QR Studio before printing a sample.');
            return view('restaurant.tables.menu-print',compact('restaurant','printCards','sample'));
        }
        if ($request->query('card') === 'review') {
            abort_unless($restaurant->reviewCardEnabled(), 403);
        }
        if ($request->query('card') === 'review' && ($this->sharedMenuContext || $request->filled('print'))) {
            abort_unless($restaurant->reviewCardEnabled(), 403);
            $designs = $this->qrCardDesigns($restaurant);
            $options = $request->validate(['orientation'=>['sometimes','in:portrait,landscape'], 'size'=>['sometimes','in:small,medium,large']]);
            $orientation = $options['orientation'] ?? $designs['review']['preferred_orientation'];
            $sticker = $designs['review']['orientations'][$orientation];
            $sticker['card_size'] = $options['size'] ?? $sticker['card_size'];
            $qrImage = 'data:image/svg+xml;base64,'.base64_encode($this->buildQr($restaurant, null, $sticker));
            if ($request->query('print') === 'review-card') {
                $this->requirePrintBackground($sticker);
                $printCards = [['sticker'=>$sticker, 'qrImage'=>$qrImage]];
                return view('restaurant.tables.menu-print', compact('restaurant','printCards'));
            }
            if ($this->sharedMenuContext) {
                return view('restaurant.tables.review', ['restaurant'=>$restaurant,'sticker'=>$sticker,'qrImage'=>$qrImage,
                    'qrCardDesigns'=>$designs,'designType'=>'review','designOrientation'=>$orientation,
                    'previewCards'=>$this->sharedPreviewCards($restaurant,$designs)]);
            }
        }
        if ($request->has('preview_card') && !$restaurant->isMenuOnly()) {
            $options = $request->validate([
                'preview_card' => ['required', 'in:table,room'],
                'orientation' => ['required', 'in:portrait,landscape'],
                'size' => ['required', 'in:small,medium,large'],
            ]);
            $type = $options['preview_card'];
            $table = $restaurant->tables()->where('is_active', true)->get()->first(
                fn (RestaurantTable $table) => $type === 'room' ? $table->isRoomServicePoint() : !$table->isRoomServicePoint()
            );
            if (!$table) return response('Add an active '.($type === 'room' ? 'room' : 'table').' to preview its card.');
            $table->setRelation('restaurant', $restaurant);
            $sticker = $this->qrCardDesigns($restaurant)[$type]['orientations'][$options['orientation']];
            if ($this->needsBackground($sticker)) return response('Upload a background in QR Studio to preview this layout.');
            $sticker['card_size'] = $options['size'];
            $printCards = [['sticker' => $sticker, 'qrImage' => 'data:image/svg+xml;base64,'.base64_encode($this->buildQr($restaurant, $table, $sticker)), 'locationLabel' => $table->displayLabel()]];
            return view('restaurant.tables.menu-print', compact('restaurant', 'printCards'));
        }
        if ($request->query('card') === 'information') abort_unless($restaurant->informationCardEnabled(), 403);
        if ($restaurant->isMenuOnly() || ($request->filled('menu_id') && $request->filled('print')) || ($request->query('card') === 'information' && ($request->filled('print') || $request->filled('download')))) {
            if ($request->query('download') === 'menu-qr') return $this->menuQr($request);
            if ($request->query('print') === 'menu-card') {
                $options = $request->validate([
                    'print_card' => ['sometimes', 'in:menu,information,both'],
                    'menu_orientation' => ['sometimes', 'in:portrait,landscape'],
                    'menu_size' => ['sometimes', 'in:small,medium,large'],
                    'information_orientation' => ['sometimes', 'in:portrait,landscape'],
                    'information_size' => ['sometimes', 'in:small,medium,large'],
                ]);
                $choice = $options['print_card'] ?? ($request->query('card') === 'information' ? 'information' : 'menu');
                if (in_array($choice, ['information', 'both'], true)) abort_unless($restaurant->informationCardEnabled(), 403);
                abort_unless($restaurant->isMenuOnly() || $choice === 'information', 403);
                $designs = $this->qrCardDesigns($restaurant);
                $printCards = [];
                foreach ($choice === 'both' ? ['menu', 'information'] : [$choice] as $purpose) {
                    $type = $purpose === 'information' ? 'information' : 'table';
                    $orientation = $options[$purpose.'_orientation'] ?? $designs[$type]['preferred_orientation'];
                    $sticker = $designs[$type]['orientations'][$orientation];
                    $this->requirePrintBackground($sticker);
                    $sticker['card_size'] = $options[$purpose.'_size'] ?? $sticker['card_size'];
                    $printCards[] = [
                        'sticker' => $sticker,
                        'qrImage' => 'data:image/svg+xml;base64,'.base64_encode($this->buildQr($restaurant, null, $sticker)),
                    ];
                }
                return view('restaurant.tables.menu-print', compact('restaurant', 'printCards'));
            }
            $designs = $this->qrCardDesigns($restaurant);
            $type = $request->query('card') === 'information' ? 'information' : 'table';
            $orientation = $designs[$type]['preferred_orientation'];
            $sticker = $designs[$type]['orientations'][$orientation];
            $qrImage = 'data:image/svg+xml;base64,'.base64_encode($this->buildQr($restaurant, null, $sticker));
            return view($request->query('print') === 'menu-card' ? 'restaurant.tables.menu-print' : 'restaurant.tables.menu-only', [
                'restaurant' => $restaurant,
                'menuUrl' => $this->selectedMenu->publicUrl(),
                'qrImage' => $qrImage,
                'sticker' => $sticker,
                'qrCardDesigns' => $designs,
                'designType' => $type,
                'designOrientation' => $orientation,
                'previewCards' => $this->sharedPreviewCards($restaurant, $designs),
            ]);
        }
        $tables = $restaurant->tables()->orderByRaw('CAST(table_number AS UNSIGNED)')->paginate(50);
        $designs = $this->qrCardDesigns($restaurant);
        $activeTables = $restaurant->tables()->where('is_active', true)->get();
        $activeTables->each(fn (RestaurantTable $table) => $table->setRelation('restaurant', $restaurant));
        $previewCards = [];
        $current = $request->boolean('studio_qr') ? $request->query('card') : old('design_type', $request->query('card', 'table'));
        $preview = function ($key, $point = null) use ($restaurant, $designs, $current) {
            if ($key !== $current) return route('restaurant.tables.index', ['card'=>$key, 'studio_qr'=>1], false);
            $layout = $designs[$key]['orientations'][$designs[$key]['preferred_orientation']];
            return 'data:image/svg+xml;base64,'.base64_encode($this->buildQr($restaurant, $point, $layout));
        };
        foreach (['table', 'room'] as $type) {
            $previewTable = $activeTables->first(fn (RestaurantTable $table) => $type === 'room' ? $table->isRoomServicePoint() : ! $table->isRoomServicePoint());
            $previewCards[$type] = [
                'qr' => $previewTable ? $preview($type, $previewTable) : null,
                'label' => $previewTable?->displayLabel() ?? ($type === 'room' ? 'Room 204' : 'Table 1'),
            ];
        }
        $standalone = array_keys($restaurant->namedQrCards());
        if ($restaurant->reviewCardEnabled()) $standalone[] = 'review';
        if ($restaurant->informationCardEnabled()) $standalone[] = 'information';
        foreach ($standalone as $key) {
            $previewCards[$key] = ['label'=>'', 'qr'=>$preview($key)];
        }
        if ($request->boolean('studio_qr')) {
            $qr = $previewCards[$request->query('card')]['qr'] ?? null;
            abort_unless(is_string($qr) && str_starts_with($qr, 'data:'), 404);
            return response($qr)->header('Content-Type','text/plain')->header('Cache-Control','private, no-store');
        }
        $allowedTypes = array_keys($previewCards);
        $requestedType = $current;
        $designType = in_array($requestedType, $allowedTypes, true) ? $requestedType : 'table';
        $designOrientation = old('orientation', $designs[$designType]['preferred_orientation']);
        $designOrientation = in_array($designOrientation, ['portrait', 'landscape'], true) ? $designOrientation : $designs[$designType]['preferred_orientation'];
        $sticker = $designs[$designType]['orientations'][$designOrientation];
        return view('restaurant.tables.index', [
            'restaurant' => $restaurant,
            'tables' => $tables,
            'sticker' => $sticker,
            'previewCards' => $previewCards,
            'qrCardDesigns' => $designs,
            'designType' => $designType,
            'designOrientation' => $designOrientation,
        ]);
    }

    private function sharedPreviewCards($restaurant, array $designs): array
    {
        $cards = [];
        foreach (['table', 'room', 'information', 'review'] as $type) {
            if ($type === 'information' && !$restaurant->informationCardEnabled()) continue;
            if ($type === 'review' && !$restaurant->reviewCardEnabled()) continue;
            $sticker = $designs[$type]['orientations'][$designs[$type]['preferred_orientation']];
            $cards[$type] = ['qr' => 'data:image/svg+xml;base64,'.base64_encode($this->buildQr($restaurant, null, $sticker)), 'label' => ''];
        }
        return $cards;
    }

    public function menuQr(Request $request)
    {
        $restaurant = $this->restaurant($request);
        if ($request->query('card') === 'information') abort_unless($restaurant->informationCardEnabled(), 403);
        $designs = $this->qrCardDesigns($restaurant);
        $type = $request->query('card') === 'information' ? 'information' : 'table';
        $sticker = $designs[$type]['orientations'][$designs[$type]['preferred_orientation']];
        return response($this->buildQr($restaurant, null, $sticker))
            ->header('Content-Type', 'image/svg+xml')
            ->header('Content-Disposition', 'attachment; filename="zemtab-'.$restaurant->slug.'-menu.svg"');
    }

    public function saveDesign(Request $request)
    {
        if ($request->boolean('create_named_card')) {
            $hotel = $request->user()->restaurant;
            abort_if($hotel->isMenuOnly(), 403);
            $input = $request->validate([
                'card_name' => ['required','string','max:40'],
                'linked_menu' => ['required','integer'],
            ]);
            $key = 'card_'.\Illuminate\Support\Str::uuid();
            DB::transaction(function () use ($hotel, $input, $key) {
                $account = Restaurant::lockForUpdate()->findOrFail($hotel->id);
                $menu = $account->menus()->where('is_active', true)->findOrFail($input['linked_menu']);
                $settings = $account->settings ?? [];
                if (in_array(mb_strtolower($input['card_name']), array_map('mb_strtolower', array_merge(
                    array_values($account->menuQrChoices()), ['Hotel information','Guest reviews']
                )), true)) {
                    throw ValidationException::withMessages(['card_name'=>'Choose a different card name.']);
                }
                $settings['named_qr_cards'][$key] = $input['card_name'];
                $settings['qr_menu_links'][$key] = $menu->id;
                $account->update(['settings'=>$settings]);
            });
            PublicMenuCache::bump($hotel->fresh());
            return redirect()->route('restaurant.tables.index', ['card'=>$key])->with('success','Card created. You can edit its layout below.');
        }
        if ($request->boolean('reset_legacy_qr_layout')) {
            $restaurant = $this->restaurant($request);
            DB::transaction(function () use ($restaurant) {
                $venue = Restaurant::query()->lockForUpdate()->findOrFail($restaurant->id);
                $settings = $venue->settings ?? [];
                if (! empty($settings['qr_backgrounds'])) {
                    $settings['qr_backgrounds_archived'][] = $settings['qr_backgrounds'];
                }
                unset($settings['qr_backgrounds']);
                unset($settings['qr_sticker']);
                $settings['qr_background_required'] = true;
                $venue->update(['settings' => $settings]);
                $venue->menus()->update(['qr_design' => null]);
            });
            QrSetupPackStore::invalidate((int) $restaurant->id);
            return redirect()->route('restaurant.tables.index', $this->sharedMenuContext ? ['menu_id' => $this->selectedMenu?->id] : [], 303)
                ->with('success', 'This hotel’s legacy layouts were reset and its old SVG backgrounds detached. Upload a fresh SVG to continue.');
        }
        if ($request->boolean('upload_qr_background') || $request->boolean('remove_qr_background')) {
            return $this->uploadBackground($request);
        }

        $rules = [];
        foreach (['background_color', 'border_color', 'text_color', 'accent_color', 'qr_color'] as $key) {
            $rules[$key] = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        }
        foreach (['title_color', 'kicker_color', 'hint_color', 'location_color'] as $key) {
            $rules[$key] = ['sometimes', 'regex:/^(match|#[0-9a-fA-F]{6})$/'];
        }
        $rules['svg_palette'] = ['sometimes', 'string', 'regex:/\A(?:original|[a-f0-9]{12}(?:,[a-f0-9]{12}){0,31})\z/'];
        $qrAppearanceRules = [
            'qr_module_shape' => ['sometimes', 'in:square,rounded,dots'],
            'qr_corner_shape' => ['sometimes', 'in:square,rounded,circle'],
            'qr_corner_ring' => ['sometimes', 'regex:/^(match|#[0-9a-fA-F]{6})$/'],
            'qr_corner_center' => ['sometimes', 'regex:/^(match|#[0-9a-fA-F]{6})$/'],
        ];
        $qrAppearanceRules['logo_backing'] = $qrAppearanceRules['qr_corner_center'];
        $qrAppearanceRules['center_backing'] = $qrAppearanceRules['qr_corner_center'];
        if ($request->boolean('apply_qr_appearance_to_all')) {
            $appearance = $request->validate(array_map(
                static fn (array $rule) => ['required', $rule[1]],
                $qrAppearanceRules,
            ) + ['qr_color' => $rules['qr_color']]);

            return $this->saveCardSettingsToAll($request, $appearance, 'QR appearance saved to every card and both orientations.');
        }
        if ($request->boolean('apply_colors_to_all')) {
            $colors = $request->validate($rules);
            $colors['qr_background_color'] = $colors['background_color'];
            return $this->saveCardSettingsToAll($request, $colors, 'Colors saved to every QR card and both orientations.');
        }
        $rules['qr_background_color'] = $rules['background_color'];
        $rules['orientation'] = ['required', 'in:portrait,landscape'];
        $rules['card_size'] = ['required', 'in:small,medium,large'];
        foreach (['logo_size' => [1, 200], 'logo_width' => [1, 200], 'logo_x' => [-200, 300], 'logo_y' => [-200, 400], 'heading_x' => [-300, 300], 'heading_y' => [-300, 400], 'kicker_x' => [-300, 300], 'kicker_y' => [-300, 400], 'title_x' => [-300, 300], 'title_y' => [-300, 400], 'location_x' => [-300, 300], 'location_y' => [-300, 400], 'scan_x' => [-300, 300], 'scan_y' => [-300, 400], 'frame_x' => [-300, 300], 'frame_y' => [-300, 400], 'hint_x' => [-300, 300], 'hint_y' => [-300, 400], 'footer_x' => [-300, 300], 'footer_y' => [-300, 400], 'text_size' => [14, 22], 'qr_size' => [38, 50], 'detail_size' => [6, 9], 'footer_size' => [50, 200], 'art_opacity' => [10, 100]] as $key => [$min, $max]) {
            $rules[$key] = ['required', 'integer', "between:$min,$max"];
        }
        $rules += $qrAppearanceRules;
        $rules['design_type'] = ['required', \Illuminate\Validation\Rule::in(array_merge(['table','room','information','review'], array_keys($request->user()->restaurant->namedQrCards())))];
        $rules['scan_text'] = ['required', 'string', 'max:40'];
        $rules['kicker_text'] = ['sometimes', 'nullable', 'string', 'max:100'];
        $rules['hint_text'] = ['sometimes', 'required', 'string', 'max:80'];
        $rules['elements'] = ['sometimes', 'array'];
        foreach (['logo','cross','line_left','line_right','kicker_text','title','location','frame','hint','stars','footer','credit','zemtab','art'] as $element) {
            $rules['elements.'.$element] = ['sometimes', 'array:x,y,sx,sy,r,visible'];
            $rules['elements.'.$element.'.visible'] = ['sometimes', 'boolean'];
            foreach (['x','y','sx','sy','r'] as $dimension) {
                $rules['elements.'.$element.'.'.$dimension] = ['sometimes', 'numeric', in_array($dimension, ['sx','sy'], true) ? 'between:0.02,20' : ($dimension === 'r' ? 'between:-360,360' : 'between:-1000,1000')];
            }
        }
        $rules['qr_logo'] = ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:4096'];
        $rules['remove_qr_logo'] = ['nullable', 'boolean'];
        $rules['apply_colors_to_all'] = ['nullable', 'boolean'];
        $rules['sync_to_all'] = ['nullable', 'boolean'];
        $data = $request->validate($rules);
        if (array_key_exists('kicker_text', $data)) {
            $data['kicker_text'] = (string) ($data['kicker_text'] ?? '');
            $data['kicker_text_customized'] = true;
        }
        $data['qr_background_color'] = $data['background_color'];
        // These controls are request-only; never store the UploadedFile or the
        // checkbox itself inside the JSON settings column.
        $syncToAll = $request->boolean('sync_to_all');
        unset($data['qr_logo'], $data['remove_qr_logo'], $data['apply_colors_to_all'], $data['sync_to_all']);
        $restaurant = $this->restaurant($request);
        $settings = $restaurant->settings ?? [];
        $type = $restaurant->isMenuOnly() && $data['design_type'] === 'room' ? 'table' : $data['design_type'];
        if ($type === 'information') abort_unless($restaurant->informationCardEnabled(), 403);
        if ($type === 'review') abort_unless($restaurant->reviewCardEnabled(), 403);
        unset($data['design_type']);
        $orientation = $data['orientation'];
        $scanText = $data['scan_text'];
        unset($data['scan_text']);
        $qrSticker = $settings['qr_sticker'] ?? [];
        $originalTableDesign = $qrSticker['designs']['table'] ?? null;
        if ($this->selectedMenu && $this->sharedMenuContext && $this->selectedMenu->qr_design) $qrSticker['designs']['table'] = $this->selectedMenu->qr_design;
        $designs = $this->qrCardDesigns($restaurant);
        $current = $designs[$type]['orientations'][$orientation];
        unset($current['scan_text'], $current['logo_url'], $current['restaurant_logo_url'], $current['background_url'], $current['background_required']);
        $data[$type.'_scan_text'] = $scanText;
        $data['headline_customized'] = true;
        if ($request->hasFile('qr_logo')) {
            $data['qr_logo_path'] = ImageOptimizer::storeUpload($request->file('qr_logo'), 'restaurants/qr-logos-previewed', 2000, 95);
        } elseif ($request->boolean('remove_qr_logo')) {
            $data['qr_logo_path'] = null;
        }
        // Keep the QR itself high contrast regardless of the decorative palette.
        $typeDesign = $qrSticker['designs'][$type] ?? [];
        $orientationDesigns = $typeDesign['orientations'] ?? [];
        if (! array_key_exists('orientations', $typeDesign)) {
            $legacyOrientation = in_array($typeDesign['orientation'] ?? null, ['portrait', 'landscape'], true)
                ? $typeDesign['orientation']
                : ($qrSticker['orientation'] ?? 'portrait');
            if ($typeDesign !== []) {
                $orientationDesigns[$legacyOrientation] = array_merge($current, $typeDesign);
            }
        }
        $orientationDesigns[$orientation] = array_merge($current, $orientationDesigns[$orientation] ?? [], $data);
        $qrSticker['designs'][$type] = [
            'preferred_orientation' => $orientation,
            'orientations' => $orientationDesigns,
        ];
        if ($syncToAll) {
            // Share appearance while retaining each card's headline, destination,
            // orientation and preferred print orientation.
            $appearanceKeys = array_diff(array_keys($rules), [
                'orientation', 'design_type', 'scan_text', 'hint_text', 'kicker_text', 'qr_logo',
                'remove_qr_logo', 'apply_colors_to_all', 'sync_to_all',
            ]);
            $appearanceKeys[] = 'qr_logo_path';
            $appearance = array_intersect_key($orientationDesigns[$orientation], array_flip($appearanceKeys));
            $syncLayout = static function (array $target, array $fallback) use ($orientation, $appearance, $qrSticker) {
                // Preserve old single-layout cards when adding their second orientation.
                if ($target && !isset($target['orientations'])) {
                    $old = $target['orientation'] ?? $qrSticker['orientation'] ?? 'portrait';
                    $target = ['preferred_orientation' => $old, 'orientations' => [$old => $target]];
                }
                $target['preferred_orientation'] ??= $fallback['preferred_orientation'];
                $target['orientations'][$orientation] = array_merge(
                    $target['orientations'][$orientation] ?? $fallback['orientations'][$orientation],
                    $appearance
                );
                return $target;
            };
            $customMenu = $this->sharedMenuContext && $this->selectedMenu && !$this->selectedMenu->is_default;
            $sourceTable = $qrSticker['designs']['table'] ?? [];
            if ($customMenu) {
                $qrSticker['designs']['table'] = $originalTableDesign ?? [];
                $this->sharedMenuContext = false;
                $designs['table'] = $this->qrCardDesigns($restaurant)['table'];
                $this->sharedMenuContext = true;
            }
            foreach (array_keys($designs) as $targetType) {
                if ($targetType === 'information' && !$restaurant->informationCardEnabled()) continue;
                if ($targetType === 'review' && !$restaurant->reviewCardEnabled()) continue;
                $qrSticker['designs'][$targetType] = $syncLayout(
                    $qrSticker['designs'][$targetType] ?? [], $designs[$targetType]
                );
            }
            foreach ($restaurant->menus()->get() as $menu) {
                if ($menu->is_default && $restaurant->isMenuOnly()) continue;
                $target = $customMenu && $menu->is($this->selectedMenu) && $type === 'table'
                    ? $sourceTable : ($menu->qr_design ?? []);
                $menu->update(['qr_design' => $syncLayout($target, $designs['table'])]);
            }
        }
        if ($this->sharedMenuContext && $this->selectedMenu && (!$this->selectedMenu->is_default || !$restaurant->isMenuOnly())) {
            if (!$syncToAll) $this->selectedMenu->update(['qr_design'=>$qrSticker['designs']['table']]);
            if (!$syncToAll) {
                if ($originalTableDesign === null) unset($qrSticker['designs']['table']);
                else $qrSticker['designs']['table']=$originalTableDesign;
            }
        }
        DB::transaction(function () use ($restaurant, $qrSticker) {
            $venue = Restaurant::query()->lockForUpdate()->findOrFail($restaurant->id);
            $settings = $venue->settings ?? [];
            $settings['qr_sticker'] = $qrSticker;
            $venue->update(['settings' => $settings]);
        });
        QrSetupPackStore::invalidate((int) $restaurant->id);
        return redirect()->route('restaurant.tables.index', array_merge($this->sharedMenuContext ? ['menu_id'=>$this->selectedMenu?->id] : [], $type !== 'table' ? ['card' => $type] : []), 303)->with('success', $syncToAll ? "Design synced to all {$orientation} cards." : 'QR design saved. Open the setup pack to print your updated cards.');
    }

    private function uploadBackground(Request $request)
    {
        if (! Route::has('qr.card-background')) {
            throw ValidationException::withMessages(['qr_background' => 'Background uploads are unavailable until a platform admin clears the route cache in /setup.']);
        }

        if ($request->boolean('remove_qr_background')) {
            $data = $request->validate([
                'design_type' => ['required', \Illuminate\Validation\Rule::in(array_merge(['table','room','information','review'], array_keys($request->user()->restaurant->namedQrCards())))],
                'orientation' => ['required', 'in:portrait,landscape'],
            ]);
            $restaurant = $this->restaurant($request);
            $removed = DB::transaction(function () use ($restaurant) {
                $venue = Restaurant::query()->lockForUpdate()->findOrFail($restaurant->id);
                $settings = $venue->settings ?? [];
                $backgrounds = $settings['qr_backgrounds'] ?? [];
                $ids = [];
                array_walk_recursive($backgrounds, static function ($value) use (&$ids) {
                    if (is_string($value) && \Illuminate\Support\Str::isUuid($value)) $ids[] = $value;
                });
                unset($settings['qr_backgrounds']);
                $settings['qr_background_required'] = true;
                $venue->update(['settings' => $settings]);
                return array_values(array_unique($ids));
            });
            foreach ($removed as $id) QrCardBackground::delete($id);
            QrSetupPackStore::invalidate((int) $restaurant->id);
            $type = $data['design_type'];
            $query = $type === 'table' && $this->sharedMenuContext ? ['menu_id' => $this->selectedMenu->id] : [];
            if ($type !== 'table') $query['card'] = $type;
            return redirect()->route('restaurant.tables.index', $query, 303)
                ->withInput(['orientation' => $data['orientation']])
                ->with('success', 'Uploaded backgrounds removed. Upload a new SVG to use your own card artwork.');
        }

        $data = $request->validate([
            'design_type' => ['required', \Illuminate\Validation\Rule::in(array_merge(['table','room','information','review'], array_keys($request->user()->restaurant->namedQrCards())))],
            'orientation' => ['required', 'in:portrait,landscape'],
            'qr_background' => ['required', 'file', 'extensions:svg', 'max:2048'],
        ]);
        $restaurant = $this->restaurant($request);
        $type = $data['design_type'];
        abort_if(($type === 'information' && ! $restaurant->informationCardEnabled())
            || ($type === 'review' && ! $restaurant->reviewCardEnabled())
            || ($type === 'room' && $restaurant->isMenuOnly()), 403);
        $orientation = $data['orientation'];
        $id = QrCardBackground::store($data['qr_background']);

        try {
            $previous = DB::transaction(function () use ($restaurant, $orientation, $id) {
                $venue = Restaurant::query()->lockForUpdate()->findOrFail($restaurant->id);
                $settings = $venue->settings ?? [];
                $previous = $settings['qr_backgrounds']['shared'][$orientation] ?? null;
                $settings['qr_backgrounds']['shared'][$orientation] = $id;
                unset($settings['qr_backgrounds_archived']);
                $venue->update(['settings' => $settings]);

                return $previous;
            });
        } catch (\Throwable $exception) {
            QrCardBackground::delete($id);
            throw $exception;
        }

        QrSetupPackStore::invalidate((int) $restaurant->id);
        if ($previous) {
            QrCardBackground::delete($previous);
        }
        $query = $type === 'table' && $this->sharedMenuContext ? ['menu_id' => $this->selectedMenu->id] : [];
        if ($type !== 'table') {
            $query['card'] = $type;
        }

        return redirect()->route('restaurant.tables.index', $query, 303)
            ->withInput(['orientation' => $orientation])
            ->with('success', ucfirst($orientation).' background applied to all cards for this venue.');
    }

    public function background(string $id)
    {
        return QrCardBackground::response($id);
    }

    private function backgroundKey(string $type): string
    {
        return $type === 'table' && $this->selectedMenu && $this->sharedMenuContext
            ? 'menu_'.$this->selectedMenu->id
            : $type;
    }

    private function needsBackground(array $design): bool
    {
        return ! empty($design['background_required']) && empty($design['background_url']);
    }

    private function requirePrintBackground(array $design): void
    {
        abort_if($this->needsBackground($design), 422, 'Upload a background in QR Studio before printing this layout.');
    }

    private function saveCardSettingsToAll(Request $request, array $settingsToApply, string $message)
    {
        $restaurant = $this->restaurant($request);
        DB::transaction(function () use ($restaurant, $settingsToApply) {
            $account = Restaurant::whereKey($restaurant->id)->lockForUpdate()->firstOrFail();
            $settings = $account->settings ?? [];
            $sticker = $settings['qr_sticker'] ?? [];
            $preferred = $sticker['orientation'] ?? 'portrait';
            foreach (array_merge(['table','room','information','review'], array_keys($account->namedQrCards())) as $type) {
                $sticker['designs'][$type] = $this->withCardSettings($sticker['designs'][$type] ?? [], $settingsToApply, $preferred);
            }
            $settings['qr_sticker'] = $sticker;
            $account->update(['settings' => $settings]);

            foreach ($account->menus()->lockForUpdate()->get() as $menu) {
                if (empty($menu->qr_design)) continue;
                $menu->update(['qr_design' => $this->withCardSettings(
                    $menu->qr_design,
                    $settingsToApply,
                    $sticker['designs']['table']['preferred_orientation'],
                )]);
            }
        });

        QrSetupPackStore::invalidate((int) $restaurant->id);
        $card = $request->input('design_type');
        $query = $this->sharedMenuContext ? ['menu_id' => $this->selectedMenu?->id] : [];
        if (is_string($card) && (isset($restaurant->namedQrCards()[$card]) || in_array($card, ['room', 'information', 'review'], true))) $query['card'] = $card;
        return redirect()->route('restaurant.tables.index', $query, 303)
            ->with('success', $message);
    }

    private function withCardSettings(array $design, array $settingsToApply, string $fallbackOrientation): array
    {
        $preferred = $design['preferred_orientation'] ?? $design['orientation'] ?? $fallbackOrientation;
        $legacyOrientation = $design['orientation'] ?? $fallbackOrientation;
        $layouts = $design['orientations'] ?? [$legacyOrientation => $design];
        foreach (['portrait', 'landscape'] as $orientation) {
            $layouts[$orientation] = array_replace($layouts[$orientation] ?? [], $settingsToApply);
        }

        return ['preferred_orientation' => $preferred, 'orientations' => $layouts];
    }

    public function setupPack(Request $request)
    {
        $restaurant = $this->restaurant($request);
        $designs = $this->qrCardDesigns($restaurant);
        $requested = $request->validate([
            'table_orientation' => ['sometimes', 'in:portrait,landscape'],
            'table_size' => ['sometimes', 'in:small,medium,large'],
            'room_orientation' => ['sometimes', 'in:portrait,landscape'],
            'room_size' => ['sometimes', 'in:small,medium,large'],
        ]);
        $printOptions = [];
        foreach (['table', 'room'] as $type) {
            $orientation = $requested[$type.'_orientation'] ?? $designs[$type]['preferred_orientation'];
            $printOptions[$type] = [
                'orientation' => $orientation,
                'size' => $requested[$type.'_size'] ?? ($designs[$type]['orientations'][$orientation]['card_size'] ?? 'large'),
            ];
        }
        $allTables = $restaurant->tables()->orderByRaw('CAST(table_number AS UNSIGNED)')->get();
        $allTables->each(fn (RestaurantTable $table) => $table->setRelation('restaurant', $restaurant));
        $tables = $allTables->filter(fn (RestaurantTable $table) => $table->is_active)->values();
        $tableCount = $tables->count();
        $roomCount = $tables->filter(fn (RestaurantTable $table) => $table->isRoomServicePoint())->count();
        if ($tableCount > $roomCount) {
            $this->requirePrintBackground($designs['table']['orientations'][$printOptions['table']['orientation']]);
        }
        if ($roomCount > 0) {
            $this->requirePrintBackground($designs['room']['orientations'][$printOptions['room']['orientation']]);
        }
        $pagePlan = $this->setupPackPagePlan($tables, $designs, $printOptions);
        $pageCount = count($pagePlan);
        $buildToken = QrSetupPackStore::begin($restaurant, $allTables, $pageCount, $printOptions);
        $batchUrls = [];
        for ($page = 0; $page < $pageCount; $page++) {
            $batchUrls[] = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                'qr.setup-pack.batch',
                now()->addHours(3),
                ['restaurantId' => $restaurant->id, 'token' => $buildToken, 'page' => $page],
            );
        }

        return view('restaurant.tables.setup_pack', [
            'restaurant' => $restaurant,
            'sticker' => $designs['table']['orientations'][$designs['table']['preferred_orientation']],
            'tableCount' => $tableCount,
            'pageCount' => $pageCount,
            'roomCount' => $roomCount,
            'tableOnlyCount' => $tableCount - $roomCount,
            'pagePlan' => $pagePlan,
            'printOptions' => $printOptions,
            'buildToken' => $buildToken,
            'batchUrls' => $batchUrls,
        ]);
    }

    public function setupPackBatch(int $restaurantId, string $token, int $page)
    {
        $html = QrSetupPackStore::renderPageOnce($restaurantId, $token, $page, function () use ($restaurantId, $token, $page) {
            $snapshot = QrSetupPackStore::snapshot($restaurantId, $token);
            abort_unless($snapshot !== null, 404);

            $restaurant = (new Restaurant())->newFromBuilder($snapshot['restaurant']);
            $allTables = collect(array_map(
                fn (array $attributes) => (new RestaurantTable())->newFromBuilder($attributes),
                $snapshot['tables'],
            ));
            $allTables->each(fn (RestaurantTable $table) => $table->setRelation('restaurant', $restaurant));
            $designs = $this->qrCardDesigns($restaurant);
            $pagePlan = $this->setupPackPagePlan($allTables, $designs, $snapshot['print_options'] ?? []);
            abort_unless(isset($pagePlan[$page]), 404);
            $pageDetails = $pagePlan[$page];
            $type = $pageDetails['type'];
            $orientation = $pageDetails['orientation'];
            $sticker = $designs[$type]['orientations'][$orientation];
            $sticker['card_size'] = $pageDetails['size'];
            $cards = $allTables->filter(fn (RestaurantTable $table) => $type === 'room'
                ? $table->isRoomServicePoint()
                : ! $table->isRoomServicePoint())->values();
            $tables = $cards->slice($pageDetails['offset'], $pageDetails['capacity'])->values();
            $qrImages = $tables->mapWithKeys(fn (RestaurantTable $table) => [
                $table->id => 'data:image/svg+xml;base64,'.base64_encode($this->cachedQrSvg($restaurant, $table, $sticker)),
            ]);

            return view('restaurant.tables.setup_pack_batch', compact('restaurant', 'tables', 'qrImages', 'sticker', 'type'))->render();
        });
        abort_unless($html !== null, 404);

        return response($html)->header('Cache-Control', 'private, no-store');
    }

    public function publishSetupPack(Request $request)
    {
        $restaurant = $this->restaurant($request);
        $data = $request->validate([
            'build' => ['required', 'regex:/^[A-Za-z0-9]{48}$/'],
            'page_count' => ['required', 'integer', 'between:1,1000'],
            'shell' => ['required', 'string', 'max:500000'],
        ]);

        return response()->json([
            'url' => QrSetupPackStore::publish($restaurant, $data['build'], $data['shell'], (int) $data['page_count']),
        ])->header('Cache-Control', 'no-store');
    }

    public function servePreparedPack(int $restaurantId, string $token)
    {
        $html = QrSetupPackStore::preparedHtml($restaurantId, $token);
        abort_unless($html !== null, 404);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    public function store(Request $request)
    {
        $restaurant = $this->restaurant($request);
        $table = $restaurant->tables()->create($this->validated($request));
        $this->cachedQrSvg($restaurant, $table);
        PublicMenuCache::bump($restaurant);
        PublicSitemapCache::forget();
        QrSetupPackStore::invalidate((int) $restaurant->id);
        return back()->with('success', $table->locationTypeLabel().' added.');
    }

    public function update(Request $request, RestaurantTable $table)
    {
        $restaurant = $this->restaurant($request);
        abort_unless($table->restaurant_id === $restaurant->id, 403);
        $table->update($this->validated($request));
        $this->cachedQrSvg($restaurant, $table);
        PublicMenuCache::bump($restaurant);
        PublicSitemapCache::forget();
        QrSetupPackStore::invalidate((int) $restaurant->id);
        return back()->with('success', $table->locationTypeLabel().' updated.');
    }

    public function destroy(Request $request, RestaurantTable $table)
    {
        $restaurant = $this->restaurant($request);
        abort_unless($table->restaurant_id === $restaurant->id, 403);
        $table->delete();
        PublicMenuCache::bump($restaurant);
        PublicSitemapCache::forget();
        QrSetupPackStore::invalidate((int) $restaurant->id);
        return back()->with('success', $restaurant->locationLabelTitle().' deleted.');
    }

    public function qr(Request $request, RestaurantTable $table)
    {
        $restaurant = $this->restaurant($request);
        abort_unless($table->restaurant_id === $restaurant->id, 403);

        $result = $this->cachedQrSvg($restaurant, $table);

        return response($result, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'inline; filename="zemtab-'.$restaurant->slug.'-'.strtolower($table->locationTypeLabel()).'-'.$table->table_number.'.svg"',
        ]);
    }

    private function cachedQrSvg($restaurant, RestaurantTable $table, ?array $sticker = null): string
    {
        $type = $table->isRoomServicePoint() ? 'room' : 'table';
        $sticker ??= $this->qrCardDesigns($restaurant)[$type]['orientations'][$type === 'room' ? 'landscape' : 'portrait'];
        $signature = sha1(route('menu.show', [$restaurant->slug, $table->table_number]).'|'.$sticker['qr_color'].'|'.$sticker['qr_background_color'].'|zemtab-center-mark-v4|'.json_encode(array_intersect_key($sticker, array_flip(['qr_module_shape', 'qr_corner_shape', 'qr_corner_ring', 'qr_corner_center', 'center_backing']))));
        $relativePath = 'uploads/qr-codes/'.$restaurant->id.'/'.$table->id.'-'.$signature.'.svg';
        $absolutePath = public_path($relativePath);

        if (is_file($absolutePath)) {
            $svg = @file_get_contents($absolutePath);
            if ($svg !== false) {
                return $svg;
            }
        }

        $svg = $this->buildQr($restaurant, $table, $sticker);
        $directory = dirname($absolutePath);
        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }
        if (is_dir($directory) && @file_put_contents($absolutePath, $svg, LOCK_EX) !== false) {
        }

        return $svg;
    }

    private function buildQr($restaurant, ?RestaurantTable $table, ?array $sticker = null)
    {
        $type = $table?->isRoomServicePoint() ? 'room' : 'table';
        $sticker ??= $this->qrCardDesigns($restaurant)[$type]['orientations'][$type === 'room' ? 'landscape' : 'portrait'];

        $url = ($sticker['card_purpose'] ?? null) === 'review' ? route('reviews.show', $restaurant->slug) : (($sticker['card_purpose'] ?? null) === 'information' ? PublicMenuCache::informationUrl($restaurant) : ($table ? route('menu.show', [$restaurant->slug, $table->table_number]) : ($sticker['menu_url'] ?? PublicMenuCache::catalogUrl($restaurant))));
        $style = array_intersect_key($sticker, array_flip(['qr_color','qr_background_color','qr_module_shape',
            'qr_corner_shape','qr_corner_ring','qr_corner_center','center_backing']));
        $key = 'qr_svg_v1:'.hash('sha256', serialize([$restaurant->id, $url]));
        $version = hash('sha256', serialize([$style,
            @filemtime(public_path('logo/zemtab-pantone-1795-c-icon-transparent.png'))]));
        // Keep one revision per destination even after repeated colour edits.
        try {
            $cache = \Illuminate\Support\Facades\Cache::store('file');
            $entry = $cache->get($key);
            if (($entry['version'] ?? null) === $version) return $entry['svg'];
        } catch (\Exception $error) {
            report($error);
            return $this->renderQrSvg($url, $sticker);
        }
        $svg = $this->renderQrSvg($url, $sticker);
        try {
            $cache->put($key, compact('version', 'svg'), 86400);
        } catch (\Exception $error) {
            report($error);
        }
        return $svg;
    }

    private function renderQrSvg(string $url, array $sticker)
    {
        $result = (new Builder(
            writer: new SvgWriter(),
            writerOptions: [SvgWriter::WRITER_OPTION_COMPACT => false],
            data: $url,
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 500,
            margin: 20,
            foregroundColor: $this->qrColor($sticker['qr_color']),
            backgroundColor: $this->qrColor($sticker['qr_background_color']),
        ))->build();

        // Embed a small ZemTab mark into the real QR artwork so
        // it appears in downloads, editor previews, and printed setup packs.
        // High error correction and the modest central knockout preserve scanability.
        $svg = simplexml_load_string($result->getString());
        abort_unless($svg instanceof \SimpleXMLElement, 500, 'Could not prepare branded QR code.');
        $matrix = $result->getMatrix();
        $block = $matrix->getBlockSize();
        $start = $matrix->getMarginLeft();
        $end = $start + ($matrix->getBlockCount() - 7) * $block;
        $moduleRadius = match ($sticker['qr_module_shape'] ?? 'square') {
            'rounded' => .22 * $block,
            'dots' => .5 * $block,
            default => 0,
        };
        $cornerRadius = match ($sticker['qr_corner_shape'] ?? 'square') {
            'rounded' => .14,
            'circle' => .5,
            default => 0,
        };
        $svg->defs->rect->addAttribute('rx', (string) $moduleRadius);
        // Draw each finder once so rounded corners cannot expose the underlying modules.
        $lastFinder = $matrix->getBlockCount() - 7;
        foreach ($svg->xpath('/*/*[local-name()="use"]') as $module) {
            $column = (int) round(((float) $module['x'] - $start) / $block);
            $row = (int) round(((float) $module['y'] - $start) / $block);
            if (($row < 7 && ($column < 7 || $column >= $lastFinder))
                || ($column < 7 && $row >= $lastFinder)) {
                $node = dom_import_simplexml($module);
                $node->parentNode->removeChild($node);
            }
        }

        foreach ([[$start, $start], [$end, $start], [$start, $end]] as [$x, $y]) {
            foreach (['ring' => [0, 7], 'gap' => [1, 5], 'center' => [2, 3]] as $part => [$inset, $width]) {
                $rect = $svg->addChild('rect');
                $rect['data-qr-part'] = $part;
                $rect['x'] = $x + $inset * $block;
                $rect['y'] = $y + $inset * $block;
                $rect['width'] = $rect['height'] = $width * $block;
                $rect['rx'] = $width * $block * $cornerRadius;
                $color = $sticker['qr_corner_'.$part] ?? 'match';
                $rect['fill'] = $part === 'gap'
                    ? $sticker['qr_background_color']
                    : ($color === 'match' ? $sticker['qr_color'] : $color);
            }
        }

        $logoPath = public_path('logo/zemtab-pantone-1795-c-icon-transparent.png');
        $logoBytes = @file_get_contents($logoPath);
        abort_unless(is_string($logoBytes), 500, 'The ZemTab QR logo is unavailable.');

        $size = (float) $result->getMatrix()->getOuterSize();
        $logoHeight = 80.0;
        $logoWidth = 348.0 / 453.0 * $logoHeight;
        $backingWidth = $logoWidth + 22.0;
        $backingHeight = $logoHeight + 22.0;
        $center = $size / 2;

        $backing = $svg->addChild('rect', null, 'http://www.w3.org/2000/svg');
        $backing->addAttribute('x', (string) ($center - $backingWidth / 2));
        $backing->addAttribute('y', (string) ($center - $backingHeight / 2));
        $backing->addAttribute('width', (string) $backingWidth);
        $backing->addAttribute('height', (string) $backingHeight);
        $backing->addAttribute('rx', '8');
        $backing->addAttribute('data-qr-part', 'logo');
        $backing->addAttribute('fill', ($sticker['center_backing'] ?? 'match') === 'match' ? $sticker['qr_background_color'] : $sticker['center_backing']);

        $logo = $svg->addChild('image', null, 'http://www.w3.org/2000/svg');
        $logo->addAttribute('x', (string) ($center - $logoWidth / 2));
        $logo->addAttribute('y', (string) ($center - $logoHeight / 2));
        $logo->addAttribute('width', (string) $logoWidth);
        $logo->addAttribute('height', (string) $logoHeight);
        $logo->addAttribute('preserveAspectRatio', 'xMidYMid meet');
        $logo->addAttribute('href', 'data:image/png;base64,'.base64_encode($logoBytes));

        return $svg->asXML();
    }

    private function qrColor(string $hex): Color
    {
        if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $hex)) {
            $hex = '#111111';
        }

        return new Color(
            hexdec(substr($hex, 1, 2)),
            hexdec(substr($hex, 3, 2)),
            hexdec(substr($hex, 5, 2)),
        );
    }

    private function defaultStickerSettings($restaurant = null): array
    {
        return [
            'background_color' => '#F8F2E6',
            'border_color' => '#B99349',
            'text_color' => '#39251B',
            'title_color' => 'match',
            'kicker_color' => 'match',
            'hint_color' => 'match',
            'location_color' => 'match',
            'accent_color' => '#41291D',
            'qr_color' => '#111111',
            'qr_background_color' => '#F8F2E6',
            'qr_module_shape' => 'square',
            'qr_corner_shape' => 'square',
            'qr_corner_ring' => 'match',
            'qr_corner_center' => 'match',
            'logo_backing' => 'match',
            'center_backing' => 'match',
            'design' => 'classic',
            'orientation' => 'portrait',
            'card_size' => 'large',
            'table_scan_text' => $restaurant?->isMenuOnly() ? 'SCAN FOR MENU' : 'SCAN TO ORDER',
            'room_scan_text' => 'SCAN FOR ROOM SERVICE',
            'logo_size' => 24,
            'logo_width' => 53,
            'logo_x' => 37,
            'logo_y' => 18,
            'heading_x' => 0,
            'heading_y' => 0,
            'kicker_x' => 0,
            'kicker_y' => 0,
            'title_x' => 0,
            'title_y' => 0,
            'location_x' => 0,
            'location_y' => 0,
            'scan_x' => 0,
            'scan_y' => -3,
            'frame_x' => 0,
            'frame_y' => 0,
            'hint_x' => 0,
            'hint_y' => 0,
            'footer_x' => 0,
            'footer_y' => 0,
            'text_size' => 18,
            'qr_size' => 50,
            'detail_size' => 7,
            'footer_size' => 100,
            'art_opacity' => 100,
            'qr_logo_path' => null,
        ];
    }

    public function menuDesignTemplate($restaurant, \App\Models\Menu $menu): array
    {
        $this->selectedMenu=$menu; $this->sharedMenuContext=true;
        return $this->qrCardDesigns($restaurant)['table'];
    }

    private function qrCardDesigns($restaurant): array
    {
        $root = $restaurant->settings['qr_sticker'] ?? [];
        $backgroundRequired = $restaurant->settings['qr_background_required'] ?? null;
        $backgroundRouteReady = Route::has('qr.card-background');
        $backgrounds = $restaurant->settings['qr_backgrounds'] ?? [];
        $sharedBackgrounds = $backgrounds['shared'] ?? [];
        foreach (['portrait', 'landscape'] as $orientation) {
            if (!isset($sharedBackgrounds[$orientation])) {
                $existing = collect($backgrounds)->pluck($orientation)->filter()->unique();
                if ($existing->count() === 1) {
                    $sharedBackgrounds[$orientation] = $existing->first();
                }
            }
        }
        $defaults = $this->defaultStickerSettings($restaurant);
        $storedDesigns = $root['designs'] ?? [];
        if ($this->selectedMenu && $this->sharedMenuContext && $this->selectedMenu->qr_design) $storedDesigns['table']=$this->selectedMenu->qr_design;
        unset($root['designs']);
        $base = array_merge($defaults, $root);
        $restaurantLogoUrl = ImageOptimizer::qrLogoUrl($restaurant->logo_path);
        $designs = [];
        $namedCards = $restaurant->namedQrCards();
        foreach (array_merge(['table','room','information','review'], array_keys($namedCards)) as $type) {
            $typeDesign = $storedDesigns[$type] ?? [];
            $orientationDesigns = $typeDesign['orientations'] ?? [];
            if (! array_key_exists('orientations', $typeDesign)) {
                $legacyOrientation = in_array($typeDesign['orientation'] ?? null, ['portrait', 'landscape'], true)
                    ? $typeDesign['orientation']
                    : ($base['orientation'] ?? 'portrait');
                if ($typeDesign !== []) {
                    $orientationDesigns[$legacyOrientation] = $typeDesign;
                }
            }
            // Both card types start in the same neutral orientation. Each type's
            // preferred orientation is then saved independently from the editor.
            $defaultPreferred = 'portrait';
            $preferred = $typeDesign['preferred_orientation'] ?? ($typeDesign['orientation'] ?? ($base['orientation'] ?? $defaultPreferred));
            if ($typeDesign === [] && $root === []) {
                $preferred = $defaultPreferred;
            }
            if (! in_array($preferred, ['portrait', 'landscape'], true)) {
                $preferred = 'portrait';
            }
            $designs[$type] = ['preferred_orientation' => $preferred, 'orientations' => []];
            foreach (['portrait', 'landscape'] as $orientation) {
                $orientationDefaults = $orientation === 'landscape' ? ['qr_size' => 46] : ['qr_size' => 50];
                $design = array_merge($base, $orientationDefaults, $orientationDesigns[$orientation] ?? []);
                $design['orientation'] = $orientation;
                $backgroundId = $sharedBackgrounds[$orientation] ?? $backgrounds[$this->backgroundKey($type)][$orientation] ?? null;
                $design['background_url'] = $backgroundId && $backgroundRouteReady ? route('qr.card-background', ['id' => $backgroundId]) : null;
                $design['background_required'] = (bool) $backgroundId || ($backgroundRequired ?? ! $this->hasSavedLegacyLayout(
                    $root, $type, $orientation, $orientationDesigns[$orientation] ?? [],
                ));
                if (! in_array($design['card_size'] ?? null, ['small', 'medium', 'large'], true)) {
                    $design['card_size'] = 'large';
                }
                $design['qr_background_color'] = $design['background_color'];
                $design['table_scan_text'] = $design['table_scan_text'] ?? $defaults['table_scan_text'];
                if (empty($design['headline_customized']) && $restaurant->isMenuOnly() && in_array(strtoupper(trim($design['table_scan_text'])), ['SCAN TO ORDER', 'SCAN TO VIEW MENU'], true)) {
                    $design['table_scan_text'] = 'SCAN FOR MENU';
                }
                $design['room_scan_text'] = $design['room_scan_text'] ?? $defaults['room_scan_text'];
                $design['review_scan_text'] = $design['review_scan_text'] ?? 'SCAN TO REVIEW';
                $design['information_scan_text'] = $design['information_scan_text'] ?? 'SCAN FOR INFORMATION';
                $design['hint_text'] = $design['hint_text'] ?? ($type === 'review' ? 'How was your experience?' : 'Scan. Tap. Enjoy.');
                $design['card_purpose'] = $type;
                $design['scan_text'] = $design[$type.'_scan_text'] ?? $namedCards[$type] ?? '';
                unset($design['menu_name'], $design['menu_url']);
                if ($type === 'table' && $this->selectedMenu && $this->sharedMenuContext) {
                    $design['menu_name']=$this->selectedMenu->name;
                    $design['menu_url']=$this->selectedMenu->publicUrl();
                    if (empty($design['headline_customized']) && in_array(strtoupper(trim($design['scan_text'])), ['SCAN TO ORDER','SCAN FOR ROOM SERVICE','SCAN TO VIEW MENU'], true)) {
                        $design['scan_text']=$design['table_scan_text']='SCAN FOR MENU';
                    }
                }
                if (empty($design['headline_customized'])) {
                    $design['scan_text'] = $design[$type.'_scan_text'] = match ($type) {
                        'review' => 'Share Your Experience',
                        'information' => 'Hotel Information',
                        'room' => 'Room Service Menu',
                        default => match (strtolower(trim($design['menu_name'] ?? ''))) {
                            '', 'main menu' => 'Restaurant Menu',
                            'room service', 'room service menu' => 'Room Service Menu',
                            default => $design['menu_name'],
                        },
                    };
                }
                if ((! isset($orientationDesigns[$orientation]['hint_text']) && ! isset($root['hint_text']))
                    || in_array(strtolower(trim($design['hint_text'])), ['scan. tap. enjoy.', 'how was your experience?', 'scan to view and order'], true)) {
                    $design['hint_text'] = match ($type) {
                        'review' => 'Scan to leave a review',
                        'information' => 'Scan for hotel details',
                        default => 'Scan to view the menu',
                    };
                }
                if (isset($namedCards[$type])) {
                    $design['menu_url'] = PublicMenuCache::catalogUrl($restaurant).'?qr_card='.$type;
                    $design['menu_name'] = $namedCards[$type];
                    if (empty($design['headline_customized'])) $design['scan_text'] = $namedCards[$type];
                    $design[$type.'_scan_text'] = $design['scan_text'];
                }
                $design['kicker_text'] = !empty($design['kicker_text_customized']) ? (string) ($design['kicker_text'] ?? '') : 'AT YOUR SERVICE';
                $storedOrientation = $orientationDesigns[$orientation] ?? [];
                // A missing or removed custom logo always falls back to the venue logo.
                $logoPath = $design['qr_logo_path'] ?? $restaurant->logo_path;
                // Studio already prepared the visible bounds before the user sized this logo.
                $design['logo_url'] = str_starts_with($logoPath ?? '', 'uploads/restaurants/qr-logos-previewed/')
                    ? asset($logoPath)
                    : ImageOptimizer::qrLogoUrl($logoPath);
                $design['restaurant_logo_url'] = $restaurantLogoUrl;
                $designs[$type]['orientations'][$orientation] = $design;
            }
            $alternate = $preferred === 'portrait' ? 'landscape' : 'portrait';
            if ($this->needsBackground($designs[$type]['orientations'][$preferred])
                && ! $this->needsBackground($designs[$type]['orientations'][$alternate])) {
                $designs[$type]['preferred_orientation'] = $alternate;
            }
        }

        return $designs;
    }

    private function hasSavedLegacyLayout(array $root, string $type, string $orientation, array $layout): bool
    {
        if ($root === [] && $layout === []) {
            return false;
        }
        if ($this->legacyQrPreset === null) {
            $path = storage_path('app/default-qr-design.json');
            $this->legacyQrPreset = is_file($path) ? (json_decode(file_get_contents($path), true) ?: []) : [];
        }

        $preset = $this->legacyQrPreset;
        $presetLayout = $preset['designs'][$type]['orientations'][$orientation] ?? [];
        unset($preset['designs']);

        return ($root !== [] && $root != $preset)
            || ($layout !== [] && $layout != $presetLayout);
    }

    /** Build deterministic pages from each card type's saved editor choices. */
    private function setupPackPagePlan($tables, array $designs, array $printOptions = []): array
    {
        $plan = [];
        foreach (['table', 'room'] as $type) {
            $cards = $tables->filter(fn (RestaurantTable $table) => $type === 'room'
                ? $table->isRoomServicePoint()
                : ! $table->isRoomServicePoint())->values();
            if ($cards->isEmpty()) {
                continue;
            }

            $orientation = $printOptions[$type]['orientation'] ?? $designs[$type]['preferred_orientation'];
            $size = $printOptions[$type]['size'] ?? ($designs[$type]['orientations'][$orientation]['card_size'] ?? 'large');
            $size = in_array($size, ['small', 'medium', 'large'], true) ? $size : 'large';
            $capacity = $this->setupPackCapacity($orientation, $size);
            for ($offset = 0; $offset < $cards->count(); $offset += $capacity) {
                $plan[] = compact('type', 'orientation', 'size', 'offset', 'capacity');
            }
        }

        return $plan;
    }

    private function setupPackCapacity(string $orientation, string $size): int
    {
        return \App\Support\QrPrintLayout::grid(['orientation'=>$orientation,'card_size'=>$size])['capacity'];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'table_number' => ['required', 'string', 'max:50'],
            'location_type' => ['required', 'in:table,room'],
            'table_name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
