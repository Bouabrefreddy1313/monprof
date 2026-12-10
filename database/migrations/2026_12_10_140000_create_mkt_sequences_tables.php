<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard marketing : séquences automatiques (e-mails J+0, J+2, J+5…).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkt_sequences', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('nom');
            $table->text('description')->nullable();
            $table->boolean('actif')->default(false)->index();
            $table->enum('declencheur', ['tag_ajoute', 'inscription_liste', 'formulaire_tunnel', 'manuel'])->default('manuel');
            $table->unsignedBigInteger('declencheur_id')->nullable(); // tag, liste ou formulaire selon le déclencheur
            $table->timestamps();

            $table->index(['declencheur', 'declencheur_id']);
        });

        Schema::create('mkt_sequence_steps', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('sequence_id')->constrained('mkt_sequences')->cascadeOnDelete();
            $table->unsignedInteger('ordre')->default(1);
            $table->unsignedSmallInteger('delai_jours')->default(0); // J+N après l'inscription
            $table->time('heure_envoi')->default('09:00');
            $table->string('objet');
            $table->string('preheader')->nullable();
            $table->longText('contenu_html')->nullable();
            $table->longText('contenu_texte')->nullable();
            $table->timestamps();

            $table->index(['sequence_id', 'ordre']);
        });

        Schema::create('mkt_sequence_subscriptions', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('contact_id')->constrained('mkt_contacts')->cascadeOnDelete();
            $table->foreignId('sequence_id')->constrained('mkt_sequences')->cascadeOnDelete();
            $table->unsignedInteger('etape_actuelle')->default(0); // nombre d'étapes déjà traitées
            $table->timestamp('demarree_le');
            $table->timestamp('prochain_envoi_le')->nullable()->index(); // null : e-mail en cours d'envoi ou terminé
            $table->enum('statut', ['active', 'terminee', 'arretee'])->default('active')->index();
            $table->string('origine', 30)->nullable(); // tag, liste, tunnel, manuel, import
            $table->timestamps();

            $table->index(['sequence_id', 'contact_id', 'statut']);
        });

        // Lien envoi -> inscription : une étape n'est envoyée qu'une fois par inscription.
        Schema::table('mkt_email_sends', function (Blueprint $table) {
            $table->foreignId('sequence_subscription_id')->nullable()->after('sequence_step_id')
                ->constrained('mkt_sequence_subscriptions')->nullOnDelete();
            $table->unique(['sequence_subscription_id', 'sequence_step_id'], 'mkt_email_sends_inscription_etape_unique');
        });
    }

    public function down(): void
    {
        Schema::table('mkt_email_sends', function (Blueprint $table) {
            $table->dropUnique('mkt_email_sends_inscription_etape_unique');
            $table->dropConstrainedForeignId('sequence_subscription_id');
        });
        Schema::dropIfExists('mkt_sequence_subscriptions');
        Schema::dropIfExists('mkt_sequence_steps');
        Schema::dropIfExists('mkt_sequences');
    }
};
