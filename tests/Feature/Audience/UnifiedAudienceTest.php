<?php

use App\Models\Group;
use App\Models\Guardian;
use App\Models\MemberFunction;
use App\Models\Module;
use App\Models\User;
use App\Support\Audience;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Anmeldungen\src\Livewire\FormEditor;
use Modules\Anmeldungen\src\Models\Form;
use Modules\Anmeldungen\src\Services\RegistrationService;
use Modules\Kalender\src\Models\Event;
use Modules\Mitteilungen\src\Livewire\Editor;
use Modules\Mitteilungen\src\Livewire\ParentAnnouncements;
use Modules\Mitteilungen\src\Models\Announcement;
use Modules\Mitteilungen\src\Models\AnnouncementFile;
use Modules\Mitteilungen\src\Notifications\AnnouncementNotification;
use Modules\Mitteilungen\src\Notifications\ParentAnnouncementNotification;
use Modules\Mitteilungen\src\Services\AnnouncementService;
use Modules\Uebungsdienste\src\Livewire\ServiceForm;
use Modules\Uebungsdienste\src\Models\Service;
use Modules\Uebungsdienste\src\Services\ServicePlan;

beforeEach(function () {
    Module::whereIn('key', ['mitteilungen', 'uebungsdienste', 'kalender', 'anmeldungen'])->update(['is_active' => true, 'auto_assign' => true]);
    Cache::flush();
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'Europe/Berlin'));

    $this->jf = Group::create(['name' => 'Jugendfeuerwehr', 'is_youth' => true]);
    $this->aktive = Group::create(['name' => 'Einsatzabteilung']);
    $this->wettkampf = MemberFunction::create(['name' => 'Wettkampfgruppe']);
    $this->admin = User::factory()->admin()->create(['name' => 'Anna Admin']);
    $this->hanna = User::factory()->create(['name' => 'Hanna Hydrant']);
    $this->hanna->groups()->attach($this->aktive);
    $this->bernd = User::factory()->create(['name' => 'Bernd Blaulicht']);
    $this->bernd->groups()->attach($this->aktive);
    $this->paul = User::factory()->create(['name' => 'Paul Pumpe', 'email' => null]);
    $this->paul->groups()->attach($this->jf);
    $this->mum = Guardian::create(['user_id' => $this->paul->id, 'name' => 'Petra Pumpe', 'email' => 'petra@example.com']);
});

test('the core audience resolves Abteilungen, Funktionen, names and parents the same way everywhere', function () {
    $this->bernd->functions()->attach($this->wettkampf);

    expect(Audience::users(null, collect(), collect([$this->wettkampf->id]), collect([$this->paul->id]))->pluck('name')->all())
        ->toBe(['Bernd Blaulicht', 'Paul Pumpe'])
        ->and(Audience::includes($this->bernd, collect([$this->jf->id]), collect([$this->wettkampf->id]), collect()))->toBeTrue()
        ->and(Audience::includes($this->hanna, collect([$this->jf->id]), collect([$this->wettkampf->id]), collect()))->toBeFalse()
        ->and(Audience::includes($this->hanna, collect(), collect(), collect()))->toBeTrue()
        ->and(Audience::users(null, collect(), collect(), collect(), parentsSet: true))->toBeEmpty()
        ->and(Audience::parents(collect([$this->jf->id]))->pluck('name')->all())->toBe(['Petra Pumpe'])
        ->and(Audience::parents(collect([$this->aktive->id])))->toBeEmpty();
});

test('a Mitteilung reaches Kameraden picked by name and the parents of an Abteilung', function () {
    Notification::fake();
    $service = app(AnnouncementService::class);
    $a = $service->save(null, ['title' => 'Elternbrief Zeltlager', 'body' => 'Bitte bis Freitag anmelden.', 'important' => false, 'on_monitor' => true],
        [], $this->admin, mail: true, userIds: [$this->hanna->id], parentGroupIds: [$this->jf->id]);

    expect($service->recipients($a)->pluck('name')->all())->toBe(['Hanna Hydrant'])
        ->and($a->fresh()->on_monitor)->toBeFalse()
        ->and($a->audienceLabel())->toBe('Hanna Hydrant, Eltern Jugendfeuerwehr');
    Notification::assertSentTo($this->hanna, AnnouncementNotification::class);
    Notification::assertNotSentTo($this->bernd, AnnouncementNotification::class);
    Notification::assertSentTo($this->mum, ParentAnnouncementNotification::class, fn (ParentAnnouncementNotification $n) => $n->toMail($this->mum)->subject === 'Mitteilung: Elternbrief Zeltlager'
        && str_contains($n->toMail($this->mum)->actionUrl, '/eltern'));

    // Kameraden see it only when meant for them
    expect(Announcement::for($this->hanna)->pluck('id')->all())->toBe([$a->id])
        ->and(Announcement::for($this->bernd)->pluck('id')->all())->toBe([])
        ->and(Announcement::for($this->paul)->pluck('id')->all())->toBe([]);
});

