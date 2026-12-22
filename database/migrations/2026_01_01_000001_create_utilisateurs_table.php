<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('utilisateurs')) {
            Schema::create('utilisateurs', function (Blueprint $table) {
                $table->id('id_utilisateur');
                $table->string('nom', 100);
                $table->string('prenom', 100);
                $table->string('email', 150)->unique();
                $table->string('mot_de_passe');
                $table->string('role', 30)->default('adherent');
                $table->string('statut', 30)->default('actif');
                $table->rememberToken();
                $table->timestamp('date_creation')->nullable();
                $table->timestamp('date_modification')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('utilisateurs');
    }
};
