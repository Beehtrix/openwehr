<?php

namespace App\Livewire\Profile;

use App\Models\User;
use App\Services\DeviceSessions;
use App\Services\Impersonation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Livewire\Component;

/** Profil: the devices the Kamerad is signed in on, and "Auf allen anderen Geräten abmelden" (lost or sold phone) */
class Devices extends Component
{
    public function endOthers(DeviceSessions $sessions, Impersonation $impersonation): void
    {
        // An admin viewing the app as this Kamerad must not sign the Kamerad out
        abort_if($impersonation->active(), 403);

        $user = $this->user();
        $ended = $sessions->endOthers($user, session()->getId());

        // The remember token changed: this device keeps its login with a fresh cookie
        // (same value and lifetime as SessionGuard's own recaller; 576000 minutes is its default)
        Cookie::queue(Auth::guard('web')->getRecallerName(), $user->getAuthIdentifier().'|'.$user->getRememberToken().'|'.$user->getAuthPassword(),
            (int) config('auth.guards.web.remember', 576000));

        session()->flash('success', $ended > 0
            ? 'Auf '.$ended.' '.($ended === 1 ? 'anderen Gerät' : 'anderen Geräten').' abgemeldet.'
            : 'Auf allen anderen Geräten abgemeldet.');
        // A full reload: the push switch of this device registers itself again
        $this->redirectRoute('profile');
    }

    private function user(): User
    {
        $user = Auth::guard('web')->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    public function render(DeviceSessions $sessions, Impersonation $impersonation)
    {
        return view('livewire.profile.devices', [
            'devices' => $sessions->for($this->user(), session()->getId()),
            'impersonating' => $impersonation->active(),
        ]);
    }
}
