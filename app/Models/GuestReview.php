<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class GuestReview extends Model {
 protected $fillable = ['restaurant_id','rating','comment'];
 protected function casts(): array { return ['rating'=>'integer']; }
 public function restaurant() { return $this->belongsTo(Restaurant::class); }
}
