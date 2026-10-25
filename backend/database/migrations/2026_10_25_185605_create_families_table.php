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
        Schema::create('families', function (Blueprint $table) {
            $table->id();
            $table->string('program');
            $table->string('mother_name');
            $table->string('national_id', 14)->unique();
            $table->decimal('pension_amount', 10, 2)->default(0);
            $table->string('family_condition', 1);
            $table->string('phone', 20)->nullable();
            $table->boolean('is_guardian')->default(true);
            $table->string('guardian_name')->nullable();
            $table->string('guardian_national_id', 14)->nullable();
            $table->string('guardian_phone', 20)->nullable();
            $table->string('status')->default('eligible');
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('program');
            $table->index('status');
            $table->index('mother_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('families');
    }
};
