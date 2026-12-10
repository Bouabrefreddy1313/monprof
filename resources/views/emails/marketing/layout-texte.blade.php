{{-- Layout texte brut des e-mails marketing. Usage : @extends('emails.marketing.layout-texte') + @section('texte') (utiliser {!! !!}, pas d'échappement HTML) --}}
@yield('texte')

--
{!! $entreprise['nom'] !!}
{!! $entreprise['adresse'] !!}
{!! $entreprise['site'] !!}

Vous recevez cet e-mail car vous êtes inscrit(e) à nos communications.
@if (! empty($lienDesinscription))
Se désinscrire : {!! $lienDesinscription !!}
@else
Se désinscrire : lien inactif dans un e-mail de test.
@endif
