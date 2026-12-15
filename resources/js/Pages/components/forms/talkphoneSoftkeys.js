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
        if (!item || typeof item !== 'object') continue
        const value = String(item.value ?? item.number ?? item.target ?? '').trim()
        if (!value) continue
        let label = String(item.label ?? '').trim()
        if (!label) label = value
        label = Array.from(label).slice(0, 40).join('')
        const type = String(item.type ?? 'dial').toLowerCase().replace(/[\s_-]+/g, '')
        keys.push({
            label,
            value: Array.from(value).slice(0, 80).join(''),
            type: ['blf', 'presence', 'monitor'].includes(type) ? 'blf' : 'dial',
        })
        if (keys.length >= 32) break
    }
    return keys
}

export function encodeTalkPhoneSoftkeys(keys) {
    return JSON.stringify(parseTalkPhoneSoftkeys(keys))
}
