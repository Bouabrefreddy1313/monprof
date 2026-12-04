<?php

namespace App\Models\Entreprises;

use Illuminate\Database\Eloquent\Model;

class FormationClient extends Model
{
    protected $table = 'pro_formation_clients';

    // Champs du formulaire public « Formation sur-mesure » (sans eux, FormationClient::create() échouait)
    protected $fillable = [
        'titre', 'periode', 'nombre_personnes', 'besoins', 'civilite',
        'nom', 'prenom', 'email', 'telephone', 'entreprise',
    ];
}
