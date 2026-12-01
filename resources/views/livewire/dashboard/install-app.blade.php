{{-- Install assistant (#56): shown by resources/js/push.js only where it applies – in the browser until the app is installed, in the installed app until push is on --}}
<div x-data="installAssistant(@js($publicKey), @js($installed))" x-show="mode" x-cloak data-install-app
     class="relative rounded-2xl border border-fw-navy/20 bg-white p-4 pr-10 shadow-sm">
    <button type="button" @click="hide()" class="absolute right-3 top-3 text-gray-400 hover:text-gray-600" title="Schließen">
        <span class="sr-only">Schließen</span>
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
    </button>

    <div class="flex items-start gap-3">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-fw-navy/10 text-fw-navy">
            <svg x-show="mode !== 'push' && mode !== 'pushed'" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2"/><path stroke-linecap="round" d="M11 18h2"/></svg>
            <svg x-show="mode === 'push' || mode === 'pushed'" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9"/></svg>
        </span>

        <div class="min-w-0 flex-1 text-sm">
            {{-- In the browser: install --}}
            <div x-show="mode === 'install'">
                <p class="font-semibold text-gray-900">openwehr als App aufs Handy</p>
                <p class="text-gray-600">Mit eigenem Symbol auf dem Startbildschirm, ohne Browserleiste – und mit Push-Nachrichten bei neuen Terminen und Mitteilungen.</p>

                <button type="button" x-show="canPrompt" @click="install()" class="mt-3 rounded-lg bg-fw-navy px-4 py-2 font-semibold text-white">App installieren</button>

                <ol x-show="!canPrompt && ios" class="mt-3 space-y-2" data-install-ios>
                    <li class="flex items-center gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-sky-600">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15V3m-4 4 4-4 4 4M7 10H6a1 1 0 0 0-1 1v9a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-9a1 1 0 0 0-1-1h-1"/></svg>
                        </span>
                        <span><span class="font-semibold">1.</span> Auf <span class="font-semibold">„Teilen“</span> tippen – in Safari unten in der Leiste, in Chrome oben neben der Adresse.</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="3"/><path stroke-linecap="round" d="M12 8v8M8 12h8"/></svg>
                        </span>
                        <span><span class="font-semibold">2.</span> Etwas nach unten wischen und <span class="font-semibold">„Zum Home-Bildschirm“</span> wählen.</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-sky-600 text-xs font-semibold">OK</span>
                        <span><span class="font-semibold">3.</span> Oben rechts <span class="font-semibold">„Hinzufügen“</span> tippen und openwehr dann über das neue Symbol öffnen.</span>
                    </li>
                </ol>

                <p x-show="!canPrompt && !ios" class="mt-2 text-gray-600" data-install-menu>Im Browser-Menü <span class="font-semibold">(⋮)</span> „App installieren“ oder „Zum Startbildschirm hinzufügen“ wählen.</p>
            </div>

            {{-- Just installed from the browser's own dialog --}}
            <div x-show="mode === 'installed'">
                <p class="font-semibold text-gray-900">Fertig – openwehr liegt jetzt auf dem Startbildschirm.</p>
                <p class="text-gray-600">Öffne die App dort; beim ersten Start kannst du Push-Benachrichtigungen einschalten.</p>
            </div>

            {{-- In the installed app: push --}}
            <div x-show="mode === 'push'">
                <p class="font-semibold text-gray-900">Push-Benachrichtigungen einschalten?</p>
                <p class="text-gray-600">Neue Termine, Mitteilungen und Antworten kommen dann als Nachricht auf dieses Gerät – auch wenn die App geschlossen ist.</p>
                <div class="mt-3 flex items-center gap-3">
                    <button type="button" @click="enablePush()" :disabled="busy" class="rounded-lg bg-fw-navy px-4 py-2 font-semibold text-white disabled:opacity-50">Einschalten</button>
                    <button type="button" @click="hide()" class="text-gray-500 underline">Nicht jetzt</button>
                </div>
                <p x-show="denied" class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900">Benachrichtigungen sind blockiert. Erlaube sie in den Einstellungen des Geräts für openwehr und schalte sie dann im Profil ein.</p>
                @error('push')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div x-show="mode === 'pushed'">
                <p class="font-semibold text-gray-900">Push ist eingeschaltet.</p>
                <p class="text-gray-600">Was unter der Glocke erscheint, kommt jetzt auch auf dieses Gerät. Ändern lässt es sich im <a href="{{ route('profile') }}" class="text-fw-navy underline">Profil</a>.</p>
            </div>
        </div>
    </div>
</div>
