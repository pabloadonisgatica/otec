<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NCH 2728 — 7.5 Registro de Bienes de Propiedad del Cliente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('execution_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 30);
            $table->string('description');
            $table->unsignedInteger('quantity')->nullable();
            $table->date('received_at');
            $table->text('received_condition')->nullable();
            $table->string('responsible')->nullable();
            $table->string('status', 20)->default('custody');
            $table->date('returned_at')->nullable();
            $table->text('incident')->nullable();
            $table->date('client_notified_at')->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();

            $table->index(['status', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_properties');
    }
};
