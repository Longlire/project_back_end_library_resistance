<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('prets')) {
            Schema::create('prets', function (Blueprint $table) {
                $table->id('id_pret');
                $table->foreignId('id_ouvrage')
                    ->constrained('ouvrages', 'id_ouvrage')
                    ->restrictOnDelete();
                $table->foreignId('id_adherent')
                    ->constrained('adherents', 'id_adherent')
                    ->restrictOnDelete();
                $table->foreignId('id_bibliothecaire')
                    ->nullable()
                    ->constrained('utilisateurs', 'id_utilisateur')
                    ->nullOnDelete();
                $table->date('date_emprunt');
                $table->date('date_retour_prevue');
                $table->date('date_retour_effective')->nullable();
                $table->string('statut', 30)->default('en_cours');
                $table->text('remarques')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('prets');
    }
};
