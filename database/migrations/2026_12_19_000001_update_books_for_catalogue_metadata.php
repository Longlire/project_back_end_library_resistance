<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('titre', 255)->nullable()->change();
            $table->string('ISBN', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('titre', 40)->nullable()->change();
            $table->integer('ISBN')->nullable()->change();
        });
    }
};
