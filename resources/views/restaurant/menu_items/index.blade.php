@extends('layouts.dashboard', ['heading' => __('Menu Items')])

@section('content')
@include('restaurant.menus.selector')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css">
<div class="workspace-intro"><div><h2>{{ $restaurant->isMenuOnly() ? __('Your menu, always up to date.') : __('Good service starts with a great menu.') }}</h2><p>{{ __('Add a dish, adjust a price or mark an item unavailable. Your guests see the latest version when they open your menu.') }}</p></div><div class="workspace-shortcuts"><a href="{{ route('restaurant.tables.index') }}"><x-ui-icon name="qr" />{{ __('Menu QR') }}</a>@if($restaurant->informationBoardEnabled())<a href="{{ route('restaurant.settings.edit', ['information_board' => 1]) }}"><x-ui-icon name="guide" />{{ __('Information board') }}</a>@endif</div></div>
<form method="post" action="{{ route('restaurant.menu-items.store') }}" enctype="multipart/form-data" class="mb-6 grid gap-3 rounded-md border border-zem-border bg-zem-card p-4 md:grid-cols-2 xl:grid-cols-5">
    @csrf
    <input type="hidden" name="menu_id" value="{{ $selectedMenu->id }}">
    <div class="md:col-span-2 xl:col-span-5"><h2 class="text-base font-semibold">{{ __('Add to your menu') }}</h2><p class="mt-1 text-xs text-zem-muted">{{ __('Choose a category, add the details and set your price.') }}</p></div>
    <select aria-label="{{ __('Category') }}" name="category_id" class="rounded-md border border-zem-border bg-zem-bg px-3 py-3">@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
    <input name="name" aria-label="{{ __('Item name') }}" required placeholder="{{ __('Item name') }}" class="rounded-md border border-zem-border bg-zem-bg px-3 py-3">
    <input name="price" aria-label="{{ __('Price in ETB') }}" required type="number" step="0.01" placeholder="{{ __('Price') }}" class="rounded-md border border-zem-border bg-zem-bg px-3 py-3">
    @if($restaurant->menuPhotosEnabled())<input name="image" type="file" accept="image/*" class="rounded-md border border-zem-border bg-zem-bg px-3 py-3 text-sm" data-image-crop-input>@endif
    <input name="cropped_image" type="hidden" data-cropped-image>
    <div class="flex flex-wrap items-center gap-4 rounded-md border border-zem-border bg-zem-bg px-3 py-3">
        <label class="flex items-center gap-2"><input name="is_available" type="checkbox" value="1" checked> {{ __('Available') }}</label>
        <label class="flex items-center gap-2"><input name="is_featured" type="checkbox" value="1"> {{ __('Featured') }}</label>
    </div>
    <textarea name="description" aria-label="{{ __('Description') }}" placeholder="{{ __('Description') }}" class="rounded-md border border-zem-border bg-zem-bg px-3 py-3 md:col-span-2 xl:col-span-4"></textarea>
    <button class="rounded-md bg-zem-gold px-4 py-3 font-bold text-white">{{ __('Add item') }}</button>
</form>

