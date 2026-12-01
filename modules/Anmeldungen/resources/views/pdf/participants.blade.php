<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <title>Teilnehmerliste – {{ $form->title }}</title>
    <style>
        @page { margin: 1.3cm 1.2cm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8pt; color: #111827; }
        h1 { font-size: 13pt; margin: 0 0 3pt; }
        p { margin: 0 0 6pt; color: #374151; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #9ca3af; padding: 3pt 4pt; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; }
        .stand { margin-top: 8pt; font-size: 7pt; color: #6b7280; }
    </style>
</head>
<body>
    @include('anmeldungen::partials.participant-table')
    <p class="stand">Stand: {{ now()->setTimezone('Europe/Berlin')->format('d.m.Y H:i') }} Uhr</p>
</body>
</html>
