<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard marketing : tunnels de vente (pages publiques /p/{tunnel}/{etape}).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkt_funnels', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('nom');
            $table->string('slug', 120)->unique();
            $table->enum('statut', ['brouillon', 'publie'])->default('brouillon')->index();
            $table->timestamps();
        });

        Schema::create('mkt_funnel_steps', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('funnel_id')->constrained('mkt_funnels')->cascadeOnDelete();
            $table->unsignedInteger('ordre')->default(1);
            $table->enum('type', ['capture', 'vente', 'remerciement', 'paiement']); // paiement : prévu, pas encore actif
            $table->string('nom');
            $table->string('slug', 120);
            $table->string('modele', 10)->default('A');
            $table->json('contenu')->nullable(); // textes, images, répéteurs et réglages (formulaire, tags, séquence, bouton)
            $table->string('meta_titre')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->timestamps();

            $table->unique(['funnel_id', 'slug']);
            $table->index(['funnel_id', 'ordre']);
        });

        Schema::create('mkt_funnel_visits', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('funnel_step_id')->constrained('mkt_funnel_steps')->cascadeOnDelete();
            $table->string('session_id', 100);
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent')->nullable();
            $table->string('utm_source', 150)->nullable();
            $table->string('utm_medium', 150)->nullable();
            $table->string('utm_campaign', 150)->nullable();
            $table->timestamp('created_at')->nullable()->index();

            $table->unique(['funnel_step_id', 'session_id']); // une visite par session et par étape
        });

        Schema::create('mkt_funnel_submissions', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('funnel_step_id')->constrained('mkt_funnel_steps')->cascadeOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('mkt_contacts')->nullOnDelete();
            $table->json('donnees')->nullable(); // champs du formulaire, UTM ; ou {"action": "clic"} pour le bouton d'une page de vente
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkt_funnel_submissions');
        Schema::dropIfExists('mkt_funnel_visits');
        Schema::dropIfExists('mkt_funnel_steps');
        Schema::dropIfExists('mkt_funnels');
    }
};
