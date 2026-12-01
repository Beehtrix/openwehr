<?php

use App\Models\Module;
use App\Models\User;
use App\Services\ModuleRegistry;
use Illuminate\Support\Facades\DB;

// Smoke tests against a database that an older release created and seeded and
// the current code then migrated (CI job "Upgrade Test" in deploy.yml). They
// never reset the database, so they run only when OPENWEHR_UPGRADE_TEST is set
// and are not part of the Unit/Feature suites.
beforeEach(function () {
    if (! getenv('OPENWEHR_UPGRADE_TEST')) {
        $this->markTestSkipped('Only for the CI upgrade test (OPENWEHR_UPGRADE_TEST=1).');
    }
});

test('every migration of the current code has run on the upgraded database', function () {
    $migrator = app('migrator');
    $files = $migrator->getMigrationFiles(array_merge([database_path('migrations')], $migrator->paths()));
    $ran = $migrator->getRepository()->getRan();

    expect(array_values(array_diff(array_keys($files), $ran)))->toBe([])
        ->and(count($files))->toBeGreaterThan(100);
});

test('the data of the old release survived the upgrade', function () {
    $admin = User::where('email', 'admin@example.com')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->is_admin)->toBeTrue()
        ->and($admin->is_active)->toBeTrue()
        ->and(User::count())->toBeGreaterThan(1)
        ->and(DB::table('vehicles')->count())->toBeGreaterThan(0)
        ->and(DB::table('groups')->count())->toBeGreaterThan(0);
});

test('the admin can open the start page, the admin panel and every module after the upgrade', function () {
    $registry = app(ModuleRegistry::class);
    foreach (array_keys($registry->all()) as $key) {
        Module::updateOrCreate(['key' => $key], ['is_active' => true]);
    }
    $registry->clearCache();

    $admin = User::where('email', 'admin@example.com')->firstOrFail();
    $this->actingAs($admin);

    $this->get(route('home'))->assertOk();
    expect($this->get('/admin')->status())->toBeLessThan(400);
    $this->get(route('profile'))->assertOk();

    foreach (array_keys($registry->all()) as $key) {
        $url = $registry->startUrl($key, $admin);
        $status = $this->get($url)->status();
        expect($status)->toBeLessThan(400, "Module {$key} ({$url}) answered {$status} after the upgrade");
    }
});
