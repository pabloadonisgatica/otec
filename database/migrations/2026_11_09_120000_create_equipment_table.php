<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NCH 2728 — 7.6 Control de Equipos de Seguimiento y Medición.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('brand_model')->nullable();
            $table->string('serial_number')->nullable();
            $table->string('location')->nullable();
            $table->string('responsible')->nullable();
            $table->string('status', 20)->default('operational');
            $table->boolean('requires_calibration')->default(true);
            $table->unsignedSmallInteger('calibration_frequency_months')->nullable();
            $table->date('last_calibration_at')->nullable();
            $table->date('next_calibration_at')->nullable();
            $table->string('certificate_path')->nullable();
            $table->string('certificate_name')->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();

            $table->index('next_calibration_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
