@extends('emails.marketing.layout-texte')

@section('texte')
E-MAIL DE TEST

Votre configuration d'envoi fonctionne !

Cet e-mail a été envoyé depuis le dashboard marketing par {!! $expediteurNom !!} le {!! $date !!}, via le serveur {!! $serveur !!}.

Et maintenant ? Vérifiez que cet e-mail n'est pas arrivé dans les spams, puis testez votre score de délivrabilité sur https://www.mail-tester.com
@endsection
