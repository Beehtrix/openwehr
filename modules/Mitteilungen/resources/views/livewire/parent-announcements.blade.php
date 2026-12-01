<div class="space-y-3">
    @forelse($announcements as $a)
        <div class="rounded-xl border p-3 {{ $a->important ? 'border-red-200 bg-red-50' : 'border-gray-100' }}" wire:key="pa-{{ $a->id }}">
            <p class="font-medium text-gray-900">{{ $a->title }}</p>
            <p class="text-xs text-gray-500">{{ $a->periodLabel() }} · für die Eltern ({{ $a->parentGroups->pluck('name')->implode(', ') }})</p>
            @if(filled($a->body))<div class="md mt-2 text-sm text-gray-800">{{ \App\Support\Markdown::html($a->body) }}</div>@endif
            @foreach($a->files as $f)
                <p class="mt-1 text-sm"><a href="{{ route('mitteilungen.parent-file', $f) }}" class="text-fw-navy underline">📎 {{ $f->filename }}</a></p>
            @endforeach
        </div>
    @empty
        <p class="text-sm text-gray-500">Zurzeit gibt es keine Mitteilungen für euch Eltern.</p>
    @endforelse
</div>
