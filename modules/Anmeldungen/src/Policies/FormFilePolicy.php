<?php

namespace Modules\Anmeldungen\src\Policies;

use App\Models\User;
use Modules\Anmeldungen\src\Models\FormFile;
use Modules\Anmeldungen\src\Services\RegistrationService;

/** A file at an Anmeldung: organisers and Betreuer always, registered participants when it is meant for them */
class FormFilePolicy
{
    public function view(User $user, FormFile $file): bool
    {
        return app(RegistrationService::class)->mayViewFile($file, $user);
    }
}
