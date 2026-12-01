<?php

namespace Modules\Anmeldungen\src\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A file at an Anmeldung (e.g. the Infomappe of the Kreisjugendfeuerwehr), kept in the database and served
 * only through FileResponse. Betreuer and organisers see every file, participants those marked for them.
 *
 * @property int $id
 * @property int $form_id
 * @property string $filename
 * @property string $mime
 * @property int $size
 * @property bool $for_participants
 * @property ?int $uploaded_by
 * @property Carbon $created_at
 */
class FormFile extends Model
{
    public const MAX_KB = 10240;

    protected $table = 'an_files';

    protected $fillable = ['form_id', 'filename', 'mime', 'size', 'data', 'for_participants', 'uploaded_by'];

    protected $hidden = ['data'];

    protected function casts(): array
    {
        return ['for_participants' => 'boolean', 'size' => 'integer'];
    }

    /** @return BelongsTo<Form, $this> */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_id');
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** The bytes, read only when served (the list never loads them) */
    public function bytes(): string
    {
        return (string) base64_decode((string) self::whereKey($this->id)->value('data'));
    }

    /** "1,2 MB" */
    public function sizeLabel(): string
    {
        return $this->size >= 1048576 ? str_replace('.', ',', (string) round($this->size / 1048576, 1)).' MB' : max(1, (int) round($this->size / 1024)).' KB';
    }
}
