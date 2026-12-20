import assert from 'node:assert/strict'

// Smoke fuer js/admin-demo.js: DOM-Events, Confirm-Checkbox schaltet Buttons frei,
// Requests senden confirmed:true mit CSRF-Token, Status ist aria-live.
const listeners = new Map()
const elements = {}
function el(id) {
    if (!elements[id]) {
        elements[id] = {
            id,
            hidden: true,
            disabled: true,
            checked: false,
            textContent: '',
            className: '',
            classList: { add() {} },
            addEventListener(type, callback) { listeners.set(`${id}:${type}`, callback) },
        }
    }
    return elements[id]
}

globalThis.document = {
    addEventListener(type, callback) {
        assert.equal(type, 'DOMContentLoaded')
        callback()
    },
    getElementById: id => el(id),
}
globalThis.OC = {
    requestToken: 'admin-csrf-token',
    generateUrl: value => `/nextcloud${value}`,
}

const requests = []
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    return { ok: true, json: async () => ({ result: { runs: [1, 2], deletedRuns: 2 } }) }
}

await import('../js/admin-demo.js?admin-demo-smoke')

const confirmInstall = el('flz-bq-demo-confirm')
const installButton = el('flz-bq-demo-install')
const confirmCleanup = el('flz-bq-demo-cleanup-confirm')
const cleanupButton = el('flz-bq-demo-cleanup')
const notice = el('flz-bq-demo-notice')
const status = el('flz-bq-demo-status')

assert.equal(installButton.disabled, true, 'Install-Button ist ohne Bestätigung deaktiviert')
confirmInstall.checked = true
await listeners.get('flz-bq-demo-confirm:change')()
assert.equal(installButton.disabled, false, 'Bestätigungs-Checkbox aktiviert den Install-Button')
await listeners.get('flz-bq-demo-install:click')()
assert.equal(requests[0].url, '/nextcloud/apps/flzbqplanung/api/admin/demo-pack/install')
assert.equal(requests[0].options.method, 'POST')
assert.equal(requests[0].options.headers.requesttoken, 'admin-csrf-token')
assert.equal(JSON.parse(requests[0].options.body).confirmed, true)
assert.equal(installButton.disabled, true, 'Button ist nach dem Absenden deaktiviert')
assert.match(notice.textContent, /installiert|angelegt|aktiv/i)
assert.equal(status.textContent, 'Demo-Pack ist aktiv.')

confirmCleanup.checked = true
await listeners.get('flz-bq-demo-cleanup-confirm:change')()
assert.equal(cleanupButton.disabled, false)
await listeners.get('flz-bq-demo-cleanup:click')()
assert.equal(requests[1].url, '/nextcloud/apps/flzbqplanung/api/admin/demo-pack/cleanup')
assert.equal(JSON.parse(requests[1].options.body).confirmed, true)
assert.equal(status.textContent, 'Demo-Pack ist nicht aktiv.')

// Fehlerpfad: HTTP-Fehler landet als generische Meldung im Notice, Button wird wieder freigegeben
globalThis.fetch = async () => ({ ok: false, status: 403, json: async () => ({ error: 'Keine Berechtigung.' }) })
confirmInstall.checked = false
await listeners.get('flz-bq-demo-confirm:change')()
assert.equal(installButton.disabled, true)
confirmInstall.checked = true
await listeners.get('flz-bq-demo-confirm:change')()
await listeners.get('flz-bq-demo-install:click')()
assert.equal(notice.textContent, 'Keine Berechtigung.')
assert.equal(installButton.disabled, false, 'Button wird nach einem Fehler wieder freigegeben')

console.log('admin-demo-smoke passed')
