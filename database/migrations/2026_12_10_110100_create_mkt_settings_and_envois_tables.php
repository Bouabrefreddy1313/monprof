<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard marketing :
 *  - mkt_settings : paramètres modifiables depuis la page Paramètres (priorité sur le .env)
 *  - mkt_envois   : journal de chaque e-mail marketing envoyé (sert au plafond journalier)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkt_settings', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('cle', 100)->unique();
            $table->text('valeur')->nullable();
            $table->timestamps();
        });

        Schema::create('mkt_envois', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('type', 30)->index(); // campagne, sequence, test
            $table->unsignedBigInteger('reference_id')->nullable(); // id de la campagne ou de la séquence
            $table->string('email', 191);
            $table->string('sujet')->nullable();
            $table->enum('statut', ['envoye', 'echec'])->index();
            $table->text('erreur')->nullable();
            $table->timestamp('envoye_at')->index();
            $table->timestamps();

            $table->index(['type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkt_envois');
        Schema::dropIfExists('mkt_settings');
    }
};
