<template>
    <MainLayout />

    <div class="m-3 space-y-4">
        <DataTable @search-action="handleSearchButtonClick" @reset-filters="handleFiltersReset">
            <template #title>Mobile Apps</template>

            <template #action>
                <a v-if="permissions?.talkphone_softkey_templates" :href="routes.talkphone_softkey_templates"
                    class="rounded-md bg-white px-2.5 py-1.5 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                    Softkey templates
                </a>
                <button type="button" @click.prevent="openTalkPhonePbxProfiles()"
                    class="rounded-md bg-white px-2.5 py-1.5 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                    TalkPhone PBX types
                </button>
                <button type="button" @click.prevent="handleSettingsButtonClick()"
                    class="rounded-md bg-indigo-600 px-2.5 py-1.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                    CloudPLAY Admin API
                </button>
            </template>

            <template #filters>
                <div class="relative min-w-64 focus-within:z-10 mb-2 sm:mr-4">
                    <input type="text" v-model="filterData.search" @keydown.enter="handleSearchButtonClick"
                        class="block w-full rounded-md border-0 py-1.5 pl-3 text-sm text-gray-900 ring-1 ring-inset ring-gray-300"
                        placeholder="Search" />
                </div>
            </template>

            <template #navigation>
                <Paginator :previous="data.prev_page_url" :next="data.next_page_url" :from="data.from" :to="data.to"
                    :total="data.total" :currentPage="data.current_page" :lastPage="data.last_page" :links="data.links"
                    @pagination-change-page="renderRequestedPage" />
            </template>

            <template #table-header>
                <TableColumnHeader class="px-4 py-1.5 text-left text-sm font-semibold text-gray-900">Tenant</TableColumnHeader>
                <TableColumnHeader class="px-2 py-3.5 text-left text-sm font-semibold text-gray-900">Tenant Domain</TableColumnHeader>
                <TableColumnHeader class="px-2 py-3.5 text-left text-sm font-semibold text-gray-900">Mobile App</TableColumnHeader>
                <TableColumnHeader class="px-2 py-3.5 text-left text-sm font-semibold text-gray-900">Settings</TableColumnHeader>
                <TableColumnHeader header="" class="px-2 py-3.5 text-right text-sm font-semibold text-gray-900" />
            </template>

            <template #table-body>
                <tr v-for="row in data.data" :key="row.domain_uuid">
                    <TableField class="px-4 py-2 text-sm text-gray-500">
                        {{ row.domain_description || row.domain_name }}
                    </TableField>
                    <TableField class="px-2 py-2 text-sm text-gray-500" :text="row.domain_name" />
                    <TableField class="px-2 py-2 text-sm text-gray-500">
                        <select :value="row.mobile_app_provider" @change="updateTenantProvider(row, $event.target.value)"
                            class="rounded-md border-gray-300 text-sm">
                            <option value="cloudplay">CloudPLAY Softphone</option>
                            <option value="ringotel">Ringotel</option>
                            <option value="talkphone">TalkPhone</option>
                        </select>
                    </TableField>
                    <TableField class="px-2 py-2 text-sm text-gray-500">
                        <span v-if="row.mobile_app_provider === 'talkphone'">
                            {{ row.talkphone?.transport || 'WSS' }} · {{ row.talkphone?.codecs || 'Default codecs' }}<template v-if="row.talkphone?.voicemail_number"> · {{ row.talkphone.voicemail_number }}</template>
                        </span>
                        <span v-else-if="row.mobile_app_provider === 'ringotel'">
                            <Badge v-if="row.ringotel_status == 'true'" text="Activated" backgroundColor="bg-green-50"
                                textColor="text-green-700" ringColor="ring-green-600/20" />
                            <Badge v-else text="Inactive" backgroundColor="bg-rose-50" textColor="text-rose-700"
                                ringColor="ring-rose-600/20" />
                        </span>
                        <span v-else>
                            <span v-if="row.ringotel_status == 'true'">{{ row.cloudplay_cust_username || 'Connected' }}</span>
                            <span v-else class="text-gray-400">Not connected</span>
                            <span v-if="row.cloudplay_profile_id"> · Profile {{ row.cloudplay_profile_id }}</span>
                        </span>
                    </TableField>
                    <TableField class="px-2 py-1 text-sm text-gray-500">
                        <template #action-buttons>
                            <div class="flex items-center justify-end gap-1">
                                <Cog6ToothIcon v-if="row.mobile_app_provider === 'talkphone'" @click="openTalkPhoneSettings(row)"
                                    class="h-9 w-9 py-2 rounded-full text-gray-400 hover:bg-gray-200 cursor-pointer" title="TalkPhone settings" />
                                <PowerIcon v-if="row.mobile_app_provider === 'cloudplay' && row.ringotel_status == 'false'" @click="handleActivateButtonClick(row.domain_uuid)"
                                    class="h-9 w-9 py-2 rounded-full text-gray-400 hover:bg-gray-200 cursor-pointer" title="Activate tenant" />
                                <BookOpenIcon v-if="row.mobile_app_provider === 'cloudplay' && row.ringotel_status == 'true'"
                                    @click="handleSyncEnterprisePhonebookClick(row.domain_uuid)"
                                    class="h-9 w-9 py-2 rounded-full text-gray-400 hover:bg-gray-200 cursor-pointer"
                                    :class="{ 'opacity-50 pointer-events-none': syncingPhonebookDomainUuid === row.domain_uuid }"
                                    title="Sync enterprise phonebook" />
                                <Cog6ToothIcon v-if="row.mobile_app_provider === 'cloudplay' && row.ringotel_status == 'true'" @click="handleEditCustomerButtonClick(row.domain_uuid)"
                                    class="h-9 w-9 py-2 rounded-full text-gray-400 hover:bg-gray-200 cursor-pointer" title="Edit tenant connection" />
                                <XCircleIcon v-if="row.mobile_app_provider === 'cloudplay' && row.ringotel_status == 'true'" @click="handleDeactivateButtonClick(row.domain_uuid)"
                                    class="h-9 w-9 py-2 rounded-full text-gray-400 hover:bg-gray-200 cursor-pointer" title="Disconnect tenant" />
                            </div>
                        </template>
                    </TableField>
                </tr>
            </template>

            <template #empty>
                <div v-if="data.data.length === 0" class="text-center my-5 text-sm text-gray-500">No results found</div>
            </template>

            <template #loading>
                <Loading :show="loading" />
            </template>
        </DataTable>
    </div>

    <AddEditItemModal :show="showActivateModal" header="Activate CloudPLAY Customer" :loading="loadingModal"
        @close="handleModalClose">
        <template #modal-body>
            <CreateCloudPlayCustomerForm :options="itemOptions" :errors="formErrors" :is-submitting="activateFormSubmiting"
                @submit="handleCreateRequest" @cancel="handleModalClose" />
        </template>
    </AddEditItemModal>

    <AddEditItemModal :show="showPairModal" header="Connect Existing CloudPLAY Customer" :loading="loadingModal"
        @close="handleModalClose">
        <template #modal-body>
            <PairCloudPlayCustomerForm :customers="cloudPlayCustomers" :profiles="cloudPlayProfiles"
                :selected-account="selectedAccount" :errors="formErrors" :is-submitting="pairFormSubmiting"
                @submit="handlePairRequest" @cancel="handleModalClose" />
        </template>
    </AddEditItemModal>

    <AddEditItemModal :show="showEditCustomerModal" header="Tenant CloudPLAY Connection" :loading="loadingModal"
        @close="handleModalClose">
        <template #modal-body>
            <UpdateCloudPlayCustomerForm :customer="cloudPlayCustomer" :profiles="cloudPlayProfiles" :errors="formErrors"
                :is-submitting="editCustomerFormSubmiting" @submit="handleUpdateCustomerRequest" @cancel="handleModalClose" />
        </template>
    </AddEditItemModal>

    <AddEditItemModal :show="showTalkPhoneModal" header="TalkPhone tenant settings" :loading="loadingModal"
        customClass="sm:max-w-3xl" @close="handleModalClose">
        <template #modal-body>
            <form class="space-y-4" @submit.prevent="saveTalkPhoneTenantSettings">
                <p class="text-sm text-gray-600">Each PBX type keeps its own values for this tenant. Switching the type shows that type. Tick the box at the end of a setting to copy it onto this tenant's TalkPhone extensions that use this PBX type. The PBX type box also switches those extensions to this type.</p>
                <div>
                    <span class="text-sm">PBX type</span>
                    <div class="mt-1 flex items-center gap-2">
                        <select v-model="talkphoneForm.pbx_type" class="block min-w-0 flex-1 rounded-md border-gray-300">
                            <option v-for="(profile, id) in talkphoneProfiles" :key="id" :value="id">{{ profile.label }}</option>
                        </select>
                        <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.pbx_type" class="shrink-0" />
                    </div>
                </div>
                <section>
                    <h4 class="text-sm font-semibold text-gray-900">Connection</h4>
                    <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <span class="text-sm">Server address</span>
                            <div class="mt-1 flex items-center gap-2">
                                <input v-model="talkphoneForm.server" class="block min-w-0 flex-1 rounded-md border-gray-300" :placeholder="talkphoneDomainName || 'Tenant address'" />
                                <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.server" class="shrink-0" />
                            </div>
                        </div>
                        <div>
                            <span class="text-sm">Transport</span>
                            <div class="mt-1 flex items-center gap-2">
                                <select v-model="talkphoneForm.transport" class="block min-w-0 flex-1 rounded-md border-gray-300">
                                    <option>WSS</option>
                                    <option>WS</option>
                                    <option>TLS</option>
                                    <option>TCP</option>
                                    <option>UDP</option>
                                </select>
                                <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.transport" class="shrink-0" />
                            </div>
                        </div>
                        <div>
                            <span class="text-sm">Port</span>
                            <div class="mt-1 flex items-center gap-2">
                                <input v-model="talkphoneForm.port" class="block min-w-0 flex-1 rounded-md border-gray-300" :placeholder="talkphoneActiveProfile.port" />
                                <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.port" class="shrink-0" />
                            </div>
                        </div>
                        <div>
                            <span class="text-sm">WebSocket path</span>
                            <div class="mt-1 flex items-center gap-2">
                                <input v-model="talkphoneForm.ws_path" class="block min-w-0 flex-1 rounded-md border-gray-300" :placeholder="talkphoneActiveProfile.ws_path" />
                                <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.ws_path" class="shrink-0" />
                            </div>
                        </div>
                        <div>
                            <span class="text-sm">Media</span>
                            <div class="mt-1 flex items-center gap-2">
                                <select v-model="talkphoneForm.media_transport" class="block min-w-0 flex-1 rounded-md border-gray-300">
                                    <option>SRTP</option>
                                    <option>RTP</option>
                                </select>
                                <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.media_transport" class="shrink-0" />
                            </div>
                        </div>
                        <div>
                            <span class="text-sm">Register expiry</span>
                            <div class="mt-1 flex items-center gap-2">
                                <input v-model="talkphoneForm.register_expires" class="block min-w-0 flex-1 rounded-md border-gray-300" :placeholder="talkphoneActiveProfile.register_expires" />
                                <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.register_expires" class="shrink-0" />
                            </div>
                        </div>
                        <div class="flex items-center gap-2 self-end pb-2">
                            <label class="flex flex-1 items-center gap-2 text-sm">
                                <input type="checkbox" v-model="talkphoneForm.allow_bad_certificate" />
                                Allow self-signed certificate
                            </label>
                            <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.allow_bad_certificate" class="shrink-0" />
                        </div>
                    </div>
                </section>
                <section class="border-t border-gray-200 pt-4">
                    <h4 class="text-sm font-semibold text-gray-900">Calls</h4>
                    <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <fieldset>
                            <span class="text-sm">Codecs</span>
                            <div class="mt-2 flex items-start gap-2">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div v-for="(codec, index) in talkphoneCodecRows.codecs" :key="codec.value"
                                    class="flex items-center gap-2 rounded-md border border-gray-200 bg-white px-2 py-1.5 text-sm"
                                    @dragover.prevent
                                    @drop="dropTalkphoneCodec(talkphoneForm, 'codecs', index)">
                                    <span draggable="true" class="inline-flex shrink-0 cursor-move text-gray-400"
                                        @dragstart="startTalkphoneCodecDrag('codecs', index, $event)">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                                        </svg>
                                    </span>
                                    <label class="flex flex-1 cursor-pointer items-center gap-2" @click.prevent="toggleTalkphoneCodec(talkphoneForm, 'codecs', codec.value)">
                                        <input type="checkbox" :checked="codec.enabled" class="pointer-events-none" />
                                        {{ codec.label }}
                                    </label>
                                </div>
                            </div>
                            <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.codecs" class="mt-1 shrink-0" />
                            </div>
                            <p class="mt-2 text-xs text-gray-500">Drag to reorder the priority of the codecs.</p>
                        </fieldset>
                        <fieldset>
                            <span class="text-sm">Video codecs</span>
                            <div class="mt-2 flex items-start gap-2">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div v-for="(codec, index) in talkphoneCodecRows.video_codecs" :key="codec.value"
                                    class="flex items-center gap-2 rounded-md border border-gray-200 bg-white px-2 py-1.5 text-sm"
                                    @dragover.prevent
                                    @drop="dropTalkphoneCodec(talkphoneForm, 'video_codecs', index)">
                                    <span draggable="true" class="inline-flex shrink-0 cursor-move text-gray-400"
                                        @dragstart="startTalkphoneCodecDrag('video_codecs', index, $event)">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                                        </svg>
                                    </span>
                                    <label class="flex flex-1 cursor-pointer items-center gap-2" @click.prevent="toggleTalkphoneCodec(talkphoneForm, 'video_codecs', codec.value)">
                                        <input type="checkbox" :checked="codec.enabled" class="pointer-events-none" />
                                        {{ codec.label }}
                                    </label>
                                </div>
                            </div>
                            <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.video_codecs" class="mt-1 shrink-0" />
                            </div>
                            <p class="mt-2 text-xs text-gray-500">Drag to reorder the priority of the codecs. Clear every box for no video.</p>
                        </fieldset>
                    </div>
                </section>
                <section class="border-t border-gray-200 pt-4">
                    <h4 class="text-sm font-semibold text-gray-900">Features</h4>
                    <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <span class="text-sm">Voicemail number</span>
                            <div class="mt-1 flex items-center gap-2">
                                <input v-model="talkphoneForm.voicemail_number" class="block min-w-0 flex-1 rounded-md border-gray-300" :placeholder="talkphoneActiveProfile.voicemail_number" />
                                <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.voicemail_number" class="shrink-0" />
                            </div>
                        </div>
                        <div>
                            <span class="text-sm">Do Not Disturb</span>
                            <div class="mt-1 flex items-center gap-2">
                                <select v-model="talkphoneForm.dnd_mode" class="block min-w-0 flex-1 rounded-md border-gray-300">
                                    <option value="local">On this phone</option>
                                    <option value="server">On the server (API)</option>
                                    <option value="serverCode">On the server (feature codes)</option>
                                </select>
                                <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.dnd_mode" class="shrink-0" />
                            </div>
                        </div>
                        <div v-if="talkphoneServerDnd" class="grid grid-cols-1 gap-4 sm:col-span-2 sm:grid-cols-2">
                            <div>
                                <span class="text-sm">DND on code</span>
                                <div class="mt-1 flex items-center gap-2">
                                    <input v-model="talkphoneForm.dnd_on" class="block min-w-0 flex-1 rounded-md border-gray-300" :placeholder="talkphoneActiveProfile.dnd_on" />
                                    <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.dnd_on" class="shrink-0" />
                                </div>
                            </div>
                            <div>
                                <span class="text-sm">DND off code</span>
                                <div class="mt-1 flex items-center gap-2">
                                    <input v-model="talkphoneForm.dnd_off" class="block min-w-0 flex-1 rounded-md border-gray-300" :placeholder="talkphoneActiveProfile.dnd_off" />
                                    <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.dnd_off" class="shrink-0" />
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                <section class="border-t border-gray-200 pt-4">
                    <div class="flex items-start gap-2">
                        <div class="min-w-0 flex-1">
                            <TalkPhoneSoftkeysEditor
                                :model-value="talkphoneForm.softkeys"
                                hint="Choose a tenant template or edit custom keys. Tick the box to copy the selected keys or template onto existing extensions for this PBX type. Any key shows the Softkeys panel first on the phone."
                                :templates="talkphoneSoftkeyTemplates"
                                :template-uuid="talkphoneForm.softkey_template_uuid"
                                :park-available="!!talkphoneForm.park_code_prefix"
                                :manage-url="routes.talkphone_softkey_templates"
                                show-template-select
                                @update:model-value="talkphoneForm.softkeys = $event"
                                @update:template-uuid="talkphoneForm.softkey_template_uuid = $event">
                                <template #template-action>
                                    <input type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.softkey_template_uuid" class="mt-5 shrink-0" />
                                </template>
                            </TalkPhoneSoftkeysEditor>
                        </div>
                        <input v-if="!talkphoneForm.softkey_template_uuid" type="checkbox" title="Copy to existing extensions" v-model="talkphonePush.softkeys" class="mt-1 shrink-0" />
                    </div>
                </section>
                <div class="flex justify-end gap-3">
                    <button type="button" class="text-sm font-semibold text-gray-700" @click="handleModalClose">Cancel</button>
                    <button type="submit" class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white" :disabled="talkphoneSaving">Save</button>
                </div>
            </form>
        </template>
    </AddEditItemModal>

    <AddEditItemModal :show="showPbxProfilesModal" header="TalkPhone PBX types" :loading="loadingModal"
        customClass="sm:max-w-3xl" @close="handleModalClose">
        <template #modal-body>
            <form class="space-y-4" @submit.prevent="saveTalkPhonePbxProfile">
                <p class="text-sm text-gray-600">These values are copied into an extension when that PBX type is selected. Tick the box at the end of a setting to copy it onto every tenant, then onto the TalkPhone extensions that use this PBX type. The PBX type box also switches those tenants and extensions to this type.</p>
                <div>
                    <span class="text-sm">PBX type</span>
                    <div class="mt-1 flex items-center gap-2">
                        <select v-model="pbxProfileForm.pbx_type" class="block min-w-0 flex-1 rounded-md border-gray-300">
                            <option v-for="(profile, id) in talkphoneProfiles" :key="id" :value="id">{{ profile.label }}</option>
                        </select>
                        <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.pbx_type" class="shrink-0" />
                    </div>
                </div>
                <section>
                    <h4 class="text-sm font-semibold text-gray-900">Connection</h4>
                    <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <span class="text-sm">Transport</span>
                            <div class="mt-1 flex items-center gap-2">
                                <select v-model="pbxProfileForm.transport" class="block min-w-0 flex-1 rounded-md border-gray-300">
                                    <option>WSS</option>
                                    <option>WS</option>
                                    <option>TLS</option>
                                    <option>TCP</option>
                                    <option>UDP</option>
                                </select>
                                <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.transport" class="shrink-0" />
                            </div>
                        </div>
                        <div>
                            <span class="text-sm">Port</span>
                            <div class="mt-1 flex items-center gap-2">
                                <input v-model="pbxProfileForm.port" class="block min-w-0 flex-1 rounded-md border-gray-300" />
                                <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.port" class="shrink-0" />
                            </div>
                        </div>
                        <div>
                            <span class="text-sm">WebSocket path</span>
                            <div class="mt-1 flex items-center gap-2">
                                <input v-model="pbxProfileForm.ws_path" class="block min-w-0 flex-1 rounded-md border-gray-300" />
                                <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.ws_path" class="shrink-0" />
                            </div>
                        </div>
                        <div>
                            <span class="text-sm">Media</span>
                            <div class="mt-1 flex items-center gap-2">
                                <select v-model="pbxProfileForm.media_transport" class="block min-w-0 flex-1 rounded-md border-gray-300">
                                    <option>SRTP</option>
                                    <option>RTP</option>
                                </select>
                                <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.media_transport" class="shrink-0" />
                            </div>
                        </div>
                        <div>
                            <span class="text-sm">Register expiry</span>
                            <div class="mt-1 flex items-center gap-2">
                                <input v-model="pbxProfileForm.register_expires" class="block min-w-0 flex-1 rounded-md border-gray-300" />
                                <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.register_expires" class="shrink-0" />
                            </div>
                        </div>
                        <div class="flex items-center gap-2 self-end pb-2">
                            <label class="flex flex-1 items-center gap-2 text-sm">
                                <input type="checkbox" v-model="pbxProfileForm.allow_bad_certificate" />
                                Allow self-signed certificate
                            </label>
                            <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.allow_bad_certificate" class="shrink-0" />
                        </div>
                    </div>
                </section>
                <section class="border-t border-gray-200 pt-4">
                    <h4 class="text-sm font-semibold text-gray-900">Calls</h4>
                    <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <fieldset>
                            <span class="text-sm">Codecs</span>
                            <div class="mt-2 flex items-start gap-2">
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div v-for="(codec, index) in talkphoneCodecRows.codecs" :key="'profile-audio-' + codec.value"
                                        class="flex items-center gap-2 rounded-md border border-gray-200 bg-white px-2 py-1.5 text-sm"
                                        @dragover.prevent
                                        @drop="dropTalkphoneCodec(pbxProfileForm, 'codecs', index)">
                                        <span draggable="true" class="inline-flex shrink-0 cursor-move text-gray-400"
                                            @dragstart="startTalkphoneCodecDrag('codecs', index, $event)">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                                            </svg>
                                        </span>
                                        <label class="flex flex-1 cursor-pointer items-center gap-2" @click.prevent="toggleTalkphoneCodec(pbxProfileForm, 'codecs', codec.value)">
                                            <input type="checkbox" :checked="codec.enabled" class="pointer-events-none" />
                                            {{ codec.label }}
                                        </label>
                                    </div>
                                </div>
                                <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.codecs" class="mt-1 shrink-0" />
                            </div>
                            <p class="mt-2 text-xs text-gray-500">Drag to reorder the priority of the codecs.</p>
                        </fieldset>
                        <fieldset>
                            <span class="text-sm">Video codecs</span>
                            <div class="mt-2 flex items-start gap-2">
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div v-for="(codec, index) in talkphoneCodecRows.video_codecs" :key="'profile-video-' + codec.value"
                                        class="flex items-center gap-2 rounded-md border border-gray-200 bg-white px-2 py-1.5 text-sm"
                                        @dragover.prevent
                                        @drop="dropTalkphoneCodec(pbxProfileForm, 'video_codecs', index)">
                                        <span draggable="true" class="inline-flex shrink-0 cursor-move text-gray-400"
                                            @dragstart="startTalkphoneCodecDrag('video_codecs', index, $event)">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                                            </svg>
                                        </span>
                                        <label class="flex flex-1 cursor-pointer items-center gap-2" @click.prevent="toggleTalkphoneCodec(pbxProfileForm, 'video_codecs', codec.value)">
                                            <input type="checkbox" :checked="codec.enabled" class="pointer-events-none" />
                                            {{ codec.label }}
                                        </label>
                                    </div>
                                </div>
                                <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.video_codecs" class="mt-1 shrink-0" />
                            </div>
                            <p class="mt-2 text-xs text-gray-500">Drag to reorder the priority of the codecs. Clear every box for no video.</p>
                        </fieldset>
                    </div>
                </section>
                <section class="border-t border-gray-200 pt-4">
                    <h4 class="text-sm font-semibold text-gray-900">Features</h4>
                    <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <span class="text-sm">Voicemail number</span>
                            <div class="mt-1 flex items-center gap-2">
                                <input v-model="pbxProfileForm.voicemail_number" class="block min-w-0 flex-1 rounded-md border-gray-300" />
                                <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.voicemail_number" class="shrink-0" />
                            </div>
                        </div>
                        <div>
                            <span class="text-sm">Do Not Disturb</span>
                            <div class="mt-1 flex items-center gap-2">
                                <select v-model="pbxProfileForm.dnd_mode" class="block min-w-0 flex-1 rounded-md border-gray-300">
                                    <option value="local">On this phone</option>
                                    <option value="server">On the server (API)</option>
                                    <option value="serverCode">On the server (feature codes)</option>
                                </select>
                                <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.dnd_mode" class="shrink-0" />
                            </div>
                        </div>
                        <div>
                            <span class="text-sm">Park dial prefix</span>
                            <div class="mt-1 flex items-center gap-2">
                                <input v-model="pbxProfileForm.park_code_prefix" class="block min-w-0 flex-1 rounded-md border-gray-300" placeholder="* (blank disables park)" />
                                <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.park_code_prefix" class="shrink-0" />
                            </div>
                        </div>
                        <div>
                            <span class="text-sm">Park BLF prefix</span>
                            <div class="mt-1 flex items-center gap-2">
                                <input v-model="pbxProfileForm.park_blf_prefix" class="block min-w-0 flex-1 rounded-md border-gray-300" placeholder="park+* (blank disables lamp)" />
                                <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.park_blf_prefix" class="shrink-0" />
                            </div>
                        </div>
                        <div v-if="pbxProfileServerDnd" class="grid grid-cols-1 gap-4 sm:col-span-2 sm:grid-cols-2">
                            <div>
                                <span class="text-sm">DND on code</span>
                                <div class="mt-1 flex items-center gap-2">
                                    <input v-model="pbxProfileForm.dnd_on" class="block min-w-0 flex-1 rounded-md border-gray-300" />
                                    <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.dnd_on" class="shrink-0" />
                                </div>
                            </div>
                            <div>
                                <span class="text-sm">DND off code</span>
                                <div class="mt-1 flex items-center gap-2">
                                    <input v-model="pbxProfileForm.dnd_off" class="block min-w-0 flex-1 rounded-md border-gray-300" />
                                    <input type="checkbox" title="Copy to all tenants and extensions" v-model="pbxPush.dnd_off" class="shrink-0" />
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                <div class="flex justify-end gap-3">
                    <button type="button" class="text-sm font-semibold text-gray-700" @click="handleModalClose">Cancel</button>
                    <button type="submit" class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white" :disabled="pbxProfileSaving">Save</button>
                </div>
            </form>
        </template>
    </AddEditItemModal>

    <AddEditItemModal :show="showSettingsModal" header="CloudPLAY Admin API Settings" :loading="loadingModal"
        @close="handleModalClose">
        <template #modal-body>
            <UpdateCloudPlaySettingsForm :settings="cloudPlaySettings" :errors="formErrors"
                :is-submitting="settingsFormSubmiting" @submit="handleSettingsRequest" @cancel="handleModalClose" />
        </template>
    </AddEditItemModal>

    <ConfirmationModal :show="showConfirmationModal" @close="showConfirmationModal = false" @confirm="confirmDeleteAction"
        header="Confirm Action" text="Disconnect CloudPLAY for this tenant?"
        confirm-button-label="Disconnect" cancel-button-label="Cancel" :loading="showDeactivateSpinner" />

    <ConfirmationModal :show="showSetupConfirmationModal" @close="cancelSetupAction" @confirm="confirmSetupAction"
        header="Set up CloudPLAY customer"
        text="Create a new CloudPLAY customer or connect an existing one?"
        confirm-button-label="Create New Customer" cancel-button-label="Connect Existing"
        :loading="showConnectSpinner || showCreateSpinner" :color="'blue'" />

    <Notification :show="notificationShow" :type="notificationType" :messages="notificationMessages"
        @update:show="hideNotification" />
