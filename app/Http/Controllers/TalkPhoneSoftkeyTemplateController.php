<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTalkPhoneSoftkeyTemplateRequest;
use App\Http\Requests\UpdateTalkPhoneSoftkeyTemplateRequest;
use App\Models\Domain;
use App\Models\TalkPhoneSoftkeyTemplate;
use App\Services\Provisioning\TalkPhoneSettings;
use App\Services\TalkPhoneSoftkeyTemplateService;
use App\Support\Localization\ValidationMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class TalkPhoneSoftkeyTemplateController extends Controller
{
    public function index()
    {
        if (! userCheckPermission('talkphone_softkey_template_view')) {
            return redirect('/');
        }

        return Inertia::render('TalkPhoneSoftkeyTemplates', [
            'pagination' => [
                'per_page' => fspbx_pagination_per_page(),
                'per_page_options' => fspbx_pagination_options(),
            ],
            'routes' => [
                'current_page' => route('talkphone-softkey-templates.index'),
                'data_route' => route('talkphone-softkey-templates.data'),
                'select_all' => route('talkphone-softkey-templates.select.all'),
                'bulk_delete' => route('talkphone-softkey-templates.bulk.delete'),
                'store' => route('talkphone-softkey-templates.store'),
                'item_options' => route('talkphone-softkey-templates.item.options'),
                'duplicate' => route('talkphone-softkey-templates.duplicate'),
                'copy_to_domain' => route('talkphone-softkey-templates.copy-to-domain'),
                'mobile_apps' => route('apps.index'),
            ],
            'permissions' => [
                'create' => userCheckPermission('talkphone_softkey_template_create'),
                'update' => userCheckPermission('talkphone_softkey_template_update'),
                'destroy' => userCheckPermission('talkphone_softkey_template_delete'),
                'copy_to_domain' => userCheckPermission('talkphone_softkey_template_create') && userCheckPermission('domain_select'),
            ],
            'options' => [
                'domains' => $this->domainOptions(),
            ],
        ]);
    }

    public function getData(Request $request)
    {
        if (! userCheckPermission('talkphone_softkey_template_view')) {
            return response()->json([
                'messages' => ['error' => [__('Access denied.')]],
            ], 403);
        }

        return $this->scopedTemplates($request)
            ->select([
                'talkphone_softkey_template_uuid',
                'domain_uuid',
                'name',
                'description',
                'enabled',
                'updated_at',
            ])
            ->withCount('keys')
            ->allowedSorts(['name', 'enabled', 'updated_at'])
            ->defaultSort('name')
            ->paginate(fspbx_pagination_per_page($request));
    }

    public function getItemOptions(Request $request): JsonResponse
    {
        $itemUuid = $request->input('itemUuid', $request->input('item_uuid'));

        if ($itemUuid && ! userCheckPermission('talkphone_softkey_template_update')) {
            return $this->accessDenied();
        }

        if (! $itemUuid && ! userCheckPermission('talkphone_softkey_template_create')) {
            return $this->accessDenied();
        }

        if ($itemUuid) {
            $item = TalkPhoneSoftkeyTemplate::query()
                ->where('domain_uuid', session('domain_uuid'))
                ->with(['keys' => function ($query) {
                    $query->select([
                        'talkphone_softkey_template_key_uuid',
                        'talkphone_softkey_template_uuid',
                        'key_index',
                        'key_type',
                        'key_value',
                        'key_label',
                    ])->orderBy('key_index');
                }])
                ->whereKey($itemUuid)
                ->firstOrFail();
        } else {
            $item = new TalkPhoneSoftkeyTemplate([
                'enabled' => 'true',
            ]);
            $item->setRelation('keys', collect());
        }

        return response()->json([
            'item' => $item,
            'permissions' => [
                'is_superadmin' => isSuperAdmin(),
            ],
            'softkey_types' => $this->softkeyTypes(),
            'max_softkeys' => 32,
            'routes' => [
                'store_route' => route('talkphone-softkey-templates.store'),
                'update_route' => $itemUuid
                    ? route('talkphone-softkey-templates.update', ['talkphone_softkey_template' => $item->talkphone_softkey_template_uuid])
                    : null,
            ],
        ]);
    }

    /**
     * Enabled templates for the tenant settings dropdowns.
     */
    public function getOptions(Request $request, TalkPhoneSoftkeyTemplateService $service): JsonResponse
    {
        if (! userCheckPermission('talkphone_softkey_template_view')) {
            return $this->accessDenied();
        }

        $data = $request->validate([
            'domain_uuid' => ['nullable', 'uuid'],
        ], ValidationMessages::common());

        $domainUuid = (string) ($data['domain_uuid'] ?? session('domain_uuid'));
        if ($domainUuid === '') {
            return response()->json(['templates' => []]);
        }
        if (! $this->canAccessDomain($domainUuid)) {
            return response()->json([
                'messages' => ['error' => [__('Domain access denied.')]],
            ], 403);
        }

        return response()->json([
            'templates' => $service->options($domainUuid),
        ]);
    }

    public function store(StoreTalkPhoneSoftkeyTemplateRequest $request, TalkPhoneSoftkeyTemplateService $service): JsonResponse
    {
        try {
            $template = $service->save($request->validated());

            return response()->json([
                'messages' => ['success' => [__('TalkPhone softkey template created successfully.')]],
                'talkphone_softkey_template_uuid' => $template->talkphone_softkey_template_uuid,
            ], 201);
        } catch (\Throwable $e) {
            logger('TalkPhoneSoftkeyTemplateController@store error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());

            return response()->json([
                'messages' => ['error' => [__('Failed to create TalkPhone softkey template.')]],
            ], 500);
        }
    }

    public function update(
        UpdateTalkPhoneSoftkeyTemplateRequest $request,
        TalkPhoneSoftkeyTemplate $talkphone_softkey_template,
        TalkPhoneSoftkeyTemplateService $service
    ): JsonResponse {
        if ($talkphone_softkey_template->domain_uuid !== session('domain_uuid')) {
            return $this->accessDenied();
        }

        try {
            $service->save($request->validated(), $talkphone_softkey_template);

            return response()->json([
                'messages' => ['success' => [__('TalkPhone softkey template updated successfully.')]],
            ]);
        } catch (\Throwable $e) {
            logger('TalkPhoneSoftkeyTemplateController@update error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());

            return response()->json([
                'messages' => ['error' => [__('Failed to update TalkPhone softkey template.')]],
            ], 500);
        }
    }

    public function selectAll(Request $request): JsonResponse
    {
        if (! userCheckPermission('talkphone_softkey_template_view')) {
            return $this->accessDenied();
        }

        $items = $this->scopedTemplates($request)
            ->select(['talkphone_softkey_template_uuid'])
            ->defaultSort('name')
            ->pluck('talkphone_softkey_template_uuid');

        return response()->json([
            'items' => $items,
            'messages' => ['success' => [__('All matching TalkPhone softkey templates selected.')]],
        ]);
    }

    public function duplicate(Request $request, TalkPhoneSoftkeyTemplateService $service): JsonResponse
    {
        $data = $request->validate([
            'uuid' => ['required', 'uuid', 'exists:talkphone_softkey_templates,talkphone_softkey_template_uuid'],
        ], ValidationMessages::common(), $this->validationAttributes());

        if (! userCheckPermission('talkphone_softkey_template_create')) {
            return $this->accessDenied();
        }

        try {
            $template = TalkPhoneSoftkeyTemplate::query()
                ->where('domain_uuid', session('domain_uuid'))
                ->with('keys')
                ->whereKey($data['uuid'])
                ->firstOrFail();

            $copy = $service->duplicate($template);

            return response()->json([
                'messages' => ['success' => [__('TalkPhone softkey template duplicated successfully.')]],
                'talkphone_softkey_template_uuid' => $copy->talkphone_softkey_template_uuid,
            ], 201);
        } catch (\Throwable $e) {
            logger('TalkPhoneSoftkeyTemplateController@duplicate error: ' . $e->getMessage());

            return response()->json([
                'messages' => ['error' => [__('Failed to duplicate TalkPhone softkey template.')]],
            ], 500);
        }
    }

    public function copyToDomain(Request $request, TalkPhoneSoftkeyTemplateService $service): JsonResponse
    {
        if (! userCheckPermission('talkphone_softkey_template_create') || ! userCheckPermission('domain_select')) {
            return $this->accessDenied();
        }

        $data = $request->validate([
            'uuid' => ['required', 'uuid', 'exists:talkphone_softkey_templates,talkphone_softkey_template_uuid'],
            'target_domain_uuid' => ['required', 'uuid', 'exists:v_domains,domain_uuid'],
        ], ValidationMessages::common(), $this->validationAttributes());

        if ($data['target_domain_uuid'] === session('domain_uuid')) {
            return response()->json([
                'messages' => ['error' => [__('Choose a different target domain.')]],
            ], 422);
        }
        if (! $this->canAccessDomain($data['target_domain_uuid'])) {
            return response()->json([
                'messages' => ['error' => [__('Domain access denied.')]],
            ], 403);
        }

        try {
            $template = TalkPhoneSoftkeyTemplate::query()
                ->where('domain_uuid', session('domain_uuid'))
                ->with('keys')
                ->whereKey($data['uuid'])
                ->first();
            if (! $template) {
                return response()->json([
                    'messages' => ['error' => [__('TalkPhone softkey template was not found.')]],
                ], 404);
            }

            $copy = $service->duplicate($template, $data['target_domain_uuid']);
            $targetDomain = Domain::query()->findOrFail($data['target_domain_uuid']);
            $targetDomainLabel = $targetDomain->domain_description ?: $targetDomain->domain_name;

            return response()->json([
                'messages' => ['success' => [__('TalkPhone softkey template copied to :account.', ['account' => $targetDomainLabel])]],
                'talkphone_softkey_template_uuid' => $copy->talkphone_softkey_template_uuid,
            ], 201);
        } catch (\Throwable $e) {
            logger('TalkPhoneSoftkeyTemplateController@copyToDomain error: ' . $e->getMessage());

            return response()->json([
                'messages' => ['error' => [__('Failed to copy TalkPhone softkey template.')]],
            ], 500);
        }
    }

    public function bulkDelete(Request $request, TalkPhoneSoftkeyTemplateService $service): JsonResponse
    {
        if (! userCheckPermission('talkphone_softkey_template_delete')) {
            return $this->accessDenied();
        }

        $uuids = $request->validate([
            'items' => ['required', 'array'],
            'items.*' => ['uuid'],
        ], ValidationMessages::common(), $this->validationAttributes())['items'];

        $items = TalkPhoneSoftkeyTemplate::query()
            ->where('domain_uuid', session('domain_uuid'))
            ->whereIn('talkphone_softkey_template_uuid', $uuids)
            ->get();

        $deleted = $service->delete($items);

        return response()->json([
            'messages' => ['success' => [__('Deleted :count TalkPhone softkey template(s).', ['count' => $deleted])]],
        ]);
    }

    private function accessDenied(): JsonResponse
    {
        return response()->json([
            'messages' => ['error' => [__('Access denied.')]],
        ], 403);
    }

    private function scopedTemplates(Request $request): QueryBuilder
    {
        return QueryBuilder::for(TalkPhoneSoftkeyTemplate::class)
            ->where('domain_uuid', session('domain_uuid'))
            ->allowedFilters([
                AllowedFilter::callback('search', function ($query, $value) {
                    $needle = trim((string) $value);
                    if ($needle === '') {
                        return;
                    }
                    $query->where(function ($query) use ($needle) {
                        $query->where('name', 'ilike', "%{$needle}%")
                            ->orWhere('description', 'ilike', "%{$needle}%")
                            ->orWhereHas('keys', function ($keyQuery) use ($needle) {
                                $keyQuery->where('key_value', 'ilike', "%{$needle}%")
                                    ->orWhere('key_label', 'ilike', "%{$needle}%");
                            });
                    });
                }),
            ]);
    }

    private function softkeyTypes(): array
    {
        $labels = [
            'dial' => __('Speed dial'),
            'blf' => __('BLF'),
            'park' => __('Park / retrieve'),
            'feature' => __('Feature code'),
            'voicemail' => __('Voicemail'),
            'dnd' => __('Do Not Disturb'),
            'redial' => __('Redial'),
            'hold' => __('Hold'),
            'transfer' => __('Transfer'),
            'mute' => __('Mute'),
            'hangup' => __('Hang up'),
            'dtmf' => __('Send DTMF'),
        ];

        return array_map(
            fn (string $type) => ['value' => $type, 'label' => (string) $labels[$type]],
            TalkPhoneSettings::SOFTKEY_TYPES
        );
    }

    private function validationAttributes(): array
    {
        return [
            'items' => __('TalkPhone Softkey Templates'),
            'items.*' => __('TalkPhone Softkey Template'),
            'uuid' => __('TalkPhone Softkey Template'),
            'target_domain_uuid' => __('Target domain'),
            'name' => __('Name'),
            'description' => __('Description'),
        ];
    }

    private function domainOptions(): array
    {
        return collect(session('domains', []))
            ->map(fn ($domain) => [
                'value' => data_get($domain, 'domain_uuid'),
                'label' => $this->domainOptionLabel($domain),
            ])
            ->filter(fn ($domain) => $domain['value']
                && $domain['label']
                && $domain['value'] !== session('domain_uuid'))
            ->values()
            ->all();
    }

    private function domainOptionLabel(mixed $domain): string
    {
        $name = (string) data_get($domain, 'domain_name', '');
        $description = (string) data_get($domain, 'domain_description', '');

        return $description ?: $name;
    }

    private function canAccessDomain(string $domainUuid): bool
    {
        if ($domainUuid === (string) session('domain_uuid')) {
            return true;
        }
        if (userCheckPermission('domain_all')) {
            return true;
        }

        return collect(session('domains', []))
            ->contains(fn ($domain) => data_get($domain, 'domain_uuid') === $domainUuid);
    }
}
