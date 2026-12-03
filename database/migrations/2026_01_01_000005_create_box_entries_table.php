<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('box_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('archive_box_id')->constrained('archive_boxes')->cascadeOnDelete();
            $table->string('full_name')->index();
            $table->string('reference_no', 80)->nullable()->index();
            $table->string('grade_or_subject')->nullable();
            $table->string('entry_date', 40)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('box_entries');
    }
};