</template>

<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import MainLayout from '../Layouts/MainLayout.vue';
import DataTable from './components/general/DataTable.vue';
import TableColumnHeader from './components/general/TableColumnHeader.vue';
import TableField from './components/general/TableField.vue';
import Paginator from './components/general/Paginator.vue';
import AddEditItemModal from './components/modal/AddEditItemModal.vue';
import ConfirmationModal from './components/modal/ConfirmationModal.vue';
import Loading from './components/general/Loading.vue';
import Notification from './components/notifications/Notification.vue';
import Badge from '@generalComponents/Badge.vue';
import CreateCloudPlayCustomerForm from './components/forms/CreateCloudPlayCustomerForm.vue';
import PairCloudPlayCustomerForm from './components/forms/PairCloudPlayCustomerForm.vue';
import UpdateCloudPlaySettingsForm from './components/forms/UpdateCloudPlaySettingsForm.vue';
import UpdateCloudPlayCustomerForm from './components/forms/UpdateCloudPlayCustomerForm.vue';
import { BookOpenIcon, Cog6ToothIcon, PowerIcon, XCircleIcon } from '@heroicons/vue/24/outline';
import TalkPhoneSoftkeysEditor from './components/forms/TalkPhoneSoftkeysEditor.vue';
import { parseTalkPhoneSoftkeys } from './components/forms/talkphoneSoftkeys';

