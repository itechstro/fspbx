<?php

namespace App\Http\Requests;

class UpdateTalkPhoneSoftkeyTemplateRequest extends StoreTalkPhoneSoftkeyTemplateRequest
{
    public function authorize(): bool
    {
        return auth()->check() && userCheckPermission('talkphone_softkey_template_update');
    }
}
