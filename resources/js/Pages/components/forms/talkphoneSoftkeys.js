export const TALKPHONE_SOFTKEY_TYPES = [
    'dial',
    'blf',
    'park',
    'feature',
    'voicemail',
    'dnd',
    'redial',
    'hold',
    'transfer',
    'mute',
    'hangup',
    'dtmf',
]

export const TALKPHONE_SOFTKEY_VALUE_OPTIONAL_TYPES = [
    'voicemail',
    'dnd',
    'redial',
    'hold',
    'mute',
    'hangup',
]

export const TALKPHONE_SOFTKEY_TYPE_LABELS = {
    dial: 'Speed dial',
    blf: 'BLF',
    park: 'Park / retrieve',
    feature: 'Feature code',
    voicemail: 'Voicemail',
    dnd: 'Do Not Disturb',
    redial: 'Redial',
    hold: 'Hold',
    transfer: 'Transfer',
    mute: 'Mute',
    hangup: 'Hang up',
    dtmf: 'Send DTMF',
}

export const TALKPHONE_SOFTKEY_ACTION_LABELS = {
    voicemail: 'Voicemail',
    dnd: 'DND',
    redial: 'Redial',
    hold: 'Hold',
    mute: 'Mute',
    hangup: 'Hang up',
}

export function normalizeTalkPhoneSoftkeyType(raw) {
    const type = String(raw ?? 'dial').toLowerCase().replace(/[\s_-]+/g, '')
    if (['blf', 'presence', 'monitor', 'blfkey', 'busylamp'].includes(type)) return 'blf'
    if (['park', 'parkcall', 'valetpark'].includes(type)) return 'park'
    if (['retrieve', 'retrievepark', 'pickup', 'parkretrieve'].includes(type)) return 'park'
    if (['feature', 'featurecode', 'star', 'code'].includes(type)) return 'feature'
    if (['voicemail', 'vm', 'mailbox', 'checkvoicemail'].includes(type)) return 'voicemail'
    if (['dnd', 'donotdisturb'].includes(type)) return 'dnd'
    if (['redial', 'lastnumber', 'lastnumberredial'].includes(type)) return 'redial'
    if (['hold', 'holdcall'].includes(type)) return 'hold'
    if (['transfer', 'blindtransfer', 'xfer'].includes(type)) return 'transfer'
    if (['mute', 'mutecall'].includes(type)) return 'mute'
    if (['hangup', 'endcall', 'release'].includes(type)) return 'hangup'
    if (['dtmf', 'tone', 'tones', 'senddtmf'].includes(type)) return 'dtmf'
    return 'dial'
}

export function talkPhoneSoftkeyValueOptional(type) {
    return TALKPHONE_SOFTKEY_VALUE_OPTIONAL_TYPES.includes(normalizeTalkPhoneSoftkeyType(type))
}

export function talkPhoneSoftkeyTypeLabel(type) {
    const canonical = normalizeTalkPhoneSoftkeyType(type)
    return TALKPHONE_SOFTKEY_TYPE_LABELS[canonical] ?? canonical
}

export function parkSlotDigits(raw) {
    let value = String(raw ?? '').trim()
    const lt = value.indexOf('<')
    const gt = value.indexOf('>')
    if (lt >= 0 && gt > lt) value = value.slice(lt + 1, gt)
    value = value.toLowerCase()
    if (value.startsWith('sips:')) value = value.slice(5)
    else if (value.startsWith('sip:')) value = value.slice(4)
    const at = value.indexOf('@')
    if (at >= 0) value = value.slice(0, at)
    if (value.startsWith('park+')) value = value.slice(5)
    if (value.startsWith('*')) value = value.slice(1)
    return /^\d{3,6}$/.test(value) ? value : null
}

export function normalizeTalkPhoneSoftkeyItem(item) {
    if (!item || typeof item !== 'object') return null
    const type = normalizeTalkPhoneSoftkeyType(item.type ?? item.key_type ?? 'dial')
    let value = String(item.value ?? item.number ?? item.target ?? item.key_value ?? '').trim()
    if (type === 'park') value = parkSlotDigits(value) ?? value
    if (!value && !talkPhoneSoftkeyValueOptional(type)) return null
    value = Array.from(value).slice(0, 80).join('')
    let label = String(item.label ?? item.key_label ?? '').trim()
    if (!label) label = value || TALKPHONE_SOFTKEY_ACTION_LABELS[type] || type
    label = Array.from(label).slice(0, 40).join('')
    return { label, value, type }
}

export function parseTalkPhoneSoftkeys(raw) {
    let items = raw
    if (typeof raw === 'string') {
        const trimmed = raw.trim()
        if (!trimmed) return []
        try {
            items = JSON.parse(trimmed)
        } catch {
            return []
        }
    }
    if (!Array.isArray(items)) return []

    const keys = []
    for (const item of items) {
        const key = normalizeTalkPhoneSoftkeyItem(item)
        if (!key) continue
        keys.push(key)
        if (keys.length >= 32) break
    }
    return keys
}

export function encodeTalkPhoneSoftkeys(keys) {
    return JSON.stringify(parseTalkPhoneSoftkeys(keys))
}
