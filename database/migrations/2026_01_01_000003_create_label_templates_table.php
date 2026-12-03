<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('label_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('name_ar');
            $table->string('name_fr')->nullable();
            $table->string('title_ar');
            $table->string('title_fr')->nullable();
            $table->text('default_details')->nullable();
            $table->string('default_color', 30)->default('emerald');
            $table->string('custom_hex', 12)->nullable();
            $table->string('default_format', 30)->default('spine-wide');
            $table->unsignedSmallInteger('custom_width_mm')->nullable();
            $table->unsignedSmallInteger('custom_height_mm')->nullable();
            $table->string('language_mode', 10)->default('ar');
            $table->string('classification_code', 60)->nullable();
            $table->unsignedSmallInteger('retention_years')->default(10);
            $table->string('final_disposition', 20)->default('conservation');
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('label_templates');
    }
};
