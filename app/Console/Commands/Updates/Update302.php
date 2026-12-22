<?php

namespace App\Console\Commands\Updates;

use App\Models\Groups;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\MenuItemGroup;
use App\Models\MenuLanguage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class Update302
{
    private const PERMISSIONS = [
        'talkphone_softkey_template_view',
        'talkphone_softkey_template_create',
        'talkphone_softkey_template_update',
        'talkphone_softkey_template_delete',
        'talkphone_softkey_template_assign',
    ];

    public function apply(): bool
    {
        try {
            DB::transaction(function () {
                $this->ensurePermissions();
                $this->ensureMenuItem();
            });

            return true;
        } catch (Throwable $exception) {
            echo "TalkPhone softkey templates update failed: {$exception->getMessage()}\n";

            return false;
        }
    }

    private function ensurePermissions(): void
    {
        $now = date('Y-m-d H:i:s');
        $existing = DB::table('v_permissions')
            ->whereIn('permission_name', self::PERMISSIONS)
            ->pluck('permission_name')
            ->all();

        foreach (self::PERMISSIONS as $permission) {
            if (! in_array($permission, $existing, true)) {
                DB::table('v_permissions')->insert([
                    'permission_uuid' => (string) Str::uuid(),
                    'application_name' => 'Mobile Apps',
                    'permission_name' => $permission,
                    'insert_date' => $now,
                ]);
            }
        }

        $groups = Groups::query()
            ->whereNull('domain_uuid')
            ->whereIn('group_name', ['superadmin', 'admin'])
            ->get();

        foreach ($groups as $group) {
            foreach (self::PERMISSIONS as $permission) {
                $exists = DB::table('v_group_permissions')
                    ->where('group_uuid', $group->group_uuid)
                    ->where('permission_name', $permission)
                    ->exists();
                if ($exists) {
                    continue;
                }
                DB::table('v_group_permissions')->insert([
                    'group_permission_uuid' => (string) Str::uuid(),
                    'group_uuid' => $group->group_uuid,
                    'group_name' => $group->group_name,
                    'permission_name' => $permission,
                    'permission_protected' => 'true',
                    'permission_assigned' => 'true',
                    'insert_date' => $now,
                ]);
            }
        }

        Cache::tags(['permissions'])->flush();
        echo "Ensured TalkPhone softkey template permissions.\n";
    }

    private function ensureMenuItem(): void
    {
        $menu = Menu::query()->where('menu_name', 'fspbx')->first();
        if (! $menu) {
            echo "Menu 'fspbx' was not found; skipping TalkPhone softkey templates menu item.\n";

            return;
        }

        $locale = $menu->menu_language ?: 'en-us';
        $item = MenuItem::query()
            ->where('menu_uuid', $menu->menu_uuid)
            ->where('menu_item_link', '/talkphone-softkey-templates')
            ->first();
        $created = false;

        if (! $item) {
            $parent = MenuItem::query()
                ->where('menu_uuid', $menu->menu_uuid)
                ->where(function ($query) use ($locale) {
                    $query->where('menu_item_link', '/apps')
                        ->orWhere('menu_item_title', 'Mobile Apps')
                        ->orWhere('menu_item_title', __('Mobile Apps', [], $locale));
                })
                ->first();
            if (! $parent) {
                echo "Mobile Apps menu item was not found; skipping TalkPhone softkey templates menu item.\n";

                return;
            }

            $item = MenuItem::query()->create([
                'menu_uuid' => $menu->menu_uuid,
                'menu_item_parent_uuid' => $parent->menu_item_uuid,
                'menu_item_title' => __('TalkPhone Softkeys', [], $locale),
                'menu_item_link' => '/talkphone-softkey-templates',
                'menu_item_icon' => '',
                'menu_item_category' => 'internal',
                'menu_item_protected' => 'false',
                'menu_item_order' => ((int) MenuItem::query()
                    ->where('menu_uuid', $menu->menu_uuid)
                    ->where('menu_item_parent_uuid', $parent->menu_item_uuid)
                    ->max('menu_item_order')) + 1,
            ]);
            $created = true;
        }

        MenuLanguage::query()->firstOrCreate([
            'menu_uuid' => $menu->menu_uuid,
            'menu_item_uuid' => $item->menu_item_uuid,
            'menu_language' => $locale,
        ], [
            'menu_item_title' => $item->menu_item_title,
        ]);

        $assignments = 0;
        foreach (['superadmin', 'admin'] as $groupName) {
            $group = Groups::query()
                ->whereNull('domain_uuid')
                ->where('group_name', $groupName)
                ->first();
            if (! $group) {
                continue;
            }
            $assignment = MenuItemGroup::query()->firstOrCreate([
                'menu_item_uuid' => $item->menu_item_uuid,
                'group_uuid' => $group->group_uuid,
            ], [
                'menu_uuid' => $menu->menu_uuid,
                'group_name' => $groupName,
            ]);
            $assignments += (int) $assignment->wasRecentlyCreated;
        }

        $status = $created ? 'added item' : 'item already exists';
        echo "TalkPhone softkeys menu: {$status}; added {$assignments} group assignment(s).\n";
    }
}
