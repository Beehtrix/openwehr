<?php

use App\Filament\Pages\PushReachPage;
use App\Filament\Widgets\PushReachWidget;
use App\Models\ActivityLog;
use App\Models\PushSubscription;
use App\Models\User;
use App\Notifications\PushReminderNotification;
use App\Services\PushReach;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

function pushDevice(User $user): PushSubscription
{
    $endpoint = 'https://push.example.com/'.$user->id;

    return PushSubscription::create([
        'user_id' => $user->id, 'endpoint' => $endpoint, 'endpoint_hash' => hash('sha256', $endpoint),
        'public_key' => 'BPublicKeyOfTheBrowser', 'auth_token' => 'authsecret',
    ]);
}

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Notification::fake();
    $this->admin = User::factory()->admin()->create(['name' => 'Anna Admin']);
    $this->hanna = User::factory()->create(['name' => 'Hanna Hydrant']);
    $this->bernd = User::factory()->create(['name' => 'Bernd Blaulicht']);
    // Not counted: no login, not active
    User::factory()->create(['name' => 'Kai Kinderfeuerwehr', 'email' => null]);
    User::factory()->inactive()->create(['name' => 'Otto Ausgetreten']);
    pushDevice($this->admin);
    pushDevice($this->hanna);
});

test('admins see who is reachable by push on the dashboard and the list of those without a device', function () {
    expect(app(PushReach::class)->summary())->toBe(['reachable' => 2, 'total' => 3]);

    $this->actingAs($this->admin);
    Livewire::test(PushReachWidget::class)->assertSee('2 von 3');
    $this->get('/admin')->assertOk()->assertSee('Push-Erreichbarkeit');

    Livewire::test(PushReachPage::class)
        ->assertSee('Bernd Blaulicht')
        ->assertDontSee('Hanna Hydrant')
        ->assertDontSee('Kai Kinderfeuerwehr')
        ->assertDontSee('Otto Ausgetreten');
});

test('the reminder mails the Kameraden without a device, at most once a week', function () {
    $this->actingAs($this->admin);

    Livewire::test(PushReachPage::class)->callAction('remindAll');
    Notification::assertSentTo($this->bernd, PushReminderNotification::class, function ($n, $channels) {
        $mail = $n->toMail($this->bernd);

        return $channels === ['mail'] && str_contains(implode(' ', $mail->introLines), 'Zum Home-Bildschirm')
            && $mail->actionUrl === route('auth.magic-link.form');
    });
    Notification::assertNotSentTo($this->hanna, PushReminderNotification::class);
    Notification::assertCount(1);
    expect($this->bernd->fresh()->push_reminded_at)->not->toBeNull()
        ->and(ActivityLog::where('event', 'push_reminder')->count())->toBe(1);

    // A second click within the week sends nothing, the button is gone
    Livewire::test(PushReachPage::class)->call('remind', $this->bernd->id)->assertDontSee('wire:click="remind(', false);
    Notification::assertCount(1);

    // After a week it may go out again
    $this->travel(PushReach::REMIND_DAYS + 1)->days();
    Livewire::test(PushReachPage::class)->call('remind', $this->bernd->id);
    Notification::assertSentToTimes($this->bernd, PushReminderNotification::class, 2);

    // Someone with a device by now is skipped
    $this->travel(PushReach::REMIND_DAYS + 1)->days();
    pushDevice($this->bernd);
    expect(app(PushReach::class)->remind($this->admin))->toBe(0);
});

test('only admins reach the page, the reminder and the poster', function () {
    $this->actingAs($this->hanna);
    expect(PushReachPage::canAccess())->toBeFalse()
        ->and(PushReachWidget::canView())->toBeFalse();
    $this->get('/admin/push-aushang')->assertForbidden();
    $this->get('/admin/kameraden/push')->assertForbidden();

    $this->actingAs($this->admin)->get('/admin/push-aushang')->assertOk()
        ->assertSee('Mitteilungen aufs Handy')
        ->assertSee('Zum Home-Bildschirm')
        ->assertSee(route('auth.magic-link.form'))
        ->assertSee('data:image/svg+xml;base64,', false);
});
