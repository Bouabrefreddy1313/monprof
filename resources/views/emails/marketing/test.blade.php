@extends('emails.marketing.layout')

@section('contenu')
    <p style="margin:0 0 8px; font-size:13px; font-weight:bold; letter-spacing:0.5px; text-transform:uppercase; color:#FF6B35;">E-mail de test</p>
    <h1 style="margin:0 0 16px; font-size:24px; line-height:1.3; color:#0A1628;">Votre configuration d'envoi fonctionne&nbsp;!</h1>

    <p style="margin:0 0 16px;">
        Cet e-mail a été envoyé depuis le dashboard marketing par <strong>{{ $expediteurNom }}</strong>
        le {{ $date }}, via le serveur <strong>{{ $serveur }}</strong>.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
        <tr>
            <td style="background-color:#EFF6FF; border-radius:10px; padding:16px 20px; font-size:14px; line-height:1.6; color:#1E3A5F;">
                <strong>Et maintenant&nbsp;?</strong> Vérifiez que cet e-mail n'est pas arrivé dans les spams,
                puis testez votre score de délivrabilité sur mail-tester.com.
            </td>
        </tr>
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto;">
        <tr>
            <td align="center" style="border-radius:8px; background-color:#FF6B35;">
                <a href="https://www.mail-tester.com" style="display:inline-block; background-color:#FF6B35; color:#ffffff; text-decoration:none; font-weight:bold; font-size:15px; padding:13px 28px; border-radius:8px;">
                    Tester sur mail-tester.com
                </a>
            </td>
        </tr>
    </table>
@endsection
