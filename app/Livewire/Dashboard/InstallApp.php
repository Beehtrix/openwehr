<?php

namespace App\Livewire\Dashboard;

use App\Models\User;
use App\Services\PushService;
use App\Support\DeviceName;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * Start page card that helps a Kamerad put openwehr on the home screen: the browser's own install
 * button where there is one (Android/Chrome), illustrated steps on the iPhone, and in the installed
 * app the offer to switch on push. What applies is decided in the browser (resources/js/push.js).
 */
class InstallApp extends Component
{
    /** Called by the installed app (display-mode standalone) or the browser's appinstalled event; the first time counts */
    #[Renderless]
    public function markInstalled(): void
    {
        User::whereKey(auth()->id())->whereNull('app_installed_at')->update(['app_installed_at' => now()]);
    }

    /** Push for this device, from the installed app; false (with the reason shown) when the browser sent nothing usable */
    public function subscribe(array $subscription, ?string $userAgent = null): bool
    {
        try {
            app(PushService::class)->subscribe(auth()->user(), $subscription, DeviceName::from($userAgent), session()->getId());

            return true;
        } catch (ValidationException $e) {
            $this->addError('push', collect($e->errors())->flatten()->first());

            return false;
        }
    }

    public function render(PushService $push)
    {
        /** @var User $user */
        $user = auth()->user();

        return view('livewire.dashboard.install-app', [
            'publicKey' => $push->publicKey(),
            'installed' => $user->app_installed_at !== null,
        ]);
    }
}
