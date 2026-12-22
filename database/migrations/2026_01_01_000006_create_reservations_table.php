<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reservations')) {
            Schema::create('reservations', function (Blueprint $table) {
                $table->id('id_reservation');
                $table->foreignId('id_ouvrage')
                    ->constrained('ouvrages', 'id_ouvrage')
                    ->cascadeOnDelete();
                $table->foreignId('id_adherent')
                    ->constrained('adherents', 'id_adherent')
                    ->cascadeOnDelete();
                $table->timestamp('date_reservation')->useCurrent();
                $table->string('statut', 30)->default('en_attente');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
