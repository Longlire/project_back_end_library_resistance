<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->unsignedSmallInteger('duree_demandee')->nullable()->after('statut');
            $table->unsignedSmallInteger('duree_approuvee')->nullable()->after('duree_demandee');
            $table->text('reponse_staff')->nullable()->after('duree_approuvee');
            $table->timestamp('date_reponse')->nullable()->after('reponse_staff');
            $table->foreignId('id_pret')->nullable()->after('date_reponse')->constrained('prets', 'id_pret')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_pret');
            $table->dropColumn(['duree_demandee', 'duree_approuvee', 'reponse_staff', 'date_reponse']);
        });
    }
};