const props = defineProps({
    data: Object,
    routes: Object,
    pagination: Object,
    mobileAppProvider: String,
    permissions: Object,
});

const loading = ref(false);
const loadingModal = ref(false);
const showActivateModal = ref(false);
const showPairModal = ref(false);
const showEditCustomerModal = ref(false);
const showSettingsModal = ref(false);
const showTalkPhoneModal = ref(false);
const showPbxProfilesModal = ref(false);
const pbxProfileSaving = ref(false);
const pbxProfileApplying = ref(false);
const talkphoneSaving = ref(false);
const talkphoneDomainUuid = ref(null);
const talkphoneDomainName = ref('');
const emptyTalkPhoneForm = () => ({
    pbx_type: 'cloudplay_talk',
    transport: '',
    port: '',
    ws_path: '',
    media_transport: '',
    voicemail_number: '',
    dnd_mode: '',
    dnd_on: '',
    dnd_off: '',
    codecs: '',
    video_codecs: '',
    allow_bad_certificate: false,
    register_expires: '',
    softkeys: [],
    softkey_template_uuid: '',
    park_code_prefix: '*',
    park_blf_prefix: 'park+*',
});
const emptyTalkphonePush = () => ({
    pbx_type: false,
    server: false,
    transport: false,
    port: false,
    ws_path: false,
    media_transport: false,
    register_expires: false,
    allow_bad_certificate: false,
    codecs: false,
    video_codecs: false,
    voicemail_number: false,
    dnd_mode: false,
    dnd_on: false,
    dnd_off: false,
    softkeys: false,
    softkey_template_uuid: false,
    park_code_prefix: false,
    park_blf_prefix: false,
});
const talkphoneForm = ref(emptyTalkPhoneForm());
const tenantProfileDrafts = ref({});
const talkphonePush = ref(emptyTalkphonePush());
const tenantPushDrafts = ref({});
const pbxProfileForm = ref(emptyTalkPhoneForm());
const pbxPush = ref(emptyTalkphonePush());
const cloudplayTalkProfile = {
    label: 'CloudPLAY Talk',
    transport: 'WSS',
    port: '7443',
    ws_path: '',
    media_transport: 'SRTP',
    voicemail_number: '*97',
    dnd_mode: 'server',
    dnd_on: '*78',
    dnd_off: '*79',
    codecs: 'opus,G722,PCMU,PCMA',
    video_codecs: 'VP8,H264',
    codec_choices: 'opus,G722,PCMU,PCMA,iLBC',
    video_codec_choices: 'VP8,VP9,H264,AV1',
    allow_bad_certificate: 'false',
    register_expires: '600',
    softkeys: '[]',
    softkey_template_uuid: '',
    park_code_prefix: '*',
    park_blf_prefix: 'park+*',
};
const talkphoneProfiles = ref({
    cloudplay_talk: cloudplayTalkProfile,
    mitel_mx_one: { ...cloudplayTalkProfile, label: 'Mitel MiVoice MX-ONE', park_code_prefix: '', park_blf_prefix: '', transport: 'UDP', port: '5060', media_transport: 'RTP', voicemail_number: '', dnd_mode: 'serverCode', dnd_on: '*27#', dnd_off: '#27#', codecs: 'PCMU,PCMA,G722', video_codecs: 'H264', codec_choices: 'PCMU,PCMA,G722,opus', video_codec_choices: 'H264' },
    mitel_mivoice_business: { ...cloudplayTalkProfile, label: 'Mitel MiVoice Business', park_code_prefix: '', park_blf_prefix: '', transport: 'UDP', port: '5060', media_transport: 'RTP', voicemail_number: '', dnd_mode: 'serverCode', dnd_on: '*5', dnd_off: '#5', codecs: 'PCMU,PCMA,G722', video_codecs: 'H264', codec_choices: 'PCMU,PCMA,G722,opus', video_codec_choices: 'H264' },
    other_sip: { ...cloudplayTalkProfile, label: 'Other SIP Server', dnd_mode: 'local', park_code_prefix: '', park_blf_prefix: '' },
});
const talkphoneSoftkeyTemplates = ref([]);
const talkphoneActiveProfile = computed(() => talkphoneProfiles.value[talkphoneForm.value.pbx_type] || talkphoneProfiles.value.cloudplay_talk);
const talkphoneApplying = ref(false);
const talkphoneCanonicalDndMode = (value) => {
    const mode = String(value ?? '').trim().toLowerCase().replace(/[_-]/g, '');
    if (mode === 'servercode') return 'serverCode';
    if (mode === 'server' || mode === 'api') return 'server';
    return 'local';
};
const talkphoneCanonicalSelect = (key, value) => {
    const current = String(value ?? '').trim();
    if (key === 'dnd_mode') return talkphoneCanonicalDndMode(current);
    return current.toUpperCase();
};
const applyPbxProfile = (type) => {
    const profile = talkphoneProfiles.value[type] || talkphoneProfiles.value.cloudplay_talk;
    pbxProfileApplying.value = true;
    pbxProfileForm.value = {
        pbx_type: type,
        transport: talkphoneCanonicalSelect('transport', profile.transport),
        port: profile.port || '',
        ws_path: profile.ws_path || '',
        media_transport: talkphoneCanonicalSelect('media_transport', profile.media_transport),
        voicemail_number: profile.voicemail_number || '',
        dnd_mode: talkphoneCanonicalSelect('dnd_mode', profile.dnd_mode),
        dnd_on: profile.dnd_on || '',
        dnd_off: profile.dnd_off || '',
        codecs: profile.codecs || '',
        video_codecs: profile.video_codecs || '',
        allow_bad_certificate: ['1', 'true', 'yes', 'on'].includes(String(profile.allow_bad_certificate).toLowerCase()),
        register_expires: profile.register_expires || '',
        park_code_prefix: profile.park_code_prefix ?? '',
        park_blf_prefix: profile.park_blf_prefix ?? '',
    };
    syncTalkphoneCodecRows(pbxProfileForm.value);
    pbxPush.value = emptyTalkphonePush();
    nextTick(() => {
        pbxProfileApplying.value = false;
    });
};
watch(() => pbxProfileForm.value.pbx_type, (next, previous) => {
    if (pbxProfileApplying.value || !next || next === previous) return;
    applyPbxProfile(next);
});
const pbxProfileServerDnd = computed(() => talkphoneCanonicalDndMode(pbxProfileForm.value.dnd_mode) === 'serverCode');
const talkphoneServerDnd = computed(() => {
    const raw = String(talkphoneForm.value.dnd_mode || '').trim();
    if (raw) return talkphoneCanonicalDndMode(raw) === 'serverCode';
    return talkphoneCanonicalDndMode(talkphoneActiveProfile.value.dnd_mode) === 'serverCode';
});
const talkphoneCodecLabels = {
    opus: 'Opus',
    g722: 'G.722',
    pcmu: 'PCMU',
    pcma: 'PCMA',
    ilbc: 'iLBC',
    vp8: 'VP8',
    vp9: 'VP9',
    h264: 'H.264',
    av1: 'AV1',
};
const talkphoneCodecValue = {
    opus: 'opus',
    g722: 'G722',
    pcmu: 'PCMU',
    pcma: 'PCMA',
    ilbc: 'iLBC',
    vp8: 'VP8',
    vp9: 'VP9',
    h264: 'H264',
    av1: 'AV1',
};
const talkphoneCodecCatalog = (field, profile = talkphoneActiveProfile.value) => {
    const choices = field === 'video_codecs'
        ? (profile?.video_codec_choices || 'VP8,VP9,H264,AV1')
        : (profile?.codec_choices || 'opus,G722,PCMU,PCMA,iLBC');
    const rows = [];
    String(choices).split(',').forEach((part) => {
        const value = talkphoneCodecValue[part.trim().toLowerCase()];
        if (!value || rows.some((row) => row.value === value)) return;
        rows.push({ value, label: talkphoneCodecLabels[value.toLowerCase()] || value });
    });
    return rows;
};
const talkphoneCodecFallback = (field, profile = talkphoneActiveProfile.value) => field === 'video_codecs'
    ? profile?.video_codecs
    : profile?.codecs;
