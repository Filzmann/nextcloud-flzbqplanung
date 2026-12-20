import assert from 'node:assert/strict'
import { readFileSync, readdirSync } from 'node:fs'

// Kanonische Quelle fuer Version und Digest des Browser-Pakets ist der gebündelte Vendor-Lock.
const lock = JSON.parse(readFileSync(new URL('../js/shared/flz-shared.lock.json', import.meta.url), 'utf8'))
const vendorLock = JSON.parse(readFileSync(new URL('../vendor/flz-shared/flz-shared.lock.json', import.meta.url), 'utf8'))
const browserLock = vendorLock.packages.browser
assert.strictEqual(lock.component, 'browser')
assert.strictEqual(lock.app_id, 'flzbqplanung')
assert.strictEqual(lock.app_namespace, 'FlzBqPlanning')
assert.strictEqual(lock.packages.browser.name, browserLock.name)
assert.strictEqual(lock.packages.browser.version, browserLock.version, 'Browser-Bundle-Version weicht vom gebündelten Vendor-Lock ab.')
assert.strictEqual(lock.packages.browser.sha256, browserLock.sha256, 'Browser-Bundle-Digest weicht vom gebündelten Vendor-Lock ab.')
const expectedBundleFiles = ['LICENSE', 'api-client.js', 'app-shell.js', 'components.js', 'flz-shared.lock.json', 'l10n.js', 'model.js', 'overlay.js', 'pdfjs-loader.js', 'repository.js', 'tabs.js', 'ui.js'].sort()
assert.deepStrictEqual(readdirSync(new URL('../js/shared', import.meta.url)).sort(), expectedBundleFiles, 'Dateiliste des Browser-Bundles stimmt nicht.')

globalThis.window = globalThis
globalThis.document = {
    documentElement: { dataset: {}, lang: 'de-DE' },
    getElementById(id) {
        if (id === 'smoke-notice') return this._notice ?? null;
        return this.head.children.find(child => child.id === id) ?? null;
    },
    createElement: () => ({ id: '', textContent: '', children: [], append(child) { this.children.push(child) } }),
    querySelectorAll: () => [],
    addEventListener: () => {},
    head: { children: [], appendChild(child) { this.children.push(child) } },
}
globalThis.OC = { generateUrl: (path) => `/index.php${path}`, requestToken: 'smoke-token' }

for (const file of ['api-client.js', 'app-shell.js', 'components.js', 'l10n.js', 'model.js', 'overlay.js', 'pdfjs-loader.js', 'repository.js', 'tabs.js', 'ui.js']) {
    await import(`../js/shared/${file}`)
}

const shared = globalThis.window.OCA?.FlzBqPlanning?.Shared
assert.ok(shared?.api?.ApiClient, 'ApiClient fehlt im Bundle.')
assert.ok(shared?.models?.Model, 'Model fehlt im Bundle.')
assert.ok(shared?.repositories?.Repository, 'Repository fehlt im Bundle.')
assert.ok(shared?.ui?.Notice, 'Notice fehlt im Bundle.')
assert.ok(shared?.ui?.Overlay && shared?.ui?.AdminAccessOverlay, 'Overlay-Primitives fehlen im Bundle.')
assert.equal(typeof shared?.ui?.Tabs, 'function', `Tabs fehlt im Browser-Bundle ${browserLock.version}.`)
assert.ok(shared?.appShell?.css?.includes('.flz-app-shell') && shared.appShell.css.includes('.flz-tabs'), 'appShell-Basis-CSS fehlt im Browser-Bundle.')
assert.ok(shared?.components?.css?.includes('.flz-table') && shared.components.css.includes('.flz-box'), 'components-Basis-CSS (flz-table/flz-box) fehlt im Browser-Bundle.')
assert.ok(shared?.components?.css?.includes('.flz-icon-btn') && shared.components.css.includes('.flz-icon-btn--danger'), 'components-Basis-CSS (flz-icon-btn/flz-icon-btn--danger) fehlt im Browser-Bundle.')
assert.ok(Array.isArray(shared?.components?.icons) && shared.components.icons.includes('delete') && shared.components.icons.includes('rename'), 'components.icons (kanonische icon-*-Namen) fehlt im Browser-Bundle.')
// Modul-Cache (run-js.mjs importiert app-shell.js vor diesem Smoke) — Inject explizit ausfuehren.
shared.appShell.inject()
shared.appShell.inject()
assert.strictEqual(globalThis.document.head.children.filter(child => child.id === 'flz-shared-app-shell-styles').length, 1, 'App-Shell-Styles werden genau einmal injiziert.')
shared.components.inject()
shared.components.inject()
assert.strictEqual(globalThis.document.head.children.filter(child => child.id === 'flz-shared-components-styles').length, 1, 'Components-Styles werden genau einmal injiziert.')
assert.ok(!('LocalBase' in globalThis.window), 'Das Bundle erzeugt weiterhin window.LocalBase.')

