<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <title>Aushang: Push-Benachrichtigungen – {{ $org }}</title>
    <style>
        @page { size: A4 portrait; margin: 1.5cm; }
        body { font-family: ui-sans-serif, system-ui, sans-serif; color: #111; margin: 1.5cm; font-size: 14px; line-height: 1.45; }
        h1 { font-size: 30px; line-height: 1.15; margin: 0 0 6px; }
        .lead { font-size: 17px; color: #333; margin: 0 0 22px; }
        .qr { text-align: center; margin: 0 0 8px; }
        .qr img { width: 7cm; height: 7cm; }
        .url { text-align: center; font-size: 16px; font-weight: 600; margin: 0 0 26px; word-break: break-all; }
        .cols { display: flex; gap: 24px; }
        .col { flex: 1; border: 2px solid #ddd; border-radius: 12px; padding: 14px 16px; }
        h2 { font-size: 18px; margin: 0 0 8px; }
        ol { margin: 0; padding-left: 20px; }
        li { margin-bottom: 6px; }
        .foot { margin-top: 22px; font-size: 12px; color: #555; text-align: center; }
        .hint { margin: 0 0 16px; text-align: center; }
        @media print { body { margin: 0; } .hint { display: none; } }
    </style>
</head>
<body>
    <p class="hint"><button type="button" onclick="window.print()">Drucken</button></p>
    <h1>Mitteilungen aufs Handy</h1>
    <p class="lead">{{ $org }} nutzt openwehr für Termine, Mitteilungen und Rückmeldungen. Mit Push kommt alles direkt aufs Handy – auch wenn die App geschlossen ist.</p>

    <div class="qr"><img src="{{ $qr }}" alt="QR-Code zur Anmeldung"></div>
    <p class="url">{{ $url }}</p>

    <div class="cols">
        <div class="col">
            <h2>Android (Chrome)</h2>
            <ol>
                <li>QR-Code scannen und mit deiner E-Mail-Adresse anmelden.</li>
                <li>Im Menü (⋮) „App installieren“ bzw. „Zum Startbildschirm hinzufügen“ tippen.</li>
                <li>Die App öffnen: Profil → Push-Benachrichtigungen → Schalter antippen und erlauben.</li>
            </ol>
        </div>
        <div class="col">
            <h2>iPhone (Safari, ab iOS 16.4)</h2>
            <ol>
                <li>QR-Code mit der Kamera scannen, in Safari öffnen und anmelden.</li>
                <li>„Teilen“ (Quadrat mit Pfeil) → „Zum Home-Bildschirm“ tippen.</li>
                <li>Die App vom Home-Bildschirm öffnen, mit dem Code aus der Mail anmelden.</li>
                <li>Profil → Push-Benachrichtigungen → Schalter antippen und erlauben.</li>
            </ol>
        </div>
    </div>

    <p class="foot">Ohne Passwort: Du bekommst einen Anmelde-Link und einen Code per E-Mail. Keine E-Mail-Adresse hinterlegt? Sprich deinen Admin an.</p>
</body>
</html>