const talkphoneParseCodecs = (value, field, profile = talkphoneActiveProfile.value) => {
    const allowed = new Map(talkphoneCodecCatalog(field, profile).map((codec) => [codec.value.toLowerCase(), codec.value]));
    const picked = [];
    String(value || '').split(',').forEach((part) => {
        const canonical = allowed.get(part.trim().toLowerCase());
        if (canonical && !picked.includes(canonical)) picked.push(canonical);
    });
    return picked;
};
const talkphoneDisplayedCodecs = (value, field, profile = talkphoneActiveProfile.value) => {
    if (field === 'video_codecs' && String(value || '').trim().toLowerCase() === 'none') return [];
    const picked = talkphoneParseCodecs(value, field, profile);
    if (picked.length || String(value || '').trim() !== '') return picked.length ? picked : talkphoneParseCodecs(talkphoneCodecFallback(field, profile), field, profile);
    return talkphoneParseCodecs(talkphoneCodecFallback(field, profile), field, profile);
};
const talkphoneCodecRows = ref({ codecs: [], video_codecs: [] });
const talkphoneCodecDrag = ref({ field: null, index: null });
const buildTalkphoneCodecRows = (value, field, profile = talkphoneActiveProfile.value) => {
    const catalog = talkphoneCodecCatalog(field, profile);
    const labels = new Map(catalog.map((codec) => [codec.value.toLowerCase(), codec.label]));
    const selected = talkphoneDisplayedCodecs(value, field, profile);
    const selectedKeys = new Set(selected.map((codec) => codec.toLowerCase()));
    const rows = selected.map((codec) => ({
        value: labels.has(codec.toLowerCase()) ? catalog.find((item) => item.value.toLowerCase() === codec.toLowerCase()).value : codec,
        label: labels.get(codec.toLowerCase()) || codec,
        enabled: true,
    }));
    catalog.forEach((codec) => {
        if (!selectedKeys.has(codec.value.toLowerCase())) {
            rows.push({ value: codec.value, label: codec.label, enabled: false });
        }
    });
    return rows;
};
const syncTalkphoneCodecRows = (form) => {
    const profile = talkphoneProfiles.value[form?.pbx_type] || talkphoneActiveProfile.value;
    talkphoneCodecRows.value = {
        codecs: buildTalkphoneCodecRows(form.codecs, 'codecs', profile),
        video_codecs: buildTalkphoneCodecRows(form.video_codecs, 'video_codecs', profile),
    };
};
const writeTalkphoneCodecField = (form, field) => {
    const enabled = talkphoneCodecRows.value[field].filter((row) => row.enabled).map((row) => row.value);
    form[field] = enabled.length ? enabled.join(',') : (field === 'video_codecs' ? 'none' : form[field]);
};
const toggleTalkphoneCodec = (form, field, codec) => {
    const rows = talkphoneCodecRows.value[field];
    const row = rows.find((item) => item.value.toLowerCase() === codec.toLowerCase());
    if (!row) return;
    const enabledCount = rows.filter((item) => item.enabled).length;
    if (row.enabled && field !== 'video_codecs' && enabledCount === 1) return;
    row.enabled = !row.enabled;
    writeTalkphoneCodecField(form, field);
};
const startTalkphoneCodecDrag = (field, index, event) => {
    talkphoneCodecDrag.value = { field, index };
    if (event?.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(index));
    }
};
const dropTalkphoneCodec = (form, field, index) => {
    const drag = talkphoneCodecDrag.value;
    if (drag.field !== field || drag.index === null || drag.index === index) {
        talkphoneCodecDrag.value = { field: null, index: null };
        return;
    }
    const rows = talkphoneCodecRows.value[field];
    const [item] = rows.splice(drag.index, 1);
    rows.splice(index, 0, item);
    talkphoneCodecDrag.value = { field: null, index: null };
    writeTalkphoneCodecField(form, field);
};
syncTalkphoneCodecRows(talkphoneForm.value);
const tenantFormFromProfile = (type, profile) => ({
    pbx_type: type,
    server: profile.server || '',
    transport: talkphoneCanonicalSelect('transport', profile.transport),
    port: profile.port || '',
    ws_path: profile.ws_path || '',
    media_transport: talkphoneCanonicalSelect('media_transport', profile.media_transport),
    voicemail_number: profile.voicemail_number || '',
    dnd_mode: talkphoneCanonicalSelect('dnd_mode', profile.dnd_mode),
    dnd_on: profile.dnd_on || '',
    dnd_off: profile.dnd_off || '',
    codecs: profile.codecs || '',
    video_codecs: profile.video_codecs || '',
    allow_bad_certificate: ['1', 'true', 'yes', 'on'].includes(String(profile.allow_bad_certificate).toLowerCase()),
    register_expires: profile.register_expires || '',
    softkeys: parseTalkPhoneSoftkeys(profile.softkeys),
    softkey_template_uuid: profile.softkey_template_uuid || '',
    park_code_prefix: profile.park_code_prefix ?? '',
    park_blf_prefix: profile.park_blf_prefix ?? '',
});
const showTenantPbxType = (type) => {
    const profile = tenantProfileDrafts.value[type] || talkphoneProfiles.value[type] || talkphoneProfiles.value.cloudplay_talk;
    talkphoneApplying.value = true;
    talkphoneForm.value = tenantFormFromProfile(type, profile);
    syncTalkphoneCodecRows(talkphoneForm.value);
    nextTick(() => {
        talkphoneApplying.value = false;
    });
};
watch(() => talkphoneForm.value.pbx_type, (next, previous) => {
    if (talkphoneApplying.value || !next || next === previous) return;
    tenantProfileDrafts.value = {
        ...tenantProfileDrafts.value,
        [previous]: { ...talkphoneForm.value, pbx_type: previous },
    };
    tenantPushDrafts.value = {
        ...tenantPushDrafts.value,
        [previous]: { ...talkphonePush.value },
    };
    showTenantPbxType(next);
    talkphonePush.value = { ...emptyTalkphonePush(), ...(tenantPushDrafts.value[next] || {}) };
});
const showConfirmationModal = ref(false);
const showSetupConfirmationModal = ref(false);
const activateFormSubmiting = ref(false);
const pairFormSubmiting = ref(false);
const settingsFormSubmiting = ref(false);
const editCustomerFormSubmiting = ref(false);
const showDeactivateSpinner = ref(false);
const showConnectSpinner = ref(false);
const showCreateSpinner = ref(false);
const confirmDeleteAction = ref(null);
const confirmSetupAction = ref(null);
const cancelSetupAction = ref(null);
const formErrors = ref(null);
const notificationShow = ref(false);
const notificationType = ref(null);
const notificationMessages = ref(null);
const itemOptions = ref({});
const cloudPlayCustomers = ref([]);
const cloudPlaySettings = ref({});
const cloudPlayCustomer = ref({});
const cloudPlayProfiles = ref([]);
const selectedAccount = ref(null);
const syncingPhonebookDomainUuid = ref(null);

