<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TalkPhoneSoftkeyTemplate extends Model
{
    use HasFactory, \App\Models\Traits\TraitUuid;

    protected $table = 'talkphone_softkey_templates';

    protected $primaryKey = 'talkphone_softkey_template_uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'domain_uuid',
        'name',
        'description',
        'enabled',
    ];

    public function keys(): HasMany
    {
        return $this->hasMany(
            TalkPhoneSoftkeyTemplateKey::class,
            'talkphone_softkey_template_uuid',
            'talkphone_softkey_template_uuid'
        )->orderBy('key_index');
    }
}
