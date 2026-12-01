<?php

namespace App\Support;

use App\Models\Guardian;
use App\Models\MemberFunction;
use App\Models\User;
use App\Services\MagicLinkService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Who something is for, the same in every module: members of Abteilungen, Kameraden with a Funktion (a
 * Funktion includes its sub-functions; Funktionen are the "groups" across Abteilungen, e.g. a Wettkampfgruppe),
 * Kameraden picked by name and the parents of an Abteilung ("Eltern der Abteilung"). Parents stay apart from
 * the Kameraden: they are Erziehungsberechtigte (guardians, Eltern-Login), never users, and are resolved by
 * parents(). Nothing set = every Kamerad with access to the module.
 */
class Audience
{
    /**
     * The active Kameraden with access to $module (null: without that check, the module decides). $guests: the guests of the Abteilungen too (User::guestGroups);
     * $parentsSet: the target also names parents, so without Abteilungen, Funktionen and names it reaches no Kamerad.
     *
     * @return EloquentCollection<int, User>
     */
    public static function users(?string $module, Collection $groupIds, Collection $functionIds, Collection $userIds, bool $guests = false, bool $parentsSet = false): EloquentCollection
    {
        $nothing = $groupIds->isEmpty() && $functionIds->isEmpty() && $userIds->isEmpty();
        if ($nothing && $parentsSet) {
            return new EloquentCollection;
        }
        $guests = $guests && $groupIds->isNotEmpty();
        $functions = MemberFunction::idsWithChildren($functionIds->all());

        return User::active()->orderBy('name')
            ->when(! $nothing, fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('groups', fn ($g) => $g->whereIn('groups.id', $groupIds))
                ->when($guests, fn ($w2) => $w2->orWhereHas('guestGroups', fn ($g) => $g->whereIn('groups.id', $groupIds)))
                ->orWhereHas('functions', fn ($f) => $f->whereIn('member_functions.id', $functions))
                ->orWhereIn('id', $userIds)))
            ->get()
            ->filter(fn (User $u) => $module === null || $u->canUseModule($module))
            ->values();
    }

    /** Whether the Kamerad belongs to the target (Abteilung, Funktion with sub-functions, picked by name); nothing set = everyone */
    public static function includes(User $user, Collection $groupIds, Collection $functionIds, Collection $userIds): bool
    {
        if ($groupIds->isEmpty() && $functionIds->isEmpty() && $userIds->isEmpty()) {
            return true;
        }

        return $userIds->map(fn ($id) => (int) $id)->contains($user->id)
            || ($groupIds->isNotEmpty() && $user->groups()->whereIn('groups.id', $groupIds)->exists())
            || ($functionIds->isNotEmpty() && $user->functions()->whereIn('member_functions.id', MemberFunction::idsWithChildren($functionIds->all()))->exists());
    }

    /**
     * Restricts a query of records with the relations groups, functions and invitees to those meant for the Kamerad.
     * $guestTypes: records of these types (column type) also reach the guests of their Abteilungen;
     * $parents: the records have parentGroups, and one only for parents is not "for everyone".
     *
     * @param  list<string>  $guestTypes
     */
    public static function scope(Builder $query, User $user, array $guestTypes = [], bool $parents = false): Builder
    {
        $guestOf = $guestTypes !== [] ? $user->guestGroups()->pluck('groups.id') : collect();
        $functions = $user->functions()->pluck('member_functions.id');
        // A Funktion of the target group also covers its sub-functions, so look one level up
        $withParents = $functions->merge(MemberFunction::whereIn('id', $functions)->whereNotNull('parent_id')->pluck('parent_id'))->unique();

        return $query->where(fn ($q) => $q
            ->where(fn ($all) => $all->doesntHave('groups')->doesntHave('functions')->doesntHave('invitees')
                ->when($parents, fn ($p) => $p->doesntHave('parentGroups')))
            ->orWhereHas('groups', fn ($g) => $g->whereIn('groups.id', $user->groups()->pluck('groups.id')))
            ->orWhereHas('functions', fn ($f) => $f->whereIn('member_functions.id', $withParents))
            ->orWhereHas('invitees', fn ($i) => $i->where('users.id', $user->id))
            ->when($guestOf->isNotEmpty(), fn ($w) => $w->orWhere(fn ($g) => $g->whereIn('type', $guestTypes)
                ->whereHas('groups', fn ($gg) => $gg->whereIn('groups.id', $guestOf)))));
    }

    /**
     * "Eltern der Abteilung": one guardian row per address (siblings share it) of the active children in these
     * Abteilungen, with access to $module when given. The row is the parent's handle for mails and links.
     *
     * @return Collection<int, Guardian>
     */
    public static function parents(Collection $groupIds, ?string $module = null): Collection
    {
        if ($groupIds->isEmpty()) {
            return collect();
        }

        return Guardian::query()->with('user')
            ->whereHas('user', fn ($u) => $u->where('is_active', true)->whereHas('groups', fn ($g) => $g->whereIn('groups.id', $groupIds)))
            ->orderBy('id')->get()
            ->filter(fn (Guardian $g) => filled($g->email) && ($module === null || $g->user->canUseModule($module)))
            ->unique(fn (Guardian $g) => MagicLinkService::normalize((string) $g->email))
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /** Whether the guardian (any row of the address) is a parent in these Abteilungen */
    public static function isParentIn(Guardian $guardian, Collection $groupIds, ?string $module = null): bool
    {
        $email = self::parentKey($guardian);

        return self::parents($groupIds, $module)->contains(fn (Guardian $g) => self::parentKey($g) === $email);
    }

    /** A parent's stable key without the address in clear text: HMAC of the lowercase address with the app key */
    public static function parentHash(string $email): string
    {
        return hash_hmac('sha256', MagicLinkService::normalize($email), (string) config('app.key'));
    }

    private static function parentKey(Guardian $guardian): string
    {
        return MagicLinkService::normalize((string) $guardian->email);
    }
}
