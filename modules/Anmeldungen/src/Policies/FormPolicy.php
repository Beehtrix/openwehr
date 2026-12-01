<?php

namespace Modules\Anmeldungen\src\Policies;

use App\Models\User;
use Modules\Anmeldungen\src\Models\Form;
use Modules\Anmeldungen\src\Services\RegistrationService;

/** Who sees what of an Anmeldung beyond their own registration: organisers everything, Betreuer the Namensliste with the released fields */
class FormPolicy
{
    /** The Namensliste (and its print view): organisers and the Betreuer of the form */
    public function viewList(User $user, Form $form): bool
    {
        return app(RegistrationService::class)->mayViewHelperList($form, $user);
    }

    /** Answers of every field, signatures, files, sending the list: organisers only */
    public function manage(User $user, Form $form): bool
    {
        return RegistrationService::canManage($user);
    }
}
