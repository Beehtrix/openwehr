<?php

namespace App\Services;

use App\Models\User;
use Throwable;

/**
 * The own Rückmeldung to a Termin, for modules that show a Termin they don't keep themselves – e.g. the
 * start page card "Nächster Übungsdienst" asks for the state of the Dienst's Kalender Termin. The Kalender
 * answers; while it is off (or for a Termin without Rückmeldung) there is no answer.
 */
class RsvpRegistry
{
    /** @var array<string, callable(int, User): ?array{label: string, open: bool}> */
    private array $providers = [];

    /** @param  callable(int $eventId, User $user): ?array{label: string, open: bool}  $status */
    public function provide(string $module, callable $status): void
    {
        $this->providers[$module] = $status;
    }

    /** @return ?array{label: string, open: bool} label e.g. "Deine Rückmeldung: Zugesagt"; open = still to answer */
    public function status(?int $eventId, User $user): ?array
    {
        if ($eventId === null) {
            return null;
        }
        $modules = app(ModuleRegistry::class);
        foreach ($this->providers as $module => $status) {
            if (! $modules->isActive($module)) {
                continue;
            }
            try {
                if ($answer = $status($eventId, $user)) {
                    return $answer;
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return null;
    }
}
