import assert from 'node:assert/strict'
import { readFile } from 'node:fs/promises'
import { fileURLToPath } from 'node:url'
import path from 'node:path'

const root = path.dirname(path.dirname(fileURLToPath(import.meta.url)))
const template = await readFile(path.join(root, 'templates/index.php'), 'utf8')
const adminTemplate = await readFile(path.join(root, 'templates/admin.php'), 'utf8')
const adminSettingsScript = await readFile(path.join(root, 'js/admin-settings.js'), 'utf8')
const css = await readFile(path.join(root, 'css/style.css'), 'utf8')
const script = await readFile(path.join(root, 'js/main.js'), 'utf8')

assert.match(template, /<main[^>]+aria-labelledby=/)
assert.match(template, /<section[^>]+aria-label=/)
assert.match(template, /data-endpoint=/)
assert.match(template, /max="10"/)
assert.match(template, /keine Warteliste/i)
assert.match(template, /Nachholplätze/)
assert.match(template, /Dozentinnenpool/)
assert.match(template, /Haupt-PFK/)
assert.match(template, /Externe Anfrage erfassen/)
assert.match(template, /targetStatus/)
assert.match(template, /data-proposal-form/)
assert.match(template, /id="bq-proposal-accept"[^>]+data-proposal-accept[^>]+hidden/)
assert.match(template, /Bezeichnung wird automatisch vergeben/)
{
    const createForm = /<form class="bq-card bq-form" data-endpoint="\/api\/runs" data-method="POST">(?:(?!<\/form>)[\s\S])*<\/form>/.exec(template)
    assert.ok(createForm, 'Anlegen-Formular gefunden')
    assert.equal(createForm[0].includes('name="label"'), false, 'Anlegen-Formular ohne manuelles Label-Feld (auto-generiert)')
}
assert.match(script, /data-proposal-accept/)
assert.match(script, /data-year-accept/)
assert.match(script, /\/accept`/)
assert.match(script, /konfliktfrei/)
assert.match(template, /data-year-proposal-form/)
assert.match(template, /id="bq-year-proposal-rows"/)
assert.match(template, /Konflikte\/Status/)
assert.match(template, /Modul bearbeiten/)
assert.match(template, /Durchlauf bearbeiten/)
assert.match(template, /Nach oben/)
assert.match(template, /Nach unten/)
for (const roleField of ['planningRoles[]', 'teachingRoles[]', 'publishingRoles[]', 'pfkPoolRoles[]']) {
    assert.equal(adminTemplate.includes(roleField), true)
    assert.equal(template.includes(roleField), false)
}
assert.match(adminTemplate, /Keine der Rollen erhält automatisch eine andere Berechtigung/)
assert.match(adminTemplate, /flz_organization/)
assert.doesNotMatch(adminTemplate, /LocalBase-Organigramm/)
assert.match(adminSettingsScript, /permission_roles|planningRoles|pfkPoolRoles/)
assert.match(template, /data-pfk-search/)
assert.match(template, /data-pfk-options/)
assert.match(template, /Dozentinnenstatus/)
assert.match(template, /Aktiv bedeutet/)
assert.match(template, /\/api\/lecturers\/<\?php p\(\(string\)\$lecturer\['id'\]\); \?>\/status/)
assert.match(template, /id="bq-calendar-sources"/)
assert.match(template, /data-curriculum-template-form/)
assert.match(template, /name="expectedVersion"/)
assert.match(template, /name="moduleKey\[\]"/)
assert.match(template, /name="moduleTitle\[\]"/)
assert.match(template, /name="moduleMinutes\[\]"/)
assert.match(template, /Änderungen an der Vorlage gelten nur für neue Durchläufe/)
assert.match(template, /Noch nicht terminiert/)
assert.match(template, /\$capabilities\['planning'\]/)
assert.match(template, /\$capabilities\['teaching'\]/)
assert.match(template, /\$capabilities\['publishing'\]/)
assert.match(template, /\$capabilities\['pfkPool'\]/)
assert.match(template, /\$capabilities\['admin'\]/)
assert.match(template, /\$hasRunAccess/)
assert.match(template, /if \(\$hasRunAccess\)/)
assert.match(template, /Terminüberschneidung/)
assert.match(template, /\/api\/runs\/<\?php p\(\(string\)\$run\['id'\]\); \?>\/modules\/<\?php p\(\(string\)\$module\['id'\]\); \?>/)
assert.match(template, /name="bridgeDays"/)
assert.match(template, /role="tablist"/)
for (const tab of ['runs', 'lecturers', 'settings']) {
    assert.match(template, new RegExp(`id="bq-tab-${tab}"[^>]+role="tab"[^>]+aria-controls="bq-panel-${tab}"`))
    assert.match(template, new RegExp(`id="bq-panel-${tab}"[^>]+role="tabpanel"[^>]+aria-labelledby="bq-tab-${tab}"`))
}
assert.ok(template.includes("script(Application::APP_ID, 'shared/tabs')"), 'shared/tabs fehlt in der Vorlage.')
assert.ok(
    template.indexOf("script(Application::APP_ID, 'shared/tabs')") < template.indexOf("script(Application::APP_ID, 'main')"),
    'shared/tabs muss vor main.js geladen werden.',
)
assert.match(css, /overflow-y:\s*auto/)
assert.match(css, /min-height:\s*0/)
assert.match(css, /\.bq-tab\[aria-selected="true"\]/)
assert.match(css, /\.bq-tab:focus-visible/)
assert.match(css, /\.app-horizontal-scroll-proxy\s*\{[^}]*position:\s*sticky[^}]*bottom:\s*0[^}]*overflow-x:\s*auto/s)
assert.match(css, /\.app-horizontal-scroll-proxy\[hidden\]/)
assert.match(script, /className = 'app-horizontal-scroll-proxy'/)
assert.match(script, /ResizeObserver/)
assert.match(script, /proxy\.addEventListener\('scroll'/)
assert.match(script, /target\.addEventListener\('scroll'/)
assert.match(script, /app\.querySelector\?\.\('\.bq-tab-panel:not\(\[hidden\]\) \.bq-table-wrap'\)/)
assert.match(script, /globalThis\.OCA\.FlzBqPlanning\.Shared\.ui\.Tabs/)
assert.match(script, /tabSelector: '\[role="tab"\]\[data-tab-target\]'/)
assert.doesNotMatch(css, /body\s*\{/)
assert.doesNotMatch(script, /window\./)

const listeners = {}
const fire = (type, ev) => { ev.preventDefault = ev.preventDefault || (() => {}); return Promise.all((listeners[type] || []).map(cb => cb(ev))) }
const tabListeners = new Map()
const globalListeners = new Map()
const observed = []
globalThis.addEventListener = (type, callback) => globalListeners.set(type, callback)
globalThis.removeEventListener = (type, callback) => {
    if (globalListeners.get(type) === callback) globalListeners.delete(type)
}
globalThis.ResizeObserver = class {
    constructor(callback) {
        this.callback = callback
        this.disconnected = false
        observed.push(this)
    }
    observe(target) { this.targets = [...(this.targets || []), target] }
    disconnect() { this.disconnected = true }
}
const panels = ['runs', 'lecturers', 'settings'].map((name, index) => ({
    id: `bq-panel-${name}`,
    hidden: index !== 0,
}))
const tabs = ['runs', 'lecturers', 'settings'].map((name, index) => ({
    id: `bq-tab-${name}`,
    dataset: { tabTarget: `bq-panel-${name}` },
    attributes: {
        'aria-selected': index === 0 ? 'true' : 'false',
        tabindex: index === 0 ? '0' : '-1',
    },
    addEventListener(type, callback) {
        tabListeners.set(`${this.id}:${type}`, callback)
    },
    setAttribute(name, value) {
        this.attributes[name] = value
    },
    getAttribute(name) {
        return name === 'aria-controls' ? this.dataset.tabTarget : (this.attributes[name] ?? null)
    },
    focus() {
        this.focused = true
    },
}))
const tableWrap = {
    scrollWidth: 640,
    clientWidth: 320,
    scrollLeft: 12,
    listeners: new Map(),
    addEventListener(type, callback) { this.listeners.set(type, callback) },
    removeEventListener(type, callback) {
        if (this.listeners.get(type) === callback) this.listeners.delete(type)
    },
}
const pfkInput = {
    value: '',
    dataset: { pfkOptions: 'bq-pfk-candidates', pfkStatus: 'bq-pfk-search-status' },
    listeners: new Map(),
    addEventListener(type, callback) { this.listeners.set(type, callback) },
}
const pfkOptions = {
    children: [],
    replaceChildren(...children) { this.children = children },
}
const pfkStatus = { textContent: '' }
const curriculumListeners = new Map()
const createCurriculumRow = name => {
    const controls = {
        up: { disabled: false },
        down: { disabled: false },
        remove: { disabled: false },
    }
    const input = { focus() { this.focused = true } }
    const row = {
        name,
        controls,
        input,
        querySelector(selector) {
            if (selector === '[data-curriculum-move="up"]') return controls.up
            if (selector === '[data-curriculum-move="down"]') return controls.down
            if (selector === '[data-curriculum-remove]') return controls.remove
            if (selector === 'input') return input
            return null
        },
        remove() {
            const index = curriculumModuleRows.rows.indexOf(this)
            if (index >= 0) curriculumModuleRows.rows.splice(index, 1)
        },
        get previousElementSibling() {
            const index = curriculumModuleRows.rows.indexOf(this)
            return index > 0 ? curriculumModuleRows.rows[index - 1] : null
        },
        get nextElementSibling() {
            const index = curriculumModuleRows.rows.indexOf(this)
            return index >= 0 && index < curriculumModuleRows.rows.length - 1 ? curriculumModuleRows.rows[index + 1] : null
        },
    }
    return row
}
const curriculumModuleRows = {
    rows: [],
    querySelectorAll(selector) { return selector === '[data-curriculum-module-row]' ? this.rows : [] },
    append(row) { this.rows.push(row) },
    insertBefore(row, reference) {
        const oldIndex = this.rows.indexOf(row)
        if (oldIndex >= 0) this.rows.splice(oldIndex, 1)
        this.rows.splice(this.rows.indexOf(reference), 0, row)
    },
}
curriculumModuleRows.rows.push(createCurriculumRow('one'), createCurriculumRow('two'))
const addedCurriculumRow = createCurriculumRow('added')
const curriculumModuleTemplate = { content: { firstElementChild: { cloneNode: () => addedCurriculumRow } } }
const addCurriculumModule = { addEventListener(type, callback) { curriculumListeners.set(type, callback) } }
const app = {
    dataset: {},
    children: [],
    append(child) { this.children.push(child) },
    addEventListener(type, callback) {
        ;(listeners[type] = listeners[type] || []).push(callback)
    },
    querySelectorAll(selector) {
        if (selector === '[role="tablist"] [role="tab"][data-tab-target]') return tabs
        if (selector === '[data-pfk-search]') return [pfkInput]
        return []
    },
    querySelector(selector) {
        if (selector === '[data-add-curriculum-module]') return addCurriculumModule
        if (selector.startsWith('#')) return panels.find(panel => panel.id === selector.slice(1)) ?? null
        return selector === '.bq-tab-panel:not([hidden]) .bq-table-wrap' ? tableWrap : null
    },
    // WICHTIG: Ein echtes DOM-Element (main#flzbqplanung-app) hat KEIN getElementById —
    // nur document hat es. Der Mock darf das nicht vorgaukeln (BUG-2-Regression).
}
const feedback = { textContent: '', dataset: {} }
const proposalResult = { textContent: '' }
const proposalAccept = { hidden: true, disabled: false, dataset: {} }
const yearProposalStatus = { textContent: '' }
const yearProposalRows = {
    children: [],
    replaceChildren(...children) { this.children = children },
}
const calendarSources = {
    children: [],
    replaceChildren(...children) { this.children = children },
}
let reloads = 0
const requests = []
globalThis.document = {
    addEventListener(type, callback) {
        assert.equal(type, 'DOMContentLoaded')
        callback()
    },
    getElementById(id) {
        if (id === 'flzbqplanung-app') return app
        if (id === 'bq-feedback') return feedback
        if (id === 'bq-proposal-result') return proposalResult
        if (id === 'bq-proposal-accept') return proposalAccept
        if (id === 'bq-year-proposal-rows') return yearProposalRows
        if (id === 'bq-year-proposal-status') return yearProposalStatus
        if (id === 'bq-calendar-sources') return calendarSources
        if (id === 'bq-curriculum-template-modules') return curriculumModuleRows
        if (id === 'bq-curriculum-module-template') return curriculumModuleTemplate
        if (id === 'bq-pfk-candidates') return pfkOptions
        if (id === 'bq-pfk-search-status') return pfkStatus
        return null
    },
    createElement(tagName) {
        return {
            tagName,
            children: [],
            textContent: '',
            style: {},
            dataset: {},
            listeners: new Map(),
            attributes: new Map(),
            append(...children) { this.children.push(...children) },
            addEventListener(type, callback) { this.listeners.set(type, callback) },
            removeEventListener(type, callback) {
                if (this.listeners.get(type) === callback) this.listeners.delete(type)
            },
            setAttribute(name, value) { this.attributes.set(name, value) },
            remove() { this.removed = true },
        }
    },
}
globalThis.OC = {
    requestToken: 'csrf-token',
    generateUrl: value => `/nextcloud${value}`,
}
globalThis.location = { reload: () => { reloads++ } }
globalThis.FormData = class {
    constructor(form) {
        this.form = form
    }
    entries() {
        return Object.entries(this.form.fields)
    }
    get(name) {
        return this.form.fields[name]
    }
    getAll(name) {
        const value = this.form.fields[name]
        if (value === undefined) return []
        return Array.isArray(value) ? value : [value]
    }
}
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    return { ok: true, json: async () => ({ data: { id: 1 } }) }
}
globalThis.window = globalThis
await import('../js/shared/tabs.js')
assert.equal(typeof globalThis.OCA.FlzBqPlanning.Shared.ui.Tabs, 'function', 'shared.ui.Tabs fehlt im Browser-Bundle.')
await import('../js/main.js')
assert.equal(app.dataset.planningCore, 'ready')
assert.equal(curriculumModuleRows.rows[0].controls.up.disabled, true)
assert.equal(curriculumModuleRows.rows[1].controls.down.disabled, true)
await curriculumListeners.get('click')()
assert.equal(curriculumModuleRows.rows.length, 3)
assert.equal(addedCurriculumRow.input.focused, true)
const curriculumButton = (row, kind) => ({
    dataset: { curriculumMove: kind === 'remove' ? undefined : kind },
    closest(selector) { return selector.includes('curriculum-move') ? this : row },
    matches(selector) { return kind === 'remove' && selector === '[data-curriculum-remove]' },
})
fire('click', { target: curriculumButton(curriculumModuleRows.rows[0], 'down') })
assert.equal(curriculumModuleRows.rows[1].name, 'one')
fire('click', { target: curriculumButton(curriculumModuleRows.rows[1], 'up') })
assert.equal(curriculumModuleRows.rows[0].name, 'one')
fire('click', { target: curriculumButton(addedCurriculumRow, 'remove') })
assert.equal(curriculumModuleRows.rows.includes(addedCurriculumRow), false)
const firstProxy = app.children[0]
assert.equal(firstProxy.hidden, false)
assert.equal(firstProxy.children[0].style.width, '640px')
firstProxy.scrollLeft = 48
firstProxy.listeners.get('scroll')()
assert.equal(tableWrap.scrollLeft, 48)
tableWrap.scrollLeft = 96
tableWrap.listeners.get('scroll')()
assert.equal(firstProxy.scrollLeft, 96)
globalListeners.get('resize')()

tabListeners.get('bq-tab-lecturers:click')({ currentTarget: tabs[1] })
assert.equal(firstProxy.removed, true)
assert.equal(observed[0].disconnected, true)
assert.equal(tabs[0].attributes['aria-selected'], 'false')
assert.equal(tabs[1].attributes['aria-selected'], 'true')
assert.equal(tabs[1].attributes.tabindex, '0')
assert.equal(panels[0].hidden, true)
assert.equal(panels[1].hidden, false)

tabListeners.get('bq-tab-lecturers:keydown')({
    key: 'ArrowRight',
    preventDefault() {},
})
assert.equal(tabs[2].attributes['aria-selected'], 'true')
assert.equal(panels[2].hidden, false)
assert.equal(tabs[2].focused, true)

tabListeners.get('bq-tab-settings:keydown')({
    key: 'Home',
    preventDefault() {},
})
assert.equal(tabs[0].attributes['aria-selected'], 'true')
assert.equal(panels[0].hidden, false)
assert.equal(tabs[0].focused, true)

// Regression BUG 2: Element-Root (main#flzbqplanung-app) ohne getElementById —
// Tabs muessen Panels per querySelector('#id') finden und hidden toggeln.
tabListeners.get('bq-tab-lecturers:click')({ currentTarget: tabs[1] })
assert.equal(tabs[1].attributes['aria-selected'], 'true')
assert.equal(panels[1].hidden, false, 'Panel des ausgewaehlten Tabs muss sichtbar sein (hidden=false)')
assert.equal(panels[0].hidden, true, 'Panel des vorherigen Tabs muss hidden sein')
assert.equal(tabs[0].attributes['aria-selected'], 'false')
// Initialzustand laut Vorlage: genau ein Tab aria-selected="true" (runs), zugehoeriges Panel ohne hidden.
assert.equal(template.match(/aria-selected="true"/g)?.length, 1, 'genau ein initial ausgewaehlter Tab in der Vorlage')
assert.doesNotMatch(template, /id="bq-panel-runs"[^>]*hidden/)

const form = {
    dataset: { endpoint: '/api/runs', method: 'POST' },
    fields: { label: 'BQ 09/26', capacity: '10', reflectionMonthOffsets: '1,3,4' },
    matches: selector => selector === 'form[data-endpoint]',
}
await fire('submit', { target: form, preventDefault() {} })
assert.equal(requests[0].url, '/nextcloud/apps/flzbqplanung/api/runs')
assert.equal(requests[0].options.headers.requesttoken, 'csrf-token')
assert.deepEqual(JSON.parse(requests[0].options.body), {
    label: 'BQ 09/26',
    capacity: 10,
    reflectionMonthOffsets: [1, 3, 4],
})
assert.equal(reloads, 1)

const proposalForm = {
    fields: { proposalMonth: '2026-09' },
    matches: selector => selector === 'form[data-proposal-form]',
}
proposalForm.fields.proposalMonth = 'invalid'
await fire('submit', { target: proposalForm, preventDefault() {} })
assert.equal(proposalResult.textContent, 'Bitte einen gültigen Planungsmonat auswählen.')
proposalForm.fields.proposalMonth = '2026-09'
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    return {
        ok: true,
        json: async () => ({
            data: {
                proposal: { startsOn: '2026-09-04', endsOn: '2026-09-14' },
                calendar: {
                    complete: true,
                    message: 'Kalender geprüft.',
                    sources: [
                        { label: 'Schulferien', status: 'current', complete: true },
                        { label: 'Gesetzliche Feiertage', status: 'current', complete: true },
                        { label: 'BQ-eigene Sperrtage', status: 'current', complete: true },
                    ],
                },
            },
        }),
    }
}
await fire('submit', { target: proposalForm, preventDefault() {} })
assert.equal(requests[1].url, '/nextcloud/apps/flzbqplanung/api/proposals?year=2026&month=9')
assert.match(proposalResult.textContent, /Kalender vollständig geprüft/)
assert.match(proposalResult.textContent, /konfliktfrei/)
assert.match(proposalResult.textContent, /2026-09-04 bis 2026-09-14/)
assert.equal(proposalAccept.hidden, false, 'Accept-Button wird bei Vorschlag sichtbar')
assert.equal(proposalAccept.dataset.year, '2026')
assert.equal(proposalAccept.dataset.month, '9')
// Accept klicken -> signierter POST an accept-Endpunkt, Feedback mit Run-Label
requests.length = 0
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    return { ok: true, status: 201, json: async () => ({ data: { created: true, run: { id: 77, label: 'BQ 2026-09', startsOn: '2026-09-04' } } }) }
}
await fire('click', { target: { closest: sel => (sel.includes('data-proposal-accept') ? proposalAccept : null) }, preventDefault() {} })
assert.equal(requests.length, 1, 'ein POST an den Accept-Endpunkt')
assert.match(requests[0].url, /\/api\/proposals\/2026\/9\/accept$/)
assert.equal(requests[0].options.method, 'POST')
assert.ok(requests[0].options.headers.requesttoken !== undefined || 'requesttoken' in requests[0].options.headers, 'CSRF-Requesttoken mitsenden')
assert.equal(proposalAccept.disabled, true, 'Doppelklick-Schutz: Button direkt deaktiviert')
assert.match(feedback.textContent, /BQ 2026-09/)
assert.match(feedback.textContent, /wurde angelegt/)
assert.equal(calendarSources.children.length, 3)
assert.equal(calendarSources.children[0].textContent, 'Schulferien: vollständig')
assert.equal(calendarSources.children[2].textContent, 'BQ-eigene Sperrtage: vollständig')

globalThis.fetch = async () => ({
    ok: true,
    json: async () => ({ data: { proposal: null, calendar: {
        complete: false,
        message: 'Kalenderquelle nicht vollständig.',
        sources: [
            { label: 'Schulferien', status: 'stale', complete: false },
            { label: 'Gesetzliche Feiertage', status: 'incompatible', complete: false },
            { label: 'BQ-eigene Sperrtage', status: 'unavailable', complete: false },
        ],
    } } }),
})
await fire('submit', { target: proposalForm, preventDefault() {} })
assert.equal(proposalResult.textContent, 'Kalenderquelle nicht vollständig.')
assert.equal(calendarSources.children[0].textContent, 'Schulferien: veraltet, nicht vollständig')
assert.equal(calendarSources.children[1].textContent, 'Gesetzliche Feiertage: inkompatibel, nicht verwendbar')
assert.equal(calendarSources.children[2].textContent, 'BQ-eigene Sperrtage: nicht verfügbar')
globalThis.fetch = async () => { throw new Error('Kalender offline') }
await fire('submit', { target: proposalForm, preventDefault() {} })
assert.equal(proposalResult.textContent, 'Kalender offline')

const yearForm = {
    fields: { proposalYear: '2026' },
    matches: selector => selector === 'form[data-year-proposal-form]',
}
yearForm.fields.proposalYear = '1999'
await fire('submit', { target: yearForm, preventDefault() {} })
assert.equal(yearProposalStatus.textContent, 'Bitte ein gültiges Planungsjahr zwischen 2000 und 2200 eingeben.')
yearForm.fields.proposalYear = '2026'
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    return {
        ok: true,
        json: async () => ({ data: [
            { month: 1, proposal: { startsOn: '2026-01-02', endsOn: '2026-01-12', rejectedCandidates: [] }, calendar: { complete: true, message: 'Kalender geprüft.' } },
            { month: 2, proposal: null, calendar: { complete: true, message: 'Kalender geprüft.' }, error: 'Kein konfliktfreier Termin.' },
        ] }),
    }
}
await fire('submit', { target: yearForm, preventDefault() {} })
assert.equal(requests[requests.length - 1].url, '/nextcloud/apps/flzbqplanung/api/proposals/year?year=2026')
assert.equal(yearProposalRows.children.length, 2)
assert.equal(yearProposalRows.children[0].children[0].textContent, 'Januar')
assert.equal(yearProposalRows.children[0].children[1].textContent, '2026-01-02 bis 2026-01-12')
assert.match(yearProposalRows.children[0].children[2].textContent, /keine verworfenen Starttermine/i)
assert.equal(yearProposalRows.children[1].children[1].textContent, 'Kein automatischer Vorschlag')
assert.equal(yearProposalRows.children[1].children[2].textContent, 'Kein konfliktfreier Termin.')
globalThis.fetch = async () => { throw new Error('Jahresvorschau offline') }
await fire('submit', { target: yearForm, preventDefault() {} })
assert.equal(yearProposalStatus.textContent, 'Jahresvorschau offline')

globalThis.fetch = async () => ({ ok: false, json: async () => ({ error: 'Ungültige Planung' }) })
await fire('submit', { target: form, preventDefault() {} })
assert.equal(feedback.textContent, 'Ungültige Planung')
assert.equal(feedback.dataset.state, 'error')

const moveForm = {
    dataset: { endpoint: '/api/runs/1/modules/reorder', method: 'POST' },
    fields: { version: '4', moduleId: '3', direction: 'up' },
    matches: selector => selector === 'form[data-endpoint]',
}
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    return { ok: true, json: async () => ({ data: [] }) }
}
await fire('submit', { target: moveForm, preventDefault() {} })
const moveRequest = requests.at(-1)
assert.equal(moveRequest.url, '/nextcloud/apps/flzbqplanung/api/runs/1/modules/reorder')
assert.deepEqual(JSON.parse(moveRequest.options.body), { version: 4, moduleId: 3, direction: 'up' })

const bridgeDaysForm = {
    dataset: { endpoint: '/api/settings/planning', method: 'POST' },
    fields: { bridgeDays: '2026-12-24, ,2026-12-31', workdayCount: '7' },
    matches: selector => selector === 'form[data-endpoint]',
}
await fire('submit', { target: bridgeDaysForm, preventDefault() {} })
assert.deepEqual(JSON.parse(requests.at(-1).options.body), {
    bridgeDays: ['2026-12-24', '2026-12-31'],
    workdayCount: 7,
})

pfkInput.value = ' beta '
globalThis.fetch = async url => {
    requests.push({ url })
    return {
        ok: true,
        json: async () => ({ data: [
            { uid: 'pfk-a', displayName: 'PFK Alpha' },
            { uid: 'pfk-b', displayName: 'pfk-b' },
        ] }),
    }
}
await pfkInput.listeners.get('input')()
assert.equal(requests.at(-1).url, '/nextcloud/apps/flzbqplanung/api/internal-pfk-members?search=beta')
assert.equal(pfkOptions.children.length, 2)
assert.equal(pfkOptions.children[0].value, 'pfk-a')
assert.equal(pfkOptions.children[0].label, 'PFK Alpha (pfk-a)')
assert.equal(pfkOptions.children[1].label, 'pfk-b')
assert.match(pfkStatus.textContent, /2 passende/)

globalThis.fetch = async () => ({ ok: true, json: async () => ({ data: [] }) })
await pfkInput.listeners.get('focus')()
assert.equal(pfkOptions.children.length, 0)
assert.match(pfkStatus.textContent, /Keine passenden/)

globalThis.fetch = async () => ({ ok: false, json: async () => ({ error: 'PFK-Gruppe fehlt' }) })
await pfkInput.listeners.get('input')()
assert.equal(pfkOptions.children.length, 0)
assert.equal(pfkStatus.textContent, 'PFK-Gruppe fehlt')

const curriculumForm = {
    dataset: { endpoint: '/api/curriculum-template', method: 'PUT' },
    fields: {
        title: 'Basisqualifizierung',
        expectedVersion: '2',
        'moduleKey[]': ['grundlagen', 'recht'],
        'moduleTitle[]': ['Grundlagen', 'Recht'],
        'moduleMinutes[]': ['120', '90'],
    },
    matches: selector => selector === 'form[data-endpoint]' || selector === 'form[data-curriculum-template-form]',
}
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    return { ok: true, json: async () => ({ data: { version: 3 } }) }
}
await fire('submit', { target: curriculumForm, preventDefault() {} })
assert.equal(requests.at(-1).url, '/nextcloud/apps/flzbqplanung/api/curriculum-template')
assert.deepEqual(JSON.parse(requests.at(-1).options.body), {
    title: 'Basisqualifizierung',
    expectedVersion: 2,
    modules: [
        { moduleKey: 'grundlagen', title: 'Grundlagen', minutes: 120 },
        { moduleKey: 'recht', title: 'Recht', minutes: 90 },
    ],
})

// Regression BUG 1: response.json() darf bei nicht-JSON-Body (polluted/empty, z. B.
// PHP-Warning an JSON angehaengt oder leere 400-Antwort) keine rohe V8-SyntaxError-
// Meldung ins UI schreiben, sondern eine verstaendliche Fehlermeldung mit HTTP-Status.
globalThis.fetch = async () => ({
    ok: false,
    status: 400,
    json: async () => { throw new SyntaxError('Unexpected non-whitespace character after JSON at position 4 (line 1 column 5)') },
})
await fire('submit', { target: curriculumForm, preventDefault() {} })
assert.equal(feedback.dataset.state, 'error')
assert.match(feedback.textContent, /HTTP 400/)
assert.ok(!feedback.textContent.includes('Unexpected non-whitespace'), 'rohe V8-SyntaxError-Meldung darf nicht im UI landen')
globalThis.fetch = async () => ({
    ok: false,
    status: 400,
    json: async () => { throw new SyntaxError('Unexpected end of JSON input') },
})
await fire('submit', { target: curriculumForm, preventDefault() {} })
assert.match(feedback.textContent, /nicht lesbar/)
assert.match(feedback.textContent, /HTTP 400/)

await import('./admin-access-smoke.mjs')
await import('./shared-bundle-runtime-smoke.mjs')
await import('./admin-settings-smoke.mjs')

console.log('Filzmann BQ-Planer JavaScript/UI contracts passed')

// IBF-Planungstab (ibf-wp-sync-v1): Tab-Accessibility-Vertrag + Panel-Marker.
assert.match(template, /id="bq-tab-ibf"[^>]+role="tab" aria-controls="bq-panel-ibf"/)
assert.match(template, /id="bq-panel-ibf"[^>]+role="tabpanel" aria-labelledby="bq-tab-ibf"/)
assert.match(template, /data-tab-target="bq-panel-ibf"/)
assert.match(template, /data-ibf-status/)
assert.match(template, /data-ibf-pull/)
assert.match(template, /\/api\/ibf\/sync\/pull/)
assert.match(template, /\/api\/ibf\/anmeldungen\//)
assert.match(template, /IBF-Fortbildungen/)
const ibfScript = await readFile(path.join(root, 'js/ibf.js'), 'utf8')
assert.match(ibfScript, /data-ibf-status/)
assert.match(ibfScript, /data-ibf-pull/)
// Pull-Button: JSON-Antwort mit Anzahlen im sichtbaren Feedback (Vertrag §11).
assert.match(ibfScript, /response\.json\(\)|await response\.json\(\)/)
assert.match(ibfScript, /Vollabgleich abgeschlossen: \{fb\} Fortbildungen, \{an\} Anmeldungen synchronisiert\./)
assert.match(ibfScript, /Vollabgleich fehlgeschlagen \(\{error\}\)/)
assert.match(ibfScript, /data\.fortbildungen \?\? 0/)
assert.match(ibfScript, /data\.anmeldungen \?\? 0/)
// Fortbildungs-Stammdatenpflege: Formular + Bearbeiten + Terminblöcke.
assert.match(ibfScript, /data-ibf-fortbildung-form/)
assert.match(ibfScript, /data-ibf-edit/)
assert.match(ibfScript, /data-ibf-termin-add/)
assert.match(ibfScript, /data-ibf-termin-remove/)
assert.match(ibfScript, /\/api\/ibf\/fortbildungen\//)
assert.match(ibfScript, /kurzbeschreibung/)
assert.match(ibfScript, /Bitte einen Titel eingeben\./)
assert.match(ibfScript, /Fortbildung gespeichert und an WordPress gemeldet\./)
// Template: Formular-Card mit ARIA/Labels + Bearbeiten-Buttons + Daten-Attribute.
assert.match(template, /data-ibf-fortbildung-form/)
assert.match(template, /data-endpoint="\/api\/ibf\/fortbildungen"/)
assert.match(template, /data-ibf-edit/)
assert.match(template, /data-ibf-termin-add/)
assert.match(template, /name="title"[^>]+required/)
assert.match(template, /name="kurzbeschreibung"/)
assert.match(template, /<input type="number"[^>]+name="kapazitaet"[^>]+min="0"/)
assert.match(template, /<input type="date"[^>]+name="anmeldeschluss"/)
assert.match(template, /data-ibf-termine/)
assert.match(template, /id="bq-ibf-form-status"[^>]+role="status"/)
assert.match(template, /data-kurzbeschreibung=/)
assert.match(template, /data-termine=/)
assert.match(template, /aria-label="<\?php p\(\$l->t\('Fortbildung anlegen\/bearbeiten'\)\); \?>"/)
console.log('IBF tab contracts passed')

/* ---------- Verhaltens-Tests: js/ibf.js mit Mini-DOM-Stub (Terminblöcke + RTE) ---------- */
class MiniText {
    constructor(text) { this.text = text; this.parent = null }
    get textContent() { return this.text }
}
class MiniEl {
    constructor(tag) {
        this.tagName = String(tag).toUpperCase()
        this.children = []
        this.attributes = {}
        this.parent = null
        this.listeners = {}
        this.dataset = {}
        this.className = ''
        this.value = ''
        this.checked = false
        this.disabled = false
        this.focused = false
        this._text = ''
    }
    setAttribute(k, v) {
        this.attributes[k] = String(v)
        if (k === 'class') this.className = String(v)
        if (k === 'id') this.id = String(v)
        if (k.startsWith('data-')) this.dataset[k.slice(5).replace(/-([a-z])/g, (_, c) => c.toUpperCase())] = String(v)
    }
    getAttribute(k) { return k in this.attributes ? this.attributes[k] : null }
    appendChild(c) { c.parent = this; this.children.push(c); return c }
    remove() { if (this.parent) { const i = this.parent.children.indexOf(this); if (i >= 0) this.parent.children.splice(i, 1); this.parent = null } }
    get lastElementChild() { return this.children.filter(c => c instanceof MiniEl).pop() || null }
    set innerHTML(html) {
        this.children = []
        const stack = [this]
        const re = /<\/?[a-zA-Z][^>]*>|[^<]+/g
        let m
        while ((m = re.exec(html)) !== null) {
            const tok = m[0]
            if (tok.startsWith('</')) { if (stack.length > 1) stack.pop(); continue }
            if (tok.startsWith('<')) {
                const tagM = /^<([a-zA-Z0-9]+)([\s\S]*?)\/?>$/.exec(tok)
                if (!tagM) continue
                const el = new MiniEl(tagM[1])
                const attrRe = /([\w-]+)(?:\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s>]+)))?/g
                let a
                while ((a = attrRe.exec(tagM[2])) !== null) el.setAttribute(a[1], a[2] ?? a[3] ?? a[4] ?? '')
                stack[stack.length - 1].appendChild(el)
                if (!/\/>$/.test(tok) && !['input', 'br', 'img', 'hr'].includes(el.tagName.toLowerCase())) stack.push(el)
                continue
            }
            stack[stack.length - 1].appendChild(new MiniText(tok))
        }
    }
    get innerHTML() { return this.children.map(c => c instanceof MiniText ? c.text : c.outerHTML).join('') }
    get outerHTML() {
        const attrs = Object.entries(this.attributes).map(([k, v]) => v === '' ? k : `${k}="${v}"`).join(' ')
        return `<${this.tagName.toLowerCase()}${attrs ? ' ' + attrs : ''}>${this.innerHTML}</${this.tagName.toLowerCase()}>`
    }
    set textContent(t) { this._text = String(t); this.children = [] }
    get textContent() { return this._text + this.children.map(c => c.textContent).join('') }
    _walk(fn) { for (const c of this.children) { if (c instanceof MiniEl) { fn(c); c._walk(fn) } } }
    matches(sel) {
        const attrs = sel.match(/\[[a-zA-Z-]+(?:=(?:"[^"]*"|'[^']*'))?\]/g) || []
        let rest = sel
        for (const a of attrs) rest = rest.split(a).join('')
        const attrOk = attrs.every(a => {
            const m = /^\[([a-zA-Z-]+)(?:=(?:"([^"]*)"|'([^']*)'))?\]$/.exec(a)
            if (!m) return false
            if (m[2] !== undefined || m[3] !== undefined) return this.attributes[m[1]] === (m[2] ?? m[3])
            return m[1] in this.attributes
        })
        const tokens = rest.match(/[#.]?[\w-]+/g) || []
        const restOk = tokens.every(tok => {
            if (tok.startsWith('#')) return this.id === tok.slice(1)
            if (tok.startsWith('.')) return this.className.split(/\s+/).includes(tok.slice(1))
            return this.tagName === tok.toUpperCase()
        })
        return attrOk && restOk
    }
    closest(sel) { let n = this; while (n) { if (n instanceof MiniEl && n.matches(sel)) return n; n = n.parent } return null }
    querySelectorAll(sel) { const out = []; this._walk(n => { if (n.matches(sel)) out.push(n) }); return out }
    querySelector(sel) { return this.querySelectorAll(sel)[0] || null }
    hasAttribute(k) { return k in this.attributes }
    addEventListener(type, fn) { (this.listeners[type] = this.listeners[type] || []).push(fn) }
    dispatch(type, props = {}) {
        const event = { target: this, preventDefault() {}, ...props }
        let n = this
        while (n) { (n.listeners[type] || []).slice().forEach(fn => fn(event)); n = n.parent }
        return event
    }
    click() { return this.dispatch('click') }
    focus() { this.focused = true }
    reset() { this._walk(n => { n.value = ''; n.checked = false }) }
}
const miniEl = (tag, attrs = {}, children = []) => {
    const el = new MiniEl(tag)
    for (const [k, v] of Object.entries(attrs)) el.setAttribute(k, v)
    for (const c of children) el.appendChild(c)
    return el
}
const miniDocument = () => {
    const rootEl = new MiniEl('html')
    return {
        readyState: 'complete',
        root: rootEl,
        execCalls: [],
        createElement: t => new MiniEl(t),
        getElementById(id) { let found = null; rootEl._walk(n => { if (n.id === id) found = n }); return found },
        querySelector(s) { return rootEl.querySelector(s) },
        querySelectorAll(s) { return rootEl.querySelectorAll(s) },
        addEventListener() {},
        execCommand(cmd, _ui, val) { this.execCalls.push([cmd, val]); return true },
    }
}
const buildIbfFixture = () => {
    const doc = miniDocument()
    const feedback = miniEl('span', { id: 'bq-feedback' })
    const formStatus = miniEl('span', { id: 'bq-ibf-form-status' })
    const pullStatus = miniEl('span', { id: 'bq-ibf-pull-status' })
    const title = miniEl('input', { type: 'text', name: 'title', required: '' })
    const rteHidden = miniEl('input', { type: 'hidden', name: 'kurzbeschreibung' })
    const rte = miniEl('div', { id: 'bq-ibf-fb-kurzbeschreibung', 'data-ibf-rte': '', contenteditable: 'true', role: 'textbox', 'aria-multiline': 'true' })
    const tbBold = miniEl('button', { type: 'button', 'data-ibf-rte-cmd': 'bold' })
    const tbItalic = miniEl('button', { type: 'button', 'data-ibf-rte-cmd': 'italic' })
    const tbList = miniEl('button', { type: 'button', 'data-ibf-rte-cmd': 'insertUnorderedList' })
    const tbLink = miniEl('button', { type: 'button', 'data-ibf-rte-link': '' })
    const toolbar = miniEl('div', { role: 'toolbar' }, [tbBold, tbItalic, tbList, tbLink])
    const termineBox = miniEl('div', { 'data-ibf-termine': '' })
    const addBtn = miniEl('button', { type: 'button', 'data-ibf-termin-add': '' })
    const resetBtn = miniEl('button', { type: 'button', 'data-ibf-form-reset': '' })
    const ort = miniEl('input', { type: 'text', name: 'ort' })
    const zielgruppe = miniEl('input', { type: 'text', name: 'zielgruppe' })
    const kap = miniEl('input', { type: 'number', name: 'kapazitaet', value: '0' })
    const schluss = miniEl('input', { type: 'date', name: 'anmeldeschluss' })
    const sichtbar = miniEl('input', { type: 'checkbox', name: 'sichtbar', value: '1' })
    const form = miniEl('form', { id: 'bq-ibf-fortbildung-form', 'data-ibf-fortbildung-form': '', 'data-endpoint': '/api/ibf/fortbildungen', 'data-method': 'POST' }, [title, toolbar, rte, rteHidden, ort, zielgruppe, kap, schluss, sichtbar, termineBox, addBtn, resetBtn])
    const app = miniEl('div', { id: 'flzbqplanung-app' }, [feedback, form, formStatus, pullStatus])
    doc.root.appendChild(app)
    return { doc, app, form, formStatus, termineBox, addBtn, rte, rteHidden, tbBold, tbItalic, tbList, tbLink, title }
}
const loadIbf = (doc, fetchCalls, oc, fetchImpl) => {
    const respond = fetchImpl || (async () => ({ ok: true, status: 200, json: async () => ({ ok: true, sync: { ok: true } }) }))
    const fetchStub = async (url, opts = {}) => {
        fetchCalls.push({ url, opts })
        return respond(url, opts)
    }
    class FormDataStub {
        constructor(formEl) {
            this.map = new Map()
            formEl._walk(n => {
                const name = n.getAttribute('name')
                if (name && ['INPUT', 'SELECT', 'TEXTAREA'].includes(n.tagName)) {
                    if (!this.map.has(name)) this.map.set(name, [])
                    this.map.get(name).push(n.tagName === 'INPUT' && n.getAttribute('type') === 'checkbox' ? (n.checked ? n.value : null) : n.value)
                }
            })
        }
        get(k) { const v = (this.map.get(k) || []).filter(x => x !== null); return v[0] ?? null }
        getAll(k) { return (this.map.get(k) || []).filter(x => x !== null) }
    }
    const t = (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)
    const run = new Function('document', 't', 'OC', 'fetch', 'FormData', ibfScript)
    run(doc, t, oc, fetchStub, FormDataStub)
}

// Template-Marker RTE + Layout (Vertrag: bestehende IDs/Labels unverändert).
assert.match(template, /contenteditable="true"/)
assert.match(template, /data-ibf-rte\b/)
assert.match(template, /data-ibf-rte-cmd="bold"/)
assert.match(template, /data-ibf-rte-cmd="italic"/)
assert.match(template, /data-ibf-rte-cmd="insertUnorderedList"/)
assert.match(template, /data-ibf-rte-link/)
assert.match(template, /<input type="hidden"[^>]+name="kurzbeschreibung"/)
assert.match(template, /role="toolbar"/)
assert.match(template, /class="[^"]*bq-ibf-field-full/)
assert.match(css, /#bq-ibf-fortbildung-form\s*\{[^}]*display:\s*grid/s)
assert.match(css, /\.bq-ibf-field-full\s*\{[^}]*grid-column:\s*1\s*\/\s*-1/s)
// Semantische Gruppen: fieldset/legend je Gruppe, volle Breite, Rahmendaten kompakt.
assert.equal((template.match(/class="bq-ibf-group"/g) || []).length, 3, 'drei Gruppen-fieldsets (Allgemein/Rahmendaten/Terminblöcke)')
assert.match(template, /<legend><\?php p\(\$l->t\('Allgemein'\)\); \?><\/legend>/)
assert.match(template, /<legend><\?php p\(\$l->t\('Rahmendaten'\)\); \?><\/legend>/)
assert.match(template, /<legend><\?php p\(\$l->t\('Terminblöcke'\)\); \?><\/legend>/)
assert.match(template, /class="bq-ibf-rahmendaten">[\s\S]*name="ort"[\s\S]*name="zielgruppe"[\s\S]*name="kapazitaet"[\s\S]*name="anmeldeschluss"[\s\S]*name="sichtbar"/, 'Rahmendaten-Gruppe enthält Ort/Zielgruppe/Kapazität/Anmeldeschluss/Sichtbar')
assert.match(template, /class="bq-ibf-field-full"><label for="bq-ibf-fb-title"/, 'Titel volle Breite via Klasse')
assert.match(template, /class="bq-ibf-field-full"><label for="bq-ibf-fb-kurzbeschreibung"/, 'RTE volle Breite via Klasse')
assert.match(template, /bq-ibf-rte-toolbar[\s\S]*data-ibf-rte\b[\s\S]*<\/span>[\s\S]*contenteditable="true"/, 'Toolbar über der Editorflaeche')
assert.match(template, /class="bq-ibf-field-full bq-ibf-actions">[\s\S]*data-ibf-form-reset/, 'Aktionszeile volle Breite unten')
assert.match(css, /\.bq-ibf-rahmendaten\s*\{[^}]*display:\s*grid/s)
assert.match(css, /\.bq-ibf-termin-row\s*\{[^}]*flex-wrap:\s*nowrap/s)
assert.match(css, /@media \(max-width: 700px\)[\s\S]*\.bq-ibf-termin-row\s*\{[^}]*flex-wrap:\s*wrap/s)

{
    const fetchCalls = []
    const fx = buildIbfFixture()
    loadIbf(fx.doc, fetchCalls)
    // Terminblock-Button: Klick -> neue Zeile; Entfernen bis minimum 1.
    assert.equal(fx.termineBox.querySelectorAll('[data-ibf-termin-row]').length, 1, 'initial genau eine Termin-Zeile')
    fx.addBtn.click()
    assert.equal(fx.termineBox.querySelectorAll('[data-ibf-termin-row]').length, 2, 'Klick auf "Terminblock hinzufügen" fügt Zeile hinzu')
    {
        const row = fx.termineBox.querySelectorAll('[data-ibf-termin-row]')[1]
        assert.ok(row.querySelector('input[type="date"][name="termin_datum[]"]'), 'Termin-Zeile enthält Datum (date)')
        assert.equal(row.querySelectorAll('input[type="time"]').length, 2, 'Termin-Zeile enthält Beginn + Ende (time)')
        assert.ok(row.querySelector('[data-ibf-termin-remove]'), 'Termin-Zeile enthält Entfernen-Button')
    }
    fx.addBtn.click()
    assert.equal(fx.termineBox.querySelectorAll('[data-ibf-termin-row]').length, 3, 'zweites Hinzufügen -> 3 Zeilen')
    fx.termineBox.querySelector('[data-ibf-termin-remove]').click()
    assert.equal(fx.termineBox.querySelectorAll('[data-ibf-termin-row]').length, 2, 'Entfernen -> 2 Zeilen')
    fx.termineBox.querySelector('[data-ibf-termin-remove]').click()
    fx.termineBox.querySelector('[data-ibf-termin-remove]').click()
    assert.equal(fx.termineBox.querySelectorAll('[data-ibf-termin-row]').length, 1, 'nie weniger als eine Zeile')
    // RTE: Eingabe im contenteditable landet synchron im versteckten Input (FormData-Pfad).
    fx.rte.innerHTML = '<p>Hallo <b>Welt</b></p>'
    fx.rte.dispatch('input')
    assert.equal(fx.rteHidden.value, '<p>Hallo <b>Welt</b></p>', 'RTE-Inhalt wird in hidden input name=kurzbeschreibung gespiegelt')
    // RTE-Toolbar: bold/italic/list -> execCommand, Link -> createLink mit URL.
    fx.tbBold.click()
    assert.deepEqual(fx.doc.execCalls.at(-1)[0], 'bold', 'Toolbar Fett -> execCommand bold')
    fx.tbItalic.click()
    assert.equal(fx.doc.execCalls.at(-1)[0], 'italic')
    fx.tbList.click()
    assert.equal(fx.doc.execCalls.at(-1)[0], 'insertUnorderedList')
    assert.equal(fx.rte.focused, true, 'Fokus liegt nach Toolbar-Aktion im RTE')
    // Submit: Payload enthält HTML-Kurzbeschreibung + Terminblöcke.
    fx.title.value = 'RTE-Test'
    fx.rte.innerHTML = '<p>Hallo <b>Welt</b></p>'
    fx.rte.dispatch('input')
    fx.termineBox.querySelector('[name="termin_datum[]"]').value = '2027-04-10'
    fx.termineBox.querySelector('[name="termin_beginn[]"]').value = '09:00'
    fx.termineBox.querySelector('[name="termin_ende[]"]').value = '12:00'
    fx.form.dispatch('submit')
    await new Promise(r => setTimeout(r, 20))
    const post = fetchCalls.find(c => String(c.url).includes('/api/ibf/fortbildungen'))
    assert.ok(post, 'POST an /api/ibf/fortbildungen abgesetzt')
    const body = JSON.parse(post.opts.body)
    assert.equal(body.kurzbeschreibung, '<p>Hallo <b>Welt</b></p>', 'kurzbeschreibung als HTML im Payload')
    assert.equal(body.title, 'RTE-Test')
    assert.deepEqual(body.termine, [{ datum: '2027-04-10', beginn: '09:00', ende: '12:00' }], 'Terminblöcke im Payload')
    assert.match(fx.formStatus.textContent, /gespeichert/, 'sichtbares Erfolgs-Feedback')
}
console.log('IBF behavior contracts (terminblöcke + RTE) passed')

/* ---------- IBF-Tab: Ansichts-Struktur (4 Ansichten, Default = Übersicht) ---------- */
{
    const viewLine = (id) => (template.split('\n').find(l => l.includes(`id="${id}"`)) || '')
    const ov = viewLine('bq-ibf-view-overview')
    assert.ok(ov.includes('data-ibf-view-panel="overview"') && !/\shidden[\s>]/.test(ov), 'Übersicht ist Default (nicht hidden)')
    for (const [id, name] of [['bq-ibf-view-form', 'form'], ['bq-ibf-view-teilnehmer', 'teilnehmer'], ['bq-ibf-view-anmeldungen', 'anmeldungen']]) {
        const l = viewLine(id)
        assert.ok(l.includes(`data-ibf-view-panel="${name}"`) && /\shidden[\s>]/.test(l), `${name}-Ansicht initial hidden`)
    }
}
assert.match(template, /data-ibf-view="overview"[^>]*aria-pressed="true"/)
assert.match(template, /data-ibf-view="anmeldungen"/)
assert.match(template, /data-ibf-view="form" data-ibf-new/, 'Button Neue Fortbildung')
assert.match(template, /data-ibf-teilnehmer="/)
assert.match(template, /data-ibf-edit/, 'Editieren-Button in Übersicht')
assert.match(template, /data-anmeldungen="/, 'Zeile trägt Anmeldungs-JSON')
assert.match(template, /data-ibf-teilnehmer-rows/)
assert.match(template, /data-ibf-filter="fortbildung"/)
assert.match(template, /data-ibf-filter="status"/)
assert.match(template, /id="bq-ibf-pull"[^>]*data-ibf-pull/, 'Pull-Button bleibt oben sichtbar')
assert.match(template, /Anzahl Anmeldungen/)
assert.match(template, /Teilnehmerverwaltung/)
assert.match(ibfScript, /data-ibf-view-panel/)
assert.match(ibfScript, /showView\('overview'\)/)
assert.match(ibfScript, /data-ibf-teilnehmer/)
assert.match(ibfScript, /applyAnmeldungenFilter/)
assert.match(css, /\.bq-ibf-topnav\s*\{[^}]*display:\s*flex/s)
assert.match(css, /\[data-ibf-view-panel\]\[hidden\]\s*\{[^}]*display:\s*none/s)

// Verhaltens-Test: Ansichtswechsel + Teilnehmerliste + Filter mit DOM-Stub.
const buildIbfViewsFixture = () => {
    const fx = buildIbfFixture()
    const { doc, app, form } = fx
    const mkView = (name, hidden) => {
        const s = miniEl('section', { id: 'bq-ibf-view-' + name, 'data-ibf-view-panel': name })
        if (hidden) s.setAttribute('hidden', '')
        s.hidden = hidden
        return s
    }
    const vOverview = mkView('overview', false)
    const vForm = mkView('form', true)
    const vTeilnehmer = mkView('teilnehmer', true)
    const vAnmeldungen = mkView('anmeldungen', true)
    vAnmeldungen.setAttribute('data-status-labels', '{"angemeldet":"Angemeldet","bestaetigt":"Bestätigt"}')
    // Topnav
    const navOverview = miniEl('button', { type: 'button', 'data-ibf-view': 'overview' })
    const navAnmeldungen = miniEl('button', { type: 'button', 'data-ibf-view': 'anmeldungen' })
    const navNew = miniEl('button', { type: 'button', 'data-ibf-view': 'form', 'data-ibf-new': '' })
    const topnav = miniEl('p', { class: 'bq-ibf-topnav' }, [navOverview, navAnmeldungen, navNew])
    // Übersichts-Zeile mit einer Anmeldung
    const editBtn = miniEl('button', { type: 'button', 'data-ibf-edit': '' })
    const teilnehmerBtn = miniEl('button', { type: 'button', 'data-ibf-teilnehmer': '42500' })
    const row = miniEl('tr', {
        'data-ibf-fortbildung': '',
        'data-wp-post-id': '42500',
        'data-title': 'Übersichts-FB',
        'data-kurzbeschreibung': '<p>Text</p>',
        'data-ort': 'Raum 1',
        'data-zielgruppe': 'Alle',
        'data-kapazitaet': '9',
        'data-anmeldeschluss': '2027-04-01',
        'data-sichtbar': '1',
        'data-termine': '[{"datum":"2027-04-10","beginn":"09:00","ende":"12:00"}]',
        'data-anmeldungen': '[{"wpAnmeldungId":9001,"name":"Anna","email":"anna@example.invalid","status":"angemeldet"}]',
    }, [miniEl('td', {}, []), editBtn, teilnehmerBtn])
    vOverview.appendChild(row)
    // Formular in die Formular-Ansicht verschieben
    app.children = app.children.filter(c => c !== form)
    vForm.appendChild(form)
    // Teilnehmer-Ansicht
    const tnTitle = miniEl('h3', { id: 'bq-ibf-teilnehmer-title' })
    const tnRows = miniEl('tbody', { 'data-ibf-teilnehmer-rows': '' })
    vTeilnehmer.appendChild(tnTitle)
    vTeilnehmer.appendChild(tnRows)
    // Anmeldungs-Ansicht: Filter + zwei Zeilen
    const fFb = miniEl('select', { id: 'bq-ibf-filter-fortbildung', 'data-ibf-filter': 'fortbildung' })
    const fSt = miniEl('select', { id: 'bq-ibf-filter-status', 'data-ibf-filter': 'status' })
    const anRow1 = miniEl('tr', { 'data-ibf-anmeldung': '', 'data-wp-anmeldung-id': '9001', 'data-fb': '42500', 'data-status': 'angemeldet' })
    const anRow2 = miniEl('tr', { 'data-ibf-anmeldung': '', 'data-wp-anmeldung-id': '9002', 'data-fb': '42501', 'data-status': 'bestaetigt' })
    vAnmeldungen.appendChild(fFb)
    vAnmeldungen.appendChild(fSt)
    vAnmeldungen.appendChild(anRow1)
    vAnmeldungen.appendChild(anRow2)
    app.appendChild(topnav)
    app.appendChild(vOverview)
    app.appendChild(vForm)
    app.appendChild(vTeilnehmer)
    app.appendChild(vAnmeldungen)
    return { ...fx, navOverview, navAnmeldungen, navNew, row, editBtn, teilnehmerBtn, vOverview, vForm, vTeilnehmer, vAnmeldungen, tnTitle, tnRows, fFb, fSt, anRow1, anRow2 }
}

{
    const fetchCalls = []
    const fx = buildIbfViewsFixture()
    loadIbf(fx.doc, fetchCalls)
    // Default: Übersicht sichtbar, andere Ansichten hidden.
    assert.equal(fx.vOverview.hidden, false, 'Default-Ansicht ist die Übersicht')
    assert.equal(fx.vForm.hidden, true)
    assert.equal(fx.vTeilnehmer.hidden, true)
    assert.equal(fx.vAnmeldungen.hidden, true)
    // "Neue Fortbildung" -> Formular-Ansicht, Formular zurückgesetzt.
    fx.title.value = 'Alt'
    fx.navNew.click()
    assert.equal(fx.vForm.hidden, false, 'Neue Fortbildung öffnet Formular-Ansicht')
    assert.equal(fx.vOverview.hidden, true, 'Übersicht ist dann hidden')
    assert.equal(fx.title.value, '', 'Formular wurde zurückgesetzt')
    // "Editieren" -> Formular mit vorausgefüllten Daten.
    fx.editBtn.click()
    assert.equal(fx.vForm.hidden, false, 'Editieren öffnet Formular-Ansicht')
    assert.equal(fx.title.value, 'Übersichts-FB', 'Titel vorausgefüllt')
    assert.equal(fx.rteHidden.value, '<p>Text</p>', 'Kurzbeschreibung vorausgefüllt')
    assert.equal(fx.termineBox.querySelectorAll('[data-ibf-termin-row]').length, 1, 'Terminzeile aus Daten')
    // "Teilnehmerverwaltung" -> Teilnehmer-Ansicht mit Anmeldungsliste.
    fx.teilnehmerBtn.click()
    assert.equal(fx.vTeilnehmer.hidden, false, 'Teilnehmerverwaltung öffnet Teilnehmer-Ansicht')
    assert.equal(fx.tnTitle.textContent, 'Übersichts-FB')
    assert.equal(fx.tnRows.querySelectorAll('[data-ibf-anmeldung]').length, 1, 'eine Anmeldungs-Zeile')
    const sel = fx.tnRows.querySelector('[data-ibf-status]')
    assert.ok(sel, 'Status-Select mit Rückkanal-Endpunkt vorhanden')
    assert.match(sel.getAttribute('data-endpoint'), /\/api\/ibf\/anmeldungen\/9001\/status/)
    // Zurück zur Übersicht.
    fx.navOverview.click()
    assert.equal(fx.vOverview.hidden, false, 'Zurück zur Übersicht')
    assert.equal(fx.vTeilnehmer.hidden, true)
    // Gesamtübersicht + Filter.
    fx.navAnmeldungen.click()
    assert.equal(fx.vAnmeldungen.hidden, false, 'Alle Anmeldungen sichtbar')
    assert.equal(fx.vOverview.hidden, true)
    fx.fSt.value = 'bestaetigt'
    fx.fSt.dispatch('change')
    assert.equal(fx.anRow1.hidden, true, 'Filter Status blendet angemeldet-Zeile aus')
    assert.equal(fx.anRow2.hidden, false, 'bestätigt-Zeile bleibt sichtbar')
    fx.fSt.value = ''
    fx.fFb.value = '42501'
    fx.fFb.dispatch('change')
    assert.equal(fx.anRow1.hidden, true, 'Filter Fortbildung blendet andere FB aus')
    assert.equal(fx.anRow2.hidden, false)
}
console.log('IBF view-switching contracts passed')

/* ---------- IBF-Löschen mit Nachfrage + Icon-Buttons (Konsequenz-Dialog, aria-label/title) ---------- */
assert.match(template, /class="bq-ibf-icon-btn" data-ibf-edit aria-label="[^"]+" title="[^"]+"/)
assert.match(template, /class="bq-ibf-icon-btn" data-ibf-teilnehmer="[^"]*" aria-label="[^"]+" title="[^"]+"/)
assert.match(template, /class="bq-ibf-icon-btn bq-ibf-icon-btn-danger" data-ibf-delete aria-label="[^"]+" title="[^"]+"/)
assert.match(template, /<span class="icon icon-edit" aria-hidden="true"><\/span>/)
assert.match(template, /<span class="icon icon-user" aria-hidden="true"><\/span>/)
assert.match(template, /<span class="icon icon-delete" aria-hidden="true"><\/span>/)
assert.match(ibfScript, /data-ibf-delete/)
assert.match(ibfScript, /OC\.dialogs\.confirmDestructive/)
assert.match(ibfScript, /endgültig gelöscht/)
assert.match(ibfScript, /Archiv/)
assert.match(ibfScript, /'DELETE'/)
assert.match(ibfScript, /\/api\/ibf\/fortbildungen\//)
assert.match(css, /\.bq-ibf-icon-btn\s*\{/)
assert.match(css, /\.bq-ibf-icon-btn:focus-visible/)

{
    const future = new Date(Date.now() + 86400000).toISOString().slice(0, 10)
    const past = new Date(Date.now() - 86400000).toISOString().slice(0, 10)
    const fetchCalls = []
    const fx = buildIbfViewsFixture()
    const dialogs = []
    const oc = { dialogs: { YES_NO_BUTTONS: ['yes-no'], confirmDestructive: (msg, heading, buttons, cb) => { dialogs.push({ msg, heading, buttons, cb }) } } }
    loadIbf(fx.doc, fetchCalls, oc)
    const mkRow = (id, title, termine, schluss) => {
        const del = miniEl('button', { type: 'button', 'data-ibf-delete': '', 'aria-label': 'Löschen' })
        const row = miniEl('tr', {
            'data-ibf-fortbildung': '',
            'data-wp-post-id': String(id),
            'data-title': title,
            'data-termine': JSON.stringify(termine),
            'data-anmeldeschluss': schluss,
        }, [del])
        fx.vOverview.appendChild(row)
        return { row, del }
    }
    const futureRow = mkRow(43001, 'Zukunfts-FB', [{ datum: future, beginn: '09:00', ende: '12:00' }], future)
    const pastRow = mkRow(43002, 'Vergangenheits-FB', [{ datum: past, beginn: '09:00', ende: '12:00' }], past)

    futureRow.del.click()
    assert.equal(dialogs.length, 1, 'Klick auf Löschen öffnet Bestätigungs-Dialog')
    assert.match(dialogs[0].msg, /Zukunfts-FB/, 'Dialog nennt die Fortbildung')
    assert.match(dialogs[0].msg, /endgültig gelöscht/, 'zukünftige FB: Dialogtext Total-Löschung inkl. Anmeldungen')
    assert.equal(dialogs[0].buttons, oc.dialogs.YES_NO_BUTTONS, 'NC-Standard-Buttons (Ja/Nein) als 3. Argument, Callback als 4.')

    pastRow.del.click()
    assert.equal(dialogs.length, 2, 'zweiter Klick öffnet zweiten Dialog')
    assert.match(dialogs[1].msg, /Vergangenheits-FB/)
    assert.match(dialogs[1].msg, /Archiv/, 'historische FB: Dialogtext Archiv (Anmeldungen bleiben)')

    // Bestätigen -> DELETE an NC-API; Abbrechen -> kein Request.
    dialogs[0].cb(true)
    await new Promise(r => setTimeout(r, 0))
    const delCall = fetchCalls.find(c => c.opts.method === 'DELETE')
    assert.ok(delCall, 'Bestätigen sendet DELETE-Request')
    assert.match(delCall.url, /\/api\/ibf\/fortbildungen\/43001$/, 'DELETE an /api/ibf/fortbildungen/{wpPostId}')
    const before = fetchCalls.length
    dialogs[1].cb(false)
    await new Promise(r => setTimeout(r, 0))
    assert.equal(fetchCalls.length, before, 'Abbrechen sendet kein DELETE')
}
console.log('IBF delete-dialog + icon-button contracts passed')

/* ---------- Sofort-Aktualisierung nach DELETE (kein Reload): Zeile weg / Archiv-Markierung + Zähler ---------- */
assert.match(template, /id="bq-ibf-overview-empty"/)
assert.match(template, /id="bq-ibf-overview-count"[^>]*>[^<]*%s Fortbildungen|id="bq-ibf-overview-count"/)
assert.match(template, /%s Fortbildungen/)
assert.match(template, /id="bq-ibf-anmeldungen-count"/)
assert.match(template, /%s Anmeldungen/)
assert.match(ibfScript, /\{count\} Fortbildungen/)
assert.match(ibfScript, /\{count\} Anmeldungen/)
assert.match(ibfScript, /applyDeleteToDom|updateIbfCounts/)
assert.match(ibfScript, /bq-ibf-anmeldung-archived/)
assert.match(css, /\.bq-ibf-anmeldung-archived/)

{
    const future = new Date(Date.now() + 86400000).toISOString().slice(0, 10)
    const past = new Date(Date.now() - 86400000).toISOString().slice(0, 10)
    const fetchCalls = []
    const fx = buildIbfViewsFixture()
    // Zähler + Leer-Zustand + Anmeldungs-Zeilen für die beiden Test-Fortbildungen ergänzen
    const ovCount = miniEl('p', { id: 'bq-ibf-overview-count', role: 'status' })
    const anCount = miniEl('p', { id: 'bq-ibf-anmeldungen-count', role: 'status' })
    const ovEmpty = miniEl('p', { id: 'bq-ibf-overview-empty' })
    fx.vOverview.appendChild(ovCount)
    fx.vOverview.appendChild(ovEmpty)
    fx.vAnmeldungen.appendChild(anCount)
    const mkAnRow = (id, fb) => {
        const tr = miniEl('tr', { 'data-ibf-anmeldung': '', 'data-wp-anmeldung-id': String(id), 'data-fb': String(fb), 'data-status': 'angemeldet' }, [miniEl('td', {}, []), miniEl('td', {}, [])])
        tr.children[0].textContent = 'FB-' + fb
        fx.vAnmeldungen.appendChild(tr)
        return tr
    }
    const anFuture = mkAnRow(44001, 44101)
    const anPast = mkAnRow(44002, 44102)
    const mkFbRow = (id, title, terminDatum, schluss) => {
        const del = miniEl('button', { type: 'button', 'data-ibf-delete': '', 'aria-label': 'Löschen' })
        const row = miniEl('tr', {
            'data-ibf-fortbildung': '',
            'data-wp-post-id': String(id),
            'data-title': title,
            'data-termine': JSON.stringify([{ datum: terminDatum, beginn: '09:00', ende: '12:00' }]),
            'data-anmeldeschluss': schluss,
        }, [del])
        fx.vOverview.appendChild(row)
        return { row, del }
    }
    const futureRow = mkFbRow(44101, 'Sofort-Delete-FB', future, future)
    const pastRow = mkFbRow(44102, 'Sofort-Archiv-FB', past, past)
    // Filter-Option für 44101 (muss mit entfernt werden)
    const opt = miniEl('option', { value: '44101' })
    fx.fFb.appendChild(opt)

    const dialogs = []
    const oc = { dialogs: { YES_NO_BUTTONS: ['yes-no'], confirmDestructive: (msg, heading, buttons, cb) => { dialogs.push({ msg, heading, buttons, cb }) } } }
    const fetchImpl = async (url) => ({
        ok: true,
        status: 200,
        json: async () => ({ ok: true, mode: url.endsWith('/44101') ? 'deleted' : 'archived', wp_post_id: 44101, sync: { ok: true } }),
    })
    loadIbf(fx.doc, fetchCalls, oc, fetchImpl)

    const overviewIds = () => fx.vOverview.querySelectorAll('[data-ibf-fortbildung]').map(r => r.dataset.wpPostId)
    const anIds = () => fx.vAnmeldungen.querySelectorAll('[data-ibf-anmeldung]').map(r => r.dataset.wpAnmeldungId + (r.getAttribute('data-archived') ? ' [archiv]' : ''))

    // Fall deleted: Zeile + Anmeldungs-Zeilen + Filter-Option sofort weg, Zähler aktualisiert
    futureRow.del.click()
    dialogs[0].cb(true)
    await new Promise(r => setTimeout(r, 0))
    assert.ok(!overviewIds().includes('44101'), 'DELETE deleted: Übersichts-Zeile sofort entfernt (kein Reload)')
    assert.ok(futureRow.row.parent === null, 'Row ist aus dem DOM entfernt')
    assert.ok(!anIds().some(s => s.startsWith('44001')), 'DELETE deleted: Anmeldungs-Zeilen dieser FB sofort aus Gesamtübersicht entfernt')
    assert.ok(anIds().some(s => s.startsWith('44002')), 'andere Anmeldungen bleiben sichtbar')
    assert.equal(ovCount.textContent, '2 Fortbildungen', 'Zähler Fortbildungen sofort aktualisiert (42500 + 44102 = 2)')
    assert.equal(anCount.textContent, '3 Anmeldungen', 'Zähler Anmeldungen sofort aktualisiert (9001, 9002, 44002 = 3)')
    assert.equal(fx.fFb.querySelectorAll('option').filter(o => o.getAttribute('value') === '44101').length, 0, 'Filter-Option der gelöschten FB entfernt')

    // Fall archived: Übersichts-Zeile weg, Anmeldungs-Zeilen bleiben mit Archiv-Markierung
    pastRow.del.click()
    dialogs[1].cb(true)
    await new Promise(r => setTimeout(r, 0))
    assert.ok(!overviewIds().includes('44102'), 'DELETE archived: Übersichts-Zeile sofort entfernt')
    const archivedRow = fx.vAnmeldungen.querySelectorAll('[data-ibf-anmeldung]').find(r => r.dataset.wpAnmeldungId === '44002')
    assert.ok(archivedRow, 'Anmeldungs-Zeile bleibt bei archived in der Gesamtübersicht')
    assert.equal(archivedRow.getAttribute('data-archived'), '1', 'Archiv-Markierung (data-archived) gesetzt')
    assert.match(archivedRow.textContent, /Archiv/, 'sichtbares Archiv-Badge im Text')
    assert.equal(ovCount.textContent, '1 Fortbildungen', 'Zähler nach Archiv aktualisiert (nur 42500)')
    assert.equal(ovEmpty.hidden, true, 'Leer-Zustand bleibt versteckt solange Zeilen existieren')
}
console.log('IBF delete instant-DOM-update contracts passed')
