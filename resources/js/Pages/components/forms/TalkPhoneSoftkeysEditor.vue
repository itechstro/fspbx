<template>
    <div class="space-y-2">
        <h4 class="text-sm font-semibold text-gray-900">{{ $t('Softkeys') }}</h4>
        <p v-if="hint" class="text-xs text-gray-500">{{ hint }}</p>
        <p v-if="keys.length === 0" class="text-sm text-gray-500">{{ $t('No softkeys. The phone hides this panel.') }}</p>
        <div v-for="(key, index) in keys" :key="index" class="grid grid-cols-1 gap-2 rounded-md border border-gray-200 bg-white p-2 sm:grid-cols-12">
            <input class="rounded-md border-gray-300 text-sm sm:col-span-4" :placeholder="$t('Label')"
                :value="key.label" @input="update(index, 'label', $event.target.value)" />
            <input class="rounded-md border-gray-300 text-sm sm:col-span-4" :placeholder="$t('Number')"
                :value="key.value" @input="update(index, 'value', $event.target.value)" />
            <select class="rounded-md border-gray-300 text-sm sm:col-span-2" :value="key.type"
                @change="update(index, 'type', $event.target.value)">
                <option value="blf">BLF</option>
                <option value="dial">{{ $t('Speed dial') }}</option>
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
    </div>
</template>

<script setup>
import { computed } from 'vue'
import { parseTalkPhoneSoftkeys } from './talkphoneSoftkeys'

const props = defineProps({
    modelValue: { type: [Array, String], default: () => [] },
    hint: { type: String, default: '' },
})

const emit = defineEmits(['update:modelValue'])

const keys = computed(() => (
    Array.isArray(props.modelValue)
        ? props.modelValue
        : parseTalkPhoneSoftkeys(props.modelValue)
))

const replace = (next) => emit('update:modelValue', next)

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
