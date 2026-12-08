<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('call_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('call_categories', function (Blueprint $table) {
            $table->id();
            $table->string('call_type', 40)->index();
            $table->foreignId('call_reason_id')->constrained('call_reasons')->cascadeOnUpdate();
            $table->string('name', 150);
            $table->string('prefix', 10);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['call_type', 'call_reason_id', 'name'], 'cat_type_reason_name_unique');
        });

        Schema::create('fcr_down_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('crm_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('value', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_settings');
        Schema::dropIfExists('fcr_down_reasons');
        Schema::dropIfExists('call_categories');
        Schema::dropIfExists('call_reasons');
        Schema::dropIfExists('service_types');
    }
};
