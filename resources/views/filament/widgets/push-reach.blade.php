@php($percent = $summary['total'] > 0 ? (int) round($summary['reachable'] / $summary['total'] * 100) : 0)
<x-filament-widgets::widget>
    <x-filament::section heading="Push-Erreichbarkeit" icon="heroicon-o-device-phone-mobile">
        <x-slot name="afterHeader"><a href="{{ $url }}" style="font-size:.875rem;text-decoration:underline">Wer fehlt?</a></x-slot>
        <p style="font-size:.875rem"><strong style="font-size:1.25rem">{{ $summary['reachable'] }} von {{ $summary['total'] }}</strong> aktiven Kameraden per Push erreichbar</p>
        <div style="margin-top:.5rem;height:.5rem;border-radius:9999px;background:rgb(229 231 235);overflow:hidden" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
            <div style="height:100%;width:{{ $percent }}%;background:rgb(22 163 74)"></div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
