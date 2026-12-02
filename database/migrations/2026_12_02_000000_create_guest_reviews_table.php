<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('guest_reviews', function(Blueprint $table) {
 $table->id(); $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
 $table->unsignedTinyInteger('rating'); $table->text('comment')->nullable(); $table->timestamps();
 $table->index(['restaurant_id','created_at']);
 }); }
 public function down(): void { Schema::dropIfExists('guest_reviews'); }
};
