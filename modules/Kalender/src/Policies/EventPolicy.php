<?php

namespace Modules\Kalender\src\Policies;

use App\Models\User;
use Modules\Kalender\src\Models\Event;
use Modules\Kalender\src\Services\AttendanceService;

class EventPolicy
{
    public function view(User $user, Event $event): bool
    {
        return Event::visibleTo($user)->whereKey($event->id)->exists();
    }

    public function manage(User $user, ?Event $event = null): bool
    {
        return $user->canManageKalender() && ($event === null || ! $event->isExternal());
    }

    /**
     * Who answered what, by name. For Termine of a Jugendabteilung only Terminverwalter, admins and the
     * Betreuer in that Abteilung; children and parents see their own answer and the counts. Everyone
     * else as before.
     */
    public function viewResponses(User $user, Event $event): bool
    {
        $youth = $event->youthGroupIds();
        if ($youth === [] || $user->is_admin || $this->manage($user, $event)) {
            return true;
        }

        return $user->isBetreuer() && $user->groups()->whereIn('groups.id', $youth)->exists();
    }

    /** Terminverwalter, and whoever closes the Anwesenheit (Wehrführer, Stellvertreter) */
    public function recordAttendance(User $user, Event $event): bool
    {
        return $this->manage($user, $event) || $this->closeAttendance($user, $event);
    }

    public function closeAttendance(User $user, Event $event): bool
    {
        return app(AttendanceService::class)->mayClose($user, $event);
    }
}
