<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['restaurant_id', 'menu_id', 'name', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function menu() { return $this->belongsTo(Menu::class); }
    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function menuItems() { return $this->hasMany(MenuItem::class)->orderBy('sort_order')->orderBy('id'); }
}
