<?php

namespace App\Services;

use App\Models\User;
use Throwable;

/**
 * The own Rückmeldung to a Termin, for modules that show a Termin they don't keep themselves – e.g. the
 * start page card "Nächster Übungsdienst" asks for the state of the Dienst's Kalender Termin. The Kalender
 * answers; while it is off (or for a Termin without Rückmeldung) there is no answer. responses() gives who
 * answered what, e.g. for the Übungsdienstplaner; it returns names, so the caller decides who may see them.
 */
class RsvpRegistry
{
    /** @var array<string, callable(int, User): ?array{label: string, open: bool}> */
    private array $providers = [];

    /** @var array<string, callable(int): ?array> */
    private array $responseProviders = [];

    /** @param  callable(int $eventId, User $user): ?array{label: string, open: bool}  $status */
    public function provide(string $module, callable $status): void
    {
        $this->providers[$module] = $status;
    }

    /** @param  callable(int $eventId): ?array  $responses  see responses() for the shape */
    public function provideResponses(string $module, callable $responses): void
    {
        $this->responseProviders[$module] = $responses;
    }

    /**
     * Who answered what to a Termin with Rückmeldung; null without one, when cancelled or while the providing
     * module is off. Holds names: callers show it only to whom their own rules allow.
     *
     * @return ?array{yes: list<array{name: string, comment: ?string, parents: bool, own: ?string}>, maybe: list<array{name: string, comment: ?string, parents: bool, own: ?string}>, no: list<array{name: string, comment: ?string, parents: bool, own: ?string}>, open: list<string>}
     *                  parents = the Erziehungsberechtigten answered (theirs counts); own = the child's differing own answer
     */
    public function responses(?int $eventId): ?array
    {
        if ($eventId === null) {
            return null;
        }
        $modules = app(ModuleRegistry::class);
        foreach ($this->responseProviders as $module => $responses) {
            if (! $modules->isActive($module)) {
                continue;
            }
            try {
                if ($answer = $responses($eventId)) {
                    return $answer;
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return null;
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
