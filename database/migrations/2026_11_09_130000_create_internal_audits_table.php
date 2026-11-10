<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NCH 2728 — 8.0 Programa de Auditoría: auditorías internas planificadas y sus hallazgos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_audits', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->date('planned_date');
            $table->string('scope');
            $table->string('audited_area')->nullable();
            $table->string('auditor');
            $table->string('status', 20)->default('planned');
            $table->date('executed_at')->nullable();
            $table->text('conclusion')->nullable();
            $table->string('report_path')->nullable();
            $table->string('report_name')->nullable();
            $table->timestamps();

            $table->index('planned_date');
        });

        Schema::create('audit_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internal_audit_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('clause')->nullable();
            $table->text('description');
            $table->foreignId('non_conformity_id')->nullable()->constrained('non_conformities')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_findings');
        Schema::dropIfExists('internal_audits');
    }
};
