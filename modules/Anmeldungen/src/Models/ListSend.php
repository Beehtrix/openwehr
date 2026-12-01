<?php

namespace Modules\Anmeldungen\src\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One Teilnehmerliste sent by mail: who sent it, when, to whom and with how many participants. The PDF
 * itself is not stored. A log row, so it is kept out of the activity log (ActivityRecorder::SKIP).
 *
 * @property int $id
 * @property int $form_id
 * @property ?int $sent_by
 * @property string $sent_by_name
 * @property list<string> $recipients
 * @property int $participants
 * @property Carbon $sent_at
 */
class ListSend extends Model
{
    public $timestamps = false;

    protected $table = 'an_list_sends';

    protected $fillable = ['form_id', 'sent_by', 'sent_by_name', 'recipients', 'participants', 'sent_at'];

    protected function casts(): array
    {
        return ['recipients' => 'array', 'sent_at' => 'datetime', 'participants' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
