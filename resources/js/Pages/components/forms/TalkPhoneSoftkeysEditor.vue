<template>
    <div class="space-y-2">
        <h4 class="text-sm font-semibold text-gray-900">{{ $t('Softkeys') }}</h4>
        <p v-if="hint" class="text-xs text-gray-500">{{ hint }}</p>

        <div v-if="showTemplateSelect" class="space-y-1">
            <div class="flex items-center gap-2">
                <div class="min-w-0 flex-1">
                    <label class="block text-xs text-gray-600">{{ $t('Softkey template') }}</label>
                    <select class="mt-1 block w-full rounded-md border-gray-300 text-sm" :value="templateUuid"
                        @change="changeTemplate($event.target.value)">
                        <option value="">{{ $t('Custom softkeys') }}</option>
                        <option v-for="template in templates" :key="template.value" :value="template.value">
                            {{ template.label }}
                        </option>
                        <option v-if="templateUuid && !selectedTemplate" :value="templateUuid">
                            {{ $t('Unavailable template (falls back when missing)') }}
                        </option>
                    </select>
                </div>
                <slot name="template-action" />
            </div>
            <p v-if="templates.length === 0" class="text-xs text-gray-500">
                {{ $t('No softkey templates yet.') }}
                <a :href="manageUrl" class="font-semibold text-indigo-600 hover:text-indigo-500">
                    {{ $t('Create a TalkPhone softkey template') }}
                </a>
            </p>
        </div>

        <div v-if="templateUuid" class="rounded-md border border-gray-200 bg-white p-2">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                    <p v-if="selectedTemplate" class="text-sm font-medium text-gray-900">
                        {{ selectedTemplate.label }}
                    </p>
                    <p v-if="selectedTemplate" class="text-xs text-gray-500">
                        {{ selectedTemplate.description || $t('Using the selected template keys.') }}
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <a v-if="selectedTemplate" :href="`${manageUrl}?edit=${encodeURIComponent(templateUuid)}`"
                        class="text-xs font-semibold text-indigo-600 hover:text-indigo-500">
                        {{ $t('Edit template') }}
                    </a>
                    <button v-if="selectedTemplate" type="button"
                        class="rounded-md border border-gray-300 px-2 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                        @click="useTemplateAsCustom">
                        {{ $t('Edit custom keys') }}
                    </button>
                </div>
            </div>
            <p v-if="selectedTemplate && templateKeys.length === 0" class="mt-2 text-sm text-gray-500">
                {{ $t('This template has no keys. The phone hides this panel.') }}
            </p>
            <ul v-if="templateKeys.length" class="mt-2 space-y-1">
                <li v-for="(key, index) in templateKeys" :key="index"
                    class="flex items-center gap-2 text-sm text-gray-700">
                    <span class="w-5 text-right text-xs text-gray-400">{{ index + 1 }}</span>
                    <span class="min-w-0 flex-1 truncate font-medium">{{ key.label }}</span>
                    <span class="max-w-[10rem] truncate text-xs text-gray-500">{{ key.value }}</span>
                    <span class="rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-600">
                        {{ $t(talkPhoneSoftkeyTypeLabel(key.type)) }}
                    </span>
                </li>
            </ul>
            <p v-if="!selectedTemplate" class="mt-2 text-xs text-amber-700">
                {{ $t('This template is unavailable for the tenant. The phone uses the fallback keys or inherits.') }}
            </p>
        </div>

        <template v-if="!templateUuid || !showTemplateSelect">
            <p v-if="keys.length === 0" class="text-sm text-gray-500">{{ $t('No softkeys. The phone hides this panel.') }}</p>
            <div v-for="(key, index) in keys" :key="index"
                class="grid grid-cols-1 gap-2 rounded-md border border-gray-200 bg-white p-2 sm:grid-cols-12">
                <input class="rounded-md border-gray-300 text-sm sm:col-span-3" :placeholder="$t('Label')"
                    :value="key.label" @input="update(index, 'label', $event.target.value)" />
                <input class="rounded-md border-gray-300 text-sm sm:col-span-3"
                    :placeholder="talkPhoneSoftkeyValueOptional(key.type) ? $t('Optional value') : $t('Number or feature code')"
                    :value="key.value" @input="update(index, 'value', $event.target.value)" />
                <select class="rounded-md border-gray-300 text-sm sm:col-span-4" :value="key.type"
                    @change="update(index, 'type', normalizeTalkPhoneSoftkeyType($event.target.value))">
                    <option v-for="type in TALKPHONE_SOFTKEY_TYPES" :key="type" :value="type"
                        :disabled="type === 'park' && !parkAvailable">
                        {{ $t(TALKPHONE_SOFTKEY_TYPE_LABELS[type]) }}
                    </option>
                </select>
                <div class="flex items-center justify-end gap-1 sm:col-span-2">
                    <button type="button" class="px-2 text-gray-500 disabled:text-gray-300" :disabled="index === 0" @click="move(index, -1)">↑</button>
                    <button type="button" class="px-2 text-gray-500 disabled:text-gray-300" :disabled="index === keys.length - 1" @click="move(index, 1)">↓</button>
                    <button type="button" class="px-2 text-rose-600" @click="remove(index)">×</button>
                </div>
            </div>
            <button type="button" class="text-sm font-semibold text-indigo-600 disabled:text-gray-400" :disabled="keys.length >= 32" @click="add">
                {{ $t('Add softkey') }}
            </button>
        </template>
    </div>
