<template>
    <AddEditItemModal :show="show" :header="header" :loading="loading" customClass="sm:max-w-3xl" @close="emit('close')">
        <template #modal-body>
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="block text-sm text-gray-700 sm:col-span-2">
                        {{ $t('Name') }}
                        <input v-model="form.name" type="text" maxlength="100" required
                            class="mt-1 block w-full rounded-md border-gray-300 text-sm"
                            :placeholder="$t('Template name')" />
                    </label>
                    <label class="block text-sm text-gray-700 sm:col-span-2">
                        {{ $t('Description') }}
                        <textarea v-model="form.description" rows="2"
                            class="mt-1 block w-full rounded-md border-gray-300 text-sm"></textarea>
                    </label>
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input v-model="form.enabled" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600" />
                        {{ $t('Enabled') }}
                    </label>
                </div>
                <div class="border-t border-gray-200 pt-4">
                    <TalkPhoneSoftkeysEditor v-model="form.keys"
                        :hint="$t('Keys are stored in order, up to 32. Park and retrieve keys use the park slot code such as *5901.')" />
                </div>
                <p v-if="formError" class="text-sm text-rose-600">{{ formError }}</p>
                <div class="flex justify-end gap-3">
                    <button type="button" class="text-sm font-semibold text-gray-700" @click="emit('close')">
                        {{ $t('Cancel') }}
                    </button>
                    <button type="submit" class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white disabled:opacity-50"
                        :disabled="submitting">
                        {{ $t('Save') }}
                    </button>
                </div>
            </form>
        </template>
    </AddEditItemModal>
</template>

<script setup>
import { reactive, ref, watch } from 'vue'
import axios from 'axios'
import AddEditItemModal from '../modal/AddEditItemModal.vue'
import TalkPhoneSoftkeysEditor from './TalkPhoneSoftkeysEditor.vue'
import { parseTalkPhoneSoftkeys } from './talkphoneSoftkeys'

const props = defineProps({
    show: Boolean,
    options: Object,
    loading: Boolean,
    header: String,
    mode: {
        type: String,
        default: 'create',
    },
})

const emit = defineEmits(['close', 'error', 'success', 'refresh-data'])

const form = reactive({
    name: '',
    description: '',
    enabled: true,
    keys: [],
})
const submitting = ref(false)
const formError = ref('')

const resetForm = () => {
    const item = props.options?.item ?? {}
    form.name = item.name ?? ''
    form.description = item.description ?? ''
    form.enabled = item.enabled !== 'false'
    const keys = Array.isArray(item.keys)
        ? item.keys.map((key) => ({
            label: key.key_label ?? '',
            value: key.key_value ?? '',
            type: key.key_type ?? 'dial',
        }))
        : []
    form.keys = parseTalkPhoneSoftkeys(keys)
    formError.value = ''
}

watch(
    () => [props.show, props.loading, props.options],
    () => {
        if (props.show && !props.loading) resetForm()
    },
    { deep: true },
)

const submit = async () => {
    submitting.value = true
    formError.value = ''
    const payload = {
        name: form.name,
        description: form.description,
        enabled: form.enabled ? 'true' : 'false',
        keys: parseTalkPhoneSoftkeys(form.keys).map((key, index) => ({
            key_index: index + 1,
            key_type: key.type,
            key_value: key.value,
            key_label: key.label,
        })),
    }
    try {
        const routes = props.options?.routes ?? {}
        const response = props.mode === 'create'
            ? await axios.post(routes.store_route, payload)
            : await axios.put(routes.update_route, payload)
        emit('success', 'success', response.data.messages)
        emit('refresh-data')
        emit('close')
    } catch (error) {
        if (error?.response?.status === 422 && error.response.data?.errors) {
            formError.value = Object.values(error.response.data.errors).flat()[0] ?? ''
        }
        emit('error', error)
    } finally {
        submitting.value = false
    }
}
</script>
