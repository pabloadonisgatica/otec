<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NCH 2728 — 5.6 / 8.0 Revisión por la Dirección (acta).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('management_reviews', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->date('review_date');
            $table->date('period_from');
            $table->date('period_to');
            $table->text('attendees');
            $table->json('inputs')->nullable();
            $table->json('outputs')->nullable();
            $table->json('actions')->nullable();
            $table->json('indicators')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('management_reviews');
    }
};
