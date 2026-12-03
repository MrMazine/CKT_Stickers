<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_boxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('label_templates')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('archive_code', 60)->unique();
            $table->string('qr_token', 64)->unique();
            $table->string('cote_archive', 80)->nullable()->index();

            $table->unsignedSmallInteger('year')->index();
            $table->unsignedInteger('box_number')->default(1);
            $table->string('box_label', 80);

            $table->string('title_ar');
            $table->string('title_fr')->nullable();
            $table->text('details')->nullable();
            $table->string('language_mode', 10)->default('ar');

            // Physical Location
            $table->string('room', 60)->nullable();
            $table->string('cabinet', 60)->nullable();
            $table->string('shelf', 60)->nullable();

            // Moroccan Law 69-99 Archive Retention
            $table->unsignedSmallInteger('retention_years')->default(10);
            $table->unsignedSmallInteger('retention_until_year')->nullable()->index();
            $table->string('final_disposition', 20)->default('conservation'); // conservation, elimination, tri
            $table->string('status', 20)->default('active')->index(); // active, archived, lent, destroyed

            // Visual Sticker Configuration (1-click reprint fidelity)
            $table->string('format', 30)->default('spine-wide');
            $table->unsignedSmallInteger('custom_width_mm')->nullable();
            $table->unsignedSmallInteger('custom_height_mm')->nullable();
            $table->string('color', 30)->default('emerald');
            $table->string('custom_hex', 12)->nullable();
            $table->string('details_cols', 10)->default('auto');
            $table->boolean('show_logo')->default(true);
            $table->string('logo_size', 10)->default('md');
            $table->string('logo_position', 10)->default('top');
            $table->boolean('show_department')->default(true);
            $table->boolean('show_qr')->default(true);
            $table->string('style_theme', 20)->default('classic'); // classic, modern, bw

            $table->unsignedInteger('print_count')->default(0);
            $table->timestamp('last_printed_at')->nullable();
            $table->timestamps();

            $table->index(['department_id', 'year', 'box_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_boxes');
    }
};
