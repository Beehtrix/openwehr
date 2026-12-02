<x-filament-widgets::widget>
    <x-filament::section heading="Einrichtung" icon="heroicon-o-rocket-launch"
        description="{{ $done }} von {{ $total }} Schritten erledigt. Die Liste hakt sich selbst ab und verschwindet, wenn alles erledigt ist.">
        <ul style="display:grid;gap:.5rem;font-size:.875rem">
            @foreach ($steps as $step)
                <li style="display:flex;gap:.5rem;align-items:flex-start" data-step="{{ $step['key'] }}" data-done="{{ $step['done'] ? '1' : '0' }}">
                    @if ($step['done'])
                        <x-filament::icon icon="heroicon-s-check-circle" style="width:1.25rem;height:1.25rem;flex:none;color:rgb(22 163 74)" />
                    @else
                        <x-filament::icon icon="heroicon-o-minus-circle" style="width:1.25rem;height:1.25rem;flex:none;color:rgb(156 163 175)" />
                    @endif
                    <span>
                        @if ($step['done'])
                            <span style="text-decoration:line-through;opacity:.7">{{ $step['label'] }}</span>
                        @else
                            <a href="{{ $step['url'] }}" style="font-weight:600;text-decoration:underline">{{ $step['label'] }}</a>
                        @endif
                        @if ($step['optional'])
                            <span style="opacity:.7">(optional)</span>
                        @endif
                        @unless ($step['done'])
                            <br><span style="opacity:.7">{{ $step['hint'] }}</span>
                        @endunless
                    </span>
                </li>
            @endforeach
        </ul>
    </x-filament::section>
</x-filament-widgets::widget>