<form method="get" action="{{ route('restaurant.menu-items.index') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-md border border-zem-border bg-zem-card p-4">
    <input type="hidden" name="menu_id" value="{{ $selectedMenu->id }}">
    <label class="grid gap-2 text-sm font-bold text-zem-muted">
        <span>Show category</span>
        <select name="category_id" onchange="this.form.submit()" class="min-w-56 rounded-md border border-zem-border bg-zem-bg px-3 py-3 text-zem-cream">
            <option value="">All categories</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected($selectedCategoryId === $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </label>
    @if($selectedCategoryId)
        <a href="{{ route('restaurant.menu-items.index', ['menu_id'=>$selectedMenu->id]) }}" class="rounded-md border border-zem-border px-4 py-3 text-sm font-bold text-zem-cream">Show all</a>
    @endif
</form>

<form method="post" action="{{ route('restaurant.menu-items.reorder') }}" class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-md border border-zem-border bg-zem-card p-4" data-reorder-form>
    @csrf @method('PATCH')
    <div>
        <p class="font-bold text-zem-cream">{{ __('Menu order') }}</p>
        <p class="text-sm text-zem-muted">{{ __('Drag one item onto another to swap them. The new order saves automatically.') }}</p>
    </div>
    <div class="hidden" data-reorder-fields></div>
    <button class="rounded-md bg-zem-gold px-4 py-3 font-bold text-white">{{ __('Save item order') }}</button>
</form>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4" data-reorder-list>
@foreach($items as $menuItem)
    @php($imageUrl = \App\Support\MenuImage::url($menuItem->image_path))
    <article class="overflow-hidden rounded-md border border-zem-border bg-zem-card transition" draggable="true" data-reorder-item data-menu-item-id="{{ $menuItem->id }}">
        @if($restaurant->menuPhotosEnabled())
        <div class="relative aspect-square bg-zem-bg">
            @if($imageUrl)
                <img src="{{ $imageUrl }}" alt="{{ $menuItem->name }}" width="640" height="640" loading="lazy" decoding="async" class="h-full w-full object-cover">
            @else
                <div class="grid h-full place-items-center bg-[linear-gradient(135deg,#111,#2b1009)] text-5xl font-extrabold text-white">{{ strtoupper(substr($menuItem->name, 0, 1)) }}</div>
            @endif
            <form method="post" action="{{ route('restaurant.menu-items.availability', $menuItem) }}" class="absolute left-3 top-3">
                @csrf @method('PATCH')
                <button class="rounded-full border px-3 py-1 text-xs font-extrabold backdrop-blur transition {{ $menuItem->is_available ? 'border-green-300 bg-green-100 text-green-800 hover:bg-green-200' : 'border-red-300 bg-red-100 text-red-800 hover:bg-red-200' }}">{{ $menuItem->is_available ? 'Available' : 'Unavailable' }}</button>
            </form>
            <div class="absolute bottom-3 left-3 flex flex-wrap gap-2">
                <form method="post" action="{{ route('restaurant.menu-items.update', $menuItem) }}" enctype="multipart/form-data" class="flex flex-wrap gap-2">
                    @csrf @method('PATCH')
                    <input name="category_id" type="hidden" value="{{ $menuItem->category_id }}">
                    <input name="name" type="hidden" value="{{ $menuItem->name }}">
                    <input name="price" type="hidden" value="{{ $menuItem->price }}">
                    <input name="description" type="hidden" value="{{ $menuItem->description }}">
                    @if($menuItem->is_available)<input name="is_available" type="hidden" value="1">@endif
                    @if($menuItem->is_featured)<input name="is_featured" type="hidden" value="1">@endif
                    <input name="image" type="file" accept="image/*" class="hidden" data-image-crop-input data-auto-submit-on-crop>
                    <input name="cropped_image" type="hidden" data-cropped-image>
                    <button type="button" class="rounded-full bg-black/80 px-3 py-1 text-xs font-extrabold text-white backdrop-blur transition hover:bg-zem-gold" data-photo-edit-button data-current-image="{{ $imageUrl }}" @if($imageUrl) data-remove-photo-url="{{ route('restaurant.menu-items.remove-photo', $menuItem) }}" @endif>{{ $imageUrl ? 'Edit photo' : 'Add photo' }}</button>
                </form>
            </div>
            <div class="absolute bottom-3 right-3 rounded-full bg-black/80 px-3 py-1 text-sm font-extrabold text-white">{{ number_format($menuItem->price) }} ETB</div>
        </div>
        @endif
        <div class="p-4">
            @unless($restaurant->menuPhotosEnabled())<p class="mb-2 font-bold text-zem-gold">{{ number_format($menuItem->price, (float) $menuItem->price == floor((float) $menuItem->price) ? 0 : 2) }} ETB</p>@endunless
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-zem-gold">{{ $menuItem->category?->name }}</p>
                    <h2 class="mt-1 font-display text-xl font-bold">{{ $menuItem->name }}</h2>
                </div>
                <div class="flex flex-col items-end gap-2">
                    <span class="cursor-grab rounded-md border border-zem-border px-2 py-1 text-xs font-bold text-zem-muted active:cursor-grabbing" title="Drag to reorder">Drag</span>
                    @if($menuItem->is_featured)<span class="rounded-full border border-zem-gold/40 px-2 py-1 text-xs font-bold text-zem-gold">Featured</span>@endif
                </div>
            </div>
            <p class="mt-2 min-h-10 text-sm text-zem-muted">{{ $menuItem->description ?: 'No description yet.' }}</p>

            <details class="mt-4 rounded-md border border-zem-border bg-zem-bg p-3">
                <summary class="cursor-pointer text-sm font-bold text-zem-cream">Edit item</summary>
                <form method="post" action="{{ route('restaurant.menu-items.update', $menuItem) }}" enctype="multipart/form-data" class="mt-3 grid gap-3">
                    @csrf @method('PATCH')
                    <select name="category_id" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">@foreach($categories as $category)<option value="{{ $category->id }}" @selected($menuItem->category_id===$category->id)>{{ $category->name }}</option>@endforeach</select>
                    <input name="name" value="{{ $menuItem->name }}" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">
                    <input name="price" value="{{ $menuItem->price }}" type="number" step="0.01" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">
                    @if($restaurant->menuPhotosEnabled())
                    <div class="rounded-md border border-zem-border bg-zem-card p-3">
                        <p class="text-xs font-bold uppercase tracking-widest text-zem-muted">Photo</p>
                        <input name="image" type="file" accept="image/*" class="hidden" data-image-crop-input>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <button type="button" class="rounded-md border border-zem-border px-3 py-2 text-sm font-bold text-zem-cream hover:border-zem-gold" data-photo-edit-button data-current-image="{{ $imageUrl }}" @if($imageUrl) data-remove-photo-url="{{ route('restaurant.menu-items.remove-photo', $menuItem) }}" @endif>{{ $imageUrl ? 'Edit photo' : 'Add photo' }}</button>
                            @if($imageUrl)
                                <button type="button" class="rounded-md border border-zem-border px-3 py-2 text-sm font-bold text-zem-cream hover:border-zem-gold" data-photo-replace-button>Replace photo</button>
                            @endif
                        </div>
                    </div>
                    @endif
                    <input name="cropped_image" type="hidden" data-cropped-image>
                    <textarea name="description" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">{{ $menuItem->description }}</textarea>
                    <div class="flex flex-wrap gap-4 text-sm">
                        <label class="flex items-center gap-2"><input name="is_available" type="checkbox" value="1" @checked($menuItem->is_available)> Available</label>
                        <label class="flex items-center gap-2"><input name="is_featured" type="checkbox" value="1" @checked($menuItem->is_featured)> Featured</label>
                    </div>
                    <button class="rounded-md bg-zem-gold px-4 py-2 font-bold text-white">Save</button>
                </form>
                @if($imageUrl && $restaurant->menuPhotosEnabled())
                    <form method="post" action="{{ route('restaurant.menu-items.remove-photo', $menuItem) }}" class="mt-3">
                        @csrf @method('PATCH')
                        <button class="w-full rounded-md border border-red-300 bg-red-50 px-4 py-2 text-sm font-bold text-red-700 transition hover:border-red-500 hover:bg-red-100">Remove photo</button>
                    </form>
                @endif
                <form method="post" action="{{ route('restaurant.menu-items.destroy', $menuItem) }}" class="mt-3">@csrf @method('DELETE')<button class="rounded-md border border-red-300 bg-red-50 px-4 py-2 text-sm font-bold text-red-700 transition hover:border-red-500 hover:bg-red-100">Delete item</button></form>
            </details>
        </div>
    </article>
@endforeach
</div>
<div class="mt-5">{{ $items->links() }}</div>
<div id="image-crop-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/80 px-4 py-6">
    <div class="w-full max-w-3xl rounded-xl border border-zem-border bg-zem-card p-4 shadow-2xl">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-xl font-bold">Adjust item photo</h2>
                <p class="mt-1 text-sm text-zem-muted">Drag the image and use zoom to frame the menu item.</p>
            </div>
            <button type="button" class="rounded-md border border-zem-border px-3 py-2 text-sm font-bold text-zem-muted hover:text-zem-gold" data-crop-cancel>Cancel</button>
        </div>
        <div class="mt-4 max-h-[62vh] overflow-hidden rounded-lg bg-black">
            <img id="image-crop-target" alt="Crop preview" class="max-h-[62vh] w-full object-contain">
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 md:grid-cols-[auto_auto_auto_auto_auto_auto]">
            <button type="button" class="rounded-md border border-zem-border px-4 py-2 font-bold text-zem-cream hover:border-zem-gold" data-crop-zoom-out>Zoom out</button>
            <button type="button" class="rounded-md border border-zem-border px-4 py-2 font-bold text-zem-cream hover:border-zem-gold" data-crop-zoom-in>Zoom in</button>
            <button type="button" class="rounded-md border border-zem-border px-4 py-2 font-bold text-zem-cream hover:border-zem-gold" data-crop-reset>Reset</button>
            <button type="button" class="rounded-md border border-zem-border px-4 py-2 font-bold text-zem-cream hover:border-zem-gold" data-crop-replace>Replace photo</button>
            <button type="button" class="hidden rounded-md border border-red-300 bg-red-50 px-4 py-2 font-bold text-red-700 transition hover:border-red-500 hover:bg-red-100" data-crop-remove>Remove photo</button>
            <button type="button" class="rounded-md bg-zem-gold px-4 py-2 font-bold text-white" data-crop-apply>Use cropped photo</button>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script>
    (() => {
        const modal = document.getElementById('image-crop-modal');
        const image = document.getElementById('image-crop-target');
        let cropper = null;
        let activeInput = null;
        let activeHidden = null;
        let activeForm = null;
        let activeRemoveUrl = null;
        let shouldAutoSubmit = false;

        function openCropper(source) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            modal.querySelector('[data-crop-remove]').classList.toggle('hidden', ! activeRemoveUrl);
            if (cropper) cropper.destroy();
            image.onload = () => {
                cropper = new Cropper(image, {
                    aspectRatio: 1,
                    viewMode: 1,
                    dragMode: 'move',
                    autoCropArea: 1,
                    background: false,
                    responsive: true,
                    zoomOnWheel: true,
                });
                image.onload = null;
            };
            image.src = source;
        }

        function closeCropper(clearFile = false) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            if (cropper) {
                cropper.destroy();
                cropper = null;
            }
            image.removeAttribute('src');
            if (clearFile && activeInput) {
                activeInput.value = '';
            }
            activeInput = null;
            activeHidden = null;
            activeForm = null;
            activeRemoveUrl = null;
            shouldAutoSubmit = false;
        }

        document.querySelectorAll('[data-image-crop-input]').forEach((input) => {
            input.addEventListener('change', () => {
                const file = input.files && input.files[0];
                if (! file) return;

                activeInput = input;
                activeForm = input.closest('form');
                activeHidden = activeForm.querySelector('[data-cropped-image]');
                activeRemoveUrl = null;
                shouldAutoSubmit = input.hasAttribute('data-auto-submit-on-crop');

                const reader = new FileReader();
                reader.onload = () => openCropper(reader.result);
                reader.readAsDataURL(file);
            });
        });

        document.querySelectorAll('[data-photo-edit-button]').forEach((button) => {
            button.addEventListener('click', () => {
                const form = button.closest('form');
                const input = form.querySelector('[data-image-crop-input]');
                const currentImage = button.dataset.currentImage;

                if (! currentImage) {
                    input.click();
                    return;
                }

                activeInput = input;
                activeForm = form;
                activeHidden = form.querySelector('[data-cropped-image]');
                activeRemoveUrl = button.dataset.removePhotoUrl || null;
                shouldAutoSubmit = true;
                openCropper(currentImage);
            });
        });

        document.querySelectorAll('[data-photo-replace-button]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = button.closest('form').querySelector('[data-image-crop-input]');
                input.click();
            });
        });

        modal.querySelector('[data-crop-zoom-out]').addEventListener('click', () => {
            if (! cropper) return;
            cropper.zoom(-0.1);
        });

        modal.querySelector('[data-crop-zoom-in]').addEventListener('click', () => {
            if (! cropper) return;
            cropper.zoom(0.1);
        });

        modal.querySelector('[data-crop-reset]').addEventListener('click', () => {
            if (! cropper) return;
            cropper.reset();
        });

        modal.querySelector('[data-crop-replace]').addEventListener('click', () => {
            if (! activeInput) return;
            activeInput.click();
        });

        modal.querySelector('[data-crop-remove]').addEventListener('click', () => {
            if (! activeRemoveUrl || ! activeForm) return;
            const token = activeForm.querySelector('input[name="_token"]')?.value;
            if (! token) return;

            const form = document.createElement('form');
            form.method = 'post';
            form.action = activeRemoveUrl;
            form.innerHTML = `
                <input type="hidden" name="_token" value="${token}">
                <input type="hidden" name="_method" value="PATCH">
            `;
            document.body.appendChild(form);
            form.submit();
        });

        modal.querySelector('[data-crop-cancel]').addEventListener('click', () => closeCropper(true));

        modal.querySelector('[data-crop-apply]').addEventListener('click', () => {
            if (! cropper || ! activeHidden) return;
            activeHidden.value = cropper.getCroppedCanvas({
                width: 1200,
                height: 1200,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high',
            }).toDataURL('image/jpeg', 0.88);
            const form = activeForm;
            const shouldSubmit = shouldAutoSubmit;
            closeCropper();
            if (shouldSubmit && form) {
                form.submit();
            }
        });
    })();
