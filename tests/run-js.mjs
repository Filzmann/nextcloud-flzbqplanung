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
assert.doesNotMatch(template, /data-proposal-form/, 'Z36.1: standalone Monats-Panel darf nicht mehr existieren')
assert.match(template, /<form[^>]*data-endpoint="\/api\/runs"[^>]*>[\s\S]*?name="proposalMonth"[\s\S]*?data-proposal-create/, 'Z36.1: Monat-Feld + Vorschlag-Button muessen im Anlageformular stehen')
assert.doesNotMatch(template, /id="bq-proposal-accept"/, 'Z36.1: separater Accept-Button entfaellt (direktes Anlegen)')
assert.match(template, /Bezeichnung wird automatisch vergeben/)
{
    const createForm = /<form class="bq-card bq-form" data-endpoint="\/api\/runs" data-method="POST"[^>]*>(?:(?!<\/form>)[\s\S])*<\/form>/.exec(template)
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
assert.doesNotMatch(template, /name="moduleKey\[\]"/, 'Legacy-Modultabelle (moduleKey[]) muss entfernt sein')
assert.doesNotMatch(template, /name="moduleTitle\[\]"/, 'Legacy-Modultabelle (moduleTitle[]) muss entfernt sein')
assert.doesNotMatch(template, /name="moduleMinutes\[\]"/, 'Legacy-Modultabelle (moduleMinutes[]) muss entfernt sein')
assert.doesNotMatch(template, /id="bq-curriculum-module-template"/, 'Legacy-Modul-<template> muss entfernt sein')
assert.doesNotMatch(template, /data-add-curriculum-module/, 'Legacy "Modul hinzufügen"-Button muss entfernt sein')
assert.doesNotMatch(template, /id="bq-curriculum-template-modules"/, 'Legacy-Modultabelle muss entfernt sein')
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
const bqRunsMonths = { value: '["2026-09"]' }
// ---- Vorlagen-Planer: Zonen (Pool + Mo–Fr) und Chips ----
const makePlanerZone = dayIndex => {
    const zone = {
        dataset: { dayIndex, dayStart: '540', dayEnd: '960' },
        getBoundingClientRect() { return { top: 100, left: 0, width: 120, height: 600 } },
        children: [],
        append(child) { const i = zone.children.indexOf(child); if (i >= 0) zone.children.splice(i, 1); zone.children.push(child) },
        querySelectorAll(sel) { return sel === '[data-planer-module]' ? zone.children.filter(c => c.dataset && c.dataset.moduleId !== undefined) : [] },
        insertBefore(child, ref) {
            const i = zone.children.indexOf(child)
            if (i >= 0) zone.children.splice(i, 1)
            const ri = zone.children.indexOf(ref)
            zone.children.splice(ri < 0 ? zone.children.length : ri, 0, child)
        },
        querySelector(sel) {
            const m = /^\[data-planer-module\]\[data-module-id="(\d+)"\]$/.exec(sel)
            if (m) return zone.children.find(c => c.dataset && c.dataset.moduleId === m[1]) || null
            return null
        },
        closest(sel) { return sel === '[data-planer-zone]' ? zone : null },
        classList: { add(cls) { (zone.classes = zone.classes || {})[cls] = true }, remove(cls) { if (zone.classes) delete zone.classes[cls] }, toggle(cls, on) { (zone.classes = zone.classes || {})[cls] = on } },
    }
    return zone
}
const planerWeekEl = { dataset: { rangeStart: '480', rangeEnd: '1080', pxPerMin: '1' } }
const planerWeeks = [planerWeekEl] // Z14: genau EINE Tabellenzeile (10 Kurstag-Spalten + Sonntags-Marker)
const planerScroll = { dataset: { workdayCount: '10' } }
const planerZones = ['', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '', ''].map(makePlanerZone)
const poolCountEl = { textContent: '' }
const planerDayTimeStart = { dataset: {}, value: '08:00' }
const planerDayTimeEnd = { dataset: {}, value: '16:00' }
planerZones[11].dataset.planerDisabled = '1' // Sonntags-Marker 1: dayIndex '' -> kein Drop-Ziel
planerZones[12].dataset.planerDisabled = '1' // Sonntags-Marker 2: dayIndex '' -> kein Drop-Ziel
const makePlanerChip = (zone, id, dayIndex, color) => {
    const chip = {
        dataset: { moduleId: String(id), dayIndex: dayIndex || '', color: color || '' },
        titleEl: { textContent: '' },
        timeEl: { textContent: '' },
        badge: { style: {} },
        querySelector(sel) {
            if (sel === '.bq-planer-module-title') return chip.titleEl
            if (sel === '.bq-planer-module-time') return chip.timeEl
            if (sel === '[data-planer-chip]') return chip.badge
            return null
        },
        closest(sel) {
            if (sel === '[data-planer-module]') return chip
            if (sel === '[data-planer-zone]') return zone
            return null
        },
        matches(sel) { return sel === '[data-planer-module]' },
        classList: {
            toggle(cls, on) { (chip.classes = chip.classes || {})[cls] = on },
            add(cls) { (chip.classes = chip.classes || {})[cls] = true },
            remove(cls) { if (chip.classes) delete chip.classes[cls] },
            contains(cls) { return !!(chip.classes && chip.classes[cls]) },
        },
        attrs: {},
        setAttribute(n, v) { chip.attrs[n] = String(v) },
        getAttribute(n) { return chip.attrs[n] ?? null },
        focus() { chip.focused = true },
        // Z25: reale Block-Position (Zone-Top + inline-top) fuer dragstart-Offset
        getBoundingClientRect() {
            const zt = typeof zone.getBoundingClientRect === 'function' ? zone.getBoundingClientRect().top : 100
            return { top: zt + (parseFloat(chip.style && chip.style.top) || 0), left: 0, width: 120, height: parseFloat(chip.style && chip.style.height) || 40 }
        },
        // Z24: wie buildPlanerChip — Tages-Chips tragen die Block-Klasse, Pool-Chips nicht.
        classes: dayIndex ? { 'bq-planer-block': true } : {},
        get previousElementSibling() { const i = zone.children.indexOf(chip); return i > 0 ? zone.children[i - 1] : null },
        get nextElementSibling() { const i = zone.children.indexOf(chip); return i >= 0 && i < zone.children.length - 1 ? zone.children[i + 1] : null },
    }
    zone.children.push(chip)
    return chip
}
const chipPool7 = makePlanerChip(planerZones[0], 7, '', '#AABBCC')
chipPool7.dataset.startsAt = ''
chipPool7.dataset.minutes = '60'
chipPool7.style = {}
const chipDay18 = makePlanerChip(planerZones[1], 8, '1', '') // dayIndex 1
chipDay18.dataset.title = 'Modul 1'
chipDay18.dataset.minutes = '90'
chipDay18.dataset.startsAt = '09:00'
chipDay18.style = {}
chipDay18.titleEl.textContent = 'Modul 1 (90 Min.)'
const planerDialogTitle = { textContent: '' }
const curriculumVersionInput = { value: '7' }
const planerSideEl = { classes: {}, classList: { toggle(cls, on) { planerSideEl.classes[cls] = on } } }
const planerPoolEl = {
    open: true,
    attributes: {},
    setAttribute(name, value) { this.attributes[name] = value },
    closest(sel) { return sel === '.bq-planer-side' ? planerSideEl : null },
    listeners: {},
    addEventListener(type, callback) { (this.listeners[type] = this.listeners[type] || []).push(callback) },
    fire(type) { (this.listeners[type] || []).forEach(cb => cb({ target: this })) },
}
let planerNewListener = null
let planerCloseListener = null
let planerSubmitListener = null
const planerDialog = { hidden: true }
const planerDialogStatus = { textContent: '' }
const planerNewBtn = { addEventListener(type, callback) { planerNewListener = callback } }
const planerDialogCloseBtn = { addEventListener(type, callback) { planerCloseListener = callback } }
let planerModuleDeleteListener = null
const planerModuleDeleteBtn = { addEventListener(type, callback) { if (type === 'click') planerModuleDeleteListener = callback } }
const planerForm = {
    dataset: { endpoint: '/api/curriculum-template/modules', method: 'POST' },
    fields: {
        title: { value: 'Neues Modul X', focus() { this.focused = true } },
        minutes: { value: '60' },
        color: { value: '#112233' },
        dayIndex: { value: '3' },
    },
    reset() {
        this.resetCalled = true
        this.fields.title.value = 'Neues Modul X'
        this.fields.minutes.value = '60'
        this.fields.color.value = '#112233'
        this.fields.dayIndex.value = '3'
    },
    addEventListener(type, callback) { planerSubmitListener = callback },
    matches(sel) { return sel.includes('data-endpoint') },
    hasAttribute(attr) { return attr === 'data-planer-form' },
    querySelector(sel) {
        const m = /^\[name="(.+)"\]$/.exec(sel)
        return m ? (this.fields[m[1]] || null) : null
    },
}
const templateSelectEl = {
    value: 'central',
    listeners: {},
    addEventListener(type, callback) { (this.listeners[type] = this.listeners[type] || []).push(callback) },
    fire(type) { (this.listeners[type] || []).forEach(cb => cb({ target: this })) },
}
const templatesBarEl = {
    dataset: {
        selectedTemplateKey: 'central',
        selectedTemplateTitle: 'Basisqualifizierung',
        templateVersion: '7',
        templateModuleCount: '1',
    },
}
const templateDeleteBtnEl = {
    disabled: false,
    listeners: {},
    addEventListener(type, callback) { (this.listeners[type] = this.listeners[type] || []).push(callback) },
    fire(type) { (this.listeners[type] || []).forEach(cb => cb({ target: this })) },
}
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
        if (selector === '[data-planer-zone]') return planerZones
        if (selector === '[data-planer-week]') return planerWeeks
        if (selector === '[data-planer-module]') return planerZones.flatMap(z => z.children)
        if (selector === '[data-planer-day-time="start"]') return [planerDayTimeStart]
        if (selector === '[data-planer-day-time="end"]') return [planerDayTimeEnd]
        return []
    },
    querySelector(selector) {
        if (selector === '[data-planer-week]') return planerWeeks[0]
        if (selector === '[data-planer-pool-count]') return poolCountEl
        if (selector === '.bq-planer-scroll') return planerScroll
        if (selector === '[data-planer-day-time="start"]') return planerDayTimeStart
        if (selector === '[data-planer-day-time="end"]') return planerDayTimeEnd
        if (selector === '[data-planer-pool]') return planerPoolEl
        if (selector === '[data-planer-dialog]') return planerDialog
        if (selector === '[data-planer-form]') return planerForm
        if (selector === '[data-planer-dialog-status]') return planerDialogStatus
        if (selector === '[data-planer-new]') return planerNewBtn
        if (selector === '[data-planer-dialog-close]') return planerDialogCloseBtn
        if (selector === '[data-planer-module-delete]') return planerModuleDeleteBtn
        if (selector === '#bq-planer-dialog-title') return planerDialogTitle
        if (selector === 'form[data-curriculum-template-form] input[name="expectedVersion"]') return curriculumVersionInput
        if (selector === '[data-template-select]') return templateSelectEl
        if (selector === '[data-templates-bar]') return templatesBarEl
        if (selector === '[data-template-delete]') return templateDeleteBtnEl
        const moduleMatch = /^\[data-planer-module\]\[data-module-id="(\d+)"\]$/.exec(selector)
        if (moduleMatch) {
            for (const zone of planerZones) {
                const found = zone.children.find(c => c.dataset && c.dataset.moduleId === moduleMatch[1])
                if (found) return found
            }
            return null
        }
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
const docListeners = {}
globalThis.document = {
    addEventListener(type, callback) {
        if (type === 'DOMContentLoaded') {
            callback()
            return
        }
        ;(docListeners[type] = docListeners[type] || []).push(callback)
    },
    getElementById(id) {
        if (id === 'flzbqplanung-app') return app
        if (id === 'bq-feedback') return feedback
        if (id === 'bq-proposal-result') return proposalResult
        if (id === 'bq-proposal-accept') return proposalAccept
        if (id === 'bq-year-proposal-rows') return yearProposalRows
        if (id === 'bq-year-proposal-status') return yearProposalStatus
        if (id === 'bq-calendar-sources') return calendarSources
        if (id === 'bq-pfk-candidates') return pfkOptions
        if (id === 'bq-pfk-search-status') return pfkStatus
        if (id === 'bq-runs-months') return bqRunsMonths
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
            querySelector() { return null },
            insertBefore(child, ref) { this.children.push(child) },
            focus() { this.focused = true },
        }
    },
}
globalThis.OC = {
    requestToken: 'csrf-token',
    generateUrl: value => `/nextcloud${value}`,
}
const assignedUrls = []
globalThis.location = { href: 'https://nextcloud-dev.ddev.site/index.php/apps/flzbqplanung/', reload: () => { reloads++ }, assign: (u) => { assignedUrls.push(String(u)) } }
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
await import('../js/shared/ui.js')
await import('../js/color-swatches.js')
assert.equal(typeof globalThis.OCA.FlzBqPlanning.Shared.ui.Tabs, 'function', 'shared.ui.Tabs fehlt im Browser-Bundle.')
assert.equal(typeof globalThis.OCA.FlzBqPlanning.Shared.ui.Notice, 'function', 'shared.ui.Notice fehlt im Browser-Bundle.')
await import('../js/main.js')
assert.equal(app.dataset.planningCore, 'ready')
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
// Initialzustand laut Vorlage: aria-selected/hidden kommen dynamisch aus $activeTab (Default runs, Z29).
const z29TabValues = { runs: 'runs', templates: 'vorlagen', lecturers: 'lecturers', ibf: 'ibf', settings: 'settings' }
for (const [tab, value] of Object.entries(z29TabValues)) {
    assert.ok(template.includes(`$activeTab === '${value}' ? 'true' : 'false'`), 'Z29: Tab ' + tab + ' aria-selected dynamisch aus $activeTab')
    assert.ok(template.includes(`$activeTab !== '${value}'`), 'Z29: Panel ' + tab + ' hidden dynamisch aus $activeTab')
}
const pageController = await readFile(path.join(root, 'lib/Controller/PageController.php'), 'utf8')
assert.ok(pageController.includes("'activeTab' =>"), 'Z29: PageController liefert activeTab an das Template')
assert.ok(pageController.includes("getParam('tab'"), 'Z29: PageController liest GET-Param tab')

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