test('only for parents: no Kamerad, but the Eltern-Bereich shows it with its attachments', function () {
    Notification::fake();
    $service = app(AnnouncementService::class);
    $a = $service->save(null, ['title' => 'Elternabend am Freitag', 'body' => 'Wir treffen uns im Gerätehaus.', 'important' => true], [], $this->admin,
        push: true, files: [UploadedFile::fake()->create('einladung.pdf', 10, 'application/pdf')], parentGroupIds: [$this->jf->id]);

    expect($service->recipients($a))->toBeEmpty();
    Notification::assertNotSentTo($this->hanna, AnnouncementNotification::class);
    Notification::assertSentTo($this->mum, ParentAnnouncementNotification::class);

    Auth::guard('guardian')->login($this->mum);
    Livewire::test(ParentAnnouncements::class, ['childId' => $this->paul->id])
        ->assertSee('Elternabend am Freitag')->assertSee('Wir treffen uns im Gerätehaus.')->assertSee('einladung.pdf');
    $file = AnnouncementFile::sole();
    $this->get(route('mitteilungen.parent-file', $file))->assertOk();
    $this->get(route('parents.child', $this->paul))->assertOk()->assertSee('Mitteilungen');
    Auth::guard('guardian')->logout();

    // Another parent and a Kamerad without children get nothing
    $other = User::factory()->create(['name' => 'Fremdes Kind', 'email' => null]);
    $other->groups()->attach($this->aktive);
    Auth::guard('guardian')->login(Guardian::create(['user_id' => $other->id, 'name' => 'Otto Ohne', 'email' => 'otto@example.com']));
    $this->get(route('mitteilungen.parent-file', $file))->assertNotFound();
});

test('the editor offers single Kameraden and "Eltern der Abteilung" and refuses the monitor for them', function () {
    $this->actingAs($this->admin);
    Livewire::test(Editor::class)->assertSee('Eltern Jugendfeuerwehr')
        ->set('title', 'Wettkampf')->set('inviteeIds', [(string) $this->bernd->id])->set('onMonitor', true)->set('notify', 'none')
        ->call('save')->assertHasErrors('onMonitor')
        ->set('onMonitor', false)->set('parentGroupIds', [(string) $this->jf->id])->call('save')->assertHasNoErrors();

    $a = Announcement::sole();
    expect($a->invitees->pluck('id')->all())->toBe([$this->bernd->id])->and($a->parentGroups->pluck('id')->all())->toBe([$this->jf->id]);
});

test('an Übungsdienst can be for Kameraden picked by name, also in its Kalender Termin', function () {
    $plan = app(ServicePlan::class);
    $service = $plan->add($this->admin, '2027-03-20', '10:00', 'Sportplatz', ['ends_at' => '12:00', 'user_ids' => [$this->hanna->id], 'rsvp' => true]);

    expect($service->user_ids)->toBe([$this->hanna->id])
        ->and($service->group_ids)->toBeNull()
        ->and($service->audienceLabel())->toBe('Hanna Hydrant')
        ->and($plan->nextFor($this->hanna)?->id)->toBe($service->id)
        ->and($plan->nextFor($this->bernd))->toBeNull();

    $event = Event::findOrFail($service->event_id);
    expect($event->invitees->pluck('id')->all())->toBe([$this->hanna->id])
        ->and(Event::visibleTo($this->bernd)->whereKey($event->id)->exists())->toBeFalse();

    // Changing the Dienst without the names keeps them
    $plan->reschedule($this->admin, $service, '2027-03-21', '10:00', 'Sportplatz');
    expect($service->fresh()->user_ids)->toBe([$this->hanna->id]);

    Livewire::actingAs($this->admin)->test(ServiceForm::class, ['service' => $service->fresh()])
        ->assertSet('userIds', [(string) $this->hanna->id])->assertSee('Einzelne Kameraden');
});

test('an Anmeldung can be for Funktionen and Kameraden picked by name', function () {
    $this->bernd->functions()->attach($this->wettkampf);
    $organizer = User::factory()->create(['name' => 'Olga Organisator']);
    $organizer->moduleAccess()->create(['module' => 'anmeldungen', 'role' => 'organisator']);
    $service = app(RegistrationService::class);
    $template = RegistrationService::template();
    $form = $service->save(['title' => 'Kreiswettkampf', 'starts_on' => '2027-06-10', 'ends_on' => '2027-06-10', 'function_ids' => [$this->wettkampf->id],
        'user_ids' => [$this->hanna->id], 'fields' => $template['fields'], 'consents' => $template['consents']], $organizer);

    expect($form->function_ids)->toBe([$this->wettkampf->id])
        ->and($service->audience($form)->pluck('name')->all())->toBe(['Bernd Blaulicht', 'Hanna Hydrant'])
        ->and($service->isFor($form, $this->bernd))->toBeTrue()
        ->and($service->isFor($form, $this->hanna))->toBeTrue()
        ->and($service->isFor($form, $this->paul))->toBeFalse();

    // Copy keeps the audience; the editor shows it
    expect($service->duplicate($form, $organizer)->user_ids)->toBe([$this->hanna->id]);
    Livewire::actingAs($organizer)->test(FormEditor::class, ['form' => Form::find($form->id)])
        ->assertSet('functionIds', [(string) $this->wettkampf->id])->assertSet('userIds', [(string) $this->hanna->id]);
});
