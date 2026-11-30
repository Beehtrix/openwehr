<?php

use App\Models\Group;
use App\Models\Guardian;
use App\Models\MemberFunction;
use App\Models\Module;
use App\Models\User;
use App\Services\RsvpRegistry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Kalender\src\Models\Event;
use Modules\Kalender\src\Services\EventService;
use Modules\Uebungsdienste\src\Livewire\Planner;
use Modules\Uebungsdienste\src\Services\ServicePlan;

beforeEach(function () {
    Module::whereIn('key', ['uebungsdienste', 'kalender'])->update(['is_active' => true]);
    Cache::forget('modules_active_keys');
    Notification::fake();
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'Europe/Berlin'));

    $this->jf = Group::create(['name' => 'Jugendfeuerwehr', 'sort_order' => 1, 'is_youth' => true]);
    $this->aktive = Group::create(['name' => 'Einsatzabteilung', 'sort_order' => 2]);
    $this->admin = User::factory()->admin()->create(['name' => 'Anna Admin']);
    $this->jugendwart = User::factory()->create(['name' => 'Jana Jugendwart']);
    $this->jugendwart->moduleAccess()->create(['module' => 'uebungsdienste', 'role' => 'übungsdienstplaner']);
    $this->jugendwart->groups()->attach($this->jf);
    $this->ben = User::factory()->create(['name' => 'Ben Betreuer']);
    $this->ben->functions()->attach(MemberFunction::create(['name' => 'Betreuer']));
    $this->ben->groups()->attach($this->jf);
    $this->max = User::factory()->create(['name' => 'Max Strahlrohr']);
    $this->mia = User::factory()->create(['name' => 'Mia Kupplung']);
    $this->tom = User::factory()->create(['name' => 'Tom Schlauch']);
    foreach ([$this->max, $this->mia, $this->tom] as $kid) {
        $kid->groups()->attach($this->jf);
    }
    $this->hanna = User::factory()->create(['name' => 'Hanna Hydrant']);
    $this->hanna->groups()->attach($this->aktive);
    foreach ([$this->ben, $this->max, $this->mia, $this->tom, $this->hanna] as $u) {
        $u->moduleAccess()->create(['module' => 'uebungsdienste']);
        $u->moduleAccess()->create(['module' => 'kalender']);
    }
    $this->plan = app(ServicePlan::class);

    $this->service = $this->plan->add($this->jugendwart, '2027-03-19', '18:00', 'Wache',
        ['owner_group_id' => $this->jf->id, 'group_ids' => [$this->jf->id], 'rsvp' => true]);
    $this->event = Event::findOrFail($this->service->event_id);
    $events = app(EventService::class);
    $events->respond($this->event, $this->max, 'yes', 'Komme später');
    // Mia said yes herself, her parents said no: theirs counts
    $events->respond($this->event, $this->mia, 'yes');
    $events->respondAsGuardian($this->event, Guardian::create(['user_id' => $this->mia->id, 'name' => 'Petra Pumpe', 'email' => 'petra@example.com']), 'no');
});

test('the Kalender gives who answered what to a Termin through the core registry', function () {
    $answers = app(RsvpRegistry::class)->responses($this->event->id);

    expect(collect($answers['yes'])->pluck('name')->all())->toBe(['Max Strahlrohr'])
        ->and($answers['yes'][0]['comment'])->toBe('Komme später')
        ->and($answers['no'])->toBe([['name' => 'Mia Kupplung', 'comment' => null, 'parents' => true, 'own' => 'Zugesagt']])
        ->and($answers['maybe'])->toBe([])
        ->and($answers['open'])->toContain('Tom Schlauch')->not->toContain('Max Strahlrohr');

    // No answers while the Kalender is off, without Rückmeldung or for a cancelled Termin
    $this->event->update(['rsvp' => false]);
    expect(app(RsvpRegistry::class)->responses($this->event->id))->toBeNull();
    $this->event->update(['rsvp' => true]);
    Module::where('key', 'kalender')->update(['is_active' => false]);
    Cache::forget('modules_active_keys');
    expect(app(RsvpRegistry::class)->responses($this->event->id))->toBeNull();
});

test('the plan shows the Rückmeldungen of a Dienst to its planner, admins and the Betreuer of its Abteilung', function () {
    foreach ([$this->jugendwart, $this->admin, $this->ben] as $viewer) {
        expect(ServicePlan::mayViewResponses($viewer, $this->service))->toBeTrue();
        Livewire::actingAs($viewer)->test(Planner::class)
            ->assertSee('Rückmeldungen: 1 zugesagt · 1 abgesagt')
            ->assertSee('Max Strahlrohr')->assertSee('Komme später')
            ->assertSee('Mia Kupplung')->assertSee('(Eltern, selbst: Zugesagt)')
            ->assertSee('Noch keine Antwort')->assertSee('Tom Schlauch');
    }
});

test('children and Kameraden outside the Abteilung see no names in the plan', function () {
    // The children see the Dienst, but not who answered (as in the Kalender for Jugendtermine)
    expect(ServicePlan::mayViewResponses($this->max, $this->service))->toBeFalse();
    Livewire::actingAs($this->max)->test(Planner::class)->assertSee('19.03.2027')
        ->assertDontSee('Rückmeldungen:')->assertDontSee('Mia Kupplung');

    // A Betreuer of another Abteilung and an ordinary Kamerad don't either
    $other = User::factory()->create(['name' => 'Olaf Betreuer']);
    $other->functions()->attach(MemberFunction::where('name', 'Betreuer')->first());
    $other->groups()->attach($this->aktive);
    expect(ServicePlan::mayViewResponses($other, $this->service))->toBeFalse()
        ->and(ServicePlan::mayViewResponses($this->hanna, $this->service))->toBeFalse();

    // A planner of another Abteilung neither
    $planer = User::factory()->create(['name' => 'Paul Planer']);
    $planer->moduleAccess()->create(['module' => 'uebungsdienste', 'role' => 'übungsdienstplaner']);
    $planer->groups()->attach($this->aktive);
    expect(ServicePlan::mayViewResponses($planer, $this->service))->toBeFalse();
});

test('a Dienst without Rückmeldung shows no overview', function () {
    $this->plan->add($this->jugendwart, '2027-03-26', '18:00', 'Wache', ['owner_group_id' => $this->jf->id, 'rsvp' => false]);

    $html = Livewire::actingAs($this->jugendwart)->test(Planner::class)->assertSee('26.03.2027')->html();
    expect(substr_count($html, 'Rückmeldungen:'))->toBe(1);
});
