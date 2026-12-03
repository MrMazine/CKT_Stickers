<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('batch_name');
            $table->unsignedInteger('labels_count')->default(0);
            $table->unsignedInteger('pages_count')->default(1);
            $table->string('output_type', 20)->default('print'); // print, pdf
            $table->unsignedTinyInteger('margin_mm')->default(8);
            $table->boolean('ink_saver')->default(false);
            $table->boolean('show_cut_guides')->default(true);
            $table->longText('items_snapshot');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_batches');
    }
};