const filterData = ref({ search: null });
const sortData = ref({ name: 'domain_name', order: 'asc' });

const handleActivateButtonClick = (itemUuid) => {
    showSetupConfirmationModal.value = true;
    confirmSetupAction.value = () => executeCreateCustomerAction(itemUuid);
    cancelSetupAction.value = () => executePairCustomerAction(itemUuid);
};

const executeCreateCustomerAction = (itemUuid) => {
    showSetupConfirmationModal.value = false;
    formErrors.value = null;
    showActivateModal.value = true;
    loadingModal.value = true;
    getItemOptions(itemUuid);
};

const executePairCustomerAction = (itemUuid) => {
    showSetupConfirmationModal.value = false;
    showPairModal.value = true;
    loadingModal.value = true;
    selectedAccount.value = itemUuid;
    cloudPlayProfiles.value = [];
    getCloudPlayCustomers();
};

const handleDeactivateButtonClick = (uuid) => {
    showConfirmationModal.value = true;
    confirmDeleteAction.value = () => executeDisconnect(uuid);
};

const executeDisconnect = (uuid) => {
    showDeactivateSpinner.value = true;
    axios.post(props.routes.destroy_customer, { domain_uuid: uuid })
        .then((response) => {
            showNotification('success', response.data.messages);
            handleSearchButtonClick();
            handleModalClose();
        })
        .catch(handleFormErrorResponse)
        .finally(() => {
            showDeactivateSpinner.value = false;
        });
};

