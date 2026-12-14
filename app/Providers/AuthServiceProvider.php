<?php

namespace App\Providers;

use App\Services\Admin\Equipe;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        // Permissions du dashboard /admin (config/roles.php) : une Gate par permission.
        // Le membre connecté est lu par Equipe (plusieurs gardes), d'où l'utilisateur facultatif.
        foreach (array_keys(config('roles.permissions', [])) as $permission) {
            Gate::define($permission, fn ($utilisateur = null) => (bool) Equipe::connecte()?->peut($permission));
        }

        // @role('admin') … @endrole   /   @role('admin', 'commercial') … @endrole
        Blade::if('role', fn (string ...$roles) => (bool) Equipe::connecte()?->aRole(...$roles));
    }
}