</script>
<script>
    (() => {
        const list = document.querySelector('[data-reorder-list]');
        const form = document.querySelector('[data-reorder-form]');
        const fields = document.querySelector('[data-reorder-fields]');
        if (! list || ! form || ! fields) return;

        let dragged = null;

        function clearDropTargets() {
            list.querySelectorAll('[data-reorder-item]').forEach((item) => {
                item.classList.remove('ring-2', 'ring-white');
            });
        }

        function swapItems(first, second) {
            const firstMarker = document.createElement('span');
            const secondMarker = document.createElement('span');

            first.before(firstMarker);
            second.before(secondMarker);
            firstMarker.replaceWith(second);
            secondMarker.replaceWith(first);
        }

        list.addEventListener('dragstart', (event) => {
            const item = event.target.closest('[data-reorder-item]');
            if (! item) return;
            dragged = item;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', item.dataset.menuItemId);
            item.classList.add('opacity-40', 'ring-2', 'ring-zem-gold');
        });

        list.addEventListener('dragend', () => {
            if (dragged) {
                dragged.classList.remove('opacity-40', 'ring-2', 'ring-zem-gold');
            }
            clearDropTargets();
            dragged = null;
        });

        list.addEventListener('dragover', (event) => {
            event.preventDefault();
            const target = event.target.closest('[data-reorder-item]');
            clearDropTargets();
            if (dragged && target && target !== dragged) {
                target.classList.add('ring-2', 'ring-white');
            }
        });

        list.addEventListener('drop', (event) => {
            event.preventDefault();
            const target = event.target.closest('[data-reorder-item]');
            clearDropTargets();
            if (! dragged || ! target || target === dragged) return;

            swapItems(dragged, target);
            form.requestSubmit();
        });

        form.addEventListener('submit', () => {
            fields.innerHTML = '';
            list.querySelectorAll('[data-reorder-item]').forEach((item) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'items[]';
                input.value = item.dataset.menuItemId;
                fields.appendChild(input);
            });
        });
    })();
</script>
@endsection


