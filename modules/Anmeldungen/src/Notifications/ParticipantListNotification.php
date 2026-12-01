<?php

namespace Modules\Anmeldungen\src\Notifications;

use App\Services\OrganizationSettings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Modules\Anmeldungen\src\Models\Form;

/**
 * "Teilnehmerliste senden": the list as PDF to the Betreuer and to free addresses (e.g. an authority). Mail
 * only – the same mail goes to people outside the app – and in LogSentMail::SENSITIVE, so the log keeps no copy.
 */
class ParticipantListNotification extends Notification
{
    public function __construct(
        private readonly Form $form,
        private readonly string $pdf,
        private readonly string $senderName,
        private readonly int $participants,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $f = $this->form;
        $org = app(OrganizationSettings::class);
        $name = $notifiable->name ?? null;

        return (new MailMessage)
            ->subject('Teilnehmerliste: '.$f->title)
            ->greeting(is_string($name) && $name !== '' ? 'Hallo '.$name.',' : 'Guten Tag,')
            ->line('im Anhang steht die Teilnehmerliste für **'.$f->title.'**'.($f->dateLabel() ? ' ('.$f->dateLabel().')' : '').($f->location ? ', '.$f->location : '').'.')
            ->line('Teilnehmer: '.$this->participants.' – verschickt von '.$this->senderName.' ('.$org->name().').')
            ->line('Die Liste ist vertraulich. Bitte nach der Veranstaltung löschen bzw. vernichten.')
            ->attachData($this->pdf, 'teilnehmerliste-'.(Str::slug($f->title) ?: $f->id).'.pdf', ['mime' => 'application/pdf'])
            ->salutation($org->salutation());
    }
}