const requests = []
globalThis.fetch = async (url, options = {}) => {
    requests.push([url, options])
    return { ok: true, status: 200, text: async () => JSON.stringify({ ok: true }) }
}
const client = new shared.api.ApiClient({ appId: 'flzbqplanung' })
await client.request('/api/state')
assert.strictEqual(requests[0][0], '/index.php/apps/flzbqplanung/api/state')
assert.strictEqual(requests[0][1].headers.requesttoken, 'smoke-token')

class Entry extends shared.models.Model {
    constructor(data) { super(); this.data = data }
    toArray() { return { ...this.data } }
}
assert.strictEqual(JSON.stringify(Entry.get({ id: 1 }).to_array()), JSON.stringify({ id: 1 }))
assert.strictEqual(Entry.get_all([{ id: 1 }, null, { id: 2 }]).length, 2)
assert.strictEqual(Entry.get(null), null)
assert.throws(() => Entry.get({}).save(), /gespeichert/)

const repoCalls = []
const repo = new shared.repositories.Repository({
    request: async (path, options = {}) => { repoCalls.push([path, options]); return { ok: true } },
})
await repo.request('/api/x')
await repo.post('/api/y', { a: 1 })
assert.strictEqual(repo.encode('a b'), 'a%20b')
assert.deepStrictEqual(repoCalls, [
    ['/api/x', {}],
    ['/api/y', { method: 'POST', body: JSON.stringify({ a: 1 }) }],
])

const noticeElement = { className: '', hidden: true, textContent: '' }
globalThis.document._notice = noticeElement
const notice = new shared.ui.Notice('smoke-notice', { baseClass: 'smoke-notice', typeClassPrefix: 'smoke-notice--' })
notice.success('Bereit')
assert.strictEqual(noticeElement.textContent, 'Bereit')
assert.strictEqual(noticeElement.hidden, false)
assert.strictEqual(noticeElement.className, 'smoke-notice smoke-notice--success')
notice.clear()
assert.strictEqual(noticeElement.hidden, true)

shared.ui.injectOverlayStyles()
shared.ui.injectOverlayStyles()
assert.strictEqual(globalThis.document.head.children.filter(child => child.id === 'flz-shared-overlay-styles').length, 1, 'Overlay-Styles werden genau einmal injiziert.')

const makeSmokeTab = (name, panelId, selected) => ({
    id: `smoke-tab-${name}`,
    dataset: {},
    attributes: {
        'aria-controls': panelId,
        'aria-selected': selected ? 'true' : 'false',
        tabindex: selected ? '0' : '-1',
    },
    listeners: {},
    addEventListener(type, callback) { this.listeners[type] = callback },
    setAttribute(name, value) { this.attributes[name] = String(value) },
    getAttribute(name) { return name in this.attributes ? this.attributes[name] : null },
    focus() { this.focused = true },
})
const smokePanels = [{ id: 'smoke-panel-a', hidden: false }, { id: 'smoke-panel-b', hidden: true }]
const smokeTabs = [makeSmokeTab('a', 'smoke-panel-a', true), makeSmokeTab('b', 'smoke-panel-b', false)]
const smokeRoot = {
    querySelectorAll: selector => selector === '[role="tablist"] [role="tab"]' ? smokeTabs : [],
    getElementById: id => smokePanels.find(panel => panel.id === id) ?? null,
}
const smokeChanges = []
const tabsInstance = new shared.ui.Tabs({ root: smokeRoot, onChange: tab => smokeChanges.push(tab.id) })
assert.equal(smokeTabs[0].dataset.flzSharedTabsBound, '1', 'Tabs werden gebunden.')
smokeTabs[1].listeners.click()
assert.strictEqual(smokeTabs[0].attributes['aria-selected'], 'false')
assert.strictEqual(smokeTabs[1].attributes['aria-selected'], 'true')
assert.strictEqual(smokeTabs[1].attributes.tabindex, '0')
assert.strictEqual(smokePanels[0].hidden, true)
assert.strictEqual(smokePanels[1].hidden, false)
assert.deepStrictEqual(smokeChanges, ['smoke-tab-b'])
smokeTabs[1].listeners.keydown({ key: 'ArrowLeft', preventDefault() {} })
assert.strictEqual(smokeTabs[0].attributes['aria-selected'], 'true')
assert.strictEqual(smokeTabs[0].focused, true)
assert.strictEqual(smokePanels[0].hidden, false)
assert.deepStrictEqual(smokeChanges, ['smoke-tab-b', 'smoke-tab-a'])

console.log('Filzmann BQ-Planer shared bundle runtime smoke passed.')
