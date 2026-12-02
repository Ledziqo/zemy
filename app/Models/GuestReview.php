<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class GuestReview extends Model {
 protected $fillable = ['restaurant_id','rating','comment','scores','guest_details','form_schema'];
 protected function casts(): array { return ['rating'=>'integer','scores'=>'array','guest_details'=>'array','form_schema'=>'array']; }
 public function restaurant() { return $this->belongsTo(Restaurant::class); }
}