const handleCreateRequest = (form) => {
    if (!form.domain_uuid) {
        showNotification('error', { server: ['Tenant details are still loading. Wait a moment and try again.'] });
        return;
    }

    formErrors.value = null;
    activateFormSubmiting.value = true;
    axios.post(props.routes.create_customer, form)
        .then((response) => {
            showNotification('success', response.data.messages);
            handleSearchButtonClick();
            handleModalClose();
        })
        .catch(handleFormErrorResponse)
        .finally(() => {
            activateFormSubmiting.value = false;
        });
};

const handlePairRequest = (form) => {
    formErrors.value = null;
    pairFormSubmiting.value = true;
    axios.post(props.routes.pair_customer, form)
        .then((response) => {
            showNotification('success', response.data.messages);
            handleSearchButtonClick();
            handleModalClose();
        })
        .catch(handleFormErrorResponse)
        .finally(() => {
            pairFormSubmiting.value = false;
        });
};

const handleSyncEnterprisePhonebookClick = (domainUuid) => {
    syncingPhonebookDomainUuid.value = domainUuid;
    axios.post(props.routes.sync_enterprise_phonebook, { domain_uuid: domainUuid })
        .then((response) => {
            showNotification('success', response.data.messages);
        })
        .catch((error) => {
            const messages = error.response?.data?.messages;
            if (messages) {
                showNotification('error', messages);
                return;
            }
            handleFormErrorResponse(error);
        })
        .finally(() => {
            syncingPhonebookDomainUuid.value = null;
        });
};

