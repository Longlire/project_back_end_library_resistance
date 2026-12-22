<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('adherents')) {
            Schema::create('adherents', function (Blueprint $table) {
                $table->id('id_adherent');
                $table->foreignId('id_utilisateur')
                    ->constrained('utilisateurs', 'id_utilisateur')
                    ->cascadeOnDelete();
                $table->string('matricule', 50)->unique();
                $table->string('nom', 100);
                $table->string('prenom', 100);
                $table->string('telephone', 25)->nullable();
                $table->string('adresse', 255)->nullable();
                $table->date('date_inscription');
                $table->date('date_expiration');
                $table->string('statut', 30)->default('actif');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('adherents');
    }
};
