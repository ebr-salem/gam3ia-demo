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
        Schema::create('disbursement_sheets', function (Blueprint $table) {
            $table->id();
            $table->string('program');
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->date('disbursement_date');
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('finalized_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['program', 'month', 'year']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('disbursement_sheets');
    }
};
