<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->uuid('public_id')->unique();
            $table->string('name', 100);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('qr_design')->nullable();
            $table->json('content_settings')->nullable();
            $table->timestamps();
        });
        Schema::table('categories', fn (Blueprint $table) => $table->foreignId('menu_id')->nullable()->constrained('menus')->restrictOnDelete());
        DB::table('restaurants')->orderBy('id')->each(function ($restaurant) {
            $id = DB::table('menus')->insertGetId(['restaurant_id'=>$restaurant->id, 'public_id'=>(string) Str::uuid(), 'name'=>'Main menu', 'is_default'=>true, 'is_active'=>true, 'created_at'=>now(), 'updated_at'=>now()]);
            DB::table('categories')->where('restaurant_id', $restaurant->id)->update(['menu_id'=>$id]);
        });
    }

    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $table) => $table->dropConstrainedForeignId('menu_id'));
        Schema::dropIfExists('menus');
    }
};
