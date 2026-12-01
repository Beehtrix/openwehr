{{-- Teilnehmerliste: $form, $fields (all for organisers, the released ones for Betreuer), $registrations, $helpers --}}
<h1>{{ $form->title }}</h1>
<p>{{ collect([$form->dateLabel(), $form->location, $registrations->count().' Teilnehmer'])->filter()->implode(' · ') }} – vertraulich, nach der Veranstaltung vernichten.</p>
@if($helpers->isNotEmpty())
    <p><strong>Betreuer:</strong> {{ $helpers->pluck('name')->implode(', ') }}</p>
@endif
<table>
    <thead><tr><th>Name</th>@foreach($fields as $f)<th>{{ $f['label'] }}</th>@endforeach<th>Unterschrieben</th></tr></thead>
    <tbody>
        @foreach($registrations as $r)
            <tr><td>{{ $r->user->name }}</td>@foreach($fields as $f)<td>{{ $r->answerLabel($f) }}</td>@endforeach<td>{{ $r->signer_name }}, {{ $r->signed_at->copy()->setTimezone('Europe/Berlin')->format('d.m.Y') }}</td></tr>
        @endforeach
    </tbody>
</table>
