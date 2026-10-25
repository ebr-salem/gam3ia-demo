<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('disbursement_sheet_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sheet_id')->constrained('disbursement_sheets')->cascadeOnDelete();
            $table->foreignId('family_id')->nullable()->constrained('families')->nullOnDelete();
            $table->unsignedInteger('serial');
            $table->string('guardian_name');
            $table->unsignedInteger('children_count')->default(0);
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('amount_in_words');
            $table->timestamps();

            $table->unique(['sheet_id', 'family_id']);
            $table->index(['sheet_id', 'serial']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('disbursement_sheet_items');
    }
};
