<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><title>{{ $campagne->nom }}</title></head>
<body style="margin:0;padding:24px;background:#f8fafc;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:16px;padding:28px;border:1px solid #e2e8f0;">
        <p style="margin:0;font-size:12px;font-weight:bold;letter-spacing:.08em;text-transform:uppercase;color:#f97316;">Dashboard marketing</p>
        <h1 style="margin:8px 0 16px;font-size:20px;color:#0f172a;">
            {{ $moment === 'fin' ? 'Campagne terminée' : 'Campagne démarrée' }} : {{ $campagne->nom }}
        </h1>
        @if ($moment === 'fin')
            <p style="margin:0 0 16px;">L'envoi s'est terminé le {{ $date }} (heure d'Abidjan).</p>
            <table style="width:100%;border-collapse:collapse;font-size:14px;">
                <tr><td style="padding:6px 0;color:#64748b;">Destinataires</td><td style="padding:6px 0;text-align:right;font-weight:bold;">{{ $resume['destinataires'] ?? 0 }}</td></tr>
                <tr><td style="padding:6px 0;color:#64748b;">Envoyés</td><td style="padding:6px 0;text-align:right;font-weight:bold;color:#059669;">{{ $resume['envoyes'] ?? 0 }}</td></tr>
                <tr><td style="padding:6px 0;color:#64748b;">Échecs</td><td style="padding:6px 0;text-align:right;font-weight:bold;color:#dc2626;">{{ $resume['echecs'] ?? 0 }}</td></tr>
                <tr><td style="padding:6px 0;color:#64748b;">Reportés au(x) jour(s) suivant(s)</td><td style="padding:6px 0;text-align:right;font-weight:bold;">{{ $resume['reportes'] ?? 0 }}</td></tr>
                <tr><td style="padding:6px 0;color:#64748b;">Non envoyés (désabonnés, annulés)</td><td style="padding:6px 0;text-align:right;font-weight:bold;">{{ $resume['annules'] ?? 0 }}</td></tr>
            </table>
        @else
            <p style="margin:0 0 8px;">La campagne programmée a démarré le {{ $date }} (heure d'Abidjan).</p>
            <p style="margin:0 0 8px;">Objet : <strong>{{ $campagne->objet }}</strong></p>
            <p style="margin:0;">Destinataires : <strong>{{ $campagne->total_destinataires }}</strong>. Les e-mails partent un par un, dans la plage horaire autorisée.</p>
        @endif
        <p style="margin:24px 0 0;"><a href="{{ $lien }}" style="display:inline-block;background:#f97316;color:#ffffff;text-decoration:none;font-weight:bold;padding:10px 18px;border-radius:10px;">Voir les résultats</a></p>
    </div>
</body>
</html>
