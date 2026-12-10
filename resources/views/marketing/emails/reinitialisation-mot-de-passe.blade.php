<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Réinitialisation de votre mot de passe</title>
</head>
<body style="margin:0; padding:0; background:#f8fafc; font-family:Arial, Helvetica, sans-serif; color:#334155;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px; background:#ffffff; border-radius:16px; border:1px solid #e2e8f0;">
                    <tr>
                        <td style="padding:28px 32px 0;">
                            <p style="margin:0; font-size:15px; font-weight:bold; color:#0A1628;">MonProfChezMoi <span style="color:#FF6B35;">Marketing</span></p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px 32px 8px;">
                            <h1 style="margin:0 0 16px; font-size:20px; color:#0f172a;">Bonjour {{ $nom }},</h1>
                            <p style="margin:0 0 16px; font-size:15px; line-height:1.6;">
                                Vous avez demandé à réinitialiser le mot de passe de votre compte du dashboard marketing.
                                Cliquez sur le bouton ci-dessous pour en choisir un nouveau.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:8px 32px 24px;">
                            <a href="{{ $url }}" style="display:inline-block; background:#FF6B35; color:#ffffff; text-decoration:none; font-weight:bold; font-size:15px; padding:12px 28px; border-radius:10px;">
                                Choisir un nouveau mot de passe
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 32px 28px;">
                            <p style="margin:0 0 12px; font-size:13px; line-height:1.6; color:#64748b;">
                                Ce lien expire dans {{ $expiration }} minutes. Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet e-mail : votre mot de passe reste inchangé.
                            </p>
                            <p style="margin:0; font-size:12px; line-height:1.6; color:#94a3b8; word-break:break-all;">
                                Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur :<br>
                                <a href="{{ $url }}" style="color:#2563EB;">{{ $url }}</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
