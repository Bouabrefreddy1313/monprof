<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard marketing : campagnes, envois par destinataire, clics.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkt_campaigns', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('mkt_users')->nullOnDelete();
            $table->string('nom');
            $table->string('objet')->nullable();
            $table->string('preheader')->nullable();
            $table->longText('contenu_html')->nullable();
            $table->longText('contenu_texte')->nullable();
            $table->enum('statut', ['brouillon', 'programmee', 'en_cours', 'terminee', 'en_pause'])->default('brouillon')->index();
            $table->json('ciblage')->nullable(); // {tous, tags, listes, exclure_tags, exclure_listes, limiter}
            $table->timestamp('programmee_le')->nullable()->index();
            $table->timestamp('envoyee_le')->nullable();
            $table->timestamp('terminee_le')->nullable();
            $table->unsignedInteger('total_destinataires')->default(0);
            $table->timestamps();
        });

        Schema::create('mkt_email_sends', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('contact_id')->constrained('mkt_contacts')->cascadeOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained('mkt_campaigns')->cascadeOnDelete();
            $table->unsignedBigInteger('sequence_step_id')->nullable()->index(); // étape Séquences
            $table->enum('statut', ['en_attente', 'envoye', 'echec', 'annule'])->default('en_attente')->index();
            $table->timestamp('programme_pour')->nullable()->index(); // envoi mis en file d'attente pour cette heure
            $table->timestamp('envoye_le')->nullable()->index();
            $table->timestamp('ouvert_le')->nullable();
            $table->unsignedInteger('nb_ouvertures')->default(0);
            $table->timestamp('clique_le')->nullable();
            $table->unsignedInteger('nb_clics')->default(0);
            $table->text('erreur')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'contact_id']);
        });

        Schema::create('mkt_email_clicks', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('email_send_id')->constrained('mkt_email_sends')->cascadeOnDelete();
            $table->string('url', 2000);
            $table->timestamp('clique_le')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkt_email_clicks');
        Schema::dropIfExists('mkt_email_sends');
        Schema::dropIfExists('mkt_campaigns');
    }
};
