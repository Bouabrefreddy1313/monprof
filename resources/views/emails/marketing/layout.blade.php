{{--
    Layout HTML des e-mails marketing (tables + styles inline, 600px max).
    Usage dans une vue : @extends('emails.marketing.layout') + @section('contenu')
    Variables fournies par App\Mail\Marketing\MarketingMailable :
        $sujet, $preheader, $lienDesinscription, $entreprise
    Blocs utiles dans le contenu :
        bouton : <a href="..." style="display:inline-block;background:#FF6B35;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;padding:13px 28px;border-radius:8px;">Texte</a>
--}}
<!DOCTYPE html>
<html lang="fr" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <title>{{ $sujet }}</title>
    <style>
        /* Seules quelques règles en <style> : la mise en forme est inline. */
        body { margin: 0 !important; padding: 0 !important; width: 100% !important; }
        a { color: #2563EB; }
        @media only screen and (max-width: 620px) {
            .mkt-conteneur { width: 100% !important; }
            .mkt-padding { padding-left: 20px !important; padding-right: 20px !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#F1F5F9; -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;">

    {{-- Texte d'aperçu (affiché après le sujet dans la boîte de réception) --}}
    @if (! empty($preheader))
        <div style="display:none; max-height:0; overflow:hidden; mso-hide:all; font-size:1px; line-height:1px; color:#F1F5F9;">
            {{ $preheader }}&#847; &zwnj; &nbsp; &#847; &zwnj; &nbsp; &#847; &zwnj; &nbsp;
        </div>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F1F5F9;">
        <tr>
            <td align="center" style="padding:24px 12px;">

                <table role="presentation" class="mkt-conteneur" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px; max-width:600px;">

                    {{-- En-tête : logo --}}
                    <tr>
                        <td align="center" style="padding:8px 0 20px;">
                            <a href="{{ $entreprise['site'] }}" style="text-decoration:none;">
                                <img src="{{ rtrim($entreprise['site'], '/') . '/' . $entreprise['logo'] }}" width="56" height="56" alt="{{ $entreprise['nom'] }}"
                                     style="display:block; width:56px; height:56px; border:0; border-radius:12px; background-color:#ffffff;">
                            </a>
                        </td>
                    </tr>

                    {{-- Carte de contenu --}}
                    <tr>
                        <td style="background-color:#ffffff; border-radius:16px; border-top:4px solid #FF6B35;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td class="mkt-padding" style="padding:36px 40px; font-family:Arial, Helvetica, sans-serif; font-size:16px; line-height:1.6; color:#334155;">
                                        @yield('contenu')
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Pied de page --}}
                    <tr>
                        <td class="mkt-padding" align="center" style="padding:24px 40px 8px; font-family:Arial, Helvetica, sans-serif; font-size:12px; line-height:1.6; color:#64748B;">
                            <p style="margin:0 0 4px; font-weight:bold; color:#0A1628;">{{ $entreprise['nom'] }}</p>
                            <p style="margin:0 0 12px;">{{ $entreprise['adresse'] }}</p>
                            <p style="margin:0 0 12px;">
                                Vous recevez cet e-mail car vous êtes inscrit(e) à nos communications.
                            </p>
                            <p style="margin:0;">
                                @if (! empty($lienDesinscription))
                                    <a href="{{ $lienDesinscription }}" style="color:#2563EB; text-decoration:underline;">Se désinscrire</a>
                                @else
                                    <span style="color:#94A3B8;">Se désinscrire (lien inactif dans un e-mail de test)</span>
                                @endif
                                &nbsp;·&nbsp;
                                <a href="{{ $entreprise['site'] }}" style="color:#2563EB; text-decoration:underline;">monprofchezmoi-ci.com</a>
                            </p>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>
</body>
</html>