const handleEditCustomerButtonClick = (domainUuid) => {
    formErrors.value = null;
    showEditCustomerModal.value = true;
    loadingModal.value = true;
    cloudPlayProfiles.value = [];
    getCloudPlayCustomer(domainUuid);
    getCloudPlayProfiles(domainUuid);
};

const handleUpdateCustomerRequest = (form) => {
    formErrors.value = null;
    editCustomerFormSubmiting.value = true;
    axios.post(props.routes.update_customer, form)
        .then((response) => {
            showNotification('success', response.data.messages);
            handleSearchButtonClick();
            handleModalClose();
        })
        .catch(handleFormErrorResponse)
        .finally(() => {
            editCustomerFormSubmiting.value = false;
        });
};

const handleSettingsButtonClick = () => {
    showSettingsModal.value = true;
    loadingModal.value = true;
    getCloudPlaySettings();
};

const handleSettingsRequest = (form) => {
    settingsFormSubmiting.value = true;
    axios.post(props.routes.update_settings, form)
        .then((response) => {
            showNotification('success', response.data.messages);
            handleModalClose();
        })
        .catch(handleFormErrorResponse)
        .finally(() => {
            settingsFormSubmiting.value = false;
        });
};

const getItemOptions = (itemUuid) => {
    axios.post(props.routes.item_options, { item_uuid: itemUuid })
        .then((response) => {
            itemOptions.value = response.data;
        })
        .catch(handleFormErrorResponse)
        .finally(() => {
            loadingModal.value = false;
        });
};

const getCloudPlayCustomers = () => {
    axios.post(props.routes.get_all_customers)
        .then((response) => {
            cloudPlayCustomers.value = response.data.customers;
        })
        .catch(handleFormErrorResponse)
        .finally(() => {
            loadingModal.value = false;
        });
};

const getCloudPlayProfiles = (domainUuid) => {
    axios.post(props.routes.get_profiles, { domain_uuid: domainUuid })
        .then((response) => {
            cloudPlayProfiles.value = response.data.profiles;
        })
        .catch(handleFormErrorResponse);
};

