<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('guest_reviews',function(Blueprint $table){
  $table->json('scores')->nullable();$table->json('guest_details')->nullable();
 }); }
 public function down(): void { Schema::table('guest_reviews',function(Blueprint $table){$table->dropColumn(['scores','guest_details']);}); }
};
