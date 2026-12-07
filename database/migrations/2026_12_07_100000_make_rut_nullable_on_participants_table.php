<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * El RUT del participante pasa a ser opcional: hay clientes que no lo entregan.
 * Se mantiene el índice único (MySQL admite varios NULL en un índice único).
 * Sin doctrine/dbal: se usa DB::statement en vez de ->change().
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE participants MODIFY rut VARCHAR(12) NULL');
        DB::table('participants')->where('rut', '')->update(['rut' => null]);
    }

    public function down(): void
    {
        // No se puede volver a NOT NULL si hay participantes sin RUT.
        if (DB::table('participants')->whereNull('rut')->exists()) {
            throw new RuntimeException('Hay participantes sin RUT: complétalos antes de revertir esta migración.');
        }

        DB::statement('ALTER TABLE participants MODIFY rut VARCHAR(12) NOT NULL');
    }
};