</template>

<script setup>
import { computed } from 'vue'
import {
    TALKPHONE_SOFTKEY_TYPES,
    TALKPHONE_SOFTKEY_TYPE_LABELS,
    normalizeTalkPhoneSoftkeyType,
    parseTalkPhoneSoftkeys,
    talkPhoneSoftkeyTypeLabel,
    talkPhoneSoftkeyValueOptional,
} from './talkphoneSoftkeys'

const props = defineProps({
    modelValue: { type: [Array, String], default: () => [] },
    hint: { type: String, default: '' },
    templates: { type: Array, default: () => [] },
    templateUuid: { type: String, default: '' },
    showTemplateSelect: { type: Boolean, default: false },
    manageUrl: { type: String, default: '/talkphone-softkey-templates' },
    parkAvailable: { type: Boolean, default: true },
})

const emit = defineEmits(['update:modelValue', 'update:templateUuid'])

const keys = computed(() => (
    Array.isArray(props.modelValue)
        ? props.modelValue
        : parseTalkPhoneSoftkeys(props.modelValue)
))

const selectedTemplate = computed(() => (
    props.templates.find((template) => template.value === props.templateUuid) || null
))

const templateKeys = computed(() => (
    Array.isArray(selectedTemplate.value?.keys) ? selectedTemplate.value.keys : []
))

const replace = (next) => emit('update:modelValue', next)

const changeTemplate = (next) => {
    if (next === '' && props.templateUuid && keys.value.length === 0 && templateKeys.value.length) {
        emit('update:modelValue', templateKeys.value.map((key) => ({ ...key })))
    }
    emit('update:templateUuid', next)
}

const useTemplateAsCustom = () => changeTemplate('')

const update = (index, field, value) => {
    replace(keys.value.map((key, i) => (i === index ? { ...key, [field]: value } : key)))
}

const add = () => {
    if (keys.value.length >= 32) return
    replace([...keys.value, { label: '', value: '', type: 'blf' }])
}

const remove = (index) => {
    replace(keys.value.filter((_, i) => i !== index))
}

const move = (index, delta) => {
    const target = index + delta
    if (target < 0 || target >= keys.value.length) return
    const next = keys.value.slice()
    const [row] = next.splice(index, 1)
    next.splice(target, 0, row)
    replace(next)
}
</script>
