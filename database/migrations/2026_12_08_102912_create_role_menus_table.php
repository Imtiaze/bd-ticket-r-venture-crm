<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_menus', function (Blueprint $table) {
            $table->id();
            $table->string('role_name', 50)->index();
            $table->string('menu_key', 60);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['role_name', 'menu_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_menus');
    }
};
