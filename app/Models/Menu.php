<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Menu extends Model
{
    protected $fillable = ['restaurant_id', 'name', 'public_id', 'is_default', 'is_active', 'qr_design', 'content_settings'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'is_active' => 'boolean', 'qr_design' => 'array', 'content_settings' => 'array'];
    }

    protected static function booted(): void
    {
        $invalidate = static function (self $menu): void {
            if ($menu->wasRecentlyCreated || $menu->wasChanged(['name', 'is_active', 'content_settings', 'is_default']) || !$menu->exists) {
                $restaurant = $menu->restaurant;
                if ($restaurant) \App\Support\PublicMenuCache::bump($restaurant);
            }
        };
        static::saved($invalidate);
        static::deleted($invalidate);
        static::creating(fn ($menu) => $menu->public_id ??= (string) Str::uuid());
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function categories() { return $this->hasMany(Category::class)->orderBy('sort_order')->orderBy('name'); }
    public function publicUrl(): string
    {
        return \App\Support\PublicMenuCache::catalogUrl($this->restaurant).($this->is_default ? '' : '?menu='.$this->public_id);
    }

    public static function defaultFor(Restaurant $restaurant): self
    {
        if ($restaurant->relationLoaded('menus') && ($menu = $restaurant->menus->firstWhere('is_default', true))) return $menu;
        if ($menu = $restaurant->menus()->where('is_default', true)->first()) return $menu;
        return DB::transaction(function () use ($restaurant) {
            Restaurant::whereKey($restaurant->id)->lockForUpdate()->firstOrFail();
            $menu = $restaurant->menus()->where('is_default', true)->first()
                ?? $restaurant->menus()->create(['name' => 'Main menu', 'is_default' => true, 'is_active' => true]);
            $restaurant->categories()->whereNull('menu_id')->update(['menu_id' => $menu->id]);
            return $menu;
        });
    }

    public static function selected(\Illuminate\Http\Request $request, Restaurant $restaurant): self
    {
        $request->validate(['menu_id'=>['sometimes','nullable','integer','min:1']]);
        return $request->filled('menu_id')
            ? $restaurant->menus()->findOrFail($request->input('menu_id'))
            : self::defaultFor($restaurant);
    }
}
