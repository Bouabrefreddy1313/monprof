<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard marketing (/marketing) : comptes et jetons de réinitialisation du mot de passe.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkt_users', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('nom');
            $table->string('email', 191)->unique();
            $table->string('password');
            $table->enum('role', ['admin', 'editeur'])->default('editeur');
            $table->timestamp('dernier_login')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('mkt_password_reset_tokens', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->string('email', 191)->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkt_password_reset_tokens');
        Schema::dropIfExists('mkt_users');
    }
};
