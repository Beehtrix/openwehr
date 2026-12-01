<?php

use App\Livewire\Dashboard\InstallApp;
use App\Models\PushSubscription;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->hanna = User::factory()->create(['name' => 'Hanna Hydrant']);
});

test('the start page carries the install assistant with button, iPhone steps and the push offer', function () {
    $this->actingAs($this->hanna)->get(route('home'))
        ->assertOk()
        ->assertSee('data-install-app', false)
        ->assertSee('App installieren')
        ->assertSee('Zum Home-Bildschirm')
        ->assertSee('Push-Benachrichtigungen einschalten?');
});

test('the browser learns whether the app is installed already', function () {
    Livewire::actingAs($this->hanna)->test(InstallApp::class)
        ->assertSee('installAssistant(', false)
        ->assertSee("', false)", false);

    $this->hanna->forceFill(['app_installed_at' => now()])->save();

    Livewire::actingAs($this->hanna->fresh())->test(InstallApp::class)->assertSee("', true)", false);
});

test('the installed app marks the Kamerad once; the first start counts', function () {
    $this->travelTo(now()->subDay());
    Livewire::actingAs($this->hanna)->test(InstallApp::class)->call('markInstalled');
    $first = $this->hanna->fresh()->app_installed_at;
    expect($first)->not->toBeNull();

    $this->travelBack();
    Livewire::actingAs($this->hanna)->test(InstallApp::class)->call('markInstalled');
    expect($this->hanna->fresh()->app_installed_at->equalTo($first))->toBeTrue();

    // Only the Kamerad who is signed in
    expect(User::factory()->create()->app_installed_at)->toBeNull();
});

test('push is switched on from the installed app; an unusable subscription is refused', function () {
    Livewire::actingAs($this->hanna)->test(InstallApp::class)
        ->call('subscribe', ['endpoint' => 'https://push.example.com/install', 'keys' => ['p256dh' => 'BPublicKeyOfTheBrowser', 'auth' => 'authsecret']], 'Mozilla/5.0 (iPhone) Safari/604.1')
        ->assertReturned(true)
        ->assertHasNoErrors();
    expect(PushSubscription::where('user_id', $this->hanna->id)->count())->toBe(1);

    Livewire::actingAs($this->hanna)->test(InstallApp::class)
        ->call('subscribe', ['endpoint' => 'http://push.example.com/insecure', 'keys' => ['p256dh' => 'x', 'auth' => 'y']])
        ->assertReturned(false)
        ->assertHasErrors('push');
    expect(PushSubscription::count())->toBe(1);
});

test('the Willkommen step is ticked once the app was installed', function () {
    $this->actingAs($this->hanna)->get(route('welcome'))
        ->assertOk()
        ->assertSee('Als App auf den Startbildschirm')
        ->assertDontSee('border-green-200', false);

    $this->hanna->forceFill(['app_installed_at' => now(), 'last_login_at' => now()])->save();

    $this->actingAs($this->hanna->fresh())->get(route('welcome'))->assertSee('border-green-200', false);
});
