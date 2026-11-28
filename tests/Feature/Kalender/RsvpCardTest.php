<?php

use App\Models\Group;
use App\Models\Guardian;
use App\Models\Module;
use App\Models\User;
use App\Services\RsvpRegistry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Modules\Kalender\src\Models\Response;
use Modules\Kalender\src\Services\EventService;
use Modules\Uebungsdienste\src\Models\Service;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    activateKalender();
    $this->travelTo(Carbon::parse('2027-06-01 12:00', 'Europe/Berlin'));
    $this->jf = Group::create(['name' => 'Jugendfeuerwehr']);
    $this->member = kalenderUser(null, ['name' => 'Paul Pumpe']);
    $this->member->groups()->attach($this->jf);
});

test('the start page lists only open Rückmeldungen with Zusagen/Absagen; given answers stand on Nächster Termin', function () {
    $answered = kalenderEvent('2027-06-03 18:00', '20:00', ['title' => 'Zeltlager Vortreffen', 'rsvp' => true], [$this->jf->id]);
    $open = kalenderEvent('2027-06-05 18:00', '20:00', ['title' => 'Jugenddienst Knoten', 'rsvp' => true], [$this->jf->id]);
    kalenderEvent('2027-06-06 18:00', '20:00', ['title' => 'Ohne Rückmeldung'], [$this->jf->id]);
    kalenderEvent('2027-06-07 18:00', '20:00', ['title' => 'Nur für andere', 'rsvp' => true], [Group::create(['name' => 'Aktive'])->id]);
    app(EventService::class)->respond($answered, $this->member, 'yes');

    $html = $this->actingAs($this->member)->get('/')->assertOk()
        ->assertSee('data-rsvp-card', false)->assertSee('1 offen')
        ->assertSee('Jugenddienst Knoten')->assertSee(route('kalender.respond', $open), false)
        ->assertDontSee(route('kalender.respond', $answered), false)
        ->assertDontSee('Nur für andere')
        ->getContent();

    // The answered one is the next Termin: its card shows the state
    expect($html)->toContain('Deine Rückmeldung: Zugesagt');
});

test('Zusagen right from the start page answers and goes back', function () {
    $event = kalenderEvent('2027-06-05 18:00', '20:00', ['title' => 'Jugenddienst', 'rsvp' => true], [$this->jf->id]);

    $this->actingAs($this->member)->from('/')->post(route('kalender.respond', $event), ['status' => 'yes'])->assertRedirect('/');
    expect(Response::where('event_id', $event->id)->where('user_id', $this->member->id)->value('status'))->toBe('yes');

    // Nothing open any more: no card
    $this->actingAs($this->member)->get('/')->assertDontSee('data-rsvp-card', false);

    // Not meant for this Kamerad: refused with a message, nothing stored
    $other = kalenderEvent('2027-06-08 18:00', '20:00', ['rsvp' => true], [Group::create(['name' => 'Aktive'])->id]);
    $this->actingAs($this->member)->from('/')->post(route('kalender.respond', $other), ['status' => 'yes'])
        ->assertRedirect('/')->assertSessionHas('kalender.rsvp_error');
    $this->actingAs($this->member)->post(route('kalender.respond', $event), ['status' => 'kaputt'])->assertStatus(422);
});

test('parents see the open Rückmeldungen of the child in the Eltern-Bereich and on the start page card', function () {
    kalenderEvent('2027-06-05 18:00', '20:00', ['title' => 'Jugenddienst', 'rsvp' => true], [$this->jf->id]);
    kalenderEvent('2027-06-06 18:00', '20:00', ['title' => 'Ausflug', 'rsvp' => true], [$this->jf->id]);
    $sister = kalenderUser(null, ['name' => 'Pia Pumpe']);
    Guardian::create(['user_id' => $this->member->id, 'name' => 'Petra Pumpe', 'email' => 'petra@example.com']);
    Guardian::create(['user_id' => $sister->id, 'name' => 'Petra Pumpe', 'email' => 'petra@example.com']);

    $this->actingAs(Guardian::first(), 'guardian')->get(route('parents.index'))->assertOk()->assertSee('2 Rückmeldungen offen');
});

test('a Kamerad who is a parent sees the open Rückmeldungen of the child on the Eltern card', function () {
    kalenderEvent('2027-06-05 18:00', '20:00', ['title' => 'Jugenddienst', 'rsvp' => true], [$this->jf->id]);
    Guardian::create(['user_id' => $this->member->id, 'name' => 'Petra Pumpe', 'email' => 'petra@example.com']);
    $mum = User::factory()->create(['email' => 'petra@example.com']);

    $this->actingAs($mum)->get('/')->assertOk()->assertSee('data-parent-card', false)->assertSee('1 Rückmeldung offen');
});

test('the card Nächster Übungsdienst shows the own Rückmeldung of its Kalender Termin', function () {
    Module::where('key', 'uebungsdienste')->update(['is_active' => true]);
    Cache::forget('modules_active_keys');
    $event = kalenderEvent('2027-06-04 19:00', '21:00', ['title' => 'Übungsdienst', 'rsvp' => true, 'managed_by' => 'uebungsdienste'], [$this->jf->id]);
    Service::create(['date' => '2027-06-04', 'starts_at' => '19:00', 'ends_at' => '21:00', 'owner_group_id' => $this->jf->id, 'event_id' => $event->id]);

    $this->actingAs($this->member)->get('/')->assertSee('data-service-rsvp', false)->assertSee('Bitte Rückmeldung geben');

    app(EventService::class)->respond($event, $this->member, 'no');
    $this->actingAs($this->member)->get('/')->assertSee('Deine Rückmeldung: Abgesagt')->assertDontSee('data-rsvp-card', false);

    // Kalender off: no state, the card stays
    Module::where('key', 'kalender')->update(['is_active' => false]);
    Cache::forget('modules_active_keys');
    expect(app(RsvpRegistry::class)->status($event->id, $this->member))->toBeNull();
});
