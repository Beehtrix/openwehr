<?php

use App\Models\Group;
use App\Models\Guardian;
use App\Models\MemberFunction;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Kalender\src\Livewire\EventDetail;
use Modules\Kalender\src\Livewire\ParentEvents;
use Modules\Kalender\src\Services\EventService;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    activateKalender();
    $this->travelTo(Carbon::parse('2027-06-01 12:00', 'Europe/Berlin'));
    $this->events = app(EventService::class);

    $this->jf = Group::create(['name' => 'Jugendfeuerwehr', 'is_youth' => true, 'sort_order' => 1]);
    $this->aktive = Group::create(['name' => 'Einsatzabteilung', 'is_youth' => false, 'sort_order' => 2]);

    $this->paul = kalenderUser(attributes: ['name' => 'Paul Pumpe']);
    $this->pia = kalenderUser(attributes: ['name' => 'Pia Pumpe']);
    $this->paul->groups()->attach($this->jf);
    $this->pia->groups()->attach($this->jf);

    $this->event = kalenderEvent('2027-06-15 18:00', '20:00', ['rsvp' => true, 'min_participants' => 3], [$this->jf->id]);
    $this->events->respond($this->event, $this->paul, 'yes', 'bringe Helm mit');
    $this->events->respond($this->event, $this->pia, 'no');
});

test('children of a Jugendabteilung see their own answer and the counts, but not who answered', function () {
    Livewire::actingAs($this->paul)->test(EventDetail::class, ['event' => $this->event])
        ->assertSee('Rückmeldungen: 1 zugesagt · 0 vielleicht · 1 abgesagt')
        ->assertSee('Es fehlen noch 2 von mindestens 3 Zusagen.')
        ->assertSee('Zugesagt')
        ->assertSee('nur die Betreuer')
        ->assertDontSee('Pia Pumpe');

    Livewire::actingAs($this->pia)->test(EventDetail::class, ['event' => $this->event])
        ->assertDontSee('Paul Pumpe')
        ->assertDontSee('bringe Helm mit');
});

test('Terminverwalter, admins and the Betreuer of that Abteilung see the names', function () {
    $manager = kalenderUser('terminverwalter', ['name' => 'Bernd Blaulicht']);
    $admin = kalenderUser(attributes: ['name' => 'Ada Admin', 'is_admin' => true]);

    $betreuer = MemberFunction::create(['name' => 'Jugendbetreuer']);
    $hanna = kalenderUser(attributes: ['name' => 'Hanna Hydrant']);
    $hanna->groups()->attach($this->jf);
    $hanna->functions()->attach($betreuer);

    foreach ([$manager, $admin, $hanna] as $user) {
        Livewire::actingAs($user)->test(EventDetail::class, ['event' => $this->event])
            ->assertSee('Paul Pumpe')->assertSee('bringe Helm mit')->assertSee('Pia Pumpe')
            ->assertDontSee('nur die Betreuer');
    }
});

test('a Betreuer of another Abteilung, or a member of the Abteilung without the function, sees no names', function () {
    $betreuer = MemberFunction::create(['name' => 'Betreuer']);
    $sub = MemberFunction::create(['name' => 'Kinderfeuerwehr', 'parent_id' => $betreuer->id]);

    $elsewhere = kalenderUser(attributes: ['name' => 'Bernd Blaulicht']);
    $elsewhere->groups()->attach($this->aktive);
    $elsewhere->functions()->attach($betreuer);
    // Invited personally, so the Termin is his to see
    $this->event->invitees()->attach($elsewhere);

    $kid = kalenderUser(attributes: ['name' => 'Karl Kübel']);
    $kid->groups()->attach($this->jf);

    foreach ([$elsewhere, $kid] as $user) {
        expect($user->can('viewResponses', $this->event))->toBeFalse();
    }

    // A sub-function of the Betreuer function counts as Betreuer
    $kid->functions()->attach($sub);
    expect($kid->fresh()->can('viewResponses', $this->event))->toBeTrue();
});

test('Termine of the active members stay as they were: everyone sees who answered', function () {
    $anna = kalenderUser(attributes: ['name' => 'Anna Aktiv']);
    $ben = kalenderUser(attributes: ['name' => 'Ben Bereit']);
    $anna->groups()->attach($this->aktive);
    $ben->groups()->attach($this->aktive);
    $event = kalenderEvent('2027-06-16 19:00', attributes: ['rsvp' => true], groups: [$this->aktive->id]);
    $this->events->respond($event, $ben, 'yes');

    expect($anna->can('viewResponses', $event))->toBeTrue();
    Livewire::actingAs($anna)->test(EventDetail::class, ['event' => $event])->assertSee('Ben Bereit')->assertDontSee('nur die Betreuer');

    // A Termin for everyone (no target group) as well
    $all = kalenderEvent('2027-06-17 19:00', attributes: ['rsvp' => true]);
    expect($anna->can('viewResponses', $all))->toBeTrue();
});

test('a Termin for the Jugendabteilung and the Einsatzabteilung together hides the names too', function () {
    $anna = kalenderUser(attributes: ['name' => 'Anna Aktiv']);
    $anna->groups()->attach($this->aktive);
    $event = kalenderEvent('2027-06-18 18:00', attributes: ['rsvp' => true], groups: [$this->jf->id, $this->aktive->id]);

    expect($anna->can('viewResponses', $event))->toBeFalse();
});

test('parents in the Eltern-Bereich see only their own child', function () {
    Guardian::create(['user_id' => $this->paul->id, 'name' => 'Petra Pumpe', 'email' => 'petra@example.com']);
    $this->actingAs(Guardian::first(), 'guardian');

    Livewire::test(ParentEvents::class, ['childId' => $this->paul->id])
        ->assertSee('Übungsdienst')
        ->assertDontSee('Pia Pumpe');
});
