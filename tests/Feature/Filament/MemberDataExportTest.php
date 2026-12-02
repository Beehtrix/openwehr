<?php

use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Models\ActivityLog;
use App\Models\Module;
use App\Models\User;
use App\Services\MemberDataExport;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Verbandbuch\src\Services\VerbandbuchService;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Module::where('key', 'verbandbuch')->update(['is_active' => true]);
    Cache::forget('modules_active_keys');
    Notification::fake();
    $this->travelTo(Carbon::parse('2027-05-10 20:00', 'Europe/Berlin'));

    $this->admin = User::factory()->admin()->create(['name' => 'Anna Admin']);
    $this->hanna = User::factory()->create(['name' => 'Hanna Hydrant', 'email' => 'hanna@example.com']);
    $this->bernd = User::factory()->create(['name' => 'Bernd Blaulicht']);
    $this->bernd->moduleAccess()->create(['module' => 'verbandbuch']);
    $this->actingAs($this->admin);

    // Bernd records an injury of Hanna: health data of Hanna, written by Bernd
    app(VerbandbuchService::class)->create($this->bernd, [
        'kind' => 'injury', 'occasion' => 'uebung', 'occurred_at' => now('Europe/Berlin')->subHour()->format('Y-m-d\TH:i'),
        'location' => 'Gerätehaus Fahrzeughalle', 'injured_user_id' => $this->hanna->id,
        'description' => 'Beim Aufrollen des B-Schlauchs die Hand eingeklemmt.', 'injury' => 'Quetschung linker Zeigefinger',
        'witnesses' => '', 'first_aid_measures' => 'Gekühlt', 'first_aider_user_id' => $this->bernd->id,
    ], signaturePng());
});

/** @return array<string, string> file name => content */
function exportFiles(User $member, User $by): array
{
    $path = app(MemberDataExport::class)->zip($member, $by);
    $zip = new ZipArchive;
    $zip->open($path);
    $files = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $files[$zip->getNameIndex($i)] = (string) $zip->getFromIndex($i);
    }
    $zip->close();
    unlink($path);

    return $files;
}

test('the admin downloads the Datenauskunft of a Kamerad and it is logged', function () {
    Livewire::test(EditUser::class, ['record' => $this->hanna->id])
        ->assertActionVisible('data_export')
        ->callAction('data_export')
        ->assertFileDownloaded('datenauskunft-hanna-hydrant-2027-05-10.zip');

    expect(ActivityLog::where('event', 'data_export')->where('subject_id', $this->hanna->id)->where('user_id', $this->admin->id)->exists())->toBeTrue();
});

test('the export holds the master data, every linked table and an overview, without secrets', function () {
    $this->hanna->forceFill(['remember_token' => 'geheimes-remember-token'])->save();
    DB::table('sessions')->insert(['id' => 'live-session-id-of-hanna', 'user_id' => $this->hanna->id, 'ip_address' => '192.0.2.10',
        'user_agent' => 'Safari auf iPhone', 'payload' => 'serialized', 'last_activity' => now()->timestamp]);

    $files = exportFiles($this->hanna, $this->admin);

    expect($files)->toHaveKeys(['LIESMICH.txt', 'uebersicht.csv', 'kamerad.csv', 'vb_entries__injured_user_id.csv'])
        ->and($files['kamerad.csv'])->toStartWith("\u{FEFF}")->toContain('hanna@example.com')->toContain('Hanna Hydrant')
        ->not->toContain('geheimes-remember-token')
        ->and($files['sessions__user_id.csv'])->toContain('Safari auf iPhone')->not->toContain('live-session-id-of-hanna')->not->toContain('serialized')
        ->and($files['uebersicht.csv'])->toContain('Verbandbuch;vb_entries;injured_user_id;1;vb_entries__injured_user_id.csv')
        ->and($files['LIESMICH.txt'])->toContain('Art. 15 DSGVO')->toContain('Anna Admin');
});

test('own health data is decrypted, health data about others stays out', function () {
    $hanna = exportFiles($this->hanna, $this->admin);
    expect($hanna['vb_entries__injured_user_id.csv'])->toContain('Quetschung linker Zeigefinger');

    $bernd = exportFiles($this->bernd, $this->admin);
    expect($bernd)->toHaveKey('vb_entries__first_aider_user_id.csv')
        ->and($bernd['vb_entries__first_aider_user_id.csv'])->not->toContain('Quetschung')->not->toContain('Hanna')->toContain('occurred_at')
        ->and(implode('', $bernd))->not->toContain('Quetschung');

    // Bernd's own signature is a stored file, put next to the CSV files
    $signatures = array_filter(array_keys($bernd), fn ($name) => str_starts_with($name, 'dateien/vb_signatures/'));
    expect($signatures)->toHaveCount(1)
        ->and($bernd[reset($signatures)])->toStartWith("\x89PNG")
        ->and($bernd['vb_signatures__user_id.csv'])->toContain(reset($signatures));
});

test('exports are limited per admin and hour', function () {
    RateLimiter::clear('member-data-export:'.$this->admin->id);
    for ($i = 0; $i < MemberDataExport::PER_HOUR; $i++) {
        unlink(app(MemberDataExport::class)->zip($this->hanna, $this->admin));
    }

    expect(fn () => app(MemberDataExport::class)->zip($this->hanna, $this->admin))->toThrow(ValidationException::class);
});
