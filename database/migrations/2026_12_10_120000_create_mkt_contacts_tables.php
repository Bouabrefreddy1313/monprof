<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard marketing : contacts, tags, listes, imports.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkt_contacts', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('email', 191)->unique();
            $table->string('prenom', 100)->nullable();
            $table->string('nom', 100)->nullable();
            $table->string('telephone', 50)->nullable();
            $table->string('entreprise', 150)->nullable();
            $table->string('poste', 150)->nullable();
            $table->string('ville', 100)->nullable();
            $table->enum('source', ['import', 'formulaire', 'tunnel', 'manuel'])->default('manuel')->index();
            $table->enum('statut', ['abonne', 'desabonne', 'rebond', 'invalide'])->default('abonne')->index();
            $table->string('unsubscribe_token', 64)->unique();
            $table->json('custom_fields')->nullable();
            $table->timestamp('last_email_at')->nullable();
            $table->timestamp('desabonne_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mkt_tags', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('nom', 100)->unique();
            $table->string('couleur', 20)->default('orange');
            $table->timestamps();
        });

        Schema::create('mkt_lists', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('nom', 150)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('mkt_contact_tag', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->foreignId('contact_id')->constrained('mkt_contacts')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('mkt_tags')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['contact_id', 'tag_id']);
        });

        Schema::create('mkt_contact_list', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->foreignId('contact_id')->constrained('mkt_contacts')->cascadeOnDelete();
            $table->foreignId('list_id')->constrained('mkt_lists')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['contact_id', 'list_id']);
        });

        Schema::create('mkt_imports', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('mkt_users')->nullOnDelete();
            $table->string('fichier_original');
            $table->string('chemin')->nullable(); // fichier dans storage/app, supprimé à la fin du traitement
            $table->enum('statut', ['brouillon', 'en_attente', 'en_cours', 'termine', 'echec'])->default('brouillon')->index();
            $table->json('entetes')->nullable();
            $table->json('correspondance')->nullable();
            $table->json('options')->nullable();
            $table->unsignedInteger('total_lignes')->default(0);
            $table->unsignedInteger('lignes_traitees')->default(0);
            $table->unsignedInteger('nb_importes')->default(0);
            $table->unsignedInteger('nb_mis_a_jour')->default(0);
            $table->unsignedInteger('nb_ignores')->default(0);
            $table->unsignedInteger('nb_rejetes')->default(0);
            $table->longText('rejets')->nullable(); // JSON : [{ligne, email, raison}]
            $table->text('erreur')->nullable();
            $table->timestamp('consentement_at')->nullable();
            $table->timestamp('demarre_at')->nullable();
            $table->timestamp('termine_at')->nullable();
            $table->timestamps();
        });

        // Historique des e-mails par contact (ouvertures et clics : étape Campagnes)
        Schema::table('mkt_envois', function (Blueprint $table) {
            $table->foreignId('contact_id')->nullable()->after('reference_id')->constrained('mkt_contacts')->nullOnDelete();
            $table->timestamp('ouvert_at')->nullable()->after('envoye_at');
            $table->timestamp('clique_at')->nullable()->after('ouvert_at');
        });
    }

    public function down(): void
    {
        Schema::table('mkt_envois', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contact_id');
            $table->dropColumn(['ouvert_at', 'clique_at']);
        });
        Schema::dropIfExists('mkt_imports');
        Schema::dropIfExists('mkt_contact_list');
        Schema::dropIfExists('mkt_contact_tag');
        Schema::dropIfExists('mkt_lists');
        Schema::dropIfExists('mkt_tags');
        Schema::dropIfExists('mkt_contacts');
    }
};