const getCloudPlayCustomer = (domainUuid) => {
    axios.post(props.routes.get_customer, { domain_uuid: domainUuid })
        .then((response) => {
            cloudPlayCustomer.value = response.data;
        })
        .catch(handleFormErrorResponse)
        .finally(() => {
            loadingModal.value = false;
        });
};

const getCloudPlaySettings = () => {
    axios.post(props.routes.get_settings)
        .then((response) => {
            cloudPlaySettings.value = response.data;
        })
        .catch(handleFormErrorResponse)
        .finally(() => {
            loadingModal.value = false;
        });
};

const handleSearchButtonClick = () => {
    loading.value = true;
    router.visit(props.routes.current_page, {
        data: { filterData: filterData.value, sortField: sortData.value.name, sortOrder: sortData.value.order },
        preserveScroll: true,
        preserveState: true,
        only: ['data'],
        onSuccess: () => {
            loading.value = false;
        },
    });
};

const handleFiltersReset = () => {
    filterData.value.search = null;
    handleSearchButtonClick();
};

const renderRequestedPage = (page) => {
    loading.value = true;
    router.visit(page, {
        preserveScroll: true,
        preserveState: true,
        only: ['data'],
        onSuccess: () => {
            loading.value = false;
        },
    });
};

const updateTenantProvider = (row, provider) => {
    const previous = row.mobile_app_provider;
    row.mobile_app_provider = provider;
    axios.post(props.routes.update_tenant_provider, {
        domain_uuid: row.domain_uuid,
        provider,
    })
        .then((response) => {
            showNotification('success', response.data.messages);
        })
        .catch((error) => {
            row.mobile_app_provider = previous;
            handleFormErrorResponse(error);
        });
};

const openTalkPhoneSettings = (row) => {
    talkphoneDomainUuid.value = row.domain_uuid;
    talkphoneDomainName.value = row.domain_name || '';
    formErrors.value = null;
    tenantPushDrafts.value = {};
    talkphonePush.value = emptyTalkphonePush();
    showTalkPhoneModal.value = true;
    loadingModal.value = true;
    axios.post(props.routes.get_talkphone_settings, { domain_uuid: row.domain_uuid })
        .then((response) => {
            const saved = response.data.settings || {};
            talkphoneSoftkeyTemplates.value = response.data.softkey_templates || [];
            if (response.data.profiles) {
                talkphoneProfiles.value = response.data.profiles;
            }
            const drafts = {};
            Object.entries(talkphoneProfiles.value).forEach(([type, profile]) => {
                drafts[type] = tenantFormFromProfile(type, profile);
            });
            tenantProfileDrafts.value = drafts;
            tenantPushDrafts.value = {};
            talkphonePush.value = emptyTalkphonePush();
            const pbxType = drafts[saved.pbx_type] ? saved.pbx_type : 'cloudplay_talk';
            showTenantPbxType(pbxType);
        })
        .catch(handleFormErrorResponse)
        .finally(() => {
            loadingModal.value = false;
        });
};

const saveTalkPhoneTenantSettings = () => {
    talkphoneSaving.value = true;
    const type = talkphoneForm.value.pbx_type || 'cloudplay_talk';
    tenantProfileDrafts.value = {
        ...tenantProfileDrafts.value,
        [type]: { ...talkphoneForm.value, pbx_type: type },
    };
    tenantPushDrafts.value = {
        ...tenantPushDrafts.value,
        [type]: { ...talkphonePush.value },
    };
    const profiles = {};
    Object.entries(tenantProfileDrafts.value).forEach(([profileType, draft]) => {
        const settings = { ...draft };
        delete settings.pbx_type;
        settings.allow_bad_certificate = settings.allow_bad_certificate ? 'true' : 'false';
        settings.push = { ...(tenantPushDrafts.value[profileType] || emptyTalkphonePush()) };
        profiles[profileType] = settings;
    });
    axios.post(props.routes.update_talkphone_settings, {
        domain_uuid: talkphoneDomainUuid.value,
        pbx_type: type,
        profiles,
    })
        .then((response) => {
            talkphoneSoftkeyTemplates.value = response.data.softkey_templates || talkphoneSoftkeyTemplates.value;
            showNotification('success', response.data.messages);
            handleSearchButtonClick();
            handleModalClose();
        })
        .catch(handleFormErrorResponse)
        .finally(() => {
            talkphoneSaving.value = false;
        });
};

const openTalkPhonePbxProfiles = () => {
    pbxPush.value = emptyTalkphonePush();
    showPbxProfilesModal.value = true;
    loadingModal.value = true;
    formErrors.value = null;
    axios.post(props.routes.get_talkphone_profiles)
        .then((response) => {
            talkphoneProfiles.value = response.data.profiles || talkphoneProfiles.value;
            const current = pbxProfileForm.value.pbx_type || 'cloudplay_talk';
            applyPbxProfile(talkphoneProfiles.value[current] ? current : 'cloudplay_talk');
        })
        .catch(handleFormErrorResponse)
        .finally(() => {
            loadingModal.value = false;
        });
};

const saveTalkPhonePbxProfile = () => {
    pbxProfileSaving.value = true;
    const settings = { ...pbxProfileForm.value };
    const type = settings.pbx_type;
    delete settings.pbx_type;
    settings.allow_bad_certificate = settings.allow_bad_certificate ? 'true' : 'false';
    settings.push = { ...pbxPush.value };
    axios.post(props.routes.update_talkphone_profile, {
        pbx_type: type,
        settings,
    })
        .then((response) => {
            talkphoneProfiles.value = response.data.profiles || talkphoneProfiles.value;
            applyPbxProfile(type);
            showNotification('success', response.data.messages);
        })
        .catch(handleFormErrorResponse)
        .finally(() => {
            pbxProfileSaving.value = false;
        });
};

const handleModalClose = () => {
    showActivateModal.value = false;
    showPairModal.value = false;
    showEditCustomerModal.value = false;
    showSettingsModal.value = false;
    showTalkPhoneModal.value = false;
    showPbxProfilesModal.value = false;
    tenantPushDrafts.value = {};
    talkphonePush.value = emptyTalkphonePush();
    pbxPush.value = emptyTalkphonePush();
    formErrors.value = null;
};

const handleFormErrorResponse = (error) => {
    if (error?.response?.status === 419) {
        showNotification('error', { request: ['Session expired. Reload the page and try again.'] });
        return;
    }

    if (error?.response) {
        const errors = error.response.data?.errors ?? { server: [error.message || 'Request failed.'] };
        formErrors.value = errors;
        showNotification('error', errors);
        return;
    }

    if (error?.request) {
        showNotification('error', { request: ['No response from server. Check your connection and try again.'] });
        return;
    }

    showNotification('error', { request: [error?.message || 'Request failed.'] });
};

const showNotification = (type, messages) => {
    notificationType.value = type;
    notificationMessages.value = messages;
    notificationShow.value = true;
};

const hideNotification = () => {
    notificationShow.value = false;
};

</script>
