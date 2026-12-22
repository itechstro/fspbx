<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TalkPhoneSoftkeyTemplateKey extends Model
{
    use HasFactory, \App\Models\Traits\TraitUuid;

    protected $table = 'talkphone_softkey_template_keys';

    protected $primaryKey = 'talkphone_softkey_template_key_uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'talkphone_softkey_template_uuid',
        'key_index',
        'key_type',
        'key_value',
        'key_label',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(
            TalkPhoneSoftkeyTemplate::class,
            'talkphone_softkey_template_uuid',
            'talkphone_softkey_template_uuid'
        );
    }
}