// Z36.1: Vorschlag-Button sitzt IM Anlageformular (Klick auf [data-proposal-create])
const proposalMonthInput = { value: '2026-09' }
const runCreateForm = {
    fields: {},
    querySelector: sel => (sel === 'input[name="proposalMonth"]' ? proposalMonthInput : null),
    matches: () => false,
}
const proposalCreateBtn = {
    dataset: {}, disabled: false,
    closest(sel) { if (sel === '[data-proposal-create]') return proposalCreateBtn; if (sel === 'form') return runCreateForm; return null },
}
const fireProposal = async (month) => { proposalMonthInput.value = month; await fire('click', { target: proposalCreateBtn, preventDefault() {} }) }
await fireProposal('invalid')
assert.equal(proposalResult.textContent, 'Bitte einen gültigen Planungsmonat auswählen.')
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    return {
        ok: true,
        json: async () => ({
            data: {
                proposal: { startsOn: '2026-10-02', endsOn: '2026-10-12' },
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
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    if (String(url).includes('/accept')) {
        return { ok: true, status: 201, json: async () => ({ data: { created: true, run: { id: 77, label: 'BQ 2026-10', startsOn: '2026-10-02' } } }) }
    }
    return {
        ok: true,
        json: async () => ({
            data: {
                proposal: { startsOn: '2026-10-02', endsOn: '2026-10-12' },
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
requests.length = 0
await fireProposal('2026-10')
// Z36.1: ein Klick -> GET Vorschlag UND direkt POST accept (kein Entwurf, kein zweiter Button)
const getReq = requests.find(r => String(r.url).includes('/api/proposals?year=2026&month=10'))
assert.ok(getReq, 'Z36.1: GET proposals fehlt')
const acceptReq = requests.find(r => /\/api\/proposals\/2026\/10\/accept$/.test(String(r.url)))
assert.ok(acceptReq, 'Z36.1: direkter POST accept nach konfliktfreiem Vorschlag fehlt')
assert.equal(acceptReq.options.method, 'POST')
assert.ok(acceptReq.options.headers.requesttoken !== undefined || 'requesttoken' in acceptReq.options.headers, 'CSRF-Requesttoken mitsenden')
assert.equal(proposalCreateBtn.disabled, false, 'Button nach Request wieder enabled (Doppelklick-Schutz nur währenddessen)')
assert.match(proposalResult.textContent, /Kalender vollständig geprüft/)
assert.match(proposalResult.textContent, /konfliktfrei/)
assert.match(proposalResult.textContent, /02\.10\.2026 bis 12\.10\.2026/, 'Z23: Vorschlagstext muss de-DE-Format (02.10.2026 bis 12.10.2026) zeigen')
assert.match(feedback.textContent, /BQ 2026-10/)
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
await fireProposal('2026-10')
assert.equal(proposalResult.textContent, 'Kalenderquelle nicht vollständig.')
assert.equal(calendarSources.children[0].textContent, 'Schulferien: veraltet, nicht vollständig')
assert.equal(calendarSources.children[1].textContent, 'Gesetzliche Feiertage: inkompatibel, nicht verwendbar')
assert.equal(calendarSources.children[2].textContent, 'BQ-eigene Sperrtage: nicht verfügbar')
globalThis.fetch = async () => { throw new Error('Kalender offline') }
await fireProposal('2026-10')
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
assert.equal(yearProposalRows.children[0].children[1].textContent, '02.01.2026 bis 12.01.2026', 'Z23: Jahresvorschau muss de-DE-Format zeigen')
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
        title: 'Live Fix Check',
        expectedVersion: '2',
    },
    matches: selector => selector === 'form[data-endpoint]' || selector === 'form[data-curriculum-template-form]',
}
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    return { ok: true, json: async () => ({ data: { version: 3 } }) }
}
await fire('submit', { target: curriculumForm, preventDefault() {} })
assert.equal(requests.at(-1).url, '/nextcloud/apps/flzbqplanung/api/curriculum-template?template=central', 'Z32: Titelfeld-Submit traegt ?template=central')
assert.deepEqual(JSON.parse(requests.at(-1).options.body), {
    title: 'Live Fix Check',
    expectedVersion: 2,
}, 'Titelfeld oben: nur title + expectedVersion (Titel-only-Update, keine Module)')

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

/* ---------- UI-Restrukturierung: Vorlagen-Tab, Default-Uebersicht, belegte Monate ---------- */
// Tab-Struktur: Vorlagen als eigener Tab zwischen Durchlaeufe und Dozentinnen
assert.match(template, /id="bq-tab-templates"[^>]+role="tab"[^>]+aria-controls="bq-panel-templates"/)
assert.match(template, /id="bq-panel-templates"[^>]+role="tabpanel"[^>]+aria-labelledby="bq-tab-templates"/)
assert.match(template, /data-tab-target="bq-panel-templates"/)
assert.ok(template.indexOf('id="bq-tab-runs"') < template.indexOf('id="bq-tab-templates"'), 'Tab-Reihenfolge: Durchlaeufe vor Vorlagen')
assert.ok(template.indexOf('id="bq-tab-templates"') < template.indexOf('id="bq-tab-lecturers"'), 'Tab-Reihenfolge: Vorlagen vor Dozentinnen')
// Default: Durchlaeufe-Tab ausgewaehlt, Runs-Panel ohne hidden, Uebersicht vor Planungsformularen
assert.doesNotMatch(template, /id="bq-panel-runs"[^>]*hidden/)
assert.ok(template.indexOf('id="bq-runs-title"') < template.indexOf('data-proposal-create'), 'Z36.1: Uebersicht der Durchlaeufe steht vor dem Anlageformular')
assert.ok(template.indexOf('id="bq-runs-title"') > template.indexOf('id="bq-panel-runs"'), 'Uebersicht liegt im Runs-Panel')
// Curriculum-Vorlage ausschliesslich im Vorlagen-Panel mit Uebersicht aller Vorlagen
assert.ok(template.indexOf('data-curriculum-template-form') > template.indexOf('id="bq-panel-templates"'), 'Curriculum-Formular im Vorlagen-Panel')
assert.ok(template.indexOf('data-curriculum-template-form') < template.indexOf('id="bq-panel-lecturers"'), 'Curriculum-Formular nicht mehr im Runs-Panel')
assert.doesNotMatch(template, /id="bq-templates-list"/, 'Z17: Vorlagen-Tabelle darf nicht mehr gerendert werden (Dropdown statt Tabelle)')
assert.match(template, /id="bq-template-select"/, 'Z17: Vorlagen-Dropdown (bq-template-select) fehlt')
assert.match(template, /data-runs-months=/)
// Dozentinnen-Zuordnungen im Dozentinnen-Tab
assert.match(template, /id="bq-lecturer-assignments"/)
assert.ok(template.indexOf('id="bq-lecturer-assignments"') > template.indexOf('id="bq-panel-lecturers"'), 'Zuordnungen im Lecturers-Panel')

// Verhalten: Monat mit vorhandenem BQ-Durchlauf -> Accept-Button disabled + Tooltip
// (Smoke-Importe haben globalThis.FormData/document ueberschrieben — main.js-Mocks wiederherstellen)
globalThis.document.createElement = tagName => ({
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
})
globalThis.FormData = class {
    constructor(form) { this.form = form }
    entries() { return Object.entries(this.form.fields).map(([k, v]) => [k, v && typeof v === 'object' && 'value' in v ? v.value : v]) }
    get(name) {
        const v = this.form.fields[name]
        return v && typeof v === 'object' && 'value' in v ? v.value : v
    }
    getAll(name) {
        const value = this.get(name)
        if (value === undefined) return []
        return Array.isArray(value) ? value : [value]
    }
}
proposalAccept.disabled = false
proposalAccept.title = ''
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    return {
        ok: true,
        json: async () => ({
            data: {
                proposal: { startsOn: '2026-10-02', endsOn: '2026-10-12' },
                calendar: { complete: true, message: 'Kalender geprüft.', sources: [{ label: 'Schulferien', status: 'current', complete: true }] },
            },
        }),
    }
}
// Z36.1: belegter Monat (bq-runs-months enthaelt 2026-09) -> kein Request, Hinweis statt 409-POST
requests.length = 0
await fireProposal('2026-09')
assert.equal(requests.length, 0, 'Z36.1: belegter Monat darf keinen Vorschlag-Request senden')
assert.match(proposalResult.textContent, /bereits ein BQ-Durchlauf/, 'Z36.1: belegter Monat muss Hinweis zeigen')
// freier Monat -> GET + POST accept
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    if (String(url).includes('/accept')) {
        return { ok: true, status: 201, json: async () => ({ data: { created: true, run: { id: 78, label: 'BQ 2026-10', startsOn: '2026-10-02' } } }) }
    }
    return { ok: true, json: async () => ({ data: { proposal: { startsOn: '2026-10-02', endsOn: '2026-10-12' }, calendar: { complete: true, message: 'Kalender geprüft.', sources: [] } } }) }
}
requests.length = 0
await fireProposal('2026-10')
assert.ok(requests.some(r => String(r.url).includes('/api/proposals?year=2026&month=10')), 'Z36.1: freier Monat -> GET proposals')
assert.ok(requests.some(r => /\/api\/proposals\/2026\/10\/accept$/.test(String(r.url))), 'Z36.1: freier Monat -> direkter POST accept')
assert.match(feedback.textContent, /BQ 2026-10/)

// Jahresansicht: Monat mit runExists -> Accept-Button disabled + Tooltip + Statustext
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    return {
        ok: true,
        json: async () => ({ data: [
            { month: 9, runExists: true, proposal: { startsOn: '2026-09-04', endsOn: '2026-09-14', rejectedCandidates: [] }, calendar: { complete: true, message: 'Kalender geprüft.', sources: [] } },
            { month: 10, runExists: false, proposal: { startsOn: '2026-10-02', endsOn: '2026-10-12', rejectedCandidates: [] }, calendar: { complete: true, message: 'Kalender geprüft.', sources: [] } },
        ] }),
    }
}
yearForm.fields.proposalYear = '2026'
await fire('submit', { target: yearForm, preventDefault() {} })
assert.equal(yearProposalRows.children.length, 2)
const septCell = yearProposalRows.children[0].children[1]
const septAccept = septCell.children.find(c => c.dataset && c.dataset.yearAccept !== undefined)
assert.ok(septAccept, 'Accept-Button in Jahresansicht vorhanden')
assert.equal(septAccept.disabled, true, 'Jahres-Accept disabled bei runExists')
assert.match(septAccept.title, /bereits ein BQ-Durchlauf/, 'Tooltip in Jahresansicht')
assert.match(yearProposalRows.children[0].children[2].textContent, /vorhanden/, 'Statustext nennt vorhandenen Durchlauf')
const octCell = yearProposalRows.children[1].children[1]
const octAccept = octCell.children.find(c => c.dataset && c.dataset.yearAccept !== undefined)
assert.equal(octAccept.disabled, false, 'Jahres-Accept enabled bei freiem Monat')
console.log('UI restructure contracts (tabs, vorlagen, run-month gating) passed')

/* ---------- Vorlagen-Planer (Drag & Drop + Tastatur) + IBF kategorie/farbe v1.2 ---------- */
// Eigenen Fetch-Mock setzen (die Smoke-Importe weiter oben haben globalThis.fetch ueberschrieben)
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    const body = options && options.body ? JSON.parse(options.body) : {}
    if (String(url).includes('day-times')) {
        const dt = body.dayTimes || { start: '08:00', end: '16:00' }
        return { ok: true, json: async () => ({ data: { id: 1, key: 'central', version: 99, dayTimes: dt, modules: [] } }) }
    }
    if (String(url).includes('/modules/8') && options && options.method === 'PUT') {
        return { ok: true, json: async () => ({ data: { id: 1, key: 'central', version: 8, modules: [{ id: 8, moduleKey: 'modul-1', title: body.module.title, minutes: body.module.minutes, color: body.module.color, weekday: body.module.weekday }] } }) }
    }
    return { ok: true, json: async () => ({ data: { id: 1, key: 'central', version: 7, modules: [{ id: 1, moduleKey: 'neues-modul-x', title: 'Neues Modul X', minutes: 60, color: '#112233', weekday: 3 }] } }) }
}
// Smoke-Importe haben globalThis.document ersetzt — createElement für buildPlanerChip sicherstellen
if (typeof globalThis.document.createElement !== 'function') {
    globalThis.document.createElement = tagName => ({
        tagName,
        children: [],
        textContent: '',
        style: {},
        dataset: {},
        append(...children) { this.children.push(...children) },
        setAttribute() {},
        addEventListener() {},
        querySelector() { return null },
        insertBefore(child) { this.children.push(child) },
        focus() { this.focused = true },
    })
}
// Template-/CSS-/Script-Vertraege
assert.match(template, /data-planer-zone data-day-index="<\?php p\(\(string\)\(\$inSpan \? \$dayIndex : ''\)\); \?>" data-weekday=/, 'Tages-Spalten (serverseitig gerendert, day_index) fehlen')
assert.match(template, /data-planer-pool|data-planer-zone data-day-index=""/, 'Modul-Pool fehlt')
assert.match(template, /data-planer-dialog[^>]*role="dialog" aria-modal="true"/, 'Neu-Dialog fehlt oder ohne ARIA')
assert.match(template, /data-planer-new/, 'Neu-Button fehlt')
assert.match(template, /data-planer-module/, 'Planer-Chips fehlen')
assert.match(template, /data-planer-chip/, 'Farb-Badge fehlt')
assert.match(template, /name="kategorie"[^>]+maxlength="128"/, 'IBF Kategorie-Feld fehlt')
assert.match(template, /type="color"[^>]+name="farbe"/, 'IBF Farb-Feld fehlt')
assert.match(template, /data-kategorie="/, 'Übersichts-Zeile ohne data-kategorie')
assert.match(template, /data-farbe="/, 'Übersichts-Zeile ohne data-farbe')
assert.match(template, /bq-ibf-kat-chip/, 'Kategorie-Chip in Übersicht fehlt')
assert.match(css, /\.bq-planer-module/, 'Planer-CSS fehlt')
assert.match(css, /\.bq-planer-chip/, 'Chip-CSS fehlt')
assert.match(css, /#bq-planer-dialog\[hidden\]/, 'Dialog-hidden-CSS fehlt')
assert.match(css, /\.bq-planer-day-sunday/, 'duenne Sonntag-Spalte fehlt im CSS')
assert.match(css, /\.bq-planer-day-span/, 'Span-Markierung fehlt im CSS')
// Volle Woche Mo-So: 7 Tages-Zonen, Sonntag dünn + kein Drop-Ziel
assert.match(template, /7 => 'Sonntag'/, 'Sonntag fehlt in den Planer-Tagen')
assert.match(template, /bq-planer-day-sunday/, 'Sonntag-Spalte (duenn) fehlt')
assert.match(template, /data-planer-disabled="1"/, 'Sonntag muss als nicht dropbar markiert sein')
assert.match(template, /data-in-span="1"/, 'BQ-Span-Markierung (data-in-span) fehlt')
assert.match(template, /bq-planer-day-span/, 'Span-CSS-Klasse fehlt')
assert.doesNotMatch(template, /bq-planer-span-note[\s\S]*?Kurstage 1-%s ab %s/, 'Z35: Hinweis auf die Kurstag-Spanne muss entfallen sein')
// Tageswahl-Dropdown entfernt (Simon): keine Selects pro Modul mehr
assert.doesNotMatch(template, /data-planer-weekday-select/, 'Tageswahl-Dropdown darf nicht mehr gerendert werden')
assert.doesNotMatch(script, /data-planer-weekday-select/, 'main.js darf kein Wochentag-Select mehr verwenden')
assert.match(script, /ArrowLeft|ArrowRight/, 'main.js ohne Tastatur-Alternative (Pfeiltasten)')
assert.match(script, /planerDisabled !== '1'/, 'main.js ignoriert disabled-Zonen (Sonntag) nicht als Drop-Ziel')
assert.match(script, /\/move`|\/move'|modules\/\$\{encodeURIComponent\(moduleId\)\}\/move/, 'main.js ohne Move-Endpoint')
assert.match(ibfScript, /kategorie: fd\.get\('kategorie'\)/, 'ibf.js-Payload ohne kategorie')
assert.match(ibfScript, /farbe:/, 'ibf.js-Payload ohne farbe')
assert.match(ibfScript, /set\('kategorie', ds\.kategorie\)/, 'ibf.js Editieren ohne kategorie')

// Drag & Drop: Chip 7 aus dem Pool auf Kurstag 3 ziehen
const flush = () => new Promise(resolve => setTimeout(resolve, 0))
const dt = { _d: {}, setData(t, v) { this._d[t] = v }, getData(t) { return this._d[t] ?? '' }, effectAllowed: '', dropEffect: '' }
await fire('dragstart', { target: chipPool7, dataTransfer: dt })
assert.equal(dt._d['text/plain'], '7', 'dragstart setzt die Modul-ID')
requests.length = 0
await fire('dragover', { target: planerZones[3], dataTransfer: dt, preventDefault() {} })
await fire('drop', { target: planerZones[3], dataTransfer: dt, preventDefault() {} })
await flush()
const moveReq = requests.find(r => r.url.includes('/api/curriculum-template/modules/7/move'))
assert.ok(moveReq, 'Move-Request an NC-Endpunkt fehlt')
assert.equal(moveReq.options.method, 'POST')
assert.deepEqual(JSON.parse(moveReq.options.body), { dayIndex: 3, beforeModuleId: null }, 'Move-Payload dayIndex=3 (Kurstag 3)')
assert.ok(planerZones[3].children.includes(chipPool7), 'Chip liegt nach Drop in der Kurstag-3-Zone')
assert.equal(chipPool7.dataset.dayIndex, '3', 'Chip-dataset.dayIndex aktualisiert')

// Drag & Drop auf Kurstag 6 ist zulaessig
requests.length = 0
await fire('drop', { target: planerZones[6], dataTransfer: dt, preventDefault() {} })
await flush()
const moveSat = requests.find(r => r.url.includes('/modules/7/move'))
assert.ok(moveSat, 'Move-Request nach Drop auf Kurstag 6 fehlt')
assert.deepEqual(JSON.parse(moveSat.options.body), { dayIndex: 6, beforeModuleId: null }, 'Drop auf Kurstag 6 -> dayIndex=6')
assert.ok(planerZones[6].children.includes(chipPool7), 'Chip liegt nach Drop in der Kurstag-6-Zone')

// Sonntags-Marker (dayIndex '', disabled) ist KEIN Drop-Ziel: dragover/drop senden keinen Request
requests.length = 0
await fire('dragover', { target: planerZones[11], dataTransfer: dt, preventDefault() {} })
await fire('drop', { target: planerZones[11], dataTransfer: dt, preventDefault() {} })
await flush()
assert.equal(requests.filter(r => r.url.includes('/move')).length, 0, 'Drop auf Sonntags-Marker darf keinen Request senden')
assert.ok(!planerZones[11].children.includes(chipPool7), 'Chip darf nicht in der Sonntags-Marker-Spalte landen')

// Tastatur-Alternative ohne Dropdown: Pfeiltaste rechts auf fokussiertem Chip (aktuell Kurstag 6) -> Kurstag 7
requests.length = 0
await fire('keydown', { target: chipPool7, key: 'ArrowRight', preventDefault() {} })
await flush()
const moveKey = requests.find(r => r.url.includes('/modules/7/move'))
assert.ok(moveKey, 'Move-Request nach Pfeiltaste fehlt')
assert.deepEqual(JSON.parse(moveKey.options.body), { dayIndex: 7, beforeModuleId: null }, 'Pfeiltaste rechts: Kurstag 6 -> 7 (zyklisch ueber 1..workdayCount)')
assert.ok(planerZones[7].children.includes(chipPool7), 'Chip nach Pfeiltaste in Kurstag-7-Zone')
// Pfeiltaste links von Kurstag 7 -> zurueck auf Kurstag 6
requests.length = 0
await fire('keydown', { target: chipPool7, key: 'ArrowLeft', preventDefault() {} })
await flush()
const moveKeyL = requests.find(r => r.url.includes('/modules/7/move'))
assert.deepEqual(JSON.parse(moveKeyL.options.body), { dayIndex: 6, beforeModuleId: null }, 'Pfeiltaste links: Kurstag 7 -> 6')

// Z8 Wochentabelle: Zeit-Shift per Button (−15/+15 Min.) statt Reihenfolge
// chipDay18: Montag, startsAt 09:00, 90 Min., Tagesbereich 09:00-16:00 -> +15 -> 09:15
const laterTarget = {
    hasAttribute(name) { return name === 'data-planer-later' },
    closest(sel) {
        if (sel === '[data-planer-earlier], [data-planer-later]') return laterTarget
        if (sel === '[data-planer-module]') return chipDay18
        if (sel === '[data-planer-zone]') return planerZones[1]
        return null
    },
}
requests.length = 0
await fire('click', { target: laterTarget })
await flush()
const shiftReq = requests.find(r => r.url.includes('/modules/8/move'))
assert.ok(shiftReq, 'Zeit-Shift-Request (−15/+15) fehlt')
assert.deepEqual(JSON.parse(shiftReq.options.body), { dayIndex: 1, beforeModuleId: null, startsAt: '09:15' }, '+15 Min. -> startsAt 09:15 (15er-Raster)')
assert.equal(chipDay18.dataset.startsAt, '09:15', 'Chip-dataset.startsAt nach Shift aktualisiert')

// Tastatur: ArrowDown auf Chip in Montag -> 09:15, ArrowUp -> zurueck auf 09:00
requests.length = 0
await fire('keydown', { target: chipDay18, key: 'ArrowDown', preventDefault() {} })
await flush()
const keyDown = requests.find(r => r.url.includes('/modules/8/move'))
assert.ok(keyDown, 'Move-Request nach ArrowDown fehlt')
assert.deepEqual(JSON.parse(keyDown.options.body), { dayIndex: 1, beforeModuleId: null, startsAt: '09:30' }, 'ArrowDown: 09:15 + 15 Min. = 09:30')
requests.length = 0
await fire('keydown', { target: chipDay18, key: 'ArrowUp', preventDefault() {} })
await flush()
const keyUp = requests.find(r => r.url.includes('/modules/8/move'))
assert.ok(keyUp, 'Move-Request nach ArrowUp fehlt')
assert.deepEqual(JSON.parse(keyUp.options.body), { dayIndex: 1, beforeModuleId: null, startsAt: '09:15' }, 'ArrowUp: 09:30 - 15 Min. = 09:15')

// Vertikales Drag & Drop: clientY -> Startzeit (Snap 15 Min., im Tagesbereich geklemmt)
// Zone 3 (Kurstag 3): rect.top=100, rangeStart=480, pxPerMin=1 -> clientY=175 => 480+75=555 => 09:15
requests.length = 0
await fire('drop', { target: planerZones[3], dataTransfer: dt, clientY: 175, preventDefault() {} })
await flush()
const vDrop = requests.find(r => r.url.includes('/api/curriculum-template/modules/7/move'))
assert.ok(vDrop, 'Vertikaler Drop-Request fehlt')
assert.deepEqual(JSON.parse(vDrop.options.body), { dayIndex: 3, beforeModuleId: null, startsAt: '09:15' }, 'Vertikaler Drop: clientY 175 -> 09:15 (Snap aufs 15er-Raster)')
// Snapping: clientY=178 => 480+78=558 => snap 555 => 09:15
requests.length = 0
await fire('drop', { target: planerZones[3], dataTransfer: dt, clientY: 178, preventDefault() {} })
await flush()
const vSnap = requests.find(r => r.url.includes('/api/curriculum-template/modules/7/move'))
assert.equal(JSON.parse(vSnap.options.body).startsAt, '09:15', 'Snapping auf 15-Minuten-Raster (558 -> 555)')
// Klemmung an Tagesbeginn: clientY=100 => 480 => snap 480 => clamp auf dayStart 540 => 09:00
requests.length = 0
await fire('drop', { target: planerZones[3], dataTransfer: dt, clientY: 100, preventDefault() {} })
await flush()
const vClamp = requests.find(r => r.url.includes('/api/curriculum-template/modules/7/move'))
assert.equal(JSON.parse(vClamp.options.body).startsAt, '09:00', 'Klemmung an Tagesbeginn (480 -> 09:00)')

// Z8 Struktur: Wochentabelle mit Zeitachse, Blöcke positioniert, Zeit-Labels
assert.match(template, /data-planer-week[\s\S]*?data-range-start=/, 'Planer-Raster mit Zeitbereich (data-planer-week) fehlt')
assert.match(template, /bq-planer-time-axis/, 'Zeitachse fehlt')
assert.match(template, /bq-planer-hour-label/, 'Stunden-Labels an der Zeitachse fehlen')
assert.match(template, /data-planer-zone data-day-index=.*data-day-start=/s, 'Tages-Spalte als Drop-Zone mit Tagesbereich fehlt')
assert.match(template, /bq-planer-block/, 'Modul-Block-Klasse fehlt')
assert.match(template, /data-starts-at=/, 'Block ohne data-starts-at')
assert.match(template, /bq-planer-module-time/, 'Zeit-Indikator im Block fehlt')
assert.doesNotMatch(template, /\$blockTop|\$blockHeight/, 'Z16: lineare Block-Positionierung (top/height in px) darf nicht mehr im Template stehen')
assert.match(template, /data-planer-earlier/, 'Button 15 Min. frueher fehlt')
assert.match(template, /data-planer-later/, 'Button 15 Min. spaeter fehlt')
assert.doesNotMatch(template, /data-planer-up/, 'altes data-planer-up darf nicht mehr gerendert werden')
assert.match(css, /\.bq-planer-week\s*\{\s*display: grid/, 'Wochentabelle als CSS-Grid fehlt')
assert.match(css, /\.bq-planer-day-canvas\s*\{[^}]*position:\s*relative/s, 'Z22: Tages-Canvas muss Anker (position: relative) fuer die absolut positionierten Bloecke sein')
assert.match(css, /\.bq-planer-block\s*\{[^}]*position:\s*absolute[^}]*left:\s*2px[^}]*right:\s*2px/s, 'Z22: Modul-Block muss absolute (left/right 2px) positioniert sein, damit top die Startzeit abbildet')
assert.match(css, /repeating-linear-gradient/, 'Stundenraster (Zeitlinien) fehlt')
assert.match(css, /\.bq-planer-hour-label/, 'Zeitachsen-Label-CSS fehlt')
assert.match(script, /snapQuarter|Math\.floor\(minutes \/ 15\) \* 15|\/ 15\) \* 15/, 'main.js ohne 15-Minuten-Snapping')
assert.match(script, /data-planer-earlier|data-planer-later/, 'main.js ohne Zeit-Shift-Buttons')
assert.match(script, /ArrowUp|ArrowDown/, 'main.js ohne Tastatur-Zeit-Shift (↑/↓)')
console.log('Z8 Wochentabelle (Zeitachse, Blöcke, vertikales Drag, Tastatur) JS contracts passed')

// Neu-Dialog öffnen, Modul anlegen (POST /api/curriculum-template/modules)
planerNewListener()
assert.equal(planerDialog.hidden, false, 'Neu-Button oeffnet den Dialog')
requests.length = 0
await planerSubmitListener({ preventDefault() {} })
await flush()
const addReq = requests.find(r => r.url.includes('/api/curriculum-template/modules') && !r.url.includes('/move'))
assert.ok(addReq, 'Anlege-Request fehlt')
assert.equal(addReq.options.method, 'POST')
const addBody = JSON.parse(addReq.options.body)
assert.equal(addBody.module.title, 'Neues Modul X')
assert.equal(addBody.module.minutes, 60)
assert.equal(addBody.module.color, '#112233')
assert.equal(addBody.module.dayIndex, 3, 'Modul mit Kurstag 3 angelegt')
assert.equal(planerDialog.hidden, true, 'Dialog nach erfolgreichem Anlegen geschlossen')
assert.ok(planerZones[3].children.some(c => c.dataset && c.dataset.moduleId === '1'), 'Neuer Chip (id=1) in Kurstag-3-Zone')
// Escape schliesst den Dialog
planerDialog.hidden = false
for (const cb of docListeners['keydown'] || []) cb({ key: 'Escape' })
assert.equal(planerDialog.hidden, true, 'Escape schliesst den Dialog')
console.log('Vorlagen-Planer + IBF kategorie/farbe (v1.2) JS contracts passed')

/* ---------- Modul-Chip Edit-Button: Dialog vorausgefuellt + PUT-Update ---------- */
// (a) Template: Edit-Button mit aria-label am Chip
assert.match(template, /data-planer-edit/, 'Edit-Button (data-planer-edit) fehlt am Modul-Chip')
assert.match(template, /data-planer-edit aria-label="<\?php p\(\$l->t\('Modul bearbeiten'\)\); \?>"/, 'Edit-Button ohne aria-label (l10n)')
assert.match(script, /data-planer-edit/, 'main.js ohne Edit-Button-Handler')
assert.match(script, /\/api\/curriculum-template\/modules\/\$\{encodeURIComponent\(/, 'main.js ohne PUT-Modul-Endpoint')
assert.match(script, /expectedVersion/, 'main.js sendet kein expectedVersion')

// (b) Klick auf Edit-Button oeffnet den Dialog vorausgefuellt im Edit-Modus
requests.length = 0
const editTarget = { closest(sel) { return sel === '[data-planer-edit]' ? editTarget : (sel === '[data-planer-module]' ? chipDay18 : null) } }
await fire('click', { target: editTarget })
assert.equal(planerDialog.hidden, false, 'Dialog nach Edit-Klick nicht geoeffnet')
assert.equal(planerForm.dataset.mode, 'edit', 'Dialog-Modus nicht auf edit gesetzt')
assert.equal(planerForm.dataset.method, 'PUT', 'HTTP-Methode nicht PUT')
assert.match(planerForm.dataset.endpoint, /\/modules\/8(\?|$)/, 'Endpoint zeigt nicht auf /modules/8')
assert.equal(planerForm.fields.title.value, 'Modul 1', 'Titel nicht vorausgefuellt')
assert.equal(planerForm.fields.minutes.value, '90', 'Minuten nicht vorausgefuellt')
assert.equal(planerForm.fields.dayIndex.value, '1', 'Kurstag nicht vorausgefuellt')
assert.match(planerDialogTitle.textContent, /bearbeiten/, 'Dialog-Titel nennt nicht den Edit-Modus')

// (c) Aendern + Submit -> PUT mit expectedVersion, Chip ohne Reload aktualisiert
planerForm.fields.title.value = 'Modul 1 bearbeitet'
planerForm.fields.color.value = '#FF8800'
planerSubmitListener({ preventDefault() {} })
await new Promise(r => setTimeout(r, 0))
const putReq = requests.find(r => String(r.url).includes('/modules/8') && r.options && r.options.method === 'PUT')
assert.ok(putReq, 'Kein PUT-Request an /modules/8 abgeschickt')
const putBody = JSON.parse(putReq.options.body)
assert.equal(putBody.module.title, 'Modul 1 bearbeitet', 'PUT-Payload ohne neuen Titel')
assert.equal(putBody.module.color, '#FF8800', 'PUT-Payload ohne neue Farbe')
assert.equal(putBody.expectedVersion, 7, 'expectedVersion fehlt im PUT-Payload')
assert.equal(chipDay18.dataset.title, 'Modul 1 bearbeitet', 'Chip dataset.title nicht aktualisiert')
assert.match(chipDay18.titleEl.textContent, /Modul 1 bearbeitet/, 'Chip-Titel nicht aktualisiert')
assert.equal(chipDay18.badge.style.backgroundColor, '#FF8800', 'Chip-Badge-Farbe nicht aktualisiert')
assert.equal(planerDialog.hidden, true, 'Dialog nach erfolgreichem Update nicht geschlossen')

// (d) ESC nach Oeffnen bricht ab ohne Request
requests.length = 0
await fire('click', { target: editTarget })
assert.equal(planerForm.dataset.mode, 'edit', 'Dialog nicht wieder im Edit-Modus')
for (const cb of docListeners['keydown'] || []) cb({ key: 'Escape' })
assert.equal(planerDialog.hidden, true, 'ESC schliesst den Edit-Dialog nicht')
assert.equal(requests.length, 0, 'ESC darf keinen Request ausloesen')
assert.equal(planerForm.dataset.mode, 'create', 'Dialog-Modus nach ESC nicht zurueckgesetzt')
console.log('Modul-Chip Edit-Button (PUT-Update) JS contracts passed')

// (e) Regression: appweiter generischer Submit-Handler darf das Planer-Formular NICHT doppelt abfeuern
requests.length = 0
await fire('click', { target: editTarget })
planerForm.fields.title.value = 'Modul 1 nochmal'
await fire('submit', { target: planerForm, preventDefault() {} }) // app-weiter Handler (darf ueberspringen)
await planerSubmitListener({ preventDefault() {} }) // planer-eigener Handler (darf senden)
await flush()
const editReqs = requests.filter(r => String(r.url).includes('/modules/8'))
assert.equal(editReqs.length, 1, 'Genau ein Request an /modules/8 erwartet, got ' + editReqs.length)
assert.ok(JSON.parse(editReqs[0].options.body).module, 'Request muss den module-Wrapper haben (kein Doppel-Handler)')
console.log('Planer-Formular Doppel-Submit-Regression passed')

/* ---------- Z7/Z11: Zentrale Tageszeiten im Planer (change -> PUT day-times) ---------- */
// (a) Template-Vertrag: zentrale time-Inputs im Planer-Kopf, keine per-Tag-Inputs mehr
assert.match(template, /data-planer-day-time="start"/, 'zentraler time-Input Beginn fehlt')
assert.match(template, /data-planer-day-time="end"/, 'zentraler time-Input Ende fehlt')
assert.doesNotMatch(template, /data-planer-time="/, 'per-Tag time-Inputs muessen entfernt sein')
assert.ok(template.includes("p($planerDayTimes['start'])"), 'zentraler Beginn aus $planerDayTimes fehlt')
assert.ok(template.includes("p($planerDayTimes['end'])"), 'zentrales Ende aus $planerDayTimes fehlt')
assert.match(template, /intdiv\(\$planerDayStartMin, 60\) \* 60/, 'Achse leitet sich vom zentralen Beginn ab')
assert.match(script, /data-planer-day-time/, 'main.js ohne Handler fuer zentrale Tageszeiten')
assert.match(script, /api\/curriculum-template\/day-times/, 'main.js ohne day-times Endpoint')
assert.doesNotMatch(script, /weekday-times/, 'main.js darf nicht mehr auf weekday-times schreiben')
assert.match(script, /Shared\.ui\.Notice/, 'main.js ohne flz_shared Notice')
// (b) change am zentralen Beginn -> PUT day-times mit Paar + expectedVersion, Version + Achse/Zonen aktualisiert
requests.length = 0
planerDayTimeStart.value = '08:30'
planerDayTimeEnd.value = '17:00'
await fire('change', { target: { closest: sel => (sel === '[data-planer-day-time]' ? planerDayTimeStart : null) } })
await flush()
const dtReq = requests.find(r => String(r.url).includes('day-times'))
assert.ok(dtReq, 'Kein PUT an day-times')
assert.equal(dtReq.options.method, 'PUT', 'Methode muss PUT sein')
const dtBody = JSON.parse(dtReq.options.body)
assert.equal(dtBody.dayTimes.start, '08:30', 'geaenderter Beginn fehlt im Paar')
assert.equal(dtBody.dayTimes.end, '17:00', 'Ende fehlt im Paar')
assert.equal(dtBody.expectedVersion, 7, 'expectedVersion aus hidden input fehlt')
assert.equal(curriculumVersionInput.value, '99', 'hidden expectedVersion nicht auf neue Version aktualisiert')
assert.equal(planerWeekEl.dataset.rangeStart, '480', 'Achse startet nach Save bei 08:00 (abgerundet)')
assert.equal(planerWeekEl.dataset.rangeEnd, '1080', 'Achse endet bei 18:00 (aufgerundet)')
assert.equal(planerWeeks.length, 1, 'Z14: genau eine Wochenzeile wird gelesen')
const mondayZone = planerZones.find(z => z.dataset.dayIndex === '1')
assert.equal(mondayZone.dataset.dayStart, '510', 'Zonen-dayStart auf 08:30 aktualisiert')
assert.equal(mondayZone.dataset.dayEnd, '1020', 'Zonen-dayEnd auf 17:00 aktualisiert')
assert.match(feedback.textContent, /gespeichert/, 'Erfolgs-Feedback fehlt')
planerDayTimeStart.value = '08:00'
planerDayTimeEnd.value = '16:00'
console.log('Z7/Z11 zentrale Tageszeiten (PUT day-times) JS contracts passed')

/* ---------- Z10: Vorlagen-Tab Layout (Legacy weg, Titel oben, Scroll-Wrapper, einklappbarer Pool) ---------- */
// (a) Template-Struktur
assert.match(template, /id="bq-template-title-form"/, 'Vorlagenname-Form oben fehlt')
assert.ok(template.indexOf('id="bq-template-title-form"') > template.indexOf('id="bq-panel-templates"'), 'Titelfeld muss im Vorlagen-Panel stehen')
assert.ok(template.indexOf('id="bq-template-title-form"') < template.indexOf('data-planer-week'), 'Titelfeld muss vor dem Planer stehen')
assert.match(template, /class="bq-planer-scroll"[^>]*tabindex="0"[^>]*role="region"/, 'Scroll-Wrapper (tabindex/role=region) fehlt')
assert.ok(template.indexOf('class="bq-planer-scroll"') < template.indexOf('data-planer-week'), 'Scroll-Wrapper muss die Wochentabelle umschliessen')
assert.ok(template.indexOf('data-planer-week') < template.indexOf('class="bq-planer-scroll"') + template.slice(template.indexOf('class="bq-planer-scroll"')).indexOf('</div>'), 'Wochentabelle nicht innerhalb des Scroll-Wrappers')
assert.match(template, /<details class="bq-planer-pool"[^>]*data-planer-pool[^>]*>\s*<summary>/, 'Modul-Pool als details/summary fehlt')
// (b) CSS: horizontal nur im inneren Wrapper, sticky Zeitachse, sichtbarer Fokus
assert.match(css, /\.bq-planer-scroll\s*\{[^}]*overflow-x:\s*auto/, 'Scroll-Wrapper ohne overflow-x:auto')
assert.match(css, /\.bq-planer-scroll:focus-visible/, 'Scroll-Wrapper ohne sichtbaren Fokus')
assert.match(css, /\.bq-planer-time-axis\s*\{[^}]*position:\s*sticky[^}]*left:\s*0/, 'Zeitachse nicht sticky links')
assert.match(css, /\.bq-planer-pool > summary:focus-visible/, 'Pool-summary ohne sichtbaren Fokus')
assert.match(css, /\.bq-planer-week\s*\{[^}]*min-width:/, 'Wochentabelle ohne min-width (kein innerer Scroll)')
// (c) main.js: Legacy-Handler entfernt, Pool-Toggle mit localStorage
assert.doesNotMatch(script, /data-add-curriculum-module/, 'main.js enthaelt noch Legacy-Add-Handler')
assert.doesNotMatch(script, /data-curriculum-move/, 'main.js enthaelt noch Legacy-Move/Remove-Handler')
assert.match(script, /\[data-planer-pool\]/, 'main.js ohne Pool-Referenz')
assert.match(script, /flzbqplanung\.planerPoolOpen/, 'main.js ohne Pool-Zustand im localStorage')
assert.match(script, /'toggle'/, 'main.js ohne toggle-Listener am Pool')
// (d) Verhalten: Pool-Toggle persistiert den Zustand lokal
const poolStorage = {}
globalThis.localStorage = {
    getItem: k => (k in poolStorage ? poolStorage[k] : null),
    setItem: (k, v) => { poolStorage[k] = String(v) },
}
planerPoolEl.open = false
planerPoolEl.fire('toggle')
assert.equal(poolStorage['flzbqplanung.planerPoolOpen'], '0', 'Pool-Zustand (zu) nicht persistiert')
assert.equal(planerPoolEl.attributes['aria-expanded'], 'false', 'Z15: aria-expanded=false nach Einklappen fehlt')
assert.equal(planerSideEl.classes['bq-planer-side-collapsed'], true, 'Z15: Collapse-Klasse am Side-Wrapper fehlt')
planerPoolEl.open = true
planerPoolEl.fire('toggle')
assert.equal(poolStorage['flzbqplanung.planerPoolOpen'], '1', 'Pool-Zustand (offen) nicht persistiert')
assert.equal(planerPoolEl.attributes['aria-expanded'], 'true', 'Z15: aria-expanded=true nach Aufklappen fehlt')
assert.equal(planerSideEl.classes['bq-planer-side-collapsed'], false, 'Z15: Collapse-Klasse muss beim Aufklappen entfernt werden')
delete globalThis.localStorage
console.log('Z10 Vorlagen-Tab Layout ... passed')

/* ---------- Z11: Spalten ab Start-Wochentag ueber die Kurstag-Folge (Default Fr=5) ---------- */
assert.match(template, /while \(\$planerIdx < \$planerWorkdayCount\)/, 'Kurstag-Folge ab startWeekday fehlt')
assert.match(template, /foreach \(\$planerColumns as \$col\)/, 'Spalten iterieren nicht ueber die Kurstag-Folge')
assert.doesNotMatch(template, /planerWeekdayOrder/, 'altes $planerWeekdayOrder entfernt')
assert.doesNotMatch(template, /foreach \(\$planerWeekdays as \$wdNum\)/, 'starre Mo-So-Reihenfolge noch vorhanden')
// Default startWeekday=5 (Freitag), workdayCount=10 -> Fr,Sa,(So),Mo,Di,Mi,Do,Fr,Sa,(So),Mo,Di
assert.ok((() => {
    const start = 5, count = 10
    const cols = []
    let wd = start, idx = 0
    while (idx < count) {
        if (wd === 7) cols.push({ weekday: 7, dayIndex: null })
        else { idx++; cols.push({ weekday: wd, dayIndex: idx }) }
        wd = wd % 7 + 1
    }
    return cols.map(c => c.dayIndex === null ? 'So' : c.weekday).join(',') === '5,6,So,1,2,3,4,5,6,So,1,2'
})(), 'Kurstag-Folge ab Freitag muss Fr,Sa,(So),Mo,Di,Mi,Do,Fr,Sa,(So),Mo,Di sein')
// Kanonische weekday-Nummern bleiben als BC-Attribut an den Drop-Zonen erhalten
assert.match(template, /data-day-index="<\?php p\(\(string\)\(\$inSpan \? \$dayIndex : ''\)\); \?>" data-weekday="<\?php p\(\(string\)\$wdNum\); \?>"/, 'Zonen muessen day_index + BC-weekday tragen')
// Sonntag bleibt duenn/disabled, egal an welcher Position
assert.match(template, /\$isSunday = \$wdNum === 7;/, 'Sonntag-Erkennung fehlt')
assert.match(template, /\$isSunday\): \?> bq-planer-day-sunday/, 'Sonntag-Spalte muss duenn bleiben')
assert.match(template, /\$disabled = !\$inSpan \|\| \$isSunday;/, 'Sonntag/beyond bleibt kein Drop-Ziel')
assert.match(template, /\$disabled\): \?> data-planer-disabled="1"/, 'Sonntag bleibt als nicht dropbar markiert')
// main.js: Drag/Tastatur arbeiten weiter mit kanonischen Nummern (Mo=1..So=7), kein Umbau noetig
assert.match(script, /planerDays = Array\.from\(\{ length: planerWorkdayCount \}/, 'Tastatur-Days 1..workdayCount (Z12)')
console.log('Z11 zyklische Spalten ab startWeekday JS contracts passed')

/* ---------- Z12/Z14: Eine Tabellenzeile + day_index (Kurstag 1..workdayCount), Sonntage als Marker ---------- */
// (a) Template: keine Wochenzeilen mehr, Span ueber alle Kurstage, Sonntag-Marker ohne day_index
assert.doesNotMatch(template, /planerWeekCount|weekRow/, 'Z14: Wochenzeilen (weekRow/planerWeekCount) sind obsolet')
assert.equal((template.match(/data-planer-week /g) || []).length, 1, 'Z14: genau eine Tabellenzeile')
assert.match(template, /\$inSpan = \$dayIndex !== null;/, 'Z14: Span-Markierung deckt alle Kurstage ab (Marker ausgenommen)')
assert.match(template, /data-workday-count="<\?php p\(\(string\)\$planerWorkdayCount\); \?>"/, 'Z12: workdayCount am Scroll-Wrapper fehlt')
assert.doesNotMatch(template, /Kurstage 1-%s ab %s \(Sonntage ausgeschlossen\)/, 'Z35: Hinweistext Kurstage (Sonntage ausgeschlossen) muss entfallen sein')
assert.match(template, /grid-template-columns: <\?php p\(\$planerGridColumns\); \?>/, 'Z14: inline Grid-Spalten fehlen')
assert.match(template, /name="dayIndex"/, 'Z12: Dialog-Select auf dayIndex fehlt')
assert.match(template, /data-planer-module[\s\S]*?data-day-index=/, 'Z12: Modul-Chips muessen data-day-index tragen')
// (b) main.js: workdayCount aus dem Scroll-Wrapper, planerDays 1..workdayCount, Wochenzeilen-Liste
assert.match(script, /querySelector\('\.bq-planer-scroll'\)/, 'Z12: main.js liest den Scroll-Wrapper nicht')
assert.match(script, /dataset\.workdayCount/, 'Z12: main.js liest workdayCount nicht')
assert.match(script, /querySelectorAll\('\[data-planer-week\]'\)/, 'Z12: main.js liest die Wochenzeilen nicht')
assert.match(script, /zoneOf = \(dayIndex\) => planerZones\.find\(zone => String\(zone\.dataset\.dayIndex/, 'Z12: zoneOf arbeitet nicht mit dayIndex')
assert.match(script, /\{ dayIndex: dayIndex === '' \|\| dayIndex === null \? null : Number\(dayIndex\), beforeModuleId/, 'Z12: Move-Payload ohne dayIndex')
assert.doesNotMatch(script, /dataset\.weekday/, 'Z12: main.js darf nicht mehr auf dataset.weekday lesen')
// (c) Verhalten: Drop in die Kurstag-8-Spalte -> dayIndex 8 (bei workdayCount=10)
requests.length = 0
await fire('drop', { target: planerZones[8], dataTransfer: dt, preventDefault() {} })
await flush()
const moveW2 = requests.find(r => r.url.includes('/modules/7/move'))
assert.ok(moveW2, 'Z14: Drop in Kurstag-8-Spalte sendet keinen Move-Request')
assert.deepEqual(JSON.parse(moveW2.options.body), { dayIndex: 8, beforeModuleId: null }, 'Z14: Drop auf Kurstag 8 -> dayIndex=8 (nicht weekday)')
assert.ok(planerZones[8].children.includes(chipPool7), 'Z14: Chip liegt nach Drop in der Kurstag-8-Zone')
// (d) Tastatur: zyklisch ueber alle Kurstage 1..10 (10 -> ArrowRight -> 1)
requests.length = 0
chipPool7.dataset.dayIndex = '10'
await fire('keydown', { target: chipPool7, key: 'ArrowRight', preventDefault() {} })
await flush()
const wrapReq = requests.find(r => r.url.includes('/modules/7/move'))
assert.ok(wrapReq, 'Z12: Pfeiltaste auf Kurstag 10 sendet keinen Request')
assert.deepEqual(JSON.parse(wrapReq.options.body), { dayIndex: 1, beforeModuleId: null }, 'Z12: ArrowRight auf Kurstag 10 -> wrap auf Kurstag 1')
// (e) Z14: Sonntags-Marker-Zonen haben dayIndex '' und sind nicht dropbar
assert.equal(planerZones[11].dataset.dayIndex, '', 'Z14: Sonntags-Marker ohne day_index')
assert.equal(planerZones[12].dataset.dayIndex, '', 'Z14: zweiter Sonntags-Marker ohne day_index')
assert.equal(planerZones[11].dataset.planerDisabled, '1', 'Z14: Sonntags-Marker disabled')
console.log('Z12/Z14 Eine-Zeile + day_index + Sonntags-Marker JS contracts passed')

/* ---------- Z13: Zeitlegende unter die Tagesheader + "Neues Modul" in die Start-Ende-Zeile ---------- */
// (a) Template: Header-Zeile (bq-planer-week-head) VOR der Zeitachse, spannt ueber alle Spalten (display:contents -> Zeile 1 inkl. Achsen-Spalte)
assert.ok(template.includes('bq-planer-week-head'), 'Z13: Header-Wrapper (bq-planer-week-head) fehlt')
assert.ok(template.indexOf('bq-planer-week-head') > template.indexOf('data-planer-week'), 'Z13: Header-Wrapper muss innerhalb der Wochenzeile liegen')
assert.ok(template.indexOf('bq-planer-week-head') < template.indexOf('bq-planer-time-axis'), 'Z13: Header-Zeile muss VOR der Zeitlegende stehen (Legende startet unterhalb der Header)')
assert.match(template, /class="bq-planer-head-axis" aria-hidden="true"/, 'Z13: leere Kopfzelle ueber der Zeitlegende fehlt')
assert.match(template, /<div class="bq-planer-day-head[\s\S]*?<\/div>/, 'Z13: Tagesheader fehlen in der Header-Zeile')
assert.ok(template.indexOf('bq-planer-day-head') < template.indexOf('bq-planer-time-axis'), 'Z13: Tagesheader muessen in der Zeile ueber der Legende liegen')
// (b) CSS: Header spannt ueber alle Spalten, Achse in Zeile 2; Button rechts in der day-times-Zeile
assert.match(css, /\.bq-planer-week-head\s*\{\s*display:\s*contents/, 'Z13: Header-Zeile muss via display:contents ueber alle Grid-Spalten spannen')
assert.match(css, /\.bq-planer-head-axis\s*\{/, 'Z13: Kopfzelle ueber der Zeitlegende ohne Stil')
const dayTimesBlock = (template.match(/class="bq-planer-day-times"[^>]*>([\s\S]*?)<\/div>/) || [])[1] || ''
assert.ok(dayTimesBlock.length > 0, 'Z15: day-times-Zeile nicht gefunden')
assert.ok(!dayTimesBlock.includes('data-planer-new'), 'Z15: Neu-Button darf nicht mehr in der day-times-Zeile sitzen')
// (c) "Neues Modul"-Button: GENAU EINER, in der day-times-Zeile, nicht mehr unten an der Planer-Karte
const newBtnCount = (template.match(/data-planer-new/g) || []).length
assert.equal(newBtnCount, 1, 'Z13: genau ein data-planer-new erwartet, gefunden: ' + newBtnCount)
assert.doesNotMatch(template, /<\/div>\s*<p><button[^>]*data-planer-new/, 'Z13/Z15: alter Button unterhalb der Tabelle darf nicht mehr existieren')
// Button bleibt funktional verdrahtet (ID/Vertrag unveraendert)
assert.match(script, /querySelector\('\[data-planer-new\]'\)/, 'Z13: main.js verdrahtet den Neu-Button nicht mehr')
console.log('Z13 Zeitlegende unter den Headern + Neu-Button oben JS contracts passed')

/* ---------- Z15: "Neues Modul" links oben ueber dem Pool + Pool kollabiert zu schmaler Leiste ---------- */
// (a) Template: genau EIN Neu-Button, ganz links oben in der Side-Spalte ueber dem Modul-Pool
const z15newCount = (template.match(/data-planer-new/g) || []).length
assert.equal(z15newCount, 1, 'Z15: genau ein data-planer-new erwartet, gefunden: ' + z15newCount)
assert.ok(template.indexOf('class="bq-planer-side"') > template.indexOf('class="bq-planer"'), 'Z15: Side-Spalte (bq-planer-side) fehlt im Planer')
assert.ok(template.indexOf('data-planer-new') > template.indexOf('class="bq-planer-side"'), 'Z15: Neu-Button muss innerhalb der Side-Spalte liegen')
assert.ok(template.indexOf('data-planer-new') < template.indexOf('data-planer-pool'), 'Z15: Neu-Button muss oberhalb des Modul-Pools liegen')
assert.ok(template.indexOf('data-planer-new') > template.indexOf('class="bq-planer"') && template.indexOf('data-planer-new') < template.indexOf('class="bq-planer-scroll"'), 'Z15: Neu-Button muss links neben dem Planer liegen')
assert.match(template, /<details class="bq-planer-pool"[^>]*aria-expanded="true"/, 'Z15: Pool-details mit initialem aria-expanded="true" fehlt')
// (b) CSS: Side-Spalte + Collapse-Leiste (schmal, volle Hoehe, vertikaler Text)
assert.match(css, /\.bq-planer-side\s*\{[^}]*flex:\s*0 0 220px[^}]*flex-direction:\s*column/s, 'Z15: Side-Spalte (Button oben, Pool darunter) fehlt im CSS')
assert.match(css, /\.bq-planer-side-collapsed[^{]*\{[^}]*flex-basis:\s*44px/, 'Z15: kollabierte Side-Spalte auf 44px fehlt')
assert.match(css, /\.bq-planer-pool:not\(\[open\]\)\s*\{[^}]*width:\s*44px/, 'Z15: eingeklappter Pool als 44px-Leiste fehlt')
assert.match(css, /\.bq-planer-pool:not\(\[open\]\) > summary\s*\{[^}]*height:\s*100%/s, 'Z15: Collapse-Leiste braucht volle Hoehe')
assert.match(css, /\.bq-planer-pool:not\(\[open\]\) \.bq-planer-pool-title\s*\{[^}]*writing-mode:\s*vertical-rl/s, 'Z15: vertikaler/rotierter Text "Modul-Pool" in der Leiste fehlt')
assert.match(css, /\.bq-planer\s*\{[^}]*align-items:\s*stretch/s, 'Z15: Planer-Row muss stretch sein (Leiste volle Hoehe)')
assert.match(css, /\.bq-planer-pool > summary:focus-visible/, 'Z15: sichtbarer Fokus auf der Collapse-Leiste fehlt')
assert.match(css, /\.bq-planer-new-btn\s*\{[^}]*width:\s*100%/, 'Z15: Neu-Button volle Breite der Side-Spalte fehlt')
// (c) main.js: aria-expanded + Collapse-Klasse werden synchronisiert, Zustand via localStorage
assert.match(script, /setAttribute\('aria-expanded', planerPool\.open \? 'true' : 'false'\)/, 'Z15: main.js synchronisiert aria-expanded nicht')
assert.match(script, /classList\?\.toggle\('bq-planer-side-collapsed', !planerPool\.open\)/, 'Z15: main.js toggelt die Collapse-Klasse nicht')
assert.match(script, /flzbqplanung\.planerPoolOpen/, 'Z15: Pool-Zustand via localStorage fehlt')
console.log('Z15 Neu-Button links oben + Pool-Collapse-Leiste JS contracts passed')

/* ---------- Z15b: Collapse-Leiste nicht durch Neu-Button aufgezogen (min-content) ---------- */
assert.match(css, /\.bq-planer-side-collapsed \.bq-planer-new-btn[^{]*\{[^}]*min-width:\s*0/s, 'Z15b: Neu-Button im Collapse-Modus braucht min-width:0')
assert.match(css, /\.bq-planer-side-collapsed \.bq-planer-new-btn::after[^{]*\{[^}]*content:\s*'\+'/s, 'Z15b: Plus-Icon als kompakte Collapse-Variante des Neu-Buttons fehlt')
console.log('Z15b Collapse-Button icon-only JS contracts passed')

/* ---------- Z16: Chevron-Zeit-Buttons an den Block-Kanten + kompakte nicht-lineare Zeitskala ---------- */
// (a) Template: keine −15/+15-Textbuttons mehr, sondern dreieckige Chevron-Buttons oben/unten im Block
assert.doesNotMatch(template, />−15</, 'Z16: alter −15-Textbutton darf nicht mehr gerendert werden')
assert.doesNotMatch(template, />\+15</, 'Z16: alter +15-Textbutton darf nicht mehr gerendert werden')
assert.match(template, /data-planer-earlier[^>]*aria-label="<\?php p\(\$l->t\('Startzeit 15 Minuten früher'\)\); \?>"/s, 'Z16: Chevron-Button oben (data-planer-earlier) mit aria-label "Startzeit 15 Minuten früher" fehlt')
assert.match(template, /data-planer-later[^>]*aria-label="<\?php p\(\$l->t\('Startzeit 15 Minuten später'\)\); \?>"/s, 'Z16: Chevron-Button unten (data-planer-later) mit aria-label "Startzeit 15 Minuten später" fehlt')
assert.match(template, /data-planer-earlier[\s\S]{0,300}?bq-planer-chevron bq-planer-chevron-up/, 'Z16: nach-oben-Dreieck (chevron-up) am früheren-Button fehlt')
assert.match(template, /data-planer-later[\s\S]{0,300}?bq-planer-chevron bq-planer-chevron-down/, 'Z16: nach-unten-Dreieck (chevron-down) am späteren-Button fehlt')
assert.ok(template.includes('title="<?php p($l->t(\'Startzeit 15 Minuten früher\')); ?>"'), 'Z16: title-Tooltip am früheren-Button fehlt')
assert.ok(template.includes('title="<?php p($l->t(\'Startzeit 15 Minuten später\')); ?>"'), 'Z16: title-Tooltip am späteren-Button fehlt')
// (b) Template: kompakte nicht-lineare Skala — Canvas/Achse ohne feste Pixel-Hoehe, Achse mit %-Tops, Blöcke nach startsAt sortiert
assert.doesNotMatch(template, /bq-planer-day-canvas"[^>]*style="height:/s, 'Z16: Tages-Canvas darf keine lineare Pixel-Hoehe mehr inline setzen')
assert.doesNotMatch(template, /bq-planer-time-axis"[^>]*style="height:/s, 'Z16: Zeitachse darf keine lineare Pixel-Hoehe mehr inline setzen')
assert.match(template, /bq-planer-hour-label" style="top: <\?php p\(\(string\)\$planerHourTopPct\); \?>%"/, 'Z16: Stunden-Labels der Achse muessen %-Tops (nicht-linear) bekommen')
assert.match(template, /usort\(\$colModules/, 'Z16: Module pro Tages-Spalte muessen nach startsAt sortiert werden (usort $colModules)')
// (c) CSS: Canvas als kompakter Stack, Block im Fluss mit Chevron-Streifen oben/unten
assert.match(css, /\.bq-planer-day-canvas\s*\{[^}]*display:\s*block[^}]*min-height:/s, 'Z22: Canvas als Block-Container (display: block) mit min-height fehlt')
assert.match(css, /\.bq-planer-day-canvas\s*\{[^}]*min-height:/s, 'Z22: Canvas braucht min-height (Anker fuer absolute Bloecke)')
assert.match(css, /\.bq-planer-time-axis\s*\{[^}]*align-self:\s*stretch/s, 'Z16: Zeitachse muss die volle Zeilenhoehe einnehmen (align-self: stretch)')
assert.match(css, /\.bq-planer-module\.bq-planer-block\s*\{[^}]*position:\s*absolute/, 'Z22: Block (selektor .bq-planer-module.bq-planer-block) muss absolute positioniert sein')
assert.match(css, /\.bq-planer-time-btn[^{]*\{[^}]*position:\s*absolute[^}]*left:\s*0[^}]*right:\s*0[^}]*height:\s*\d+px/s, 'Z16: Chevron-Button als voller-width Streifen (absolute, left/right 0) fehlt')
assert.match(css, /\.bq-planer-time-btn[^{]*\{[^}]*min-height:\s*0/s, 'Z16: min-height:0 noetig (NC-Core min-height var(--default-clickable-area) wuerde den Streifen auf 34px aufblasen)')
assert.match(css, /\.bq-planer-time-btn[^{]*\{[^}]*margin:\s*0/s, 'Z16: margin:0 noetig (NC-Core button margin 3px wuerde den Streifen von der Kante ruecken)')
assert.match(css, /\.bq-planer-module\.bq-planer-block button\.bq-planer-time-btn/, 'Z16: Selektor braucht (0,3,1) gegen NC-Core button:not(...):not(...) margin-Regel')
assert.match(css, /\.bq-planer-time-btn-up\s*\{\s*top:\s*0/, 'Z16: oberer Chevron-Streifen (top: 0) fehlt')
assert.match(css, /\.bq-planer-time-btn-down\s*\{\s*bottom:\s*0/, 'Z16: unterer Chevron-Streifen (bottom: 0) fehlt')
assert.match(css, /\.bq-planer-chevron\s*\{[^}]*border-left:\s*\d+px solid transparent[^}]*border-right:\s*\d+px solid transparent/s, 'Z16: breites Dreieck per border-left/right transparent fehlt')
assert.match(css, /\.bq-planer-chevron-up\s*\{[^}]*border-bottom:\s*\d+px solid/s, 'Z16: chevron-up (border-bottom) fehlt')
assert.match(css, /\.bq-planer-chevron-down\s*\{[^}]*border-top:\s*\d+px solid/s, 'Z16: chevron-down (border-top) fehlt')
assert.match(css, /\.bq-planer-time-btn:focus-visible/, 'Z16: sichtbarer Fokus auf den Chevron-Buttons fehlt')
assert.match(css, /\.bq-planer-block\s*\{[^}]*padding-top:\s*1[2-9]px[^}]*padding-bottom:\s*1[2-9]px/s, 'Z16: Block braucht vertikales Padding fuer die Chevron-Streifen')
// (d) JS: buildPlanerChip erzeugt Chevron-Buttons mit neuen aria-labels; positionChip sortiert statt px-Position
assert.match(script, /bq-planer-chevron-up/, 'Z16: main.js baut chevron-up nicht')
assert.match(script, /bq-planer-chevron-down/, 'Z16: main.js baut chevron-down nicht')
assert.match(script, /Startzeit 15 Minuten früher/, 'Z16: aria-label "Startzeit 15 Minuten früher" fehlt in main.js')
assert.match(script, /Startzeit 15 Minuten später/, 'Z16: aria-label "Startzeit 15 Minuten später" fehlt in main.js')
assert.match(script, /chip\.style\.top = top \+ 'px'/, 'Z22: layoutZone muss chip.style.top = top + \'px\' setzen (top = max(zeitOffset, cursor))')
assert.match(script, /Math\.max\(timeOffset, cursor\)/, 'Z22: Layout-Formel top = max(zeitbasierter Offset, bisheriges Block-Ende) fehlt in main.js')
assert.match(script, /for \(const zone of planerZones\) layoutZone\(zone\)/, 'Z22: initiales layoutZone ueber ALLE Zonen fehlt (serverseitig gerenderte Bloecke haetten sonst top:auto=0)')
assert.match(script, /querySelectorAll\('\[data-planer-module\]'\)/, 'Z22: Zone-Sortierung (querySelectorAll [data-planer-module]) fehlt in main.js')
assert.doesNotMatch(script, /chip\.style\.top = `\$\{Math\.max\(0, \(start - planerRangeStart\)/, 'Z22: lineare px-top-Berechnung darf nicht mehr in layoutZone stehen')
assert.match(script, /data-planer-earlier.*data-planer-later|\[data-planer-earlier\], \[data-planer-later\]/s, 'Z16: Klick-Handler fuer Chevron-Buttons fehlt')
assert.match(script, /ArrowUp[\s\S]{0,80}ArrowDown|ArrowDown[\s\S]{0,80}ArrowUp/, 'Z16: Tastatur-Alternative ↑/↓ fehlt')
// (e) funktional: nach Zeit-Shift sortiert die Zone ihre Bloecke nach startsAt (kompakter Stack)
// Frische Chips in Kurstag-1-Zone (chipDay18 hat zu diesem Zeitpunkt dayIndex '' vom Edit-Test)
const chipEarly16 = makePlanerChip(planerZones[1], 16, '1', '')
chipEarly16.dataset.startsAt = '09:00'
chipEarly16.dataset.minutes = '45'
chipEarly16.dataset.title = 'Fruehes Modul'
chipEarly16.style = {}
const chipMid16 = makePlanerChip(planerZones[1], 21, '1', '')
chipMid16.dataset.startsAt = '09:15'
chipMid16.dataset.minutes = '60'
chipMid16.dataset.title = 'Mittleres Modul'
chipMid16.style = {}
requests.length = 0
await fire('keydown', { target: chipMid16, key: 'ArrowDown', preventDefault() {} }) // 09:15 -> 09:30
await flush()
assert.equal(chipMid16.dataset.startsAt, '09:30', 'Z16: ArrowDown 09:15 -> 09:30 fehlt')
const order16 = planerZones[1].children.filter(c => c.className !== 'bq-planer-ghost').map(c => c.dataset.moduleId) // Z26: Ghost-Marker nicht mitzaehlen
assert.deepEqual(order16, ['16', '8', '21', '7'], 'Z16: Zone sortiert Bloecke nach startsAt (09:00, 09:15, 09:30, ohne Zeit zuletzt), got ' + JSON.stringify(order16))
// Chevron-Klick (data-planer-later) funktioniert weiter und sortiert danach
const laterTarget16 = {
    hasAttribute(name) { return name === 'data-planer-later' },
    closest(sel) {
        if (sel === '[data-planer-earlier], [data-planer-later]') return laterTarget16
        if (sel === '[data-planer-module]') return chipEarly16
        if (sel === '[data-planer-zone]') return planerZones[1]
        return null
    },
}
requests.length = 0
await fire('click', { target: laterTarget16 }) // 09:00 -> 09:15
await flush()
assert.equal(chipEarly16.dataset.startsAt, '09:15', 'Z16: Chevron-Klick +15 Min. fehlt')
const orderAfter16 = planerZones[1].children.filter(c => c.className !== 'bq-planer-ghost').map(c => c.dataset.moduleId) // Z26: Ghost nicht mitzaehlen
assert.deepEqual(orderAfter16, ['16', '8', '21', '7'], 'Z16: nach Chevron-Shift bleibt Sortierung korrekt (09:15, 09:15, 09:30, ohne Zeit zuletzt), got ' + JSON.stringify(orderAfter16))
console.log('Z16 Chevron-Zeit-Buttons + kompakte nicht-lineare Zeitskala JS contracts passed')

/* ---------- Z17: Vorlagen-Dropdown statt Tabelle + kompakte Kopfzeile + gekuerzte Texte ---------- */
// (a) Template: Dropdown mit Optionen (key als value, gewaehlte selected), Meta daneben, keine Tabelle, keine Planer-h2
const panelStart17 = template.indexOf('id="bq-panel-templates"')
const panelEnd17 = template.indexOf('id="bq-panel-lecturers"')
const panel17 = template.slice(panelStart17, panelEnd17 > 0 ? panelEnd17 : undefined)
assert.ok(panel17.length > 100, 'Z17: Vorlagen-Panel nicht gefunden')
assert.equal((panel17.match(/<h2/g) || []).length, 1, 'Z17: genau eine h2 im Vorlagen-Panel erwartet, gefunden: ' + (panel17.match(/<h2/g) || []).length)
assert.doesNotMatch(panel17, /id="bq-templates-list"/, 'Z17: alte Vorlagen-Tabelle darf nicht mehr gerendert werden')
assert.match(panel17, /<select id="bq-template-select" data-template-select/, 'Z17: Select-Dropdown (bq-template-select + data-template-select) fehlt')
assert.match(panel17, /<option value="<\?php p\(\(string\)\(\$template\['key'\] \?\? ''\)\); \?>"[^>]*>/, 'Z17: Option-value muss der template-key sein')
assert.match(panel17, /\$selectedTemplateKey/, 'Z17: selected-Option muss ueber $selectedTemplateKey markiert werden')
assert.match(panel17, /data-template-meta/, 'Z17: Meta-Anzeige (Version/Modulanzahl) neben dem Dropdown fehlt')
assert.doesNotMatch(panel17, /id="bq-planer-title"/, 'Z17: Wochenplaner-Ueberschrift muss entfernt sein')
assert.ok(panel17.indexOf('id="bq-template-title-form"') > -1 && panel17.indexOf('id="bq-template-title-form"') < panel17.indexOf('data-planer-week'), 'Z17: Titelfeld muss im Panel vor dem Planer stehen')
// (b) Hilfetexte gekuerzt
assert.doesNotMatch(panel17, /Module per Drag & Drop in der Wochentabelle platzieren/, 'Z17: langer Planer-Hilfetext muss gekuerzt sein')
assert.doesNotMatch(panel17, /Drag & Drop: horizontal Tag wechseln, vertikal Startzeit/, 'Z35: Bedienhinweis ueber der Tabelle muss entfallen sein')
assert.doesNotMatch(panel17, /Kurstage 1-%s ab %s \(Sonntage ausgeschlossen\)\./, 'Z35: Kurstage-Hinweis muss entfallen sein')
assert.doesNotMatch(panel17, /Jede Spalte mit Tag-Nummer/, 'Z17: langer Sonntags-Erklaertext muss entfernt sein')
// (c) CSS: kompakte Kopfzeile + enge Abstaende im Panel
assert.match(css, /\.bq-templates-bar\s*\{[^}]*display:\s*flex[^}]*flex-wrap:\s*wrap[^}]*align-items:\s*center/s, 'Z17: .bq-templates-bar als kompakte flex-Zeile fehlt')
assert.match(css, /\.bq-templates-bar form\s*\{[^}]*display:\s*flex/s, 'Z17: Titelfeld-Form inline in der Kopfzeile fehlt')
assert.match(css, /#bq-panel-templates\s*>\s*section\s*\{[^}]*margin-bottom:\s*\d+px/s, 'Z17: reduzierte vertikale Abstaende zwischen den Panel-Bereichen fehlen')
assert.match(css, /#bq-panel-templates h2\s*\{[^}]*margin:\s*0 0 \d+px/s, 'Z17: kompakte h2-Abstaende im Panel fehlen')
assert.doesNotMatch(css, /\.bq-planer-help\s*\{/, 'Z35: Hilfetext-CSS darf nicht mehr existieren')
// (d) JS: Dropdown-Wechsel -> Navigation mit ?template=key
assert.match(script, /querySelector\('\[data-template-select\]'\)/, 'Z17: main.js liest das Dropdown nicht ein')
assert.match(script, /addEventListener\('change'/, 'Z17: change-Listener am Dropdown fehlt')
assert.match(script, /searchParams\.set\('template',/, 'Z17: template-Query-Param wird nicht gesetzt')
assert.match(script, /location\.assign\(/, 'Z17: Navigation per location.assign fehlt')
// (e) funktional: change auf Dropdown mit value 'vorplanung' -> location.assign mit template=vorplanung
templateSelectEl.value = 'vorplanung'
assignedUrls.length = 0
templateSelectEl.fire('change')
assert.equal(assignedUrls.length, 1, 'Z17: change am Dropdown muss genau eine Navigation ausloesen')
assert.ok(assignedUrls[0].includes('template=vorplanung'), 'Z17: Navigation enthaelt template=vorplanung, got ' + assignedUrls[0])
console.log('Z17 Vorlagen-Dropdown + kompakte Kopfzeile JS contracts passed')

/* ---------- Z18: Modultitel in Planer-Bloecken sichtbar (Titel — Startzeit · Dauer, einzeilig mit Ellipsis) ---------- */
// (a) Template: Block rendert eine Textzeile (bq-planer-module-line) mit Titel VOR Zeit; Zeit-Label enthaelt Start + Dauer
assert.match(template, /bq-planer-module bq-planer-block[\s\S]{0,1600}?bq-planer-module-line[\s\S]{0,300}?bq-planer-module-title[\s\S]{0,300}?bq-planer-module-time/, 'Z27: Block rendert TITEL vor ZEIT als zwei Zeilen im Template (Titel Ellipsis, Zeit voll lesbar)')
assert.match(template, /<span class="bq-planer-module-time"><\?php p\(\$planerClockOf\(\$blockStart\) \. '–' \. \$planerClockOf\(\$blockStart \+ \$blockMinutes\) \. ' · ' \. \$blockMinutes/, 'Z24: Zeit-Label im Block muss Start–Ende + Dauer rendern')
assert.match(template, /'140px'/, 'Z18: Kurstag-Spalten muessen auf 140px verbreitert sein (Platz fuer sichtbaren Titel)')
// (b) CSS: einzeilige Ellipsis-Zeile, Separator " — " vor der Zeit, kompakte Chip/Edit-Buttons im Block
assert.match(css, /\.bq-planer-block \.bq-planer-module-line\s*\{[^}]*flex-direction:\s*column/s, 'Z27: Zeile muss zweizeilig (flex-direction: column) sein (CSS)')
assert.match(css, /\.bq-planer-block \.bq-planer-module-title\s*\{[^}]*text-overflow:\s*ellipsis/s, 'Z27: Titel-Zeile braucht Ellipsis (CSS)')
assert.match(css, /\.bq-planer-block \.bq-planer-module-time\s*\{[^}]*white-space:\s*nowrap/s, 'Z27: Zeit-Zeile muss nowrap sein (nie abgeschnitten) (CSS)')
assert.match(css, /\.bq-planer-block \.bq-planer-module-line\s*\{[^}]*flex-direction:\s*column[^}]*overflow:\s*hidden/s, 'Z27: Zwei-Zeilen-Layout (.bq-planer-module-line als Spalte) fehlt (CSS)')
assert.match(css, /\.bq-planer-block \.bq-planer-module-title\s*\{[^}]*text-overflow:\s*ellipsis/s, 'Z27: Titel-Zeile braucht Ellipsis (CSS)')
assert.match(css, /\.bq-planer-block \.bq-planer-module-time\s*\{[^}]*white-space:\s*nowrap[^}]*overflow:\s*visible/s, 'Z27: Zeit-Zeile muss nowrap + overflow visible sein (nie abgeschnitten) (CSS)')
assert.match(css, /\.bq-planer-block \.bq-planer-module-line\s*\{[^}]*flex:\s*1 1 auto[^}]*min-width:\s*0/s, 'Z18: Zeile muss schrumpfbar sein (flex 1 1 auto, min-width 0) damit Titel nicht auf 0 px faellt (CSS)')
assert.doesNotMatch(css, /\.bq-planer-block \.bq-planer-module-title::before/, 'Z27: ::before-Separator darf nicht mehr existieren (Titel und Zeit sind getrennte Zeilen) (CSS)')
assert.doesNotMatch(css, /\.bq-planer-block \.bq-planer-module-time::before/, 'Z22: time::before-Separator darf nicht mehr existieren (CSS)')
assert.match(css, /\.bq-planer-block \.bq-planer-chip\s*\{[^}]*width:\s*10px/s, 'Z18: kompakter Farb-Chip (10px) im Block fehlt (CSS)')
assert.match(css, /\.bq-planer-block \.bq-ibf-icon-btn\s*\{[^}]*width:\s*22px/s, 'Z18: kompakter Edit-Button (22px) im Block fehlt (CSS)')
// (c) JS: buildPlanerChip baut die Textzeile; applyServerModule uebernimmt Titel + Zeit konsistent
assert.match(script, /bq-planer-module-line/, 'Z18: buildPlanerChip baut keine bq-planer-module-line (JS)')
assert.match(script, /line\.append\(title, timeLabel\)/, 'Z27: buildPlanerChip baut TITEL vor ZEIT in die Zeile (line.append(title, timeLabel)) (JS)')
assert.match(script, /serverModule\.title !== undefined/, 'Z18: applyServerModule uebernimmt den Titel nicht aus der Server-Antwort (JS)')
assert.match(script, /titleEl\.textContent =/, 'Z18: applyServerModule aktualisiert das Titel-Element nicht (JS)')
// (d) funktional: nach Tastatur-Shift zeigt das Zeit-Label "HH:MM–HH:MM · N Min." (Start–Ende) im Block
const chipZ18 = makePlanerChip(planerZones[2], 30, '2', '')
chipZ18.dataset.startsAt = '10:00'
chipZ18.dataset.minutes = '60'
chipZ18.dataset.title = 'Z18 Modul'
chipZ18.style = {}
requests.length = 0
await fire('keydown', { target: chipZ18, key: 'ArrowDown', preventDefault() {} }) // 10:00 -> 10:15
await flush()
assert.equal(chipZ18.dataset.startsAt, '10:15', 'Z18: ArrowDown 10:00 -> 10:15 fehlt')
assert.match(chipZ18.timeEl.textContent, /^10:15–11:15 · 60 Min\.$/, 'Z24: Zeit-Label im Block muss "10:15–11:15 · 60 Min." zeigen, got "' + chipZ18.timeEl.textContent + '"')
console.log('Z18 Modultitel in Planer-Bloecken JS contracts passed')

/* ---------- Z19: Preset-Farb-Swatches (NC-Office-Stil) fuer Modul-Farbe + IBF-Farbe ---------- */
const swatchScript = await readFile(path.join(root, 'js/color-swatches.js'), 'utf8').catch(() => '')
// (a) Widget-Quelle: Presets mit Hex-Werten, attach/sync, aria-label + aria-pressed, Klick setzt Wert und feuert input+change
assert.ok(swatchScript.length > 200, 'Z19: js/color-swatches.js fehlt')
assert.match(swatchScript, /PRESETS\s*=\s*\[/, 'Z19: PRESETS-Palette fehlt')
assert.ok((swatchScript.match(/hex:\s*'#[0-9a-fA-F]{6}'/g) || []).length >= 6, 'Z19: mindestens 6 Preset-Farben (hex) erwartet')
assert.match(swatchScript, /ColorSwatches\s*=\s*\{/, 'Z19: OCA.FlzBqPlanning.ColorSwatches Export fehlt')
assert.match(swatchScript, /attach/, 'Z19: attach() fehlt')
assert.match(swatchScript, /sync/, 'Z19: sync() fehlt')
assert.match(swatchScript, /'Farbe \{name\} \(\{hex\}\)'/, 'Z19: aria-label-Key "Farbe {name} ({hex})" fehlt')
assert.match(swatchScript, /aria-pressed/, 'Z19: aria-pressed fuer gewaehlten Swatch fehlt')
assert.match(swatchScript, /dispatchEvent\(new Event\('input'/, 'Z19: Klick muss input-Event feuern')
assert.match(swatchScript, /dispatchEvent\(new Event\('change'/, 'Z19: Klick muss change-Event feuern')
assert.match(swatchScript, /type\s*=\s*'button'/, 'Z19: Swatches muessen <button type="button"> sein (tastaturbedienbar)')
// (b) Template: color-swatches.js wird vor main/ibf geladen; beide Farbe-Inputs existieren weiter
const posSw = template.indexOf("'color-swatches'")
assert.ok(posSw > -1, 'Z19: script(color-swatches) fehlt im Template')
assert.ok(posSw < template.indexOf("'main'") && posSw < template.indexOf("'ibf'"), 'Z19: color-swatches muss vor main/ibf geladen werden')
assert.match(template, /id="bq-planer-new-color"[^>]*name="color"/, 'Z19: Planer-Farb-Input fehlt')
assert.match(template, /id="bq-ibf-fb-farbe"[^>]*name="farbe"/, 'Z19: IBF-Farb-Input fehlt')
// (c) Wiring: main.js (Planer-Overlay) und ibf.js (IBF-Formular) attachen das Widget
assert.match(script, /ColorSwatches[\s\S]{0,20}?attach/, 'Z19: main.js attacht ColorSwatches nicht am Planer-Farb-Input')
assert.match(ibfScript, /ColorSwatches[\s\S]{0,20}?attach/, 'Z19: ibf.js attacht ColorSwatches nicht am IBF-Farb-Input')
// (d) CSS: Swatch-Leiste, Swatch, selected-Ring, sichtbarer Fokus
assert.match(css, /\.bq-color-swatches\s*\{[^}]*display:\s*inline-flex/s, 'Z19: .bq-color-swatches Leiste fehlt (CSS)')
assert.match(css, /\.bq-color-swatch\s*\{[^}]*width:\s*\d+px[^}]*height:\s*\d+px[^}]*border-radius/s, 'Z19: .bq-color-swatch (quadratisch/rund) fehlt (CSS)')
assert.match(css, /\.bq-color-swatch-selected\s*\{[^}]*outline:\s*\d+px solid/s, 'Z19: sichtbarer Ring fuer gewaehlten Swatch fehlt (CSS)')
assert.match(css, /\.bq-color-swatch:focus-visible\s*\{[^}]*outline/s, 'Z19: sichtbarer Fokus auf Swatches fehlt (CSS)')
// (e) funktional: attach() baut 8 Swatch-Buttons; Klick setzt input.value, feuert input+change, markiert aria-pressed
if (swatchScript) {
    await import('../js/color-swatches.js')
    const CS = globalThis.OCA.FlzBqPlanning.ColorSwatches
    assert.ok(CS && typeof CS.attach === 'function', 'Z19: ColorSwatches.attach nach Import nicht verfuegbar')
    const makeEl = () => {
        const el = {
            children: [], dataset: {}, style: {}, attrs: {}, listeners: {}, fired: [],
            className: '', type: '', title: '', value: '',
            classList: { toggle(cls, on) { (el.classes = el.classes || {})[cls] = on } },
            setAttribute(n, v) { el.attrs[n] = String(v) },
            getAttribute(n) { return el.attrs[n] ?? null },
            addEventListener(t, cb) { (el.listeners[t] = el.listeners[t] || []).push(cb) },
            dispatchEvent(ev) { el.fired.push(ev.type); (el.listeners[ev.type] || []).forEach(cb => cb(ev)); return true },
            append(...kids) { el.children.push(...kids) },
            insertBefore(node) { el.children.push(node) },
            querySelectorAll(sel) { return sel === '.bq-color-swatch' ? el.children : [] },
            fire(t, ev) { (el.listeners[t] || []).forEach(cb => cb(ev || { bubbles: true })) },
        }
        return el
    }
    const prevDoc = globalThis.document
    globalThis.document = { createElement: () => makeEl() }
    try {
        const input = makeEl()
        input.value = '#cccccc'
        input.parentNode = makeEl()
        const wrap = CS.attach(input)
        assert.ok(wrap, 'Z19: attach() liefert keinen Swatch-Container')
        assert.equal(wrap.children.length, CS.PRESETS.length, 'Z19: ein Swatch-Button pro Preset erwartet')
        assert.ok(wrap.children.every(b => b.type === 'button' && b.attrs['aria-label'] && b.attrs['aria-pressed']), 'Z19: jeder Swatch braucht type=button + aria-label + aria-pressed')
        const target = wrap.children.find(b => b.dataset.color === CS.PRESETS[1].hex)
        target.fire('click')
        assert.equal(input.value, CS.PRESETS[1].hex, 'Z19: Klick auf Swatch muss input.value setzen')
        assert.ok(input.fired.includes('input') && input.fired.includes('change'), 'Z19: Klick muss input- und change-Event feuern, got ' + JSON.stringify(input.fired))
        assert.equal(target.attrs['aria-pressed'], 'true', 'Z19: angeklickter Swatch muss aria-pressed=true bekommen')
        assert.ok(wrap.children.filter(b => b.attrs['aria-pressed'] === 'true').length === 1, 'Z19: genau ein Swatch darf selected sein')
        input.value = CS.PRESETS[4].hex
        CS.sync(input)
        assert.equal(wrap.children[4].attrs['aria-pressed'], 'true', 'Z19: sync() muss den zum input.value passenden Swatch markieren')
        assert.equal(wrap.children[1].attrs['aria-pressed'], 'false', 'Z19: sync() muss andere Swatches abwaehlen')
    } finally {
        globalThis.document = prevDoc
    }
}
console.log('Z19 Preset-Farb-Swatches JS contracts passed')

/* ---------- Z20: Modul per Drag&Drop zurueck in den Modul-Pool (ungeplant) + Taste P ---------- */
// (a) Quelle: Pool ist Drop-Zone (dayIndex '' erlaubt), Sonntag (disabled) weiterhin nicht
assert.match(script, /isDroppableZone\s*=\s*\(zone\)\s*=>\s*!!zone && zone\.dataset\.planerDisabled !== '1'/, 'Z20: isDroppableZone muss den Pool (dayIndex "") erlauben, aber disabled-Zonen (Sonntag) ablehnen')
assert.doesNotMatch(script, /planerDisabled !== '1' && zone\.dataset\.dayIndex !== ''/, 'Z20: alte isDroppableZone-Regel (Pool ausgeschlossen) darf nicht mehr existieren')
// (b) zoneOf('') muss die Pool-Zone liefern (nicht die deaktivierten Sonntags-Marker)
assert.match(script, /zoneOf\s*=\s*\(dayIndex\)\s*=>\s*planerZones\.find\([\s\S]{0,160}?planerDisabled/, 'Z20: zoneOf muss bei dayIndex "" die nicht-deaktivierte Pool-Zone waehlen')
// (c) Drop auf Pool: keine Startzeit berechnen, startsAt null mitsenden
assert.match(script, /let startsAt = null;?\s*if \(dayIndex !== '' && typeof event\.clientY === 'number'/, 'Z20: Startzeit darf nur fuer Tages-Zonen berechnet werden (nicht fuer den Pool)')
assert.match(script, /dayIndex === '' \? null : \(startsAt === null \? undefined : startsAt\)/, 'Z20: Drop auf Pool muss startsAt null an movePlanerModule uebergeben')
assert.match(script, /if \(startsAt !== undefined\) payload\.startsAt = startsAt === null \? null : String\(startsAt\)/, 'Z20: movePlanerModule muss startsAt null explizit mitsenden (Pool = ohne Zeit)')
// (d) placeChip: Block-Klasse umschalten + Pool-Zaehler aktualisieren
assert.match(script, /classList\?*\.toggle\('bq-planer-block', dayIndex !== ''\)/, 'Z20: placeChip muss die Block-Klasse passend zum Ziel (Pool vs Tag) umschalten')
assert.match(script, /data-planer-pool-count/, 'Z20: Pool-Zaehler (data-planer-pool-count) wird nicht aktualisiert')
// (e) Tastatur-Alternative: Taste P verschiebt ein Modul aus einem Tag zurueck in den Pool
assert.match(script, /event\.key === 'p' \|\| event\.key === 'P'/, 'Z20: Taste P als Tastatur-Alternative fehlt')
assert.match(script, /movePlanerModule\(chip\.dataset\.moduleId, null, null, null\)/, 'Z20: Taste P muss movePlanerModule(id, null, null, null) aufrufen (ungeplant, ohne Zeit)')
// (f) Drag-Highlight ueber dem Pool + Chevron-Streifen im Pool ausblenden (CSS)
assert.match(script, /dragenter[\s\S]{0,200}?bq-planer-dragover/, 'Z20: dragenter-Highlight (bq-planer-dragover) fehlt')
assert.match(css, /\[data-planer-zone\]\.bq-planer-dragover\s*\{[^}]*outline:\s*2px dashed/s, 'Z20: CSS-Highlight fuer Drop-Zone fehlt')
assert.match(css, /\.bq-planer-module:not\(\.bq-planer-block\) \.bq-planer-time-btn\s*\{[^}]*display:\s*none/s, 'Z20: Chevron-Streifen duerfen im Pool nicht sichtbar sein (CSS)')
// (g) Template: Pool ist data-planer-zone mit day-index="" und Zaehler-Span
assert.match(template, /<details class="bq-planer-pool" data-planer-zone data-day-index=""/, 'Z20: Pool-Details fehlt data-planer-zone/data-day-index')
assert.match(template, /data-planer-pool-count/, 'Z20: Pool-Zaehler-Span fehlt im Template')
// (h) funktional: Drop eines Tages-Chips auf den Pool -> Request dayIndex null + startsAt null, Chip im Pool, Block-Klasse weg
const chipZ20 = makePlanerChip(planerZones[1], 40, '1', '')
chipZ20.dataset.startsAt = '09:00'
chipZ20.dataset.minutes = '45'
chipZ20.dataset.title = 'Z20 Modul'
chipZ20.style = {}
chipZ20.classes = { 'bq-planer-block': true }
requests.length = 0
const dropTargetPool = {
    closest(sel) {
        if (sel === '[data-planer-zone]') return planerZones[0]
        if (sel === '[data-planer-module]') return null
        return null
    },
}
await fire('drop', { target: dropTargetPool, dataTransfer: { getData: () => '40' }, preventDefault() {} })
await flush()
{
    const req = requests.find(r => String(r.url).includes('/move'))
    assert.ok(req, 'Z20: Drop auf Pool muss einen Move-Request ausloesen')
    const body = JSON.parse(req.options.body)
    assert.equal(body.dayIndex, null, 'Z20: Drop auf Pool muss dayIndex null senden, got ' + JSON.stringify(body))
    assert.ok('startsAt' in body && body.startsAt === null, 'Z20: Drop auf Pool muss startsAt null senden, got ' + JSON.stringify(body))
    assert.ok(planerZones[0].children.includes(chipZ20), 'Z20: Chip muss nach dem Drop im Pool liegen')
    assert.equal(chipZ20.dataset.dayIndex, '', 'Z20: chip.dataset.dayIndex muss "" (ungeplant) sein')
    assert.equal(chipZ20.classes['bq-planer-block'], false, 'Z20: Block-Klasse muss im Pool entfernt werden')
    assert.equal(poolCountEl.textContent, String(planerZones[0].children.length), 'Z20: Pool-Zaehler muss aktualisiert werden, got ' + poolCountEl.textContent)
}
// (i) funktional: Taste P auf einem Tages-Chip -> Pool
requests.length = 0
const chipZ20b = makePlanerChip(planerZones[2], 41, '2', '')
chipZ20b.dataset.startsAt = '10:00'
chipZ20b.dataset.minutes = '30'
chipZ20b.dataset.title = 'Z20b'
chipZ20b.style = {}
await fire('keydown', { target: chipZ20b, key: 'p', preventDefault() {} })
await flush()
{
    const req = requests.find(r => String(r.url).includes('/move'))
    assert.ok(req, 'Z20: Taste P muss einen Move-Request ausloesen')
    const body = JSON.parse(req.options.body)
    assert.equal(body.dayIndex, null, 'Z20: Taste P muss dayIndex null senden')
    assert.equal(body.startsAt, null, 'Z20: Taste P muss startsAt null senden')
    assert.ok(planerZones[0].children.includes(chipZ20b), 'Z20: Chip muss nach Taste P im Pool liegen')
}
// (j) Edge: Drop auf Sonntags-Marker (disabled) loest keinen Request aus
requests.length = 0
const dropTargetSunday = { closest(sel) { return sel === '[data-planer-zone]' ? planerZones[11] : null } }
await fire('drop', { target: dropTargetSunday, dataTransfer: { getData: () => '40' }, preventDefault() {} })
await flush()
assert.equal(requests.filter(r => String(r.url).includes('/move')).length, 0, 'Z20: Drop auf Sonntag darf keinen Request ausloesen')
// (k) Edge: Pool -> Pool (No-Op) bleibt im Pool, Request idempotent mit dayIndex null
requests.length = 0
await fire('drop', { target: dropTargetPool, dataTransfer: { getData: () => '40' }, preventDefault() {} })
await flush()
{
    const req = requests.find(r => String(r.url).includes('/move'))
    assert.ok(req, 'Z20: Pool->Pool darf idempotent einen Request senden')
    assert.equal(JSON.parse(req.options.body).dayIndex, null, 'Z20: Pool->Pool sendet dayIndex null')
    assert.ok(planerZones[0].children.includes(chipZ20), 'Z20: Chip bleibt nach Pool->Pool im Pool')
}
console.log('Z20 Modul zurueck in den Pool (Drag&Drop + Taste P) JS contracts passed')

/* ---------- Z21 Regression: vertikales Verschieben, Spalten-Mapping, Klick-Select ---------- */
// (a) Vertikales Verschieben per Tastatur: auch bei Klick auf ein inneres Element (Titel-Zeile) muss der Chip gefunden werden
{
    planerZones[3].dataset.dayStart = '480'
    planerZones[3].dataset.dayEnd = '960'
    const chipZ21 = makePlanerChip(planerZones[3], 60, '3', '')
    chipZ21.dataset.startsAt = '08:00'
    chipZ21.dataset.minutes = '60'
    chipZ21.dataset.title = 'Z21 Chip'
    chipZ21.style = {}
    const innerSpan = { closest(sel) { return sel === '[data-planer-module]' ? chipZ21 : null } } // simuliert Klick/Taste auf .bq-planer-module-line
    requests.length = 0
    await fire('keydown', { target: innerSpan, key: 'ArrowDown', preventDefault() {} })
    await flush()
    const req = requests.find(r => String(r.url).includes('/move'))
    assert.ok(req, 'Z21: ArrowDown auf innerem Element muss Move-Request ausloesen')
    assert.equal(JSON.parse(req.options.body).startsAt, '08:15', 'Z21: ArrowDown 08:00 -> 08:15 (15er-Raster) fehlt, got ' + (req && req.options.body))
    assert.equal(chipZ21.dataset.startsAt, '08:15', 'Z21: chip.startsAt muss 08:15 sein')
}
// (b) Vertikaler Drop innerhalb derselben Tages-Spalte: clientY -> startsAt (15er-Raster, geclampt)
{
    const chipZ21b = makePlanerChip(planerZones[3], 61, '3', '')
    chipZ21b.dataset.startsAt = '09:00'
    chipZ21b.dataset.minutes = '60'
    chipZ21b.style = {}
    requests.length = 0
    const dropTarget = { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[3]; if (sel === '[data-planer-module]') return null; return null } }
    await fire('drop', { target: dropTarget, dataTransfer: { getData: () => '61' }, clientY: 100 + 120, clientX: 10, preventDefault() {} }) // Zone top=100, pxPerMin=1 -> 480+120=600 -> 10:00
    await flush()
    const req = requests.find(r => String(r.url).includes('/move'))
    assert.ok(req, 'Z21: vertikaler Drop in derselben Spalte muss Move-Request ausloesen')
    const body = JSON.parse(req.options.body)
    assert.equal(body.dayIndex, 3, 'Z21: Drop in Tag 3 muss dayIndex 3 senden')
    assert.equal(body.startsAt, '10:00', 'Z21: vertikaler Drop clientY+120 -> 10:00 erwartet, got ' + body.startsAt)
}
// (c) Spalten-Mapping im Template: workdayCount buchbare Tage ab startWeekday, Sonntage als Marker ohne day_index
assert.match(template, /\$planerStartWeekday = max\(1, min\(6,/, 'Z21: startWeekday muss auf 1..6 geclampt werden (So kein Start)')
assert.match(template, /\$planerWorkdayCount = max\(1, min\(30,/, 'Z21: workdayCount muss geclampt werden')
assert.match(template, /while \(\$planerIdx < \$planerWorkdayCount\)[\s\S]{0,300}?if \(\$planerWd === 7\)[\s\S]{0,120}?dayIndex' => null[\s\S]{0,200}?\$planerIdx\+\+/, 'Z21: Sonntage duerfen nicht als Kurstag zaehlen (Marker mit dayIndex null, workdayCount buchbare Tage)')
assert.match(template, /'44px' : '140px'/, 'Z21: Sonntag-Marker 44px, Kurstag-Spalten 140px erwartet')
// (d) Z21 NEU: Klick auf einen Modul-Block markiert ihn exklusiv (selected), Klick auf Button (Edit/Chevron) nicht
assert.match(script, /bq-planer-module-selected/, 'Z21: Klick-Select (bq-planer-module-selected) fehlt in main.js')
assert.match(css, /\.bq-planer-module-selected\s*\{[^}]*outline/s, 'Z21: sichtbarer Selected-Ring fehlt (CSS)')
{
    const chipA = makePlanerChip(planerZones[1], 70, '1', '')
    chipA.style = {}
    const chipB = makePlanerChip(planerZones[2], 71, '2', '')
    chipB.style = {}
    await fire('click', { target: chipA })
    assert.equal(chipA.classList.contains('bq-planer-module-selected'), true, 'Z21: Klick auf Block A muss selected setzen')
    await fire('click', { target: chipB })
    assert.equal(chipB.classList.contains('bq-planer-module-selected'), true, 'Z21: Klick auf Block B muss selected setzen')
    assert.equal(chipA.classList.contains('bq-planer-module-selected'), false, 'Z21: Select muss exklusiv sein (A abwaehlen)')
    // Klick auf Chevron/Edit-Button darf den Select-Zustand nicht aendern
    const btnTarget = { closest(sel) { if (sel === 'button') return { tagName: 'BUTTON' }; if (sel === '[data-planer-earlier], [data-planer-later]' || sel === '[data-planer-earlier], [data-planer-later], [data-planer-edit]') return { hasAttribute: () => true }; if (sel === '[data-planer-module]') return chipB; return null } }
    await fire('click', { target: btnTarget })
    assert.equal(chipB.classList.contains('bq-planer-module-selected'), true, 'Z21: Klick auf Button darf Select nicht loeschen')
    // Erneuter Klick auf denselben Block -> abwaehlen (Toggle)
    await fire('click', { target: chipB })
    assert.equal(chipB.classList.contains('bq-planer-module-selected'), false, 'Z21: erneuter Klick auf denselben Block muss abwaehlen')
}
console.log('Z21 Regression (Vertikal-Move, Spalten, Klick-Select) JS contracts passed')

/* ---------- Z22: Zeit-Position im Planer (top = max(zeitOffset, cursor)), Zeit vor Titel, workday_count-Default 10 ---------- */
// (a) Template: ZEIT vor TITEL in der Block-Zeile; Buttons im Block mit draggable="false" (fangen Drag nicht ab)
assert.match(template, /bq-planer-module bq-planer-block[\s\S]{0,1600}?bq-planer-module-line[\s\S]{0,300}?bq-planer-module-title[\s\S]{0,300}?bq-planer-module-time/, 'Z27: Block-Zeile rendert TITEL vor ZEIT (Titel Zeile 1, Zeit Zeile 2 voll lesbar)')
assert.match(template, /data-planer-earlier[^>]*draggable="false"/, 'Z22: Chevron-Button oben braucht draggable="false" (sonst fängt er den Drag ab)')
assert.match(template, /data-planer-later[^>]*draggable="false"/, 'Z22: Chevron-Button unten braucht draggable="false"')
assert.match(template, /data-planer-edit[^>]*draggable="false"/, 'Z22: Edit-Button braucht draggable="false"')
// (b) CSS: Canvas als Anker (relative), Block absolute; Separator vor dem Titel
assert.match(css, /\.bq-planer-day-canvas\s*\{[^}]*position:\s*relative/s, 'Z22: Tages-Canvas braucht position: relative als Anker')
assert.match(css, /\.bq-planer-module\.bq-planer-block\s*\{[^}]*position:\s*absolute[^}]*left:\s*2px[^}]*right:\s*2px/s, 'Z22: Block braucht position: absolute; left/right: 2px')
assert.match(css, /\.bq-planer-block \.bq-planer-module-line\s*\{[^}]*flex-direction:\s*column/s, 'Z27: module-line muss Spalten-Layout (zwei Zeilen) haben (CSS)')
// (c) JS: buildPlanerChip baut Zeit vor Titel + Buttons draggable=false; layoutZone mit max(timeOffset, cursor)
assert.match(script, /line\.append\(title, timeLabel\)/, 'Z27: buildPlanerChip muss line.append(title, timeLabel) bauen (Titel Zeile 1, Zeit Zeile 2)')
assert.match(script, /setAttribute\('draggable', 'false'\)/, 'Z22: Buttons im Block muessen draggable="false" gesetzt bekommen (Drag-Flaeche bleibt der ganze Block)')
assert.match(script, /Math\.max\(timeOffset, cursor\)/, 'Z22: Layout-Formel top = max(zeitbasierter Offset, bisheriges Block-Ende) fehlt')
// (d) workday_count-Default 10 (JS + Template)
assert.match(script, /dataset\.workdayCount \?\? 10/, 'Z22: JS-Default workdayCount muss 10 sein')
assert.match(template, /\$settings\['workdayCount'\] \?\? 10/, 'Z22: Template-Default workdayCount muss 10 sein')
// (e) funktional: Layout in Kurstag 3 — top = max(zeitOffset, cursor); spaetere Starts sitzen sichtbar tiefer
planerWeekEl.dataset.rangeStart = '480'; planerWeekEl.dataset.rangeEnd = '1080'; planerWeekEl.dataset.pxPerMin = '1'
planerZones[3].dataset.dayStart = '480'; planerZones[3].dataset.dayEnd = '960'
planerZones[3].children.length = 0
const chipZ22a = makePlanerChip(planerZones[3], 80, '3', '')
chipZ22a.dataset.startsAt = '08:00'; chipZ22a.dataset.minutes = '60'; chipZ22a.dataset.title = 'Modul A'; chipZ22a.style = {}
const chipZ22b = makePlanerChip(planerZones[3], 81, '3', '')
chipZ22b.dataset.startsAt = '08:30'; chipZ22b.dataset.minutes = '60'; chipZ22b.dataset.title = 'Modul B'; chipZ22b.style = {}
const chipZ22c = makePlanerChip(planerZones[3], 82, '3', '')
chipZ22c.dataset.startsAt = '08:15'; chipZ22c.dataset.minutes = '60'; chipZ22c.dataset.title = 'Modul C'; chipZ22c.style = {}
requests.length = 0
// Drop von Modul 82 in Zone 3 bei clientY=340 (rect.top=100, pxPerMin=1 -> 480+240=720 -> 12:00)
const dropTargetZ22 = { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[3]; if (sel === '[data-planer-module]') return null; return null } }
await fire('drop', { target: dropTargetZ22, dataTransfer: { getData: () => '82' }, clientY: 340, clientX: 10, preventDefault() {} })
await flush()
const z22req = requests.find(r => String(r.url).includes('/move'))
assert.ok(z22req, 'Z22: Drop muss Move-Request ausloesen')
assert.equal(JSON.parse(z22req.options.body).startsAt, '12:00', 'Z22: Drop clientY=340 -> startsAt 12:00 erwartet, got ' + JSON.parse(z22req.options.body).startsAt)
// Server echo't das Modul (applyServerModule uebernimmt startsAt aus der Antwort) — Mock spiegelt nicht, daher hier setzen …
chipZ22c.dataset.startsAt = '12:00'
// … und Layout neu ausloesen (erneuter Drop von Modul 80 an derselben Position 08:00)
await fire('drop', { target: dropTargetZ22, dataTransfer: { getData: () => '80' }, clientY: 100, clientX: 10, preventDefault() {} })
await flush()
// Layout (Z24-Hoehe = Dauer): A 08:00 -> top 0, h 60 (cursor 62); B 08:30 -> max(30, 62) = 62 (cursor 124); C 12:00 -> max(240, 124) = 240
assert.equal(chipZ22a.style.top, '0px', 'Z22: Block A (08:00) muss top=0px haben, got ' + chipZ22a.style.top)
assert.equal(chipZ22b.style.top, '62px', 'Z22: Block B (08:30) muss top=max(30,62)=62px haben (kein Ueberlappen), got ' + chipZ22b.style.top)
assert.equal(chipZ22c.style.top, '240px', 'Z22: Block C (12:00) muss top=max(240,124)=240px haben (spaeterer Start sichtbar tiefer), got ' + chipZ22c.style.top)
// Drag-Konsistenz: top von C entspricht der Loslass-Position (clientY - rect.top = 240px)
assert.equal(chipZ22c.style.top, '240px', 'Z22: nach Drop sitzt der Block an der Loslass-Position (clientY-rect.top)')
console.log('Z22 Zeit-Position (max-Formel), Zeit vor Titel, workday_count=10 JS contracts passed')

/* ---------- Z23: Deutsche Datums-Ausgabe (tt.mm.jjjj) in sichtbaren Oberflächen ---------- */
// (a) JS-Helper flzBqFormatDateDe in main.js UND ibf.js (Fallback, da ibf.js separat getestet wird)
assert.match(script, /globalThis\.flzBqFormatDateDe\s*=\s*globalThis\.flzBqFormatDateDe\s*\|\|/, 'Z23: main.js muss flzBqFormatDateDe als guarded global definieren')
assert.match(ibfScript, /flzBqFormatDateDe/, 'Z23: ibf.js braucht flzBqFormatDateDe (Fallback/Guard)')
// (b) sichtbare Datums-Texte im JS: Monatsvorschlag + Jahresvorschau formatiert
assert.match(script, /formatDateDe\(proposal\.startsOn\)/, 'Z23: Monatsvorschlag-Text muss formatDateDe(proposal.startsOn) nutzen')
assert.match(script, /formatDateDe\(proposal\.endsOn\)/, 'Z23: Monatsvorschlag-Text muss formatDateDe(proposal.endsOn) nutzen')
assert.match(script, /formatDateDe\(month\.proposal\.startsOn\)/, 'Z23: Jahresvorschau muss formatDateDe(month.proposal.startsOn) nutzen')
assert.match(script, /formatDateDe\(month\.proposal\.endsOn\)/, 'Z23: Jahresvorschau muss formatDateDe(month.proposal.endsOn) nutzen')
// (c) ibf.js: Termin-Datum-Input mit Platzhalter tt.mm.jjjj
assert.match(ibfScript, /type="date" name="termin_datum\[\]" required placeholder="tt\.mm\.jjjj"/, 'Z23: Termin-Datum-Input braucht placeholder="tt.mm.jjjj"')
// (d) funktional: Helper liefert de-DE-Format (17.12.2026), mit/ohne Zeit
assert.equal(globalThis.flzBqFormatDateDe('2026-12-17'), '17.12.2026', 'Z23: 2026-12-17 -> 17.12.2026')
assert.equal(globalThis.flzBqFormatDateDe('2026-12-17T10:30:00+00:00'), '17.12.2026 10:30', 'Z23: ISO-Datetime -> 17.12.2026 10:30')
assert.equal(globalThis.flzBqFormatDateDe('2026-12-17 10:30:00'), '17.12.2026 10:30', 'Z23: MySQL-Datetime -> 17.12.2026 10:30')
assert.equal(globalThis.flzBqFormatDateDe(''), '', 'Z23: leer bleibt leer')
assert.equal(globalThis.flzBqFormatDateDe('kein-datum'), 'kein-datum', 'Z23: ungültig wird durchgereicht')
// (e) Template: sichtbare Datums-Zellen (Termine, Anmeldeschluss, Anmeldedatum, Run-Zeitraum) via $flzDatumDe
assert.match(template, /\$flzDatumDe\s*=\s*static function/, 'Z23: Template braucht $flzDatumDe-Helper')
assert.match(template, /\$flzDatumDe\(\(string\)\(\$termin\['datum'\] \?\? ''\)\)/, 'Z23: Termin-Datum in Übersicht muss $flzDatumDe nutzen')
assert.match(template, /\$flzDatumDe\(\(string\)\(\$ibfFb\['anmeldeschluss'\] \?\? ''\)\)/, 'Z23: Anmeldeschluss in Übersicht muss $flzDatumDe nutzen')
assert.match(template, /\$flzDatumDe\(\(string\)\(\$ibfAn\['sourceUpdatedAt'\] \?\? ''\)\)/, 'Z23: Anmeldedatum in Gesamtübersicht muss $flzDatumDe nutzen')
assert.match(template, /p\(\$flzDatumDe\(\(string\)\$run\['startsOn'\]\)\); \?> bis <\?php p\(\$flzDatumDe\(\(string\)\$run\['endsOn'\]\)\)/, 'Z23: Run-Zeitraum muss $flzDatumDe nutzen')
assert.doesNotMatch(template, /<td><\?php p\(\(string\)\(\$termin\['datum'\] \?\? ''\)\); \?>/, 'Z23: rohes Termin-Datum darf nicht mehr ausgegeben werden')
// (f) Template: alle type="date"-Inputs mit Platzhalter tt.mm.jjjj
{
    const dateInputs = template.match(/<input[^>]*type="date"[^>]*>/g) || []
    assert.ok(dateInputs.length >= 7, 'Z23: mindestens 7 date-Inputs erwartet, gefunden ' + dateInputs.length)
    const missing = dateInputs.filter(tag => !tag.includes('placeholder="tt.mm.jjjj"'))
    assert.equal(missing.length, 0, 'Z23: jeder date-Input braucht placeholder="tt.mm.jjjj", fehlt bei: ' + missing.join(' | ').slice(0, 200))
}
console.log('Z23 Deutsche Datums-Ausgabe (tt.mm.jjjj) JS contracts passed')

/* ---------- Z24: Block-Höhe proportional zur Dauer, Endzeit im Label, Clamp am Tagesende ---------- */
// (a) JS: Label zeigt Start–Ende (Ende = Start + Minuten) + Dauer, de-DE
assert.match(script, /clockOfMinutes\(start \+ minutes\)/, 'Z24: setChipTimeLabel muss Ende = Start + Minuten berechnen')
assert.match(script, /`[^`]*\$\{clockOfMinutes\(start\)}–\$\{clockOfMinutes\(start \+ minutes\)\} · \$\{minutes\}/, 'Z24: Label-Format "HH:MM–HH:MM · N Min." fehlt in main.js')
// (b) JS: layoutZone setzt Höhe = Dauer in px (mindestens minBlockHeight), Clamp am Tagesende, cursor = top + height + gap
assert.match(script, /chip\.style\.height = height \+ 'px'/, 'Z24: layoutZone muss chip.style.height setzen')
assert.match(script, /Math\.max\(minBlockHeight, Number\(chip\.dataset\?\.minutes \|\| 0\) \* planerPxPerMin\)/, 'Z24: Höhe = max(minBlockHeight, minuten * pxPerMin) fehlt')
assert.match(script, /zoneHeight - top/, 'Z24: Clamp am Tagesende (zoneHeight - top) fehlt')
assert.match(script, /cursor = top \+ height \+ 2/, 'Z24: cursor = top + height + gap fehlt (kein Ueberlappen trotz Hoehe)')
// (c) Template: Endzeit im Block-Label (blockStart + blockMinutes)
assert.match(template, /\$planerClockOf\(\$blockStart \+ \$blockMinutes\)/, 'Z24: Template muss Endzeit (blockStart + blockMinutes) im Zeit-Label rendern')
assert.match(css, /\.bq-planer-module\.bq-planer-block\s*\{[^}]*min-height:\s*52px/, 'Z27: Mindesthoehe 52px fuer zwei Zeilen (Titel + Zeit) fehlt (CSS)')
// (d) funktional: Hoehen 60 vs 300 Min, kein Ueberlappen, Clamp am Tagesende, Endzeit-Label
planerWeekEl.dataset.rangeStart = '480'; planerWeekEl.dataset.rangeEnd = '1080'; planerWeekEl.dataset.pxPerMin = '1'
planerZones[3].dataset.dayStart = '480'; planerZones[3].dataset.dayEnd = '960'
planerZones[3].children.length = 0
const chipZ24a = makePlanerChip(planerZones[3], 90, '3', '')
chipZ24a.dataset.startsAt = '08:00'; chipZ24a.dataset.minutes = '60'; chipZ24a.dataset.title = 'A'; chipZ24a.style = {}
const chipZ24b = makePlanerChip(planerZones[3], 91, '3', '')
chipZ24b.dataset.startsAt = '08:30'; chipZ24b.dataset.minutes = '300'; chipZ24b.dataset.title = 'B'; chipZ24b.style = {}
const chipZ24c = makePlanerChip(planerZones[3], 92, '3', '')
chipZ24c.dataset.startsAt = '12:00'; chipZ24c.dataset.minutes = '60'; chipZ24c.dataset.title = 'C'; chipZ24c.style = {}
const chipZ24d = makePlanerChip(planerZones[3], 93, '3', '')
chipZ24d.dataset.startsAt = '15:00'; chipZ24d.dataset.minutes = '300'; chipZ24d.dataset.title = 'D'; chipZ24d.style = {}
requests.length = 0
const dropTargetZ24 = { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[3]; if (sel === '[data-planer-module]') return null; return null } }
await fire('drop', { target: dropTargetZ24, dataTransfer: { getData: () => '90' }, clientY: 100, clientX: 10, preventDefault() {} }) // re-layout
await flush()
// zoneHeight = (1080-480)*1 = 600; A: top 0 h max(40,60)=60 (cursor 62); B: top max(30,62)=62 h min(300, max(40,538))=300 (cursor 364); C: top max(240,364)=364 h 60 (cursor 426); D: top max(420,426)=426 h min(300, max(40, 600-426=174))=174
assert.equal(chipZ24a.style.top, '0px', 'Z24: A (08:00) top=0px, got ' + chipZ24a.style.top)
assert.equal(chipZ24a.style.height, '60px', 'Z24: 60 Min -> 60px (pxPerMin=1), got ' + chipZ24a.style.height)
assert.equal(chipZ24b.style.top, '62px', 'Z24: B ueberlappt A nicht (top=max(30,cursor=62)), got ' + chipZ24b.style.top)
assert.equal(chipZ24b.style.height, '300px', 'Z24: 300 Min -> 300px, got ' + chipZ24b.style.height)
assert.equal(chipZ24c.style.top, '364px', 'Z24: C top=max(240,364)=364px, got ' + chipZ24c.style.top)
assert.equal(chipZ24c.style.height, '60px', 'Z24: C 60 Min -> 60px, got ' + chipZ24c.style.height)
assert.equal(chipZ24d.style.top, '426px', 'Z24: D top=max(420,426)=426px, got ' + chipZ24d.style.top)
assert.equal(chipZ24d.style.height, '174px', 'Z24: D geclampt am Tagesende (600-426=174px), got ' + chipZ24d.style.height)
// Endzeit-Label: ArrowDown auf B (08:30 -> 08:45) -> "08:45–13:45 · 300 Min."
requests.length = 0
await fire('keydown', { target: chipZ24b, key: 'ArrowDown', preventDefault() {} })
await flush()
assert.equal(chipZ24b.dataset.startsAt, '08:45', 'Z24: ArrowDown 08:30 -> 08:45 fehlt')
assert.match(chipZ24b.timeEl.textContent, /^08:45–13:45 · 300 Min\.$/, 'Z24: Endzeit-Label "08:45–13:45 · 300 Min." erwartet, got "' + chipZ24b.timeEl.textContent + '"')
console.log('Z24 Block-Höhe/Endzeit/Clamp JS contracts passed')

/* ---------- Z25: Vertikales Drag&Drop — OBERKANTE des Blocks bestimmt die Startzeit ---------- */
// (a) Code-Vertrag: dragstart merkt Offset Mauszeiger -> Block-Oberkante; drop rechnet blockTop = clientY - offset
assert.match(script, /let planerDragOffsetY = 0/, 'Z25: planerDragOffsetY fehlt in main.js')
assert.match(script, /planerDragOffsetY = event\.clientY - chip\.getBoundingClientRect\(\)\.top/, 'Z25: dragstart muss Offset clientY - chipTop merken')
assert.match(script, /const blockTop = event\.clientY - planerDragOffsetY/, 'Z25: drop muss blockTop = clientY - planerDragOffsetY rechnen')
assert.match(script, /\(blockTop - rect\.top\) \/ planerPxPerMin/, 'Z25: Startzeit muss aus der Block-Oberkante (blockTop) berechnet werden, nicht aus clientY')
// (b) funktional: Griff in der MITTE eines 300px-Blocks -> Oberkante landet auf Zielzeit, nicht der Griffpunkt
planerWeekEl.dataset.rangeStart = '480'; planerWeekEl.dataset.rangeEnd = '1080'; planerWeekEl.dataset.pxPerMin = '1'
planerZones[3].dataset.dayStart = '480'; planerZones[3].dataset.dayEnd = '960'
planerZones[3].children.length = 0
const chipZ25 = makePlanerChip(planerZones[3], 95, '3', '')
chipZ25.dataset.startsAt = '08:00'; chipZ25.dataset.minutes = '300'; chipZ25.dataset.title = 'Z25'; chipZ25.style = {}
requests.length = 0
// initial layout: top 0 -> rect.top = 100
await fire('drop', { target: { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[3]; return null } }, dataTransfer: { getData: () => '95' }, clientY: 100, clientX: 10, preventDefault() {} })
await flush()
assert.equal(chipZ25.style.top, '0px', 'Z25: initial top=0px erwartet, got ' + chipZ25.style.top)
// dragstart: Griff in der Mitte des Blocks (300px hoch ab top=100 -> clientY=250, Offset=150)
await fire('dragstart', { target: chipZ25, dataTransfer: { setData() {}, effectAllowed: '' }, clientY: 250, clientX: 10, preventDefault() {} })
// drop: Maus bei clientY=340 -> blockTop = 340-150 = 190 -> raw = 480 + (190-100) = 570 -> snap -> 09:30
// (alter Loslasspunkt waere 480+(340-100)=720 -> 12:00 geclampt 11:00 — Oberkante landet stattdessen auf 09:30)
requests.length = 0
await fire('drop', { target: { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[3]; if (sel === '[data-planer-module]') return null; return null } }, dataTransfer: { getData: () => '95' }, clientY: 340, clientX: 10, preventDefault() {} })
await flush()
let z25req = requests.find(r => String(r.url).includes('/move'))
assert.ok(z25req, 'Z25: Drop muss Move-Request ausloesen')
assert.equal(JSON.parse(z25req.options.body).startsAt, '09:30', 'Z25: Oberkante bei 190px -> 09:30 erwartet (Loslasspunkt waere 11:00), got ' + JSON.parse(z25req.options.body).startsAt)
// nun OHNE Clamp-Grenze: Griff offset 150, drop clientY=250 -> blockTop=100 -> raw=480 -> 08:00; mit Mauspunkt-Rechnung waere es 480+150=630=10:30
chipZ25.dataset.startsAt = '08:00'
requests.length = 0
await fire('dragstart', { target: chipZ25, dataTransfer: { setData() {}, effectAllowed: '' }, clientY: 250, clientX: 10, preventDefault() {} })
await fire('drop', { target: { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[3]; if (sel === '[data-planer-module]') return null; return null } }, dataTransfer: { getData: () => '95' }, clientY: 250, clientX: 10, preventDefault() {} })
await flush()
z25req = requests.find(r => String(r.url).includes('/move'))
assert.equal(JSON.parse(z25req.options.body).startsAt, '08:00', 'Z25: Oberkante an Zone-Top -> 08:00 (nicht Griffpunkt 10:30), got ' + JSON.parse(z25req.options.body).startsAt)
// Raster-Snap: drop clientY=357 -> blockTop=207 -> raw=480+107=587 -> snap 15 -> 585 (09:45)
chipZ25.dataset.startsAt = '08:00'
requests.length = 0
await fire('dragstart', { target: chipZ25, dataTransfer: { setData() {}, effectAllowed: '' }, clientY: 250, clientX: 10, preventDefault() {} })
await fire('drop', { target: { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[3]; if (sel === '[data-planer-module]') return null; return null } }, dataTransfer: { getData: () => '95' }, clientY: 357, clientX: 10, preventDefault() {} })
await flush()
z25req = requests.find(r => String(r.url).includes('/move'))
assert.equal(JSON.parse(z25req.options.body).startsAt, '09:45', 'Z25: Snap auf 15-Min-Raster (587 -> 09:45) erwartet, got ' + JSON.parse(z25req.options.body).startsAt)
// Tastatur/Chevron unveraendert: ArrowUp auf 09:45 -> 09:30 (Server-Echo simulieren)
chipZ25.dataset.startsAt = '09:45'
requests.length = 0
await fire('keydown', { target: chipZ25, key: 'ArrowUp', preventDefault() {} })
await flush()
assert.equal(chipZ25.dataset.startsAt, '09:30', 'Z25: ArrowUp 09:45 -> 09:30 muss unveraendert bleiben, got ' + chipZ25.dataset.startsAt)
console.log('Z25 Drag-Oberkante (blockTop = clientY - dragOffset), Snap, Clamp, Tastatur unveraendert JS contracts passed')

/* ---------- Z26: Live-Vorschau beim dragover (Ghost-Marker + Zeit-Label im 15-Min-Raster, Anti-Zitter) ---------- */
// (a) Code-Vertrag: Ghosts werden zur Init-Zeit je Tages-Zone angelegt; waehrend des Drags nur hidden/style
assert.match(script, /const planerGhosts = new Map\(\)/, 'Z26: planerGhosts-Map fehlt')
assert.match(script, /if \(snapped === planerPreviewSlot\) return/, 'Z26: nur bei 15-Min-Slot-Wechsel aktualisieren fehlt')
assert.match(script, /ghost\.style\.top = \(snapped - planerRangeStart\) \* planerPxPerMin \+ 'px'/, 'Z26: Ghost-Position an der eingerasteten Oberkante fehlt')
assert.match(script, /ghost\.textContent = timeLabelText\(snapped/, 'Z26: Vorsichts-Zeit-Label muss im Ghost landen (nicht am Drag-Source)')
assert.doesNotMatch(script, /chip\.style\.transform = `translateY\(/, 'Z26: Drag-Source darf NICHT per transform verschoben werden (bricht reale Drag-Session ab)')
assert.match(css, /\.bq-planer-ghost\s*\{[^}]*border:\s*2px dashed[^}]*pointer-events:\s*none/s, 'Z26: dezentes Ghost-Styling (gestrichelt, pointer-events:none) fehlt (CSS)')
// (b) funktional — Zone 4 (dayIndex '4'), Ghost wurde zur Init-Zeit in dessen children angelegt
planerWeekEl.dataset.rangeStart = '480'; planerWeekEl.dataset.rangeEnd = '1080'; planerWeekEl.dataset.pxPerMin = '1'
planerZones[4].dataset.dayStart = '480'; planerZones[4].dataset.dayEnd = '960'
planerZones[4].children = planerZones[4].children.filter(c => c.className === 'bq-planer-ghost' || !c.dataset || c.dataset.moduleId === undefined) // Z26: Ghost bleibt erhalten
const chipZ26 = makePlanerChip(planerZones[4], 96, '4', '')
chipZ26.dataset.startsAt = '08:00'; chipZ26.dataset.minutes = '300'; chipZ26.dataset.title = 'Z26'; chipZ26.style = {}
const ghostOf = () => planerZones[4].children.find(c => c.className === 'bq-planer-ghost') || null
assert.ok(ghostOf(), 'Z26: Ghost muss zur Init-Zeit in der Tages-Zone vorhanden sein')
assert.equal(ghostOf().hidden, true, 'Z26: Ghost ist vor dem Drag hidden')
requests.length = 0
await fire('drop', { target: { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[4]; return null } }, dataTransfer: { getData: () => '96' }, clientY: 100, clientX: 10, preventDefault() {} })
await flush()
assert.equal(chipZ26.style.top, '0px', 'Z26: initial top=0px, got ' + chipZ26.style.top)
const zoneTarget = { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[4]; if (sel === '[data-planer-module]') return null; return null } }
const dtZ26 = { setData() {}, effectAllowed: '', dropEffect: '' }
// dragstart: Griff bei clientY=250 (Block top=0 -> rect.top=100, Offset=150)
await fire('dragstart', { target: chipZ26, dataTransfer: dtZ26, clientY: 250, clientX: 10, preventDefault() {} })
// dragover clientY=310 -> blockTop=160 -> raw=480+60=540 -> 09:00 -> Ghost top 60px, Label 09:00–14:00
await fire('dragover', { target: zoneTarget, dataTransfer: dtZ26, clientY: 310, clientX: 10, preventDefault() {} })
const ghostZ26 = ghostOf()
assert.equal(ghostZ26.style.top, '60px', 'Z26: dragover Slot 09:00 -> Ghost top 60px, got ' + ghostZ26.style.top)
assert.equal(ghostZ26.style.height, '300px', 'Z26: Ghost-Hoehe = Dauer 300px, got ' + ghostZ26.style.height)
assert.equal(ghostZ26.hidden, false, 'Z26: Ghost sichtbar waehrend des Drags')
assert.equal(ghostZ26.textContent, '09:00–14:00 · 300 Min.', 'Z26: Ghost-Label "09:00–14:00 · 300 Min." erwartet, got "' + ghostZ26.textContent + '"')
assert.match(chipZ26.timeEl.textContent, /^08:00–13:00 · 300 Min\.$/, 'Z26: Source-Label darf waehrend des Drags nicht mutiert werden, got "' + chipZ26.timeEl.textContent + '"')
// dragover clientY=312 -> raw=542 -> snap 540 -> gleicher Slot: KEINE Aktualisierung (Anti-Zitter)
await fire('dragover', { target: zoneTarget, dataTransfer: dtZ26, clientY: 312, clientX: 10, preventDefault() {} })
assert.equal(ghostZ26.style.top, '60px', 'Z26: gleicher 15-Min-Slot darf Ghost nicht verschieben (Anti-Zitter), got ' + ghostZ26.style.top)
// dragover clientY=325 -> blockTop=175 -> raw=555 -> 09:15 -> Ghost top 75px, Label 09:15–14:15
await fire('dragover', { target: zoneTarget, dataTransfer: dtZ26, clientY: 325, clientX: 10, preventDefault() {} })
assert.equal(ghostZ26.style.top, '75px', 'Z26: Slot-Wechsel auf 09:15 -> Ghost top 75px, got ' + ghostZ26.style.top)
assert.equal(ghostZ26.textContent, '09:15–14:15 · 300 Min.', 'Z26: Ghost-Label "09:15–14:15 · 300 Min." erwartet, got "' + ghostZ26.textContent + '"')
// drop bei 09:15 -> persistiert; Ghost hidden
requests.length = 0
await fire('drop', { target: zoneTarget, dataTransfer: { getData: () => '96' }, clientY: 325, clientX: 10, preventDefault() {} })
await flush()
const z26req = requests.find(r => String(r.url).includes('/move'))
assert.equal(JSON.parse(z26req.options.body).startsAt, '09:15', 'Z26: Drop persistiert eingerastete Zeit 09:15, got ' + JSON.parse(z26req.options.body).startsAt)
assert.equal(ghostZ26.hidden, true, 'Z26: nach Drop muss der Ghost versteckt sein')
// (c) dragend ohne Drop: Ghost hidden, Source-Label unberuehrt
chipZ26.dataset.startsAt = '08:00'; chipZ26.style = {}
await fire('drop', { target: { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[4]; return null } }, dataTransfer: { getData: () => '96' }, clientY: 100, clientX: 10, preventDefault() {} })
await flush()
await fire('dragstart', { target: chipZ26, dataTransfer: dtZ26, clientY: 250, clientX: 10, preventDefault() {} })
await fire('dragover', { target: zoneTarget, dataTransfer: dtZ26, clientY: 340, clientX: 10, preventDefault() {} })
assert.equal(ghostZ26.textContent, '09:30–14:30 · 300 Min.', 'Z26: vor dragend Ghost-Label 09:30 erwartet, got "' + ghostZ26.textContent + '"')
assert.equal(ghostZ26.style.top, '90px', 'Z26: vor dragend Ghost top 90px erwartet, got ' + ghostZ26.style.top)
await fire('dragend', { target: chipZ26, preventDefault() {} })
assert.equal(ghostZ26.hidden, true, 'Z26: dragend muss Ghost verstecken')
assert.match(chipZ26.timeEl.textContent, /^08:00–13:00 · 300 Min\.$/, 'Z26: Source-Label bleibt 08:00 (nie mutiert), got "' + chipZ26.timeEl.textContent + '"')
console.log('Z26 Live-Vorschau (dragover Ghost + Label, 15-Min-Slot, Anti-Zitter, dragend-Restore) JS contracts passed')

/* ---------- Z27: Block zeigt TITEL und ZEIT als zwei Zeilen — beide immer lesbar ---------- */
// (a) Template: Titel-Span und Zeit-Span getrennt in der module-line, TITEL zuerst
assert.match(template, /<span class="bq-planer-module-line"><span class="bq-planer-module-title">[\s\S]{0,200}?<span class="bq-planer-module-time">/, 'Z27: Template muss TITEL-Span vor ZEIT-Span in der module-line rendern')
// (b) JS buildPlanerChip: title vor timeLabel in der Zeile
assert.match(script, /line\.append\(title, timeLabel\)/, 'Z27: buildPlanerChip muss line.append(title, timeLabel) bauen')
// (c) CSS: Zeile ist Spalte; Titel ellipsis; Zeit nowrap/overflow visible; min-height 52px
assert.match(css, /\.bq-planer-block \.bq-planer-module-line\s*\{[^}]*flex-direction:\s*column/s, 'Z27: module-line als Spalte fehlt (CSS)')
assert.match(css, /\.bq-planer-block \.bq-planer-module-title\s*\{[^}]*min-width:\s*0[^}]*text-overflow:\s*ellipsis/s, 'Z27: Titel-Zeile braucht min-width 0 + Ellipsis (nie Breite 0) (CSS)')
assert.match(css, /\.bq-planer-block \.bq-planer-module-time\s*\{[^}]*white-space:\s*nowrap[^}]*text-overflow:\s*clip/s, 'Z27: Zeit-Zeile muss nowrap + clip sein (nie abgeschnitten) (CSS)')
assert.match(css, /\.bq-planer-module\.bq-planer-block\s*\{[^}]*min-height:\s*52px/, 'Z27: Block-Mindesthoehe 52px fuer zwei Zeilen fehlt (CSS)')
assert.match(script, /minBlockHeight = 52/, 'Z27: JS minBlockHeight muss 52 sein (zwei Zeilen passen)')
// (d) funktional: Zeit-Label bleibt vollstaendig, Titel separat — nach ArrowDown aktualisiert sich nur die Zeit
planerWeekEl.dataset.rangeStart = '480'; planerWeekEl.dataset.rangeEnd = '1080'; planerWeekEl.dataset.pxPerMin = '1'
planerZones[5].dataset.dayStart = '480'; planerZones[5].dataset.dayEnd = '960'
planerZones[5].children = planerZones[5].children.filter(c => c.className === 'bq-planer-ghost' || !c.dataset || c.dataset.moduleId === undefined)
const chipZ27 = makePlanerChip(planerZones[5], 97, '5', '')
chipZ27.dataset.startsAt = '09:15'; chipZ27.dataset.minutes = '75'; chipZ27.dataset.title = 'Pflege 2'; chipZ27.style = {}
requests.length = 0
await fire('drop', { target: { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[5]; return null } }, dataTransfer: { getData: () => '97' }, clientY: 100, clientX: 10, preventDefault() {} })
await flush()
// Zeit vollstaendig "09:15–10:30 · 75 Min.", Titel separat im titleEl
assert.match(chipZ27.timeEl.textContent, /^09:15–10:30 · 75 Min\.$/, 'Z27: Zeit-Label muss vollstaendig "09:15–10:30 · 75 Min." sein, got "' + chipZ27.timeEl.textContent + '"')
assert.ok(!chipZ27.timeEl.textContent.includes('…'), 'Z27: Zeit-Label darf keine Ellipsis enthalten')
// ArrowDown -> 09:30: nur Zeit aendert sich
await fire('keydown', { target: chipZ27, key: 'ArrowDown', preventDefault() {} })
await flush()
assert.equal(chipZ27.dataset.startsAt, '09:30', 'Z27: ArrowDown 09:15 -> 09:30 fehlt')
assert.match(chipZ27.timeEl.textContent, /^09:30–10:45 · 75 Min\.$/, 'Z27: Zeit-Label nach Shift "09:30–10:45 · 75 Min.", got "' + chipZ27.timeEl.textContent + '"')
// Ghost (Z26) zeigt ebenfalls die vollstaendige Zeit
await fire('dragstart', { target: chipZ27, dataTransfer: { setData() {}, effectAllowed: '' }, clientY: 250, clientX: 10, preventDefault() {} })
await fire('dragover', { target: { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[5]; if (sel === '[data-planer-module]') return null; return null } }, dataTransfer: { setData() {}, dropEffect: '' }, clientY: 320, clientX: 10, preventDefault() {} })
const ghostZ27 = planerZones[5].children.find(c => c.className === 'bq-planer-ghost' && !c.hidden)
assert.ok(ghostZ27, 'Z27: Ghost muss bei dragover sichtbar sein')
assert.match(ghostZ27.textContent, /^\d{2}:\d{2}–\d{2}:\d{2} · 75 Min\.$/, 'Z27: Ghost-Zeit vollstaendig, got "' + ghostZ27.textContent + '"')
assert.ok(!ghostZ27.textContent.includes('…'), 'Z27: Ghost-Zeit darf keine Ellipsis enthalten')
await fire('dragend', { target: chipZ27, preventDefault() {} })
console.log('Z27 Zwei-Zeilen-Block (Titel Ellipsis + Zeit voll lesbar, Ghost vollstaendig) JS contracts passed')

/* ---------- Z28: "+ Neue Vorlage …" im Dropdown + Vorlage löschen mit confirmDestructive ---------- */
// (a) Template: __new-Option + Delete-Button + disabled bei central + Daten-Attribute
assert.match(panel17, /<option value="__new">/, 'Z28: Option "+ Neue Vorlage …" (value __new) fehlt')
assert.match(panel17, /data-template-delete/, 'Z28: Delete-Button [data-template-delete] fehlt')
assert.match(panel17, /aria-label="<\?php p\(\$l->t\('Vorlage löschen'\)\); \?>"/, 'Z28: aria-label "Vorlage löschen" fehlt')
assert.match(panel17, /title="<\?php p\(\$l->t\('Vorlage löschen'\)\); \?>"/, 'Z28: title-Tooltip fehlt')
assert.match(panel17, /=== 'central'\): \?> disabled/, 'Z28: Button muss bei central disabled rendern')
assert.match(panel17, /data-templates-bar/, 'Z28: data-templates-bar fehlt')
assert.match(panel17, /data-selected-template-key=/, 'Z28: data-selected-template-key fehlt')
assert.match(panel17, /data-template-version=/, 'Z28: data-template-version fehlt')
assert.match(panel17, /data-template-module-count=/, 'Z28: data-template-module-count fehlt')

// (b) JS: __new -> POST /api/curriculum-template/create mit requesttoken, dann Navigation ?template=<key>
const z28Dialogs = []
globalThis.OC.dialogs = {
    YES_NO_BUTTONS: ['yes', 'no'],
    confirmDestructive: (msg, heading, buttons, cb) => { z28Dialogs.push({ msg, heading, buttons, cb }) },
}
const z28Fetch = globalThis.fetch
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    if (String(url).includes('/api/curriculum-template/create')) {
        return { ok: true, status: 200, json: async () => ({ data: { key: 'neue-vorlage', template_key: 'neue-vorlage', title: 'Neue Vorlage', version: 1 } }) }
    }
    if (String(url).includes('/api/curriculum-template/') && options?.method === 'DELETE') {
        return { ok: true, status: 200, json: async () => ({ data: { deleted: true, template_key: 'vorplanung-2027' } }) }
    }
    return { ok: true, status: 200, json: async () => ({ data: {} }) }
}
requests.length = 0
assignedUrls.length = 0
templateSelectEl.value = '__new'
templateSelectEl.fire('change')
await flush()
const createReq = requests.find(r => String(r.url).includes('/api/curriculum-template/create'))
assert.ok(createReq, 'Z28: __new muss POST create ausloesen')
assert.equal(createReq.options.method, 'POST', 'Z28: create ist POST')
assert.equal(createReq.options.headers.requesttoken, OC.requestToken, 'Z28: CSRF requesttoken fehlt')
assert.ok(JSON.parse(createReq.options.body).title.length > 0, 'Z28: create-Payload enthaelt Titel')
assert.equal(assignedUrls.length, 1, 'Z28: nach create genau eine Navigation erwartet')
assert.ok(assignedUrls[0].includes('template=neue-vorlage'), 'Z28: Navigation auf ?template=neue-vorlage, got ' + assignedUrls[0])
assert.equal(templateSelectEl.value, 'central', 'Z28: Select wird waehrend des Anlegens zurueckgesetzt')

// (c) JS: Delete-Button oeffnet confirmDestructive mit Konsequenztext; nur nach OK -> DELETE + Navigation central
requests.length = 0
assignedUrls.length = 0
z28Dialogs.length = 0
templatesBarEl.dataset.selectedTemplateKey = 'vorplanung-2027'
templatesBarEl.dataset.selectedTemplateTitle = 'Vorplanung 2027'
templatesBarEl.dataset.templateVersion = '3'
templatesBarEl.dataset.templateModuleCount = '5'
templateDeleteBtnEl.disabled = false
templateDeleteBtnEl.fire('click')
await flush()
assert.equal(z28Dialogs.length, 1, 'Z28: Klick auf Delete-Button muss genau einen Dialog oeffnen')
assert.match(z28Dialogs[0].msg, /unwiderruflich gelöscht/, 'Z28: Dialogtext nennt unwiderrufliche Löschung')
assert.match(z28Dialogs[0].msg, /Vorplanung 2027/, 'Z28: Dialogtext nennt den Vorlagentitel')
assert.match(z28Dialogs[0].msg, /Version 3/, 'Z28: Dialogtext nennt die Version')
assert.match(z28Dialogs[0].msg, /5 Module/, 'Z28: Dialogtext nennt die Modulanzahl')
assert.match(z28Dialogs[0].msg, /Snapshot/, 'Z28: Dialogtext nennt den Snapshot-Schutz der Durchläufe')
assert.equal(requests.filter(r => r.options?.method === 'DELETE').length, 0, 'Z28: vor Bestaetigung darf kein DELETE feuern')
z28Dialogs[0].cb(false) // Abbrechen -> kein Request
await flush()
assert.equal(requests.length, 0, 'Z28: Abbrechen im Dialog darf keinen Request ausloesen')
z28Dialogs[0].cb(true) // Bestaetigen -> DELETE + Navigation
await flush()
const delReq = requests.find(r => r.options?.method === 'DELETE')
assert.ok(delReq, 'Z28: nach Bestaetigung muss DELETE /api/curriculum-template/{key} feuern')
assert.ok(String(delReq.url).includes('/api/curriculum-template/vorplanung-2027'), 'Z28: DELETE-URL enthaelt den key, got ' + delReq.url)
assert.equal(delReq.options.headers.requesttoken, OC.requestToken, 'Z28: DELETE traegt CSRF requesttoken')
assert.equal(assignedUrls.length, 1, 'Z28: nach DELETE Navigation auf central erwartet')
assert.ok(assignedUrls[0].includes('template=central'), 'Z28: Fallback-Navigation ?template=central, got ' + assignedUrls[0])

// (d) central: Button disabled -> Klick tut nichts
z28Dialogs.length = 0
requests.length = 0
templatesBarEl.dataset.selectedTemplateKey = 'central'
templateDeleteBtnEl.disabled = true
templateDeleteBtnEl.fire('click')
await flush()
assert.equal(z28Dialogs.length, 0, 'Z28: disabled-Button bei central darf keinen Dialog oeffnen')
assert.equal(requests.length, 0, 'Z28: disabled-Button bei central darf keinen Request feuern')
globalThis.fetch = z28Fetch
console.log('Z28 Vorlagen anlegen/löschen (Dropdown __new + confirmDestructive + central-Schutz) JS contracts passed')

/* ---------- Z29: Vorlagen-Navigation landet auf Tab "Vorlagen" (?tab=vorlagen&template=<key>) ---------- */
// (a) Dropdown-Wechsel auf andere Vorlage -> URL mit tab=vorlagen + template=key
assignedUrls.length = 0
templateSelectEl.value = 'vorplanung'
templateSelectEl.fire('change')
await flush()
assert.equal(assignedUrls.length, 1, 'Z29: change am Dropdown loest eine Navigation aus')
assert.ok(assignedUrls[0].includes('tab=vorlagen'), 'Z29: URL enthaelt tab=vorlagen, got ' + assignedUrls[0])
assert.ok(assignedUrls[0].includes('template=vorplanung'), 'Z29: URL enthaelt template=vorplanung, got ' + assignedUrls[0])

// (b) create-Pfad (__new) -> Navigation auf tab=vorlagen + template=<newKey>
const z29Fetch = globalThis.fetch
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    if (String(url).includes('/api/curriculum-template/create')) {
        return { ok: true, status: 200, json: async () => ({ data: { key: 'neue-vorlage', template_key: 'neue-vorlage' } }) }
    }
    return { ok: true, status: 200, json: async () => ({ data: {} }) }
}
assignedUrls.length = 0
templateSelectEl.value = '__new'
templateSelectEl.fire('change')
await flush()
assert.equal(assignedUrls.length, 1, 'Z29: __new loest eine Navigation aus')
assert.ok(assignedUrls[0].includes('tab=vorlagen'), 'Z29: create-Navigation enthaelt tab=vorlagen, got ' + assignedUrls[0])
assert.ok(assignedUrls[0].includes('template=neue-vorlage'), 'Z29: create-Navigation enthaelt template=neue-vorlage, got ' + assignedUrls[0])

// (c) delete-Pfad -> Navigation auf tab=vorlagen + template=central
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    return { ok: true, status: 200, json: async () => ({ data: { deleted: true } }) }
}
globalThis.OC.dialogs = {
    YES_NO_BUTTONS: ['yes', 'no'],
    confirmDestructive: (msg, heading, buttons, cb) => { cb(true) },
}
templatesBarEl.dataset.selectedTemplateKey = 'vorplanung-2027'
templateDeleteBtnEl.disabled = false
assignedUrls.length = 0
templateDeleteBtnEl.fire('click')
await flush()
assert.equal(assignedUrls.length, 1, 'Z29: delete loest eine Navigation aus')
assert.ok(assignedUrls[0].includes('tab=vorlagen'), 'Z29: delete-Navigation enthaelt tab=vorlagen, got ' + assignedUrls[0])
assert.ok(assignedUrls[0].includes('template=central'), 'Z29: delete-Navigation enthaelt template=central, got ' + assignedUrls[0])
globalThis.fetch = z29Fetch
console.log('Z29 Vorlagen-Navigation mit tab=vorlagen JS contracts passed')

/* ---------- Z30: Globale Modul-Bibliothek (Pool pro Vorlage, globalModuleId, globales Loeschen) ---------- */
// (a) Struktur: TemplateQuery-Hinweis — Modul-URLs tragen ?template=<key> aus dem templatesBar
{
    const script = String(await (async () => (await import('node:fs')).promises.readFile(new URL('../js/main.js', import.meta.url), 'utf8'))())
    assert.match(script, /templateQuery\(\)/, 'Z30: templateQuery() fehlt in main.js')
    assert.match(script, /\/move\$\{templateQuery\(\)\}/, 'Z30: move-URL ohne templateQuery')
    assert.match(script, /data-global-module-id|globalModuleId/, 'Z30: globalModuleId-Tracking fehlt')
}

// (b) funktional: Edit-Dialog traegt globalModuleId; Delete-Button oeffnet confirmDestructive mit Konsequenztext
assert.ok(planerModuleDeleteListener, 'Z30: Delete-Button-Handler wurde nicht gebunden')
const z30Dialogs = []
const z30FetchBase = globalThis.fetch
globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    return { ok: true, status: 200, json: async () => ({ data: { deleted: true, moduleId: 101 } }) }
}
globalThis.OC.dialogs = {
    YES_NO_BUTTONS: ['yes', 'no'],
    confirmDestructive: (msg, heading, buttons, cb) => { z30Dialogs.push({ msg, heading, cb }) },
}
templatesBarEl.dataset.selectedTemplateKey = 'central'
planerForm.dataset.mode = 'edit'
planerForm.dataset.globalModuleId = '101'
planerForm.fields.title.value = 'Pflege 1'
planerForm.fields.minutes.value = '300'
requests.length = 0
reloads = 0
await planerModuleDeleteListener({ preventDefault() {} })
assert.equal(z30Dialogs.length, 1, 'Z30: Klick auf Modul-Löschen muss genau einen Dialog oeffnen')
assert.match(z30Dialogs[0].heading, /Modul löschen\?/, 'Z30: Dialog-Ueberschrift fehlt, got ' + z30Dialogs[0].heading)
assert.match(z30Dialogs[0].msg, /Pflege 1/, 'Z30: Dialogtext nennt den Modultitel')
assert.match(z30Dialogs[0].msg, /300 Min\./, 'Z30: Dialogtext nennt die Dauer')
assert.match(z30Dialogs[0].msg, /ALLEN Vorlagen/, 'Z30: Dialogtext nennt die globale Konsequenz (alle Vorlagen)')
assert.match(z30Dialogs[0].msg, /nicht rückgängig/, 'Z30: Dialogtext nennt Unwiderruflichkeit')
assert.equal(requests.filter(r => r.options?.method === 'DELETE').length, 0, 'Z30: vor Bestaetigung darf kein DELETE feuern')

// (c) Abbrechen -> kein Request, kein Reload
z30Dialogs[0].cb(false)
await flush()
assert.equal(requests.length, 0, 'Z30: Abbrechen darf keinen Request ausloesen')
assert.equal(reloads, 0, 'Z30: Abbrechen darf nicht reloaden')

// (d) Bestaetigen -> DELETE modules/{globalId}?template=central mit CSRF + Reload
z30Dialogs[0].cb(true)
await flush()
const z30Del = requests.find(r => r.options?.method === 'DELETE')
assert.ok(z30Del, 'Z30: nach Bestaetigung muss DELETE feuern')
assert.ok(String(z30Del.url).includes('/api/curriculum-template/modules/101'), 'Z30: DELETE-URL enthaelt globale Modul-ID, got ' + z30Del.url)
assert.ok(String(z30Del.url).includes('template=central'), 'Z30: DELETE-URL enthaelt template=central, got ' + z30Del.url)
assert.equal(z30Del.options.headers.requesttoken, OC.requestToken, 'Z30: DELETE traegt CSRF requesttoken')
assert.equal(reloads, 1, 'Z30: nach erfolgreichem Loeschen muss reload ausgeloest werden')

// (e) ohne globalModuleId -> kein Dialog, kein Request
z30Dialogs.length = 0
requests.length = 0
planerForm.dataset.globalModuleId = ''
await planerModuleDeleteListener({ preventDefault() {} })
assert.equal(z30Dialogs.length, 0, 'Z30: ohne globalModuleId darf kein Dialog oeffnen')
assert.equal(requests.length, 0, 'Z30: ohne globalModuleId darf kein Request feuern')

globalThis.fetch = z30FetchBase
console.log('Z30 Globale Modul-Bibliothek (Pool, globalModuleId, globales Loeschen mit Dialog) JS contracts passed')

/* ---------- Z31: Pool-Drag in NEUER Vorlage — globale Modul-ID wird in Ziel-Vorlage aufgeloest ---------- */
// (a) funktional: Pool-Chip mit globaler Modul-ID (42) in Vorlage "neue-vorlage-2" auf Kurstag 3 ziehen
{
    const chipZ31 = makePlanerChip(planerZones[0], 42, '', '#123456')
    chipZ31.dataset.globalModuleId = '42'
    chipZ31.dataset.startsAt = ''
    chipZ31.dataset.minutes = '60'
    chipZ31.dataset.title = 'Pflege X'
    chipZ31.style = {}

    const z31FetchBase = globalThis.fetch
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        if (String(url).includes('/modules/42/move')) {
            return { ok: true, status: 200, json: async () => ({ data: { modules: [{ id: 99, moduleId: 42, dayIndex: 3, startsAt: '08:00', minutes: 60, title: 'Pflege X' }] } }) }
        }
        if (String(url).includes('/modules/99/move')) {
            return { ok: true, status: 200, json: async () => ({ data: { modules: [{ id: 99, moduleId: 42, dayIndex: null, startsAt: null, minutes: 60, title: 'Pflege X' }] } }) }
        }
        return { ok: true, status: 200, json: async () => ({ data: {} }) }
    }
    templatesBarEl.dataset.selectedTemplateKey = 'neue-vorlage-2'

    const dt31 = { _d: {}, setData(t, v) { this._d[t] = v }, getData(t) { return this._d[t] ?? '' }, effectAllowed: '', dropEffect: '' }
    await fire('dragstart', { target: chipZ31, dataTransfer: dt31 })
    assert.equal(dt31._d['text/plain'], '42', 'Z31: dragstart traegt die globale Modul-ID (42)')
    requests.length = 0
    await fire('dragover', { target: planerZones[3], dataTransfer: dt31, preventDefault() {} })
    await fire('drop', { target: planerZones[3], dataTransfer: dt31, preventDefault() {} })
    await flush()
    const move31 = requests.find(r => r.url.includes('/api/curriculum-template/modules/42/move'))
    assert.ok(move31, 'Z31: Move-Request mit GLOBALER Modul-ID 42 fehlt')
    assert.ok(String(move31.url).includes('template=neue-vorlage-2'), 'Z31: Move-URL enthaelt template=neue-vorlage-2, got ' + move31.url)
    assert.equal(move31.options.method, 'POST', 'Z31: Move ist POST')
    assert.equal(move31.options.headers.requesttoken, OC.requestToken, 'Z31: Move traegt CSRF requesttoken')
    assert.deepEqual(JSON.parse(move31.options.body), { dayIndex: 3, beforeModuleId: null }, 'Z31: Move-Payload dayIndex=3')
    assert.ok(planerZones[3].children.includes(chipZ31), 'Z31: Chip liegt nach Drop in der Kurstag-3-Zone')
    assert.equal(chipZ31.dataset.moduleId, '99', 'Z31: applyServerModule uebernimmt die Platzierungs-ID (99)')
    assert.equal(chipZ31.dataset.globalModuleId, '42', 'Z31: globale Modul-ID bleibt 42')
    assert.equal(chipZ31.dataset.dayIndex, '3', 'Z31: dataset.dayIndex=3 nach Server-Antwort')
    assert.equal(poolCountEl.textContent, String(planerZones[0].children.filter(c => c.matches('[data-planer-module]')).length), 'Z31: Pool-Zaehler wird nach Drop sofort aktualisiert (nur Modul-Chips)')

    // (b) zurueck in den Pool: Move mit Platzierungs-ID 99, dayIndex null, template bleibt neue-vorlage-2
    requests.length = 0
    await fire('dragstart', { target: chipZ31, dataTransfer: dt31 }) // neuer Drag -> ID jetzt 99 (Platzierung)
    assert.equal(dt31._d['text/plain'], '99', 'Z31: erneuter dragstart traegt die Platzierungs-ID (99)')
    await fire('dragover', { target: planerZones[0], dataTransfer: dt31, preventDefault() {} })
    await fire('drop', { target: planerZones[0], dataTransfer: dt31, preventDefault() {} })
    await flush()
    const move31back = requests.find(r => r.url.includes('/api/curriculum-template/modules/99/move'))
    assert.ok(move31back, 'Z31: Rueck-Move mit Platzierungs-ID 99 fehlt')
    assert.ok(String(move31back.url).includes('template=neue-vorlage-2'), 'Z31: Rueck-Move-URL enthaelt template=neue-vorlage-2, got ' + move31back.url)
    assert.equal(JSON.parse(move31back.options.body).dayIndex, null, 'Z31: Rueck-Move payload dayIndex=null (ungeplant)')
    assert.ok(planerZones[0].children.includes(chipZ31), 'Z31: Chip liegt nach Rueck-Drop wieder im Pool')
    assert.equal(chipZ31.dataset.dayIndex, '', 'Z31: dataset.dayIndex nach Rueck-Move leer (Pool)')

    globalThis.fetch = z31FetchBase
    templatesBarEl.dataset.selectedTemplateKey = 'central'
}

// (c) Struktur: applyServerModule matched Server-Zeile per moduleId-Fallback und setzt Platzierungs-ID
{
    const script = String(await (async () => (await import('node:fs')).promises.readFile(new URL('../js/main.js', import.meta.url), 'utf8'))())
    assert.match(script, /String\(m\.moduleId \?\? ''\) === String\(chip\.dataset\.moduleId\)/, 'Z31: applyServerModule ohne moduleId-Fallback')
    assert.match(script, /chip\.dataset\.moduleId = String\(serverModule\.id\)/, 'Z31: applyServerModule setzt die Platzierungs-ID nicht')
}
console.log('Z31 Pool-Drag in neuer Vorlage (globale ID -> Platzierung, template=key) JS contracts passed')

/* ---------- Z32: Vorlagennamen/Tageszeiten speichern gegen die ausgewaehlte Vorlage (?template=<key>) ---------- */
{
    // (a) Titelfeld-Submit in non-central Vorlage -> URL mit ?template=vorlage-b
    templatesBarEl.dataset.selectedTemplateKey = 'vorlage-b'
    curriculumForm.dataset.endpoint = '/api/curriculum-template'
    curriculumForm.fields.title = 'Vorplanung 2027'
    curriculumForm.fields.expectedVersion = '1'
    requests.length = 0
    await fire('submit', { target: curriculumForm, preventDefault() {} })
    const titleReq = requests.at(-1)
    assert.ok(String(titleReq.url).endsWith('/api/curriculum-template?template=vorlage-b'), 'Z32: Titelfeld-URL ohne template=vorlage-b, got ' + titleReq.url)
    assert.equal(titleReq.options.method, 'PUT', 'Z32: Titelfeld-Save ist PUT')
    assert.equal(JSON.parse(titleReq.options.body).title, 'Vorplanung 2027', 'Z32: Titel im Payload')
    assert.equal(JSON.parse(titleReq.options.body).expectedVersion, 1, 'Z32: expectedVersion=1 (Version der neuen Vorlage)')

    // (b) zentral bleibt default
    templatesBarEl.dataset.selectedTemplateKey = 'central'
    curriculumForm.dataset.endpoint = '/api/curriculum-template'
    requests.length = 0
    await fire('submit', { target: curriculumForm, preventDefault() {} })
    assert.ok(String(requests.at(-1).url).endsWith('/api/curriculum-template?template=central'), 'Z32: central-URL erwartet, got ' + requests.at(-1).url)

    // (c) Struktur: day-times-Request traegt templateQuery()
    const script = String(await (async () => (await import('node:fs')).promises.readFile(new URL('../js/main.js', import.meta.url), 'utf8'))())
    assert.match(script, /day-times'\s*\+\s*templateQuery\(\)/, 'Z32: day-times-Request ohne templateQuery()')
    assert.match(script, /data-curriculum-template-form[\s\S]{0,400}?templateQuery\(\)/, 'Z32: Titelfeld-Submit ohne templateQuery()')
}
console.log('Z32 Vorlagennamen speichern gegen Ziel-Vorlage (?template=<key>) JS contracts passed')

/* ---------- Z33: Ghost bleibt waehrend des Drags SICHTBAR ueber dem gezogenen Block ---------- */
// (a) CSS-Vertrag: Ghost z-index > Drag-Source z-index > Block z-index; Drag-Source halbtransparent; Ghost pointer-events:none
{
    const zOf = (sel) => {
        const m = css.match(new RegExp(sel.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\s*\\{[^}]*z-index:\\s*(\\d+)'))
        return m ? Number(m[1]) : null
    }
    const zGhost = zOf('.bq-planer-ghost')
    const zBlock = zOf('.bq-planer-module.bq-planer-block')
    const zDrag = zOf('.bq-planer-drag-source')
    assert.ok(zGhost !== null, 'Z33: .bq-planer-ghost braucht z-index (CSS)')
    assert.ok(zBlock !== null, 'Z33: .bq-planer-module.bq-planer-block braucht z-index (CSS)')
    assert.ok(zDrag !== null, 'Z33: .bq-planer-drag-source braucht z-index (CSS)')
    assert.ok(zGhost > zDrag && zDrag > zBlock, `Z33: Stacking Ghost(${zGhost}) > Drag-Source(${zDrag}) > Block(${zBlock}) verletzt`)
    assert.match(css, /\.bq-planer-drag-source\s*\{[^}]*opacity:\s*0?\.6/, 'Z33: Drag-Source muss waehrend des Drags halbtransparent sein (opacity ~0.6, CSS)')
    assert.match(css, /\.bq-planer-ghost\s*\{[^}]*pointer-events:\s*none/, 'Z33: Ghost darf Interaktionen nicht blockieren (pointer-events:none, CSS)')
    // (b) Code-Vertrag: dragstart setzt Drag-Source-Klasse, clearDragPreview raeumt sie weg
    assert.match(script, /classList\?\.(?:add|toggle)\?\.\(\s*'bq-planer-drag-source'/, 'Z33: dragstart muss bq-planer-drag-source am gezogenen Block setzen')
    assert.match(script, /classList\?\.(?:remove|toggle)\?\.\(\s*'bq-planer-drag-source'/, 'Z33: clearDragPreview/dragend muss bq-planer-drag-source entfernen')
    // (c) funktional: waehrend dragover ist Ghost sichtbar UND Drag-Source markiert; nach dragend beides weg
    planerWeekEl.dataset.rangeStart = '480'; planerWeekEl.dataset.rangeEnd = '1080'; planerWeekEl.dataset.pxPerMin = '1'
    planerZones[6].dataset.dayStart = '480'; planerZones[6].dataset.dayEnd = '960'
    planerZones[6].children = planerZones[6].children.filter(c => c.className === 'bq-planer-ghost' || !c.dataset || c.dataset.moduleId === undefined)
    const chipZ33 = makePlanerChip(planerZones[6], 98, '6', '')
    chipZ33.dataset.startsAt = '08:00'; chipZ33.dataset.minutes = '120'; chipZ33.dataset.title = 'Z33'; chipZ33.style = {}
    const ghostZ33 = planerZones[6].children.find(c => c.className === 'bq-planer-ghost') || null
    assert.ok(ghostZ33, 'Z33: Ghost muss in der Zone vorhanden sein')
    assert.equal(ghostZ33.hidden, true, 'Z33: Ghost vor Drag hidden')
    await fire('dragstart', { target: chipZ33, dataTransfer: { setData() {}, effectAllowed: '' }, clientY: 250, clientX: 10, preventDefault() {} })
    assert.equal(chipZ33.classList.contains('bq-planer-drag-source'), true, 'Z33: dragstart muss Drag-Source-Klasse am Block setzen')
    await fire('dragover', { target: { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[6]; return null } }, dataTransfer: { setData() {}, dropEffect: '' }, clientY: 330, clientX: 10, preventDefault() {} })
    assert.equal(ghostZ33.hidden, false, 'Z33: Ghost muss waehrend dragover sichtbar sein')
    assert.equal(chipZ33.classList.contains('bq-planer-drag-source'), true, 'Z33: Drag-Source-Klasse muss waehrend des gesamten Drags gesetzt bleiben')
    await fire('dragend', { target: chipZ33, preventDefault() {} })
    assert.equal(ghostZ33.hidden, true, 'Z33: nach dragend muss der Ghost versteckt sein')
    assert.equal(chipZ33.classList.contains('bq-planer-drag-source'), false, 'Z33: nach dragend muss die Drag-Source-Klasse entfernt sein')
    // nach Drop ebenfalls aufgeraeumt
    chipZ33.dataset.startsAt = '08:00'; chipZ33.style = {}
    requests.length = 0
    await fire('drop', { target: { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[6]; return null } }, dataTransfer: { getData: () => '98' }, clientY: 100, clientX: 10, preventDefault() {} })
    await flush()
    await fire('dragstart', { target: chipZ33, dataTransfer: { setData() {}, effectAllowed: '' }, clientY: 250, clientX: 10, preventDefault() {} })
    assert.equal(chipZ33.classList.contains('bq-planer-drag-source'), true, 'Z33: zweiter Drag setzt Klasse wieder')
    await fire('dragend', { target: chipZ33, preventDefault() {} })
    assert.equal(chipZ33.classList.contains('bq-planer-drag-source'), false, 'Z33: dragend nach Drop raeumt Drag-Source-Klasse auf')
}
console.log('Z33 Ghost sichtbar ueber dem gezogenen Block (Stacking + Opacity + Cleanup) JS contracts passed')

/* ---------- Z34: (1) Clamp gegen Ende des sichtbaren Rasters, (2) Ghost in ALLEN Pfaden versteckt ---------- */
{
    // (1a) Code-Vertrag: clampStartForZone clamped gegen max(dayEnd, planerRangeEnd) — gleicher Endwert wie Achse/Zonenhoehe
    assert.match(script, /axisEnd\s*=\s*Math\.max\([^)]*dayEnd[^)]*planerRangeEnd[^)]*\)/, 'Z34: clampStartForZone muss gegen das Raster-Ende (planerRangeEnd) rechnen, nicht nur dayEnd')
    // (1b) funktional: Zone dayStart 480 / dayEnd 960, Woche rangeEnd 1080 (sichtbares Raster), 60-Min-Modul
    //     darf bis 17:00 (1020) starten -> Ende 18:00 = Rasterende; alter Clamp (dayEnd) haette 15:00 geliefert.
    planerWeekEl.dataset.rangeStart = '480'; planerWeekEl.dataset.rangeEnd = '1080'; planerWeekEl.dataset.pxPerMin = '1'
    planerZones[7].dataset.dayStart = '480'; planerZones[7].dataset.dayEnd = '960'
    planerZones[7].children = planerZones[7].children.filter(c => c.className === 'bq-planer-ghost' || !c.dataset || c.dataset.moduleId === undefined)
    const chipZ34 = makePlanerChip(planerZones[7], 9399, '7', '')
    chipZ34.dataset.startsAt = '08:00'; chipZ34.dataset.minutes = '60'; chipZ34.dataset.title = 'Z34'; chipZ34.style = {}
    const dtZ34 = { setData() {}, effectAllowed: '', dropEffect: '' }
    const zoneTarget7 = { closest(sel) { if (sel === '[data-planer-zone]') return planerZones[7]; return null } }
    // dragstart: clientY 250, Chip-Top = zone.top(100)+0 -> dragOffset 150
    await fire('dragstart', { target: chipZ34, dataTransfer: dtZ34, clientY: 250, clientX: 10, preventDefault() {} })
    // Drop weit unten: clientY 1000 -> raw = 480 + (1000-150-100) = 1230 -> snap 1230 -> Clamp auf 1020 (17:00)
    requests.length = 0
    await fire('drop', { target: zoneTarget7, dataTransfer: { getData: () => '9399' }, clientY: 1000, clientX: 10, preventDefault() {} })
    await flush()
    const z34req = requests.find(r => String(r.url).includes('/move'))
    assert.ok(z34req, 'Z34: move-Request fehlt')
    assert.equal(JSON.parse(z34req.options.body).startsAt, '17:00', 'Z34: Drop jenseits des Rasters muss auf Rasterende-60min = 17:00 clampen (nicht 15:00), got ' + JSON.parse(z34req.options.body).startsAt)
    // Tastatur nutzt denselben Clamp: 16:45 + ArrowDown -> 17:00 (Ende 18:00), nicht 15:00
    chipZ34.dataset.startsAt = '16:45'
    await fire('keydown', { target: chipZ34, key: 'ArrowDown', preventDefault() {} })
    await flush()
    assert.equal(chipZ34.dataset.startsAt, '17:00', 'Z34: ArrowDown 16:45 -> 17:00 (Rasterende-Clamp), got ' + chipZ34.dataset.startsAt)
    // und weiter nach unten darf nicht hinaus: 17:00 + ArrowDown bleibt 17:00
    await fire('keydown', { target: chipZ34, key: 'ArrowDown', preventDefault() {} })
    await flush()
    assert.equal(chipZ34.dataset.startsAt, '17:00', 'Z34: Clamp haelt bei 17:00 (Rasterende - Dauer), got ' + chipZ34.dataset.startsAt)

    // (2a) Code-Vertrag: Ghost-Reset bei dragstart, dragleave ausserhalb aller Zonen, Escape, pagehide
    assert.match(script, /hideAllGhosts|for \(const g of planerGhosts\.values\(\)\)/, 'Z34: Ghost-Reset-Helfer fehlt')
    assert.match(script, /addEventListener\('dragleave'[\s\S]{0,700}?hideAllGhosts/, 'Z34: dragleave ausserhalb aller Zonen muss Ghosts verstecken')
    assert.match(script, /key === 'Escape'[\s\S]{0,200}?clearDragPreview|Escape'[\s\S]{0,120}?planerDragModuleId[\s\S]{0,120}?clearDragPreview/, 'Z34: Escape muss clearDragPreview() rufen')
    assert.match(script, /addEventListener\('pagehide'[^)]*clearDragPreview|pagehide'[\s\S]{0,80}?clearDragPreview/, 'Z34: pagehide muss clearDragPreview() rufen')

    // (2b) funktional: Ghost in allen Abbruch-Pfaden hidden
    const ghostZ34 = planerZones[7].children.find(c => c.className === 'bq-planer-ghost') || null
    assert.ok(ghostZ34, 'Z34: Ghost muss in der Zone vorhanden sein')
    // Pfad 1: dragstart setzt alle Ghosts zurueck
    ghostZ34.hidden = false
    await fire('dragstart', { target: chipZ34, dataTransfer: { setData() {}, effectAllowed: '' }, clientY: 250, clientX: 10, preventDefault() {} })
    assert.equal(ghostZ34.hidden, true, 'Z34: dragstart muss alle Ghosts hidden setzen')
    // Ghost waehrend dragover sichtbar
    await fire('dragover', { target: zoneTarget7, dataTransfer: { setData() {}, dropEffect: '' }, clientY: 400, clientX: 10, preventDefault() {} })
    assert.equal(ghostZ34.hidden, false, 'Z34: Ghost waehrend dragover sichtbar')
    // Pfad 2: dragleave ausserhalb aller Zonen (relatedTarget null)
    await fire('dragleave', { target: zoneTarget7, relatedTarget: null, preventDefault() {} })
    assert.equal(ghostZ34.hidden, true, 'Z34: dragleave ausserhalb aller Zonen muss Ghost verstecken')
    // wieder sichtbar, dann Pfad 3: Escape
    await fire('dragover', { target: zoneTarget7, dataTransfer: { setData() {}, dropEffect: '' }, clientY: 400, clientX: 10, preventDefault() {} })
    assert.equal(ghostZ34.hidden, false, 'Z34: Ghost nach erneutem dragover sichtbar')
    await fire('keydown', { target: chipZ34, key: 'Escape', preventDefault() {} })
    assert.equal(ghostZ34.hidden, true, 'Z34: Escape muss Ghost verstecken')
    assert.equal(chipZ34.classList.contains('bq-planer-drag-source'), false, 'Z34: Escape muss Drag-Source-Klasse entfernen')
    // Pfad 4: pagehide
    await fire('dragstart', { target: chipZ34, dataTransfer: { setData() {}, effectAllowed: '' }, clientY: 250, clientX: 10, preventDefault() {} })
    await fire('dragover', { target: zoneTarget7, dataTransfer: { setData() {}, dropEffect: '' }, clientY: 400, clientX: 10, preventDefault() {} })
    assert.equal(ghostZ34.hidden, false, 'Z34: Ghost vor pagehide sichtbar')
    for (const cb of docListeners['pagehide'] || []) cb({})
    assert.equal(ghostZ34.hidden, true, 'Z34: pagehide muss Ghost verstecken')
    // Pfad 5: dragend (bestehend) + drop (bestehend, siehe Z26)
    await fire('dragstart', { target: chipZ34, dataTransfer: { setData() {}, effectAllowed: '' }, clientY: 250, clientX: 10, preventDefault() {} })
    await fire('dragover', { target: zoneTarget7, dataTransfer: { setData() {}, dropEffect: '' }, clientY: 400, clientX: 10, preventDefault() {} })
    await fire('dragend', { target: chipZ34, preventDefault() {} })
    assert.equal(ghostZ34.hidden, true, 'Z34: dragend muss Ghost verstecken (Bestehen)')
}
console.log('Z34 Clamp bis Rasterende + Ghost-Cleanup in allen Pfaden JS contracts passed')

/* ---------- Z35: kompakte Kopfzeile, keine Erklärungstexte (Untertitel + Info-Kasten entfernt) ---------- */
{
    // (1) "Vorlagenname speichern" inline rechts neben dem Titel-Input (gleiche Zeile)
    assert.match(template, /<input id="bq-template-title-input" name="title"[\s\S]{0,300}?<button type="submit" class="primary"><\?php p\(\$l->t\('Vorlagenname speichern'\)\); \?>/, 'Z35: Speichern-Button muss direkt nach dem Titel-Input im selben Formular stehen (eine Zeile)')
    assert.match(css, /\.bq-templates-bar form\s*\{[^}]*flex-wrap:\s*nowrap/s, 'Z35: Titelfeld-Form darf nicht umbrechen — eine Zeile (CSS)')
    assert.match(css, /\.bq-template-title-form input\[name="title"\]\s*\{[^}]*flex:\s*1/s, 'Z35: Titel-Input muss flex wachsen, Button bleibt rechts (CSS)')
    // (2) Untertitel unter "Basisqualifizierung" entfernt (Feedback-Statusmeldung bleibt)
    assert.doesNotMatch(template, /Termine, Curriculum, Dozentinnen und Praxisreflexionen/, 'Z35: Untertitel unter der Ueberschrift muss entfernt sein')
    assert.match(template, /id="bq-feedback"/, 'Z35: Feedback-Statusmeldung (role=status) muss bleiben')
    // (3) graue Info-Texte ueber der Wochenplaner-Tabelle entfernt
    assert.doesNotMatch(template, /bq-planer-help/, 'Z35: Hinweiskasten (Drag & Drop …) ueber der Tabelle muss entfallen')
    assert.doesNotMatch(template, /bq-planer-span-note/, 'Z35: Kurstage-Hinweis ueber der Tabelle muss entfallen')
    assert.doesNotMatch(template, /Drag & Drop: horizontal Tag wechseln/, 'Z35: Drag&Drop-Erklaertext darf nicht mehr gerendert werden')
    assert.doesNotMatch(template, /Kurstage 1-%s ab %s/, 'Z35: Kurstage-Erklaertext darf nicht mehr gerendert werden')
    // Tagesbeginn/-ende-Zeile bleibt erhalten
    assert.match(template, /data-planer-day-time="start"/, 'Z35: Tagesbeginn/-ende-Zeile muss bleiben')
    assert.match(template, /data-planer-day-time="end"/, 'Z35: Tagesende muss bleiben')
    // (4) Barrierefreiheit: Button bleibt fokussierbar mit sichtbarem Label, Form-Submit-Vertrag unveraendert
    assert.match(template, /<form id="bq-template-title-form"[^>]*data-curriculum-template-form[^>]*data-method="PUT"/, 'Z35: Form-Submit-Vertrag (PUT) muss unveraendert bleiben')
    assert.match(template, /<label for="bq-template-title-input">/, 'Z35: Label fuer das Titel-Input muss bleiben (ARIA)')
    assert.match(script, /data-curriculum-template-form/, 'Z35: JS-Submit-Handler fuer Titelfeld muss unveraendert bleiben')
}
console.log('Z35 kompakte Kopfzeile + keine Infotexte JS contracts passed')

/* ---------- Z36.3 (JS): Ferien-Fallback in Monats- und Jahresvorschau sichtbar ---------- */
{
    const fallbackKey = 'Ferienkriterium entfernt, da sonst kein konfliktfreier Termin gefunden wurde.'
    // (a) Code-Vertrag: Fallback-Note an beiden Render-Stellen
    assert.match(script, /result\.data\?\.fallback/, 'Z36.3: Monatsvorschlag wertet data.fallback nicht aus')
    assert.match(script, /month\.fallback/, 'Z36.3: Jahreszeile wertet month.fallback nicht aus')
    assert.ok(script.includes(fallbackKey) || script.includes('Ferienkriterium entfernt'), 'Z36.3: Fallback-Text (translate) fehlt in main.js')
    // (b) funktional: Monatsvorschlag mit fallback -> Hinweis im Ergebnistext
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        return {
            ok: true,
            json: async () => ({ data: {
                proposal: { startsOn: '2026-08-07', endsOn: '2026-08-17', rejectedCandidates: [] },
                calendar: { complete: true, status: 'current', message: 'Kalender geprüft. Ferienkriterium entfernt, da sonst kein konfliktfreier Termin gefunden wurde.', fallback: 'school_holidays_ignored', sources: [] },
                fallback: 'school_holidays_ignored',
            } }),
        }
    }
    await fireProposal('2026-08')
    assert.match(proposalResult.textContent, /07\.08\.2026 bis 17\.08\.2026/, 'Z36.3: Fallback-Vorschlag (07.08.2026) muss angezeigt werden, got: ' + proposalResult.textContent)
    assert.ok(proposalResult.textContent.includes('Ferienkriterium entfernt'), 'Z36.3: Fallback-Hinweis fehlt im Monats-Ergebnistext: ' + proposalResult.textContent)
    // ohne fallback -> kein Hinweis
    globalThis.fetch = async () => ({ ok: true, json: async () => ({ data: {
        proposal: { startsOn: '2026-09-04', endsOn: '2026-09-14', rejectedCandidates: [] },
        calendar: { complete: true, status: 'current', message: 'Kalender geprüft.', sources: [] },
    } }) })
    await fireProposal('2026-07')
    assert.ok(!proposalResult.textContent.includes('Ferienkriterium entfernt'), 'Z36.3: ohne fallback darf kein Hinweis erscheinen: ' + proposalResult.textContent)
    // (c) funktional: Jahreszeile mit fallback -> Hinweis in der Statuszelle
    globalThis.fetch = async () => ({ ok: true, json: async () => ({ data: [
        { month: 8, proposal: { startsOn: '2026-08-07', endsOn: '2026-08-17', rejectedCandidates: [] }, calendar: { complete: true, message: 'Kalender geprüft.', sources: [] }, fallback: 'school_holidays_ignored' },
        { month: 9, proposal: { startsOn: '2026-09-04', endsOn: '2026-09-14', rejectedCandidates: [] }, calendar: { complete: true, message: 'Kalender geprüft.', sources: [] } },
        { month: 2, proposal: null, calendar: { complete: true, message: 'Kalender geprüft.', sources: [] }, error: 'Für 2026-02 wurde kein konfliktfreier BQ-Termin gefunden.' },
    ] }) })
    yearForm.fields.proposalYear = '2026'
    await fire('submit', { target: yearForm, preventDefault() {} })
    const rowAug = yearProposalRows.children.find(r => r.children[0].textContent === 'August')
    const rowSep = yearProposalRows.children.find(r => r.children[0].textContent === 'September')
    const rowFeb = yearProposalRows.children.find(r => r.children[0].textContent === 'Februar')
    assert.ok(rowAug.children[2].textContent.includes('Ferienkriterium entfernt'), 'Z36.3: August-Zeile muss Fallback-Hinweis zeigen: ' + rowAug.children[2].textContent)
    assert.ok(!rowSep.children[2].textContent.includes('Ferienkriterium entfernt'), 'Z36.3: September-Zeile ohne Fallback darf keinen Hinweis zeigen')
    assert.equal(rowFeb.children[1].textContent, 'Kein automatischer Vorschlag', 'Z36.3: Negativfall bleibt „Kein automatischer Vorschlag“')
    assert.match(rowFeb.children[2].textContent, /kein konfliktfreier/, 'Z36.3: Negativfall meldet Fehlertext')
}
console.log('Z36.3 Ferien-Fallback in Monats-/Jahresvorschau JS contracts passed')

// ---------- Z36.2: Run-Curriculum-Editor (Durchlauf bearbeiten = Planer-Ansicht) ----------
{
    // Template: Run-Planer im Durchlauf-Bearbeiten-Bereich
    assert.match(template, /data-run-planer="/, 'Z36.2: Run-Planer-Container im Template')
    assert.match(template, /data-run-zone data-day-index="/, 'Z36.2: Kurstag-Zonen mit data-day-index im Template')
    assert.match(template, /data-run-module/, 'Z36.2: Modul-Bloecke (data-run-module) im Template')

    // DOM-Stubs fuer einen Run-Planer
    const mkZone = dayIndex => {
        const zone = {
            dataset: { dayIndex, dayStart: '08:00', dayEnd: '17:00' },
            classList: { add() {}, remove() {} },
            appendChild() {},
            closest: sel => (sel === '[data-run-planer] [data-run-zone]' ? zone : null),
        }
        return zone
    }
    const runZone1 = mkZone('1')
    const runZone2 = mkZone('2')
    const runZone3 = mkZone('3')
    const runPool = mkZone('')
    const timeLabel = { textContent: '' }
    const runPlaner = {
        dataset: { runPlaner: '77', runVersion: '2', dayStart: '08:00', dayEnd: '17:00' },
        querySelectorAll: sel => (sel === '[data-run-zone]' ? [runZone1, runZone2, runZone3, runPool] : []),
        querySelector: () => null,
    }
    const runChip = {
        dataset: { runId: '77', moduleId: '6', moduleVersion: '1', dayIndex: '1', startsAt: '08:00', minutes: '300' },
        classList: { add() {}, remove() {}, contains: () => false },
        querySelector: sel => (sel === '.bq-planer-module-time' ? timeLabel : null),
        setAttribute() {},
    }
    runChip.closest = sel => (sel === '[data-run-module]' ? runChip : (sel === '[data-run-planer]' ? runPlaner : null))

    // Drag: Chip aus Tag 1 in Tag 3 ziehen -> PUT place mit dayIndex=3
    requests.length = 0
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        return { ok: true, json: async () => ({ data: { id: 6, dayIndex: 3, startsAt: '09:00', endsAt: '14:00', date: '2026-10-05', version: 2 } }) }
    }
    await fire('dragstart', { target: runChip, dataTransfer: { setData() {}, getData: () => '' }, clientY: 100, preventDefault() {} })
    await fire('dragover', { target: runZone3, clientY: 140, preventDefault() {} })
    await fire('drop', { target: runZone3, clientY: 140, dataTransfer: { getData: () => '6' }, preventDefault() {} })
    const placeReq = requests.find(r => /\/api\/runs\/77\/modules\/6\/place$/.test(String(r.url)))
    assert.ok(placeReq, 'Z36.2: Drop auf Kurstag 3 -> PUT place')
    assert.equal(placeReq.options.method, 'PUT', 'Z36.2: place ist PUT')
    const placeBody = JSON.parse(placeReq.options.body)
    assert.equal(placeBody.dayIndex, '3', 'Z36.2: dayIndex 3 im Request')
    assert.ok(/^\d{2}:\d{2}$/.test(placeBody.startsAt), 'Z36.2: startsAt im Request (HH:MM): ' + placeBody.startsAt)
    assert.equal(placeBody.runVersion, 2, 'Z36.2: runVersion im Request')
    assert.ok('requesttoken' in placeReq.options.headers, 'Z36.2: CSRF-Requesttoken mitsenden')

    // Tastatur: Pfeil rechts -> naechster Kurstag (PUT dayIndex+1)
    requests.length = 0
    runChip.dataset.dayIndex = '1'
    await fire('keydown', { target: runChip, key: 'ArrowRight', preventDefault() {} })
    const keyReq = requests.find(r => /\/place$/.test(String(r.url)))
    assert.ok(keyReq, 'Z36.2: ArrowRight -> PUT place')
    assert.equal(JSON.parse(keyReq.options.body).dayIndex, '2', 'Z36.2: ArrowRight erhoeht dayIndex auf 2')

    // Drop auf Pool -> dayIndex '' (ungeplant)
    requests.length = 0
    await fire('dragstart', { target: runChip, dataTransfer: { setData() {} }, clientY: 10, preventDefault() {} })
    await fire('drop', { target: runPool, clientY: 50, dataTransfer: { getData: () => '6' }, preventDefault() {} })
    const poolReq = requests.find(r => /\/place$/.test(String(r.url)))
    assert.ok(poolReq, 'Z36.2: Drop auf Pool -> PUT place')
    assert.equal(JSON.parse(poolReq.options.body).dayIndex, '', 'Z36.2: Pool-Drop sendet leeren dayIndex')

    console.log('Z36.2 Run-Curriculum-Editor JS contracts passed')
}
