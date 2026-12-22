<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('books')) {
            Schema::create('books', function (Blueprint $table) {
                $table->id();
                $table->string('titre');
                $table->string('image_path');
               /* $table->string('auteur');
                $table->string('isbn', 50)->nullable()->unique();
                $table->string('editeur')->nullable();
                $table->unsignedSmallInteger('annee_publication')->nullable();
                $table->foreignId('id_categorie')
                    ->constrained('categories', 'id_categorie')
                    ->restrictOnDelete();
                $table->unsignedInteger('nombre_exemplaires')->default(1);
                $table->unsignedInteger('exemplaires_disponibles')->default(1);
                $table->timestamp('date_ajout')->nullable()->useCurrent();*/
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
