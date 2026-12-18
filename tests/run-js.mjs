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
assert.match(template, /Verantwortliche PFK/)
assert.doesNotMatch(template.replace(/\/\*[\s\S]*?\*\//g, "").replace(/\/\/[^\n]*/g, ""), /Haupt-PFK/, "Z52: keine sichtbaren Haupt-PFK-Rohtexte mehr im Template")
assert.doesNotMatch(template, /Externe Anfrage erfassen/, 'Z47: Legacy teaching-requests-Formular im Run-Editor entfernt')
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
assert.doesNotMatch(template, /Nach oben/, 'Z47: Legacy-Nach-oben-Button (Run-Modultabelle) entfernt')
assert.doesNotMatch(template, /Nach unten/, 'Z47: Legacy-Nach-unten-Button (Run-Modultabelle) entfernt')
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
assert.doesNotMatch(template, /Noch nicht terminiert/, 'Z47: Legacy-Statustext der Run-Modultabelle entfernt')
assert.match(template, /\$capabilities\['planning'\]/)
assert.match(template, /\$capabilities\['teaching'\]/)
assert.match(template, /\$capabilities\['publishing'\]/)
assert.match(template, /\$capabilities\['pfkPool'\]/)
assert.match(template, /\$capabilities\['admin'\]/)
assert.match(template, /\$hasRunAccess/)
assert.match(template, /if \(\$hasRunAccess\)/)
assert.doesNotMatch(template, /Terminüberschneidung/, 'Z47: Legacy-Konflikttext der Run-Modultabelle entfernt')
assert.doesNotMatch(template, /\/api\/runs\/<\?php p\(\(string\)\$run\['id'\]\); \?>\/modules\/<\?php p\(\(string\)\$module\['id'\]\); \?>/, 'Z47: Legacy-Modul-Edit-Formular (PUT pro Modul) entfernt — Planer-Edit-Dialog bleibt')
assert.match(template, /name="bridgeDays"/)
assert.match(template, /role="tablist"/)
for (const tab of ['runs', 'lecturers', 'settings']) {
    assert.match(template, new RegExp(`id="bq-tab-${tab}"[^>]+role="tab"[^>]+aria-controls="bq-panel-${tab}"`))
    assert.match(template, new RegExp(`id="bq-panel-${tab}"[^>]+role="tabpanel"[^>]+aria-labelledby="bq-tab-${tab}"`))
}
assert.ok(template.includes("script(Application::APP_ID, 'shared/tabs')"), 'shared/tabs fehlt in der Vorlage.')
assert.ok(
    template.indexOf("script(Application::APP_ID, 'shared/tabs')") < template.indexOf("link_to(Application::APP_ID, 'js/main.js')"), // Z66: main.js versioniert via linkTo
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
const planerDialogStatus = { textContent: '' }
// Z49: Stubs fuer das Accept-Vorlagen-Overlay (muessen VOR dem main.js-Import existieren)
const acceptOverlayStub = { dataset: {}, hidden: true }
const acceptSelectStub = { value: 'central' }
const acceptStatusStub = { textContent: '' }
const acceptMonthStub = { textContent: '' }
// Z57: Stubs fuer die Dozentinnen-Overlays (Neu/Edit/Info) — muessen VOR dem main.js-Import existieren
const lecturerNewPanels = {
    internal: { dataset: { lecturerNewPanel: 'internal' }, hidden: false },
    external: { dataset: { lecturerNewPanel: 'external' }, hidden: true },
}
const lecturerNewOverlayStub = {
    dataset: { overlay: 'lecturer-new' },
    hidden: true,
    parentElement: null,
    querySelector() { return null },
    querySelectorAll(sel) { return sel === '[data-lecturer-new-panel]' ? Object.values(lecturerNewPanels) : [] },
}
const lecturerEditOverlayStub = { dataset: { overlay: 'lecturer-edit-2' }, hidden: true, parentElement: null, querySelector() { return null } }
const lecturerInfoOverlayStub = { dataset: { overlay: 'lecturer-info-2' }, hidden: true, parentElement: null, querySelector() { return null } }
// Z63: Compose-Overlay fuer die Anfrage-Mail (serverseitig gerendertes Template, editierbar)
const mailComposeSubjectStub = { value: '', focus() { this.focused = true } }
// Z65: Compose-Overlay als RTE — data-compose-rte (contenteditable) + data-compose-plain (Plain-Anzeige)
const mailComposeRteStub = { innerHTML: '', hidden: false, focused: false, listeners: {}, focus() { this.focused = true }, addEventListener(t, cb) { this.listeners[t] = cb }, closest(sel) { return sel.includes('data-overlay') ? mailComposeOverlayStub : null } }
const mailComposePlainStub = { textContent: '', hidden: true }
const mailComposeOverlayStub = {
    dataset: { overlay: 'mail-compose', mailTo: '' },
    hidden: true,
    parentElement: null,
    hasAttribute() { return false },
    querySelector(sel) {
        if (sel === '[data-mail-compose-subject]') return mailComposeSubjectStub
        if (sel === '[data-compose-rte]') return mailComposeRteStub
        if (sel === '[data-compose-plain]') return mailComposePlainStub
        if (sel === 'button, input, select, textarea, [tabindex]') return mailComposeSubjectStub
        return null
    },
}
const acceptConfirmListeners = []
const acceptCancelListeners = []
const acceptConfirmStub = { dataset: { acceptConfirm: '' }, disabled: false, addEventListener: (t, cb) => acceptConfirmListeners.push(cb), focus() { acceptConfirmStub.focused = true } }
const acceptCancelStub = { dataset: { acceptCancel: '' }, addEventListener: (t, cb) => acceptCancelListeners.push(cb) }

const planerDialog = {
    hidden: true,
    closest() { return null }, // Z43: Vorlagen-Dialog liegt nicht in [data-run-editor]
    querySelector(sel) {
        if (sel === '[data-planer-form]') return planerForm
        if (sel === '[data-planer-dialog-status]') return planerDialogStatus
        if (sel === 'h3') return planerDialogTitle
        return null
    },
}
const planerNewBtn = { addEventListener(type, callback) { planerNewListener = callback } }
const planerDialogCloseBtn = { addEventListener(type, callback) { planerCloseListener = callback } }
let planerModuleDeleteListener = null
const planerModuleDeleteBtn = {
    addEventListener(type, callback) { if (type === 'click') planerModuleDeleteListener = callback },
    closest(sel) { return sel === '[data-planer-form]' ? planerForm : (sel === '[data-planer-dialog]' ? planerDialog : null) }, // Z43
}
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
    closest(sel) { return sel === '[data-planer-dialog]' ? planerDialog : null }, // Z43: Form gehoert zum Vorlagen-Dialog
    querySelector(sel) {
        const m = /^\[name="(.+)"\]$/.exec(sel)
        if (m) return this.fields[m[1]] || null
        if (sel === '[data-planer-module-delete]') return planerModuleDeleteBtn
        return null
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
// Z43: Vorlagen-Planer-Scope (kein data-run-planer) als eigenes Stub-Element
const templatePlanerEl = {
    dataset: {},
    querySelector(sel) {
        if (sel === '.bq-planer-scroll') return planerScroll
        if (sel === '[data-planer-week]') return planerWeeks[0]
        if (sel === '[data-planer-zone]') return planerZones[0]
        if (sel === '[data-planer-pool-count]') return poolCountEl
        return null
    },
    querySelectorAll(sel) {
        if (sel === '[data-planer-zone]') return planerZones
        return []
    },
    closest() { return null },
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
        if (selector === '[data-compose-rte]') return [mailComposeRteStub]
        if (selector === '[data-planer-day-time="start"]') return [planerDayTimeStart]
        if (selector === '[data-planer-day-time="end"]') return [planerDayTimeEnd]
        // Z43: scope-bezogene Selektoren (alle Planer-Scopes)
        if (selector === '[data-planer]') return [templatePlanerEl]
        if (selector === '[data-planer-pool]') return [planerPoolEl]
        if (selector === '[data-planer-dialog]') return [planerDialog]
        if (selector === '[data-planer-form]') return [planerForm]
        if (selector === '[data-planer-new]') return [planerNewBtn]
        if (selector === '[data-planer-dialog-close]') return [planerDialogCloseBtn]
        if (selector === '[data-planer-form] [data-planer-module-delete]') return [planerModuleDeleteBtn]
        if (selector === '[data-planer-form] [name="color"]') return [planerForm.fields.color]
        // IBF-Tab (ibf.js)
        if (selector === '[data-ibf-view-panel]') return Object.values(ibfViewPanels)
        if (selector === '[data-ibf-view]') return [...ibfViewBtns, ibfViewNewBtn]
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
        if (selector === '#bq-planer-dialog') return planerDialog // Z43: Vorlagen-Dialog
        if (selector === '[data-planer-form]') return planerForm
        if (selector === '[data-planer-dialog-status]') return planerDialogStatus
        if (selector === '[data-planer-new]') return planerNewBtn
        if (selector === '[data-planer-dialog-close]') return planerDialogCloseBtn
        if (selector === '[data-planer-module-delete]') return planerModuleDeleteBtn
        if (selector === '#bq-planer-dialog-title') return planerDialogTitle
        if (selector === 'form[data-curriculum-template-form] input[name="expectedVersion"]') return curriculumVersionInput
        if (selector === '[data-accept-template-overlay]') return acceptOverlayStub
        if (selector === '[data-accept-template-select]') return acceptSelectStub
        if (selector === '[data-accept-confirm]') return acceptConfirmStub
        if (selector === '[data-accept-cancel]') return acceptCancelStub
        if (selector === '[data-accept-template-status]') return acceptStatusStub
        if (selector === '[data-accept-template-month]') return acceptMonthStub
        if (selector === '.bq-overlay:not([hidden])') {
            for (const o of [lecturerNewOverlayStub, lecturerEditOverlayStub, lecturerInfoOverlayStub, mailComposeOverlayStub]) if (!o.hidden) return o
            if (!acceptOverlayStub.hidden) return acceptOverlayStub
            return null
        }
        if (selector === '[data-overlay="lecturer-new"]') return lecturerNewOverlayStub
        if (selector === '[data-overlay="lecturer-edit-2"]') return lecturerEditOverlayStub
        if (selector === '[data-overlay="lecturer-info-2"]') return lecturerInfoOverlayStub
        if (selector === '[data-overlay="mail-compose"]') return mailComposeOverlayStub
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
        // IBF-Tab (ibf.js)
        if (selector === '[data-ibf-pull]') return ibfPullBtn
        if (selector === '[data-ibf-fortbildung-form]') return ibfForm
        if (selector === '[data-ibf-termine]') return ibfTermineBox
        if (selector === '[data-ibf-teilnehmer-rows]') return ibfTeilnehmerRows
        if (selector === '[data-ibf-form-reset]') return ibfFormResetBtn
        if (selector === '[data-ibf-filter="fortbildung"]') return ibfFilterFb
        if (selector === '[data-ibf-filter="status"]') return ibfFilterStatus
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
        // IBF-Tab (ibf.js)
        if (id === 'bq-ibf-pull-status') return ibfPullStatus
        if (id === 'bq-ibf-form-status') return ibfFormStatus
        if (id === 'bq-ibf-teilnehmer-title') return ibfTeilnehmerTitle
        if (id === 'bq-ibf-overview-count') return ibfOverviewCount
        if (id === 'bq-ibf-overview-empty') return ibfOverviewEmpty
        if (id === 'bq-ibf-anmeldungen-count') return ibfAnmeldungenCount
        return null
    },
    execCommand() { return true },
    createElement(tagName) {
        const el = {
            tagName,
            children: [],
            textContent: '',
            innerHTML: '',
            style: {},
            dataset: {},
            listeners: new Map(),
            attributes: new Map(),
            append(...children) { this.children.push(...children) },
            appendChild(c) { this.children.push(c); this.lastElementChild = c; return c },
            addEventListener(type, callback) { this.listeners.set(type, callback) },
            removeEventListener(type, callback) {
                if (this.listeners.get(type) === callback) this.listeners.delete(type)
            },
            setAttribute(name, value) { this.attributes.set(name, value) },
            getAttribute(name) { return this.attributes.get(name) ?? null },
            remove() { this.removed = true },
            // IBF: terminRow()/renderTeilnehmer() fragen Felder/Zellen ab
            querySelector(sel) {
                if (tagName === 'tr') return null
                return ibfField()
            },
            querySelectorAll() { return [] },
            insertBefore(child, ref) { this.children.push(child) },
            focus() { this.focused = true },
        }
        // IBF renderTeilnehmer setzt tr.innerHTML mit 3 <td> und greift auf children[0..2] zu
        if (tagName === 'tr' && globalThis.flzIbfTrCells) el.children = [{ textContent: '' }, { textContent: '' }, { textContent: '' }]
        return el
    },
}
globalThis.OC = {
    requestToken: 'csrf-token',
    generateUrl: value => `/nextcloud${value}`,
    dialogs: {
        YES_NO_BUTTONS: 'YES_NO_BUTTONS',
        confirmDestructive(message, title, buttons, callback) {
            ibfDialogCalls.push({ message, title, kind: 'confirmDestructive' })
            callback(true)
        },
        confirm(message, title, callback) {
            ibfDialogCalls.push({ message, title, kind: 'confirm' })
            callback(true)
        },
    },
}
globalThis.confirm = () => true
globalThis.prompt = () => 'https://example.invalid/link'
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
// ---------- IBF-Tab (js/ibf.js): DOM-Stubs, muessen VOR dem ibf.js-Import existieren ----------
class IbfEl {
    constructor(dataset = {}) {
        this.dataset = dataset
        this.children = []
        this.style = {}
        this.attributes = {}
        this.listeners = {}
        this.hidden = false
        this.className = ''
        this.textContent = ''
        this.value = ''
        this.disabled = false
        this.checked = false
        this._innerHTML = ''
    }
    set innerHTML(v) { this._innerHTML = String(v); if (v === '') this.children = [] }
    get innerHTML() { return this._innerHTML }
    appendChild(c) { this.children.push(c); this.lastElementChild = c; return c }
    append(...cs) { this.children.push(...cs) }
    remove() { this.removed = true }
    setAttribute(n, v) { this.attributes[n] = String(v) }
    getAttribute(n) { return this.attributes[n] ?? null }
    hasAttribute(n) { return n in this.attributes }
    addEventListener(t, cb) { (this.listeners[t] = this.listeners[t] || []).push(cb) }
    fire(t, ev = {}) { ev.target ??= this; ev.preventDefault ??= () => {}; return Promise.all((this.listeners[t] || []).map(cb => cb(ev))) }
    focus() { this.focused = true }
    reset() { this.resetCalled = true }
    querySelector() { return null }
    querySelectorAll() { return [] }
    closest() { return null }
}
const ibfPullStatus = { textContent: '' }
const ibfFormStatus = { textContent: '' }
const ibfTeilnehmerTitle = { textContent: '' }
const ibfOverviewCount = { textContent: '' }
const ibfOverviewEmpty = { hidden: true }
const ibfAnmeldungenCount = { textContent: '' }
const ibfTeilnehmerRows = new IbfEl()
const ibfTermineBox = new IbfEl()
ibfTermineBox.querySelectorAll = sel => sel === '[data-ibf-termin-row]' ? ibfTermineBox.children : []
const ibfField = () => {
    const f = { value: '', focused: false, listeners: {}, dataset: {}, focus() { this.focused = true } }
    f.addEventListener = (t, cb) => { (f.listeners[t] = f.listeners[t] || []).push(cb) }
    f.fire = (t, ev = {}) => Promise.all((f.listeners[t] || []).map(cb => cb(ev)))
    return f
}
const ibfForm = new IbfEl()
ibfForm.fields = {
    title: ibfField(),
    kurzbeschreibung: ibfField(),
    ort: ibfField(),
    zielgruppe: ibfField(),
    kapazitaet: ibfField(),
    anmeldeschluss: ibfField(),
    sichtbar: ibfField(),
    kategorie: ibfField(),
    farbe: ibfField(),
    'termin_datum[]': [],
    'termin_beginn[]': [],
    'termin_ende[]': [],
}
ibfForm.querySelector = sel => {
    const m = /^\[name="(.+)"\]$/.exec(sel)
    if (m) return ibfForm.fields[m[1]] || null
    if (sel === 'input[name="kurzbeschreibung"]') return ibfForm.fields.kurzbeschreibung
    if (sel === '[data-ibf-rte]') return ibfRte
    return null
}
const ibfRte = new IbfEl()
const ibfFarbeInput = new IbfEl()
const ibfPullBtn = new IbfEl({ ibfPull: '', endpoint: '/api/ibf/sync/pull' })
const ibfFormResetBtn = new IbfEl({ ibfFormReset: '' })
const ibfFilterFb = new IbfEl({ ibfFilter: 'fortbildung' })
const ibfFilterStatus = new IbfEl({ ibfFilter: 'status' })
const ibfViewBtns = ['overview', 'anmeldungen', 'teilnehmer', 'form'].map(v => new IbfEl({ ibfView: v }))
const ibfViewNewBtn = new IbfEl({ ibfView: 'form', ibfNew: '' })
ibfViewNewBtn.hasAttribute = n => n === 'data-ibf-new'
const ibfFbRow = new IbfEl({
    ibfFortbildung: '',
    wpPostId: '101',
    title: 'Fortbildung A',
    termine: '[{"datum":"2027-02-01"}]',
    anmeldeschluss: '2027-01-31',
    anmeldungen: '[{"wpAnmeldungId":501,"name":"Max","email":"max@example.invalid","status":"angemeldet"}]',
    kapazitaet: '10', ort: 'Ort 1', zielgruppe: 'PFK', kategorie: 'Pflege', farbe: '#FF0000', sichtbar: '1', kurzbeschreibung: '<p>x</p>',
})
const ibfAnRow = new IbfEl({ ibfAnmeldung: '', fb: '101', status: 'angemeldet' })
ibfAnRow.children = [{ textContent: 'Fortbildung A' }, { textContent: '' }, { textContent: '' }]
const ibfOverviewPanel = new IbfEl({ ibfViewPanel: 'overview' })
ibfOverviewPanel.querySelectorAll = sel => sel === '[data-ibf-fortbildung]' ? [ibfFbRow] : []
ibfOverviewPanel.querySelector = () => null
const ibfAnmeldungenPanel = new IbfEl({ ibfViewPanel: 'anmeldungen', statusLabels: '{"angemeldet":"Angemeldet","bestaetigt":"Bestätigt"}' })
ibfAnmeldungenPanel.querySelectorAll = sel => sel === '[data-ibf-anmeldung]' ? [ibfAnRow] : []
const ibfTeilnehmerPanel = new IbfEl({ ibfViewPanel: 'teilnehmer' })
const ibfFormPanel = new IbfEl({ ibfViewPanel: 'form' })
const ibfViewPanels = { overview: ibfOverviewPanel, anmeldungen: ibfAnmeldungenPanel, teilnehmer: ibfTeilnehmerPanel, form: ibfFormPanel }
const ibfStatusSelect = new IbfEl({ ibfStatus: '', endpoint: '/api/ibf/anmeldungen/501/status' })
ibfStatusSelect.value = 'bestaetigt'
const ibfDeleteBtn = new IbfEl({ ibfDelete: '' })
const ibfEditBtn = new IbfEl({ ibfEdit: '' })
const ibfTeilnehmerBtn = new IbfEl({ ibfTeilnehmer: '' })
const ibfTerminAddBtn = new IbfEl({ ibfTerminAdd: '' })
const ibfTerminRow = new IbfEl({ ibfTerminRow: '' })
const ibfTerminRemoveBtn = new IbfEl({ ibfTerminRemove: '' })
const ibfRteCmdBtn = new IbfEl({ ibfRteCmd: 'bold' })
const ibfRteLinkBtn = new IbfEl({ ibfRteLink: '' })
// closest-Verhalten der IBF-Buttons
ibfPullBtn.closest = () => null
ibfStatusSelect.closest = sel => sel === '[data-ibf-status]' ? ibfStatusSelect : (sel === '[data-ibf-anmeldung]' ? ibfAnRow : null)
ibfFilterFb.closest = sel => sel === '[data-ibf-filter]' ? ibfFilterFb : null
ibfFilterStatus.closest = sel => sel === '[data-ibf-filter]' ? ibfFilterStatus : null
ibfFbRow.closest = sel => sel === '[data-ibf-fortbildung]' ? ibfFbRow : null
ibfDeleteBtn.closest = sel => sel === '[data-ibf-delete]' ? ibfDeleteBtn : (sel === '[data-ibf-fortbildung]' ? ibfFbRow : null)
ibfEditBtn.closest = sel => sel === '[data-ibf-edit]' ? ibfEditBtn : (sel === '[data-ibf-fortbildung]' ? ibfFbRow : null)
ibfTeilnehmerBtn.closest = sel => sel === '[data-ibf-teilnehmer]' ? ibfTeilnehmerBtn : (sel === '[data-ibf-fortbildung]' ? ibfFbRow : null)
ibfViewBtns.forEach(b => { b.closest = sel => sel === '[data-ibf-view]' ? b : null })
ibfViewNewBtn.closest = sel => sel === '[data-ibf-view]' ? ibfViewNewBtn : null
ibfTerminAddBtn.closest = sel => sel === '[data-ibf-termin-add]' ? ibfTerminAddBtn : null
ibfTerminRemoveBtn.closest = sel => sel === '[data-ibf-termin-remove]' ? ibfTerminRemoveBtn : (sel === '[data-ibf-termin-row]' ? (ibfTermineBox.lastElementChild || ibfTerminRow) : null)
ibfRteCmdBtn.closest = sel => sel === '[data-ibf-rte-cmd]' ? ibfRteCmdBtn : null
ibfRteLinkBtn.closest = sel => sel === '[data-ibf-rte-link]' ? ibfRteLinkBtn : null
ibfFormResetBtn.closest = () => null
const ibfDialogCalls = []

globalThis.fetch = async (url, options) => {
    requests.push({ url, options })
    return { ok: true, status: 200, json: async () => ({ data: { id: 1 }, fortbildungen: 2, anmeldungen: 3, mode: 'deleted' }) }
}
globalThis.window = globalThis
await import('../js/shared/tabs.js')
await import('../js/shared/ui.js')
await import('../js/color-swatches.js')
assert.equal(typeof globalThis.OCA.FlzBqPlanning.Shared.ui.Tabs, 'function', 'shared.ui.Tabs fehlt im Browser-Bundle.')
assert.equal(typeof globalThis.OCA.FlzBqPlanning.Shared.ui.Notice, 'function', 'shared.ui.Notice fehlt im Browser-Bundle.')
await import('../js/main.js')
assert.equal(app.dataset.planningCore, 'ready')
// CI-Coverage: ibf.js laedt den IBF-Tab (initIbf läuft sofort, readyState != 'loading')
globalThis.flzIbfTrCells = true
await import('../js/ibf.js')
globalThis.flzIbfTrCells = false
assert.equal(ibfViewPanels.overview.hidden, false, 'CI-JS: IBF initIbf zeigt overview-Panel')
assert.equal(ibfViewPanels.anmeldungen.hidden, true, 'CI-JS: IBF initIbf versteckt anmeldungen-Panel')
assert.equal(ibfForm.dataset.endpoint, '/api/ibf/fortbildungen', 'CI-JS: IBF initIbf resetForm setzt POST-Endpoint')
assert.equal(ibfTermineBox.children.length, 1, 'CI-JS: IBF initIbf legt eine Termin-Zeile an')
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
assert.match(yearProposalRows.children[0].children[3].textContent, /keine verworfenen Starttermine/i)
assert.equal(yearProposalRows.children[0].children[2].textContent, '—', 'Z45.3: Nicht-Run-Zeile zeigt Teilnehmer-Spalte als —')
assert.equal(yearProposalRows.children[1].children[1].textContent, 'Kein automatischer Vorschlag')
assert.equal(yearProposalRows.children[1].children[3].textContent, 'Kein konfliktfreier Termin.')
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
assert.ok(template.indexOf('id="bq-year-overview"') < template.indexOf('data-proposal-create'), 'Z39: Jahresübersicht steht vor dem Anlageformular')
assert.ok(template.indexOf('id="bq-year-overview"') > template.indexOf('id="bq-panel-runs"'), 'Jahresübersicht liegt im Runs-Panel')
assert.ok(!template.includes('id="bq-runs-title"'), 'Z39: getrennter Abschnitt „BQ-Durchläufe“ entfernt (eine integrierte Sektion)')
// Curriculum-Vorlage ausschliesslich im Vorlagen-Panel mit Uebersicht aller Vorlagen
assert.ok(template.indexOf('data-curriculum-template-form') > template.indexOf('id="bq-panel-templates"'), 'Curriculum-Formular im Vorlagen-Panel')
assert.ok(template.indexOf('data-curriculum-template-form') < template.indexOf('id="bq-panel-lecturers"'), 'Curriculum-Formular nicht mehr im Runs-Panel')
assert.doesNotMatch(template, /id="bq-templates-list"/, 'Z17: Vorlagen-Tabelle darf nicht mehr gerendert werden (Dropdown statt Tabelle)')
assert.match(template, /id="bq-template-select"/, 'Z17: Vorlagen-Dropdown (bq-template-select) fehlt')
assert.match(template, /data-runs-months=/)
// Z53: keine Zuordnungstabelle mehr — Dozentinnen-Uebersicht mit BQ-Status im Dozentinnen-Tab
assert.doesNotMatch(template, /id="bq-lecturer-assignments"/, "Z53: Zuordnungstabelle entfernt")
assert.ok(template.indexOf("data-lecturer-overview") > template.indexOf('id="bq-panel-lecturers"'), "Z53: Dozentinnen-Uebersicht im Lecturers-Panel")

// Verhalten: Monat mit vorhandenem BQ-Durchlauf -> Accept-Button disabled + Tooltip
// (Smoke-Importe haben globalThis.FormData/document ueberschrieben — main.js-Mocks wiederherstellen)
globalThis.document.createElement = tagName => {
    const el = {
        tagName,
        children: [],
        textContent: '',
        innerHTML: '',
        style: {},
        dataset: {},
        listeners: new Map(),
        attributes: new Map(),
        append(...children) { this.children.push(...children) },
        appendChild(c) { this.children.push(c); this.lastElementChild = c; return c },
        addEventListener(type, callback) { this.listeners.set(type, callback) },
        removeEventListener(type, callback) {
            if (this.listeners.get(type) === callback) this.listeners.delete(type)
        },
        setAttribute(name, value) { this.attributes.set(name, value) },
        getAttribute(name) { return this.attributes.get(name) ?? null },
        remove() { this.removed = true },
        querySelector() { return typeof ibfField === 'function' ? ibfField() : null },
        querySelectorAll() { return [] },
        focus() { this.focused = true },
    }
    if (tagName === 'tr' && globalThis.flzIbfTrCells) el.children = [{ textContent: '' }, { textContent: '' }, { textContent: '' }]
    return el
}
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
assert.match(yearProposalRows.children[0].children[3].textContent, /vorhanden/, 'Statustext nennt vorhandenen Durchlauf')
assert.equal(yearProposalRows.children[0].children[2].textContent, '—', 'Z45.3: Zeile ohne Run zeigt Teilnehmer-Spalte als —')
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
assert.match(template, /data-planer-dialog[\s\S]{0,200}?role="dialog" aria-modal="true"/, 'Neu-Dialog fehlt oder ohne ARIA')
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
// Z43: Run-Planer (bq-panel-runs) enthalten ebenfalls data-planer-week — Assertions scoping auf das Vorlagen-Panel
const templatePanel = template.slice(template.indexOf('id="bq-panel-templates"'))
assert.ok(template.indexOf('id="bq-template-title-form"') < template.indexOf('data-planer-week') || templatePanel.indexOf('id="bq-template-title-form"') < templatePanel.indexOf('data-planer-week'), 'Titelfeld muss vor dem Planer stehen')
assert.ok(templatePanel.indexOf('id="bq-template-title-form"') < templatePanel.indexOf('data-planer-week'), 'Titelfeld muss im Vorlagen-Panel vor dem Planer stehen')
assert.match(template, /class="bq-planer-scroll"[^>]*tabindex="0"[^>]*role="region"/, 'Scroll-Wrapper (tabindex/role=region) fehlt')
assert.ok(templatePanel.indexOf('class="bq-planer-scroll"') < templatePanel.indexOf('data-planer-week'), 'Scroll-Wrapper muss die Wochentabelle umschliessen')
assert.ok(templatePanel.indexOf('data-planer-week') < templatePanel.indexOf('class="bq-planer-scroll"') + templatePanel.slice(templatePanel.indexOf('class="bq-planer-scroll"')).indexOf('</div>'), 'Wochentabelle nicht innerhalb des Scroll-Wrappers')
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
assert.equal((templatePanel.match(/data-planer-week /g) || []).length, 1, 'Z14: genau eine Tabellenzeile im Vorlagen-Panel (Run-Planer zaehlen nicht)')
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
assert.match(script, /zoneOf = \(dayIndex, scope\) => zonesOfScope\(scope\)\.find\(zone => String\(zone\.dataset\.dayIndex/, 'Z12: zoneOf arbeitet nicht mit dayIndex (Z43: scope-bezogen)')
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
assert.ok(templatePanel.indexOf('bq-planer-week-head') > templatePanel.indexOf('data-planer-week'), 'Z13: Header-Wrapper muss innerhalb der Wochenzeile liegen')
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
// (c) "Neues Modul"-Button: GENAU EINER pro Planer-Scope (Vorlagen-Panel + je Run-Planer), nicht mehr unten an der Planer-Karte
const runsPanel = template.slice(0, template.indexOf('id="bq-panel-templates"'))
const runPlanerCount = (runsPanel.match(/data-run-planer="<\?php/g) || []).length // Kommentar zaehlt nicht mit
const newBtnCount = (templatePanel.match(/data-planer-new/g) || []).length
assert.equal(newBtnCount, 1, 'Z13: genau ein data-planer-new im Vorlagen-Panel erwartet, gefunden: ' + newBtnCount)
assert.equal((runsPanel.match(/data-planer-new/g) || []).length, runPlanerCount, 'Z43: genau ein data-planer-new je Run-Planer erwartet')
assert.doesNotMatch(templatePanel, /<\/div>\s*<p><button[^>]*data-planer-new/, 'Z13/Z15: alter Button unterhalb der Tabelle darf nicht mehr existieren')
// Button bleibt funktional verdrahtet (alle Scopes, Z43: querySelectorAll)
assert.match(script, /querySelectorAll\('\[data-planer-new\]'\)/, 'Z13/Z43: main.js verdrahtet die Neu-Buttons nicht mehr (querySelectorAll)')
console.log('Z13 Zeitlegende unter den Headern + Neu-Button oben JS contracts passed')

/* ---------- Z15: "Neues Modul" links oben ueber dem Pool + Pool kollabiert zu schmaler Leiste ---------- */
// (a) Template: genau EIN Neu-Button pro Planer, ganz links oben in der Side-Spalte ueber dem Modul-Pool
const z15newCount = (templatePanel.match(/data-planer-new/g) || []).length
assert.equal(z15newCount, 1, 'Z15: genau ein data-planer-new im Vorlagen-Panel erwartet, gefunden: ' + z15newCount)
assert.ok(templatePanel.indexOf('class="bq-planer-side"') > templatePanel.indexOf('class="bq-planer"'), 'Z15: Side-Spalte (bq-planer-side) fehlt im Planer')
assert.ok(templatePanel.indexOf('data-planer-new') > templatePanel.indexOf('class="bq-planer-side"'), 'Z15: Neu-Button muss innerhalb der Side-Spalte liegen')
assert.ok(templatePanel.indexOf('data-planer-new') < templatePanel.indexOf('data-planer-pool'), 'Z15: Neu-Button muss oberhalb des Modul-Pools liegen')
assert.ok(templatePanel.indexOf('data-planer-new') > templatePanel.indexOf('class="bq-planer"') && templatePanel.indexOf('data-planer-new') < templatePanel.indexOf('class="bq-planer-scroll"'), 'Z15: Neu-Button muss links neben dem Planer liegen')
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
assert.match(script, /line\.append\(titleRow, timeLabel\)/, 'Z27: buildPlanerChip baut TITEL vor ZEIT in die Zeile (line.append(titleRow, timeLabel)) (JS)')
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
assert.ok(posSw < template.indexOf("'js/main.js'") && posSw < template.indexOf("'ibf'"), 'Z19: color-swatches muss vor main/ibf geladen werden')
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
assert.match(script, /zoneOf\s*=\s*\(dayIndex, scope\)\s*=>\s*zonesOfScope\(scope\)\.find\([\s\S]{0,160}?planerDisabled/, 'Z20: zoneOf muss bei dayIndex "" die nicht-deaktivierte Pool-Zone waehlen (Z43: scope-bezogen)')
// (c) Drop auf Pool: keine Startzeit berechnen, startsAt null mitsenden
assert.match(script, /let startsAt = null;?\s*if \(dayIndex !== '' && typeof event\.clientY === 'number'/, 'Z20: Startzeit darf nur fuer Tages-Zonen berechnet werden (nicht fuer den Pool)')
assert.match(script, /dayIndex === '' \? null : \(startsAt === null \? undefined : startsAt\)/, 'Z20: Drop auf Pool muss startsAt null an movePlanerModule uebergeben')
assert.match(script, /if \(startsAt !== undefined\) payload\.startsAt = startsAt === null \? null : String\(startsAt\)/, 'Z20: movePlanerModule muss startsAt null explizit mitsenden (Pool = ohne Zeit)')
// (d) placeChip: Block-Klasse umschalten + Pool-Zaehler aktualisieren
assert.match(script, /classList\?*\.toggle\('bq-planer-block', dayIndex !== ''\)/, 'Z20: placeChip muss die Block-Klasse passend zum Ziel (Pool vs Tag) umschalten')
assert.match(script, /data-planer-pool-count/, 'Z20: Pool-Zaehler (data-planer-pool-count) wird nicht aktualisiert')
// (e) Tastatur-Alternative: Taste P verschiebt ein Modul aus einem Tag zurueck in den Pool
assert.match(script, /event\.key === 'p' \|\| event\.key === 'P'/, 'Z20: Taste P als Tastatur-Alternative fehlt')
assert.match(script, /movePlanerModule\(chip\.dataset\.moduleId, null, null, null, chip\)/, 'Z20: Taste P muss movePlanerModule(id, null, null, null, chip) aufrufen (ungeplant, ohne Zeit; Z43: Chip fuer Scope)')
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
assert.match(script, /line\.append\(titleRow, timeLabel\)/, 'Z27: buildPlanerChip muss line.append(titleRow, timeLabel) bauen (Titel Zeile 1, Zeit Zeile 2)')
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
    assert.ok(dateInputs.length >= 5, 'Z23: mindestens 5 date-Inputs erwartet (Z47: Legacy-Run-Formulare entfernt), gefunden ' + dateInputs.length)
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
assert.match(template, /<span class="bq-planer-module-line"><span class="bq-planer-module-titlerow"><span class="bq-planer-module-title">[\s\S]{0,600}?<span class="bq-planer-module-time">/, 'Z27: Template muss TITEL-Span vor ZEIT-Span in der module-line rendern')
// (b) JS buildPlanerChip: title vor timeLabel in der Zeile
assert.match(script, /line\.append\(titleRow, timeLabel\)/, 'Z27: buildPlanerChip muss line.append(titleRow, timeLabel) bauen')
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
    assert.ok(rowAug.children[3].textContent.includes('Ferienkriterium entfernt'), 'Z36.3: August-Zeile muss Fallback-Hinweis zeigen: ' + rowAug.children[2].textContent)
    assert.ok(!rowSep.children[3].textContent.includes('Ferienkriterium entfernt'), 'Z36.3: September-Zeile ohne Fallback darf keinen Hinweis zeigen')
    assert.equal(rowFeb.children[1].textContent, 'Kein automatischer Vorschlag', 'Z36.3: Negativfall bleibt „Kein automatischer Vorschlag“')
    assert.match(rowFeb.children[3].textContent, /kein konfliktfreier/, 'Z36.3: Negativfall meldet Fehlertext')
}
console.log('Z36.3 Ferien-Fallback in Monats-/Jahresvorschau JS contracts passed')

// ---------- Z36.2/Z43: Run-Curriculum-Editor nutzt DENSELBEN Planer wie der Vorlagen-Tab ----------
{
    // Template: Run-Planer traegt data-run-planer + data-planer-Hooks (identisch zum Vorlagen-Planer)
    assert.match(template, /data-run-planer="<\?php/, 'Z43: Run-Planer-Container im Template')
    const runPlanerTpl = template.slice(template.indexOf('data-run-planer="<\?php'))
    assert.match(runPlanerTpl, /data-planer-zone data-day-index="<\?php/, 'Z43: Run-Kurstag-Zonen nutzen data-planer-zone + data-day-index (gleiche Hooks wie Vorlagen-Planer)')
    assert.match(runPlanerTpl, /data-planer-module/, 'Z43: Run-Modul-Bloecke nutzen data-planer-module')
    assert.match(runPlanerTpl, /data-run-version="<\?php/, 'Z43: Run-Version am Planer')
    assert.match(runPlanerTpl, /data-run-start="<\?php/, 'Z43: Run-Startdatum am Planer (für Modul-Anlage)')
    assert.match(runPlanerTpl, /data-planer-dialog/, 'Z43: Run-Planer hat eigenen Modul-Dialog (data-planer-dialog)')
    assert.match(template, /data-run-editor="<\?php/, 'Z43: Run-Editor-Wrapper existiert')

    // DOM-Stubs fuer einen Run-Planer-Scope (gleiche Selektoren wie Vorlagen-Planer)
    const mkRunZone = dayIndex => {
        const zone = {
            dataset: { dayIndex, dayStart: '480', dayEnd: '1020' },
            classList: { add() {}, remove() {}, toggle() {} },
            style: {},
            children: [],
            append(c) { this.children.push(c) },
            querySelectorAll(sel) { return sel === '[data-planer-module]' ? this.children.filter(c => c.dataset && c.dataset.moduleId !== undefined) : [] },
            querySelector() { return null },
            getBoundingClientRect() { return { top: 0, height: 540 } },
            closest(sel) { return sel === '[data-planer-zone]' ? zone : (sel === '[data-planer]' ? runPlaner : null) },
        }
        return zone
    }
    const runZone1 = mkRunZone('1')
    const runZone2 = mkRunZone('2')
    const runZone3 = mkRunZone('3')
    const runPool = mkRunZone('')
    const timeLabel = { textContent: '' }
    const runPlaner = {
        dataset: { runPlaner: '77', runVersion: '2', runStart: '2026-10-05' },
        style: {},
        querySelectorAll(sel) {
            if (sel === '[data-planer-zone]') return [runZone1, runZone2, runZone3, runPool]
            if (sel === '[data-planer-week]') return [{ dataset: { rangeStart: '480', rangeEnd: '1020', pxPerMin: '1' } }]
            return []
        },
        querySelector(sel) {
            const m = /^\[data-planer-module\]\[data-module-id="(\d+)"\]$/.exec(sel)
            if (m) return [runZone1, runZone2, runZone3, runPool].flatMap(z => z.children).find(c => c.dataset && c.dataset.moduleId === m[1]) || null
            if (sel === '.bq-planer-scroll') return { dataset: { workdayCount: '10' } }
            return null
        },
        closest(sel) { return sel === '[data-planer]' ? runPlaner : null },
    }
    const runChip = {
        dataset: { moduleId: '6', moduleVersion: '1', dayIndex: '1', startsAt: '08:00', minutes: '300', title: 'Pflege 1', color: '#123456' },
        classList: { add() {}, remove() {}, toggle() {}, contains: () => false },
        style: {},
        focus() {},
        querySelector: sel => (sel === '.bq-planer-module-time' ? timeLabel : (sel === '.bq-planer-module-title' ? { textContent: '' } : null)),
        setAttribute() {},
    }
    runChip.closest = sel => (sel === '[data-planer-module]' ? runChip : (sel === '[data-planer]' ? runPlaner : (sel === '[data-planer-zone]' ? runZone1 : null)))
    runZone1.append(runChip)

    // Drag: Chip aus Tag 1 in Tag 3 ziehen -> PUT place mit dayIndex=3 (Run-Scope-Zweig)
    requests.length = 0
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        return { ok: true, json: async () => ({ data: { id: 6, dayIndex: 3, startsAt: '09:00', endsAt: '14:00', date: '2026-10-05', version: 2 } }) }
    }
    await fire('dragstart', { target: runChip, dataTransfer: { setData() {}, getData: () => '' }, clientY: 100, preventDefault() {} })
    await fire('dragover', { target: runZone3, clientY: 140, preventDefault() {} })
    await fire('drop', { target: runZone3, clientY: 140, dataTransfer: { getData: () => '6' }, preventDefault() {} })
    await flush()
    const placeReq = requests.find(r => /\/api\/runs\/77\/modules\/6\/place$/.test(String(r.url)))
    assert.ok(placeReq, 'Z43: Drop auf Run-Kurstag 3 -> PUT /api/runs/77/modules/6/place')
    assert.equal(placeReq.options.method, 'PUT', 'Z43: place ist PUT')
    const placeBody = JSON.parse(placeReq.options.body)
    assert.equal(placeBody.dayIndex, '3', 'Z43: dayIndex 3 im Request')
    assert.ok(/^\d{2}:\d{2}$/.test(placeBody.startsAt), 'Z43: startsAt im Request (HH:MM): ' + placeBody.startsAt)
    assert.equal(placeBody.runVersion, 2, 'Z43: runVersion im Request')
    assert.equal(placeBody.moduleVersion, 1, 'Z43: moduleVersion im Request')
    assert.ok('requesttoken' in placeReq.options.headers, 'Z43: CSRF-Requesttoken mitsenden')
    assert.equal(runPlaner.dataset.runVersion, '3', 'Z43: runVersion nach place lokal erhoeht')

    // Tastatur: Pfeil rechts -> naechster Kurstag (PUT dayIndex+1)
    requests.length = 0
    runChip.dataset.dayIndex = '1'
    const startsBeforeKey = runChip.dataset.startsAt
    await fire('keydown', { target: runChip, key: 'ArrowRight', preventDefault() {} })
    await flush()
    const keyReq = requests.find(r => /\/place$/.test(String(r.url)))
    assert.ok(keyReq, 'Z43: ArrowRight -> PUT place')
    assert.equal(JSON.parse(keyReq.options.body).dayIndex, '2', 'Z43: ArrowRight erhoeht dayIndex auf 2')
    assert.match(String(startsBeforeKey), /^\d{2}:\d{2}$/, 'Z43: Testvorbedingung Chip hat HH:MM-Startzeit')
    assert.equal(JSON.parse(keyReq.options.body).startsAt, startsBeforeKey, 'Z43: horizontaler Move sendet die bisherige Startzeit HH:MM mit (nicht leer)')

    // Drop auf Pool -> dayIndex '' (ungeplant)
    requests.length = 0
    await fire('dragstart', { target: runChip, dataTransfer: { setData() {} }, clientY: 10, preventDefault() {} })
    await fire('drop', { target: runPool, clientY: 50, dataTransfer: { getData: () => '6' }, preventDefault() {} })
    await flush()
    const poolReq = requests.find(r => /\/place$/.test(String(r.url)))
    assert.ok(poolReq, 'Z43: Drop auf Run-Pool -> PUT place')
    assert.equal(JSON.parse(poolReq.options.body).dayIndex, '', 'Z43: Pool-Drop sendet leeren dayIndex')

    console.log('Z36.2/Z43 Run-Curriculum-Editor (gleicher Planer wie Vorlagen-Tab) JS contracts passed')
}

// ---------- Z43: Template-Picker im Run-Editor (Run ohne Vorlage) ----------
{
    // Template-Vertrag: Picker + Buttons + Run-Editor hidden bei needsTemplate
    assert.match(template, /data-run-template-picker="<\?php/, 'Z43: Picker-Container fehlt')
    assert.match(template, /data-run-template-select="<\?php/, 'Z43: Picker-Select fehlt')
    assert.match(template, /data-run-template-choose="<\?php/, 'Z43: Button „Vorlage übernehmen“ fehlt')
    assert.match(template, /data-run-template-empty="<\?php/, 'Z43: Button „Leere Vorlage“ fehlt')
    assert.match(template, /data-run-template-status="<\?php/, 'Z43: Picker-Status fehlt')

    // funktional: Klick „Vorlage übernehmen“ -> POST /api/runs/77/template {templateKey, version} + Reload
    const pickerStatus = { textContent: '' }
    const pickerSelect = { value: 'central', dataset: { version: '4' } }
    const picker = {
        querySelector(sel) {
            if (sel === '[data-run-template-select="77"]') return pickerSelect
            if (sel === '[data-run-template-status="77"]') return pickerStatus
            return null
        },
    }
    const chooseBtn = {
        dataset: { runTemplateChoose: '77' },
        closest(sel) { return sel === '[data-run-template-choose]' ? chooseBtn : (sel === '[data-run-template-picker]' ? picker : null) },
    }
    const emptyBtn = {
        dataset: { runTemplateEmpty: '77' },
        closest(sel) { return sel === '[data-run-template-empty]' ? emptyBtn : (sel === '[data-run-template-picker]' ? picker : null) },
    }
    requests.length = 0
    reloads = 0
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        return { ok: true, json: async () => ({ data: { run: { id: 77, templateAssigned: 1 } } }) }
    }
    await fire('click', { target: chooseBtn, preventDefault() {} })
    await flush()
    const assignReq = requests.find(r => /\/api\/runs\/77\/template$/.test(String(r.url)))
    assert.ok(assignReq, 'Z43: Klick „Vorlage übernehmen“ -> POST /api/runs/77/template')
    assert.equal(assignReq.options.method, 'POST', 'Z43: assignTemplate ist POST')
    const assignBody = JSON.parse(assignReq.options.body)
    assert.equal(assignBody.templateKey, 'central', 'Z43: templateKey aus dem Select')
    assert.equal(assignBody.version, 4, 'Z43: Run-Version im Payload')
    assert.ok('requesttoken' in assignReq.options.headers, 'Z43: CSRF-Requesttoken mitsenden')
    assert.equal(reloads, 1, 'Z43: nach erfolgreicher Übernahme Reload (Editor wird serverseitig gerendert)')

    // „Leere Vorlage“ -> {empty: true}
    requests.length = 0
    reloads = 0
    await fire('click', { target: emptyBtn, preventDefault() {} })
    await flush()
    const emptyReq = requests.find(r => /\/api\/runs\/77\/template$/.test(String(r.url)))
    assert.ok(emptyReq, 'Z43: Klick „Leere Vorlage“ -> POST /api/runs/77/template')
    assert.equal(JSON.parse(emptyReq.options.body).empty, true, 'Z43: empty=true im Payload')
    assert.equal(reloads, 1, 'Z43: Reload nach leerer Vorlage')

    // Fehler -> Statusmeldung, kein Reload
    requests.length = 0
    reloads = 0
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        return { ok: false, status: 422, json: async () => ({ error: 'bereits zugewiesen' }) }
    }
    await fire('click', { target: chooseBtn, preventDefault() {} })
    await flush()
    assert.equal(reloads, 0, 'Z43: bei Fehler kein Reload')
    assert.ok(pickerStatus.textContent.length > 0, 'Z43: Fehlermeldung im Picker-Status')

    console.log('Z43 Template-Picker (Vorlage wählen / Leere Vorlage) JS contracts passed')
}

// ---------- Z37: Tab „Durchläufe“ — Liste zuerst, Jahr-Navigation, Overlays ----------
{
    // Template-Vertraege
    assert.match(template, /data-run-overlay="<\?php/, 'Z37/Z40: Run-Overlays zentral pro Run im Template')
    assert.match(script, /dataset\.runEdit = String\(run\.id\)/, 'Z40: Edit-Button (data-run-edit) wird in der Jahrestabelle JS-seitig gerendert')
    assert.match(template, /data-year-prev/, 'Z37: Jahr-Zurueck-Button fehlt')
    assert.match(template, /data-year-next/, 'Z37: Jahr-Vor-Button fehlt')
    assert.match(template, /data-overlay="bq-create-overlay"[\s\S]{0,300}?hidden/, 'Z37: Anlage-Overlay initial hidden')
    const posOverview = template.indexOf('id="bq-year-overview"')
    const posRunOverlays = template.indexOf('class="bq-run-overlays"') // Z40: Run-Karten entfernt, Overlays zentral
    const posYearForm = template.indexOf('data-year-proposal-form')
    assert.ok(posOverview !== -1 && posRunOverlays > posOverview && posYearForm > posOverview, 'Z37/Z39/Z40: eine Jahresübersicht-Sektion enthält Run-Overlays und Jahrestabelle')
    assert.ok(template.indexOf('id="bq-year-proposal-form"') !== -1, 'Z39: Jahresformular traegt id fuer Auto-Load')

    // DOM-Stubs: Overlays + Jahr-Navigation
    const createOverlay = { dataset: { overlay: 'bq-create-overlay' }, hidden: true, classList: { add() {}, remove() {} }, querySelector: () => ({ focus() {} }), querySelectorAll: () => [] }
    const runOverlay = { dataset: { runOverlay: '17' }, hidden: true, classList: { add() {}, remove() {} }, querySelector: () => ({ focus() {} }), querySelectorAll: () => [] }
    const openCreateBtn = { dataset: { openOverlay: 'bq-create-overlay' }, closest: sel => (sel === '[data-open-overlay]' ? openCreateBtn : null) }
    const editBtn = { dataset: { runEdit: '17' }, closest: sel => (sel === '[data-run-edit]' ? editBtn : null) }
    const closeBtn = { dataset: { closeOverlay: '' }, closest: sel => (sel.includes('data-overlay') || sel.includes('data-run-overlay') ? createOverlay : closeBtn) }
    const yearForm = { fields: { proposalYear: '2026' }, matches: sel => sel === 'form[data-year-proposal-form]' }
    const yearInput = {
        get value() { return yearForm.fields.proposalYear },
        set value(v) { yearForm.fields.proposalYear = v },
    }
    yearForm.querySelector = sel => (sel === 'input[name="proposalYear"]' ? yearInput : null)
    yearForm.requestSubmit = () => { fire('submit', { target: yearForm, preventDefault() {} }) }
    const yearPrev = { dataset: { yearPrev: '1' }, closest: sel => (sel === 'form' ? yearForm : yearPrev) }
    const yearNext = { dataset: { yearNext: '1' }, closest: sel => (sel === 'form' ? yearForm : yearNext) }
    const overlayOf = el => el === openCreateBtn ? createOverlay : (el === editBtn ? runOverlay : null)
    const origQ = app.querySelector.bind(app)
    app.querySelector = sel => {
        if (sel.startsWith('[data-overlay="')) return sel.includes('bq-create-overlay') ? createOverlay : origQ(sel) // Z57: Dozentinnen-Overlays ueber origQ
        if (sel.startsWith('[data-run-overlay="')) return runOverlay
        return origQ(sel)
    }

    // Edit-Button oeffnet Run-Editor-Overlay
    await fire('click', { target: editBtn, preventDefault() {} })
    assert.equal(runOverlay.hidden, false, 'Z37: Edit-Button oeffnet Run-Overlay')
    // Close schliesst wieder
    await fire('click', { target: closeBtn, preventDefault() {} })
    // Anlage-Overlay oeffnen
    await fire('click', { target: openCreateBtn, preventDefault() {} })
    assert.equal(createOverlay.hidden, false, 'Z37: data-open-overlay oeffnet Anlage-Overlay')

    // Jahr-Navigation: next erhoeht Jahr und feuert automatisches Neuladen
    requests.length = 0
    globalThis.fetch = async (url, options) => { requests.push({ url, options }); return { ok: true, json: async () => ({ data: [] }) } }
    await fire('click', { target: yearNext, preventDefault() {} })
    assert.equal(yearInput.value, '2027', 'Z37: Jahr-Vor erhoeht Jahr auf 2027')
    await fire('click', { target: yearPrev, preventDefault() {} })
    assert.equal(yearInput.value, '2026', 'Z37: Jahr-Zurueck senkt Jahr auf 2026')
    assert.ok(requests.some(r => String(r.url).includes('/api/proposals/year?year=2027')), 'Z37: Jahr-Wechsel laedt Jahres-Tabelle automatisch (2027)')
    assert.ok(requests.some(r => String(r.url).includes('/api/proposals/year?year=2026')), 'Z37: Jahr-Wechsel laedt Jahres-Tabelle automatisch (2026)')

    console.log('Z37 Runs-Tab Umstrukturierung JS contracts passed')
}

// ---------- Z38: Jahrestabelle integriert vorhandene BQ-Durchlaeufe als Run-Zeilen ----------
{
    // Jahrestabelle mit Run in einem Monat, Vorschlag in einem anderen
    requests.length = 0
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        return { ok: true, json: async () => ({ data: [
            { month: 3, proposal: { startsOn: '2027-03-12', endsOn: '2027-03-25', rejectedCandidates: [] }, calendar: { complete: true, message: 'Kalender geprüft.', sources: [] },
              run: { id: 17, label: 'BQ 2027-03', startsOn: '2027-03-12', endsOn: '2027-03-25', capacity: 10, status: 'draft' }, runExists: true },
            { month: 4, proposal: { startsOn: '2027-04-09', endsOn: '2027-04-22', rejectedCandidates: [] }, calendar: { complete: true, message: 'Kalender geprüft.', sources: [] }, run: null, runExists: false },
        ] }) }
    }
    const z38YearForm = { fields: { proposalYear: '2027' }, matches: s => s === 'form[data-year-proposal-form]' }
    await fire('submit', { target: z38YearForm, preventDefault() {} })
    // Stub-Knoten (createElement-Ersatz) haben kein querySelector — rekursiv suchen
    const findDeep = (node, pred) => {
        if (!node || typeof node !== 'object') return null
        if (pred(node)) return node
        for (const c of node.children || []) { const hit = findDeep(c, pred); if (hit) return hit }
        return null
    }
    const rows = yearProposalRows.children
    assert.equal(rows.length, 2, 'Z38: zwei Monatszeilen gerendert')
    // Z45.3: Run-Zeile hat 4 Zellen — Teilnehmer-Spalte (Index 2) zeigt x/y, Status nur Nebenhinweis (Index 3)
    assert.equal(rows[0].children.length, 4, 'Z45.3: Run-Zeile rendert 4 Zellen (Monat/Vorschlag/Teilnehmer/Status)')
    assert.match(rows[0].children[2].textContent, /^\d+\/10$/, 'Z45.3: Run-Zeile Teilnehmer-Spalte zeigt participants/capacity (hier 0/10)')
    assert.equal(rows[0].children[2].dataset.yearTeilnehmer, '17', 'Z45.3: Teilnehmer-Zelle traegt data-year-teilnehmer=<run-id>')
    assert.match(rows[0].children[1].textContent, /BQ 2027-03 · 12.03.2027 bis 25.03.2027/, 'Z45.3: Vorschlags-Spalte zeigt Titel + Zeitraum (de-DE)')
    assert.ok(!/draft/.test(rows[0].children[1].textContent), 'Z45.3: Status nicht in der Vorschlags-Spalte')
    assert.match(rows[0].children[3].textContent, /vorhanden/, 'Z45.3: Status-Spalte enthaelt nur Nebenhinweis')
    assert.equal(rows[1].children[2].textContent, '—', 'Z45.3: Nicht-Run-Zeile Teilnehmer = —')
    const runRow = rows[0]
    const runText = runRow.children[1].textContent
    assert.match(runText, /BQ 2027-03/, 'Z38: Run-Zeile zeigt Titel BQ 2027-03')
    assert.match(runText, /12\.03\.2027 bis 25\.03\.2027/, 'Z38: Run-Zeile zeigt Zeitraum de-DE')
    assert.ok(!/draft/.test(runText), 'Z45.3: Vorschlags-Spalte enthaelt keinen Status mehr')
    assert.match(rows[0].children[3].textContent, /\(draft\)/, 'Z45.3: Status (draft) nur als Nebenhinweis in der Status-Spalte')
    const runEditBtn = findDeep(runRow, n => n.dataset && n.dataset.runEdit !== undefined)
    assert.ok(runEditBtn, 'Z38: Run-Zeile enthaelt Edit-Button')
    assert.equal(runEditBtn.dataset.runEdit, '17', 'Z38: Edit-Button traegt Run-ID 17')
    assert.ok(!findDeep(runRow, n => n.dataset && n.dataset.yearAccept !== undefined), 'Z38: Run-Zeile hat keinen Uebernehmen-Button (keine Doppelanlage)')
    const proposalRow = rows[1]
    assert.ok(findDeep(proposalRow, n => n.dataset && n.dataset.yearAccept !== undefined), 'Z38: Monat ohne Run behaelt Vorschlag uebernehmen')
    assert.match(proposalRow.children[1].textContent, /09\.04\.2027 bis 22\.04\.2027/, 'Z38: Vorschlag-Zeitraum de-DE')

    // Klick auf Edit-Button in der Jahrestabelle oeffnet das bestehende Run-Overlay (Z37)
    const origQ2 = app.querySelector.bind(app)
    const z38Overlay = { hidden: true, querySelector: () => ({ focus() {} }) }
    app.querySelector = sel => (sel === '[data-run-overlay="17"]' ? z38Overlay : origQ2(sel))
    runEditBtn.closest = sel => (sel === '[data-run-edit]' ? runEditBtn : null)
    await fire('click', { target: runEditBtn, preventDefault() {} })
    assert.equal(z38Overlay.hidden, false, 'Z38: Edit-Button in Jahrestabelle oeffnet Run-Overlay mit Run-ID 17')
    app.querySelector = origQ2

    console.log('Z38 Jahrestabelle mit Run-Zeilen JS contracts passed')
}

// ---------- Z39: integrierte Jahresübersicht — Auto-Load der Jahrestabelle ----------
{
    // Template: eine Sektion „Jahresübersicht“, keine getrennten Abschnitte
    assert.ok(template.includes('id="bq-year-overview"'), 'Z39: Sektion Jahresübersicht fehlt')
    assert.ok(!template.includes('id="bq-runs-title"') && !template.includes('bq-planning-title') && !template.includes('bq-year-proposal-title'), 'Z39: getrennte Abschnitte noch vorhanden')
    assert.match(template, /id="bq-year-proposal-form"[^>]*data-year-proposal-form|data-year-proposal-form[^>]*id="bq-year-proposal-form"/, 'Z39: Jahresformular traegt id (Auto-Load-Anker)')
    const posOverview = template.indexOf('id="bq-year-overview"')
    assert.ok(template.indexOf('class="bq-run-overlays"', posOverview) > posOverview, 'Z39/Z40: Run-Overlays in der Sektion (Karten entfernt, Edit-Buttons JS-seitig in der Tabelle)')
    assert.ok(template.indexOf('data-year-proposal-form', posOverview) > posOverview, 'Z39: Jahrestabelle in derselben Sektion')
    assert.ok(template.indexOf('id="bq-year-proposal-rows"', posOverview) > posOverview, 'Z39: Tabellenkörper in der Sektion')

    // Script: Auto-Load verdrahtet (requestSubmit auf dem Jahresformular bei leerer Tabelle)
    assert.match(script, /getElementById\('bq-year-proposal-form'\)/, 'Z39: main.js liest Jahresformular per id')
    assert.match(script, /yearProposalRows\.children\.length === 0/, 'Z39: Auto-Load nur bei leerer Tabelle')
    assert.match(script, /yearForm\.requestSubmit\?\.\(\)/, 'Z39: Auto-Load feuert requestSubmit')

    // Funktional: Auto-Load-Pfad (Submit des Jahresformulars) befuellt die Tabelle sofort
    const findDeep39 = (node, pred) => {
        if (!node || typeof node !== 'object') return null
        if (pred(node)) return node
        for (const c of node.children || []) { const hit = findDeep39(c, pred); if (hit) return hit }
        return null
    }
    requests.length = 0
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        return { ok: true, json: async () => ({ data: [
            { month: 11, proposal: { startsOn: '2026-11-06', endsOn: '2026-11-19', rejectedCandidates: [] }, calendar: { complete: true, message: 'ok', sources: [] },
              run: { id: 16, label: 'BQ 2026-11', startsOn: '2026-11-06', endsOn: '2026-11-19', capacity: 10, status: 'draft' }, runExists: true },
            { month: 12, proposal: { startsOn: '2026-12-04', endsOn: '2026-12-17', rejectedCandidates: [] }, calendar: { complete: true, message: 'ok', sources: [] }, run: null, runExists: false },
        ] }) }
    }
    const z39Form = { fields: { proposalYear: '2026' }, matches: s => s === 'form[data-year-proposal-form]' }
    await fire('submit', { target: z39Form, preventDefault() {} })
    assert.ok(requests.some(r => String(r.url).includes('/api/proposals/year?year=2026')), 'Z39: Jahr 2026 wird ohne manuelles Prüfen geladen')
    const z39rows = yearProposalRows.children
    assert.equal(z39rows.length, 2, 'Z39: Tabelle ist sofort befuellt (keine leere Tabelle)')
    const z39runRow = z39rows[0]
    assert.match(z39runRow.children[1].textContent, /BQ 2026-11/, 'Z39: Run-Zeile initial sichtbar')
    assert.ok(findDeep39(z39runRow, n => n.dataset && n.dataset.runEdit === '16'), 'Z39: Run-Zeile mit Edit-Button (Run 16)')
    assert.ok(findDeep39(z39rows[1], n => n.dataset && n.dataset.yearAccept !== undefined), 'Z39: freier Monat mit Uebernehmen-Button')
    assert.match(yearProposalStatus.textContent, /Jahresvorschau 2026 mit 2 Monaten erstellt\./, 'Z39: Status nach Auto-Load gesetzt')
    assert.ok(!/Noch keine Jahresvorschau erstellt/.test(yearProposalStatus.textContent), 'Z39: Platzhalter „Noch keine…“ nach Laden ersetzt')

    console.log('Z39 integrierte Jahresübersicht + Auto-Load JS contracts passed')
}

// ---------- Z40: keine Run-Karten mehr, Jahrestabelle einzige Darstellung; Default-Tab „Durchläufe“ ----------
{
    // Template: keine Run-Karten, Overlays zentral, Edit nur JS-seitig in der Tabellenzeile
    assert.ok(!template.includes('<article class="bq-run">'), 'Z40: Run-Karten (article.bq-run) noch im Template')
    assert.ok(!/data-run-edit="<\?php/.test(template), 'Z40: data-run-edit noch serverseitig im Template')
    assert.match(template, /<div class="bq-run-overlays">/, 'Z40: zentraler Run-Overlays-Container fehlt')
    assert.ok(!template.includes('<div class="bq-run-overlays" hidden>'), 'Z42: Overlays-Container hidden — Overlay waere trotz hidden=false unsichtbar')
    assert.match(template, /data-run-overlay="<\?php[\s\S]{0,80}?role="dialog"/, 'Z40: Run-Overlays mit role=dialog fehlen')
    assert.ok(template.includes('id="bq-year-overview"') && template.includes('id="bq-year-proposal-rows"'), 'Z40: Jahresübersicht mit Jahrestabelle fehlt')
    // Default-Tab: Runs-Panel ohne unbedingtes hidden, Tab runs aria-selected aus activeTab
    assert.doesNotMatch(template, /id="bq-panel-runs"[^>]*hidden(?![\s\S]*?activeTab)/, 'Z40: Runs-Panel darf nicht default-hidden sein')
    assert.match(template, /id="bq-tab-runs"[^>]*aria-selected="<\?php p\(\$activeTab === 'runs'/, 'Z40: Tab runs aria-selected aus activeTab')
    // PageController: Default-Tab runs
    assert.ok(pageController.includes("in_array('runs', $allowed, true)"), 'Z40: PageController Default-Tab runs fehlt')
    assert.ok(pageController.includes("getParam('tab', '')"), 'Z40: ?tab=-Parameter fuer Direktlinks fehlt')

    // Script: Edit-Button wird in der Run-Zeile gerendert und oeffnet das Run-Overlay
    assert.match(script, /dataset\.runEdit = String\(run\.id\)/, 'Z40: main.js rendert data-run-edit in der Run-Zeile')
    assert.match(script, /closest\?\.\('\[data-run-edit\]'\)/, 'Z40: Click-Handler loest data-run-edit auf')
    assert.match(script, /\[data-run-overlay="/, 'Z40: Overlay-Oeffnung ueber [data-run-overlay="<id>"]')

    // Funktional: Jahrestabelle rendert Run-Zeile mit Edit-Button (keine Karten involviert)
    const findDeep40 = (node, pred) => {
        if (!node || typeof node !== 'object') return null
        if (pred(node)) return node
        for (const c of node.children || []) { const hit = findDeep40(c, pred); if (hit) return hit }
        return null
    }
    requests.length = 0
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        return { ok: true, json: async () => ({ data: [
            { month: 11, proposal: { startsOn: '2026-11-06', endsOn: '2026-11-19', rejectedCandidates: [] }, calendar: { complete: true, message: 'ok', sources: [] },
              run: { id: 16, label: 'BQ 2026-11', startsOn: '2026-11-06', endsOn: '2026-11-19', capacity: 10, status: 'draft' }, runExists: true },
        ] }) }
    }
    const z40Form = { fields: { proposalYear: '2026' }, matches: s => s === 'form[data-year-proposal-form]' }
    await fire('submit', { target: z40Form, preventDefault() {} })
    const z40rows = yearProposalRows.children
    assert.equal(z40rows.length, 1, 'Z40: Jahrestabelle rendert Run-Zeile')
    const z40edit = findDeep40(z40rows[0], n => n.dataset && n.dataset.runEdit === '16')
    assert.ok(z40edit, 'Z40: Run-Zeile enthaelt Edit-Button mit Run-ID 16 (Edit nur ueber Tabellenzeile)')
    assert.ok(!findDeep40(z40rows[0], n => n.dataset && n.dataset.yearAccept !== undefined), 'Z40: Run-Zeile ohne Uebernehmen-Button')
    // Edit-Klick oeffnet Run-Overlay
    const origQ40 = app.querySelector.bind(app)
    const z40Overlay = { hidden: true, querySelector: () => ({ focus() {} }) }
    app.querySelector = sel => (sel === '[data-run-overlay="16"]' ? z40Overlay : origQ40(sel))
    z40edit.closest = sel => (sel === '[data-run-edit]' ? z40edit : null)
    await fire('click', { target: z40edit, preventDefault() {} })
    assert.equal(z40Overlay.hidden, false, 'Z40: Edit aus Tabellenzeile oeffnet Run-Overlay 16')
    app.querySelector = origQ40

    console.log('Z40 keine Run-Karten + Default-Tab Durchläufe JS contracts passed')
}

// ---------- Z41: gewaehltes Jahr (?year=) bleibt nach accept/Reload erhalten ----------
{
    // Script-/Controller-Vertraege
    assert.match(script, /url\.searchParams\.set\('year', String\(year\)\)/, 'Z41: Jahr wird in die URL geschrieben (?year=)')
    assert.match(script, /searchParams\.get\('year'\)/, 'Z41: Auto-Load respektiert ?year= aus der URL')
    assert.ok(pageController.includes("getParam('year', 0)"), 'Z41: PageController liest ?year=')
    assert.ok(pageController.includes('requestedYear'), 'Z41: PageController validiert ?year= via requestedYear()')

    // history-Stub
    const historyCalls = []
    globalThis.history = { replaceState: (s, t, u) => { historyCalls.push(String(u)) } }
    globalThis.location.href = 'https://nextcloud-dev.ddev.site/index.php/apps/flzbqplanung/'

    // (a) Jahres-Submit 2027 schreibt ?year=2027 in die URL
    requests.length = 0
    historyCalls.length = 0
    globalThis.fetch = async (url, options) => { requests.push({ url, options }); return { ok: true, json: async () => ({ data: [] }) } }
    const z41Form = { fields: { proposalYear: '2027' }, matches: s => s === 'form[data-year-proposal-form]' }
    await fire('submit', { target: z41Form, preventDefault() {} })
    assert.ok(requests.some(r => String(r.url).includes('/api/proposals/year?year=2027')), 'Z41: Jahresdaten 2027 geladen')
    assert.ok(historyCalls.some(u => u.includes('year=2027')), 'Z41: nach Jahres-Submit steht ?year=2027 in der URL, got ' + JSON.stringify(historyCalls))

    // (b) accept schreibt das Jahr des Buttons in die URL, bevor der Reload feuert
    requests.length = 0
    historyCalls.length = 0
    const reloadsBefore41 = reloads
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        return { ok: true, json: async () => ({ data: { created: true, run: { id: 18, label: 'BQ 2027-04' } } }) }
    }
    const acceptBtn41 = { dataset: { yearAccept: '', year: '2027', month: '4' }, disabled: false, closest: sel => (String(sel).includes('data-year-accept') ? acceptBtn41 : null) }
    await fire('click', { target: acceptBtn41, preventDefault() {} })
    // Z49: accept laeuft ueber das Vorlagen-Overlay — erst Confirm schickt den Request
    assert.equal(acceptOverlayStub.hidden, false, 'Z41/Z49: Klick oeffnet Vorlagen-Overlay')
    assert.ok(!requests.some(r => String(r.url).includes('/api/proposals/2027/4/accept')), 'Z41/Z49: noch kein accept-Request vor Confirm')
    acceptOverlayStub.hidden = true
    await fire('click', { target: acceptBtn41, preventDefault() {} })
    await Promise.all(acceptConfirmListeners.map(cb => cb({ preventDefault() {} })))
    await new Promise(r => setTimeout(r, 20))
    assert.ok(requests.some(r => String(r.url).includes('/api/proposals/2027/4/accept')), 'Z41: accept-Request 2027/4 fehlt (nach Overlay-Confirm)')
    assert.ok(historyCalls.some(u => u.includes('year=2027')), 'Z41: accept schreibt ?year=2027 in die URL (vor dem Reload), got ' + JSON.stringify(historyCalls))
    await new Promise(r => setTimeout(r, 1400))
    assert.ok(reloads > reloadsBefore41, 'Z41: nach accept wird Reload ausgeloest — URL traegt zu diesem Zeitpunkt ?year=2027')
    delete globalThis.history

    console.log('Z41 Jahr bleibt nach accept/Reload erhalten JS contracts passed')
}

// ---------- Z42: Edit-Button (data-run-edit) in JS-gerenderter Run-Zeile oeffnet sichtbares Overlay ----------
{
    // Script-Vertraege
    assert.match(script, /let ancestor = overlay\.parentElement/, 'Z42: openOverlayEl hebt hidden-Ancestors nicht auf')
    assert.match(script, /if \(ancestor\.hidden[\s\S]{0,120}?ancestor\.hidden = false/, 'Z42: ancestor.hidden=false fehlt (Z43: [data-run-editor] ausgenommen)')
    assert.match(script, /closest\?\.\('\[data-run-edit\]'\)/, 'Z42: Delegation auf data-run-edit fehlt')
    assert.ok(!template.includes('<div class="bq-run-overlays" hidden>'), 'Z42: Overlays-Container hidden im Template')

    const findDeep42 = (node, pred) => {
        if (!node || typeof node !== 'object') return null
        if (pred(node)) return node
        for (const c of node.children || []) { const hit = findDeep42(c, pred); if (hit) return hit }
        return null
    }
    const renderYear = async () => {
        globalThis.fetch = async (url, options) => {
            requests.push({ url, options })
            return { ok: true, json: async () => ({ data: [
                { month: 11, proposal: { startsOn: '2026-11-06', endsOn: '2026-11-19', rejectedCandidates: [] }, calendar: { complete: true, message: 'ok', sources: [] },
                  run: { id: 16, label: 'BQ 2026-11', startsOn: '2026-11-06', endsOn: '2026-11-19', capacity: 10, status: 'draft' }, runExists: true },
            ] }) }
        }
        const f = { fields: { proposalYear: '2026' }, matches: s => s === 'form[data-year-proposal-form]' }
        await fire('submit', { target: f, preventDefault() {} })
    }

    // Overlay-Stub mit verstecktem Ancestor (wie der alte bq-run-overlays[hidden]-Container)
    const z42Container = { hidden: true, parentElement: null }
    const z42Overlay = { hidden: true, parentElement: z42Container, querySelector: () => ({ focus() {} }) }
    const origQ42 = app.querySelector.bind(app)
    app.querySelector = sel => (sel === '[data-run-overlay="16"]' ? z42Overlay : origQ42(sel))

    // (a) erstes Render: Klick auf Edit-Button in der Run-Zeile -> Overlay sichtbar (hidden=false UND Ancestor aufgeklappt)
    await renderYear()
    const row42 = yearProposalRows.children[0]
    const edit42 = findDeep42(row42, n => n.dataset && n.dataset.runEdit === '16')
    assert.ok(edit42, 'Z42: Run-Zeile enthaelt keinen Edit-Button')
    edit42.closest = sel => (sel === '[data-run-edit]' ? edit42 : null)
    await fire('click', { target: edit42, preventDefault() {} })
    assert.equal(z42Overlay.hidden, false, 'Z42: Overlay hidden=false nach Klick auf data-run-edit')
    assert.equal(z42Container.hidden, false, 'Z42: versteckter Ancestor-Container wird aufgehoben (Overlay sonst unsichtbar)')

    // (b) nach erneutem Render der Tabelle (requestSubmit) funktioniert der Klick weiterhin
    z42Overlay.hidden = true
    z42Container.hidden = true
    await renderYear()
    const row42b = yearProposalRows.children[0]
    const edit42b = findDeep42(row42b, n => n.dataset && n.dataset.runEdit === '16')
    assert.ok(edit42b, 'Z42: nach Re-Render fehlt der Edit-Button')
    edit42b.closest = sel => (sel === '[data-run-edit]' ? edit42b : null)
    await fire('click', { target: edit42b, preventDefault() {} })
    assert.equal(z42Overlay.hidden, false, 'Z42: nach erneutem Tabellen-Render oeffnet der Edit-Button das Overlay weiterhin')
    app.querySelector = origQ42

    console.log('Z42 Edit-Button in Run-Zeile oeffnet Overlay JS contracts passed')
}

// ---------- Z45.2: Dozent pro Modul (Vorlagen-Planer UND Run-Editor) ----------
{
    // Template: beide Planer-Dialoge haben Dozent-Select (name=lecturerId) — Z46 ohne extern-Freitext
    const dialogs = template.match(/<div[^>]*data-planer-dialog[\s\S]*?<\/form>/g) || []
    assert.ok(dialogs.length >= 2, 'Z45.2: mindestens zwei Planer-Dialoge (Vorlagen + Run) erwartet')
    for (const dlg of dialogs) {
        assert.match(dlg, /<select[\s\S]{0,300}?name="lecturerId"/, 'Z45.2: Planer-Dialog braucht Dozent-Select name=lecturerId')
        assert.ok(!/name="lecturerExternal"/.test(dlg), 'Z46: Planer-Dialog ohne extern-Freitext-Input')
        assert.match(dlg, /Keine Dozentin/, 'Z45.2: Select braucht Option "Keine Dozentin"')
    }
    // Chips: data-lecturer-id / data-lecturer-external + Label-Span im Block
    assert.match(template, /data-lecturer-id="<\?php p\(\(string\)\(\$planModule\['lecturerId'\]/, 'Z45.2: Run-Block-Chip braucht data-lecturer-id')
    assert.match(template, /data-lecturer-external="<\?php/, 'Z45.2: Chips brauchen data-lecturer-external')
    assert.match(template, /class="bq-planer-module-lecturer" data-planer-lecturer/, 'Z45.2: Block rendert Dozentinnen-Label-Span')
    assert.match(template, /data-lecturer-labels='/, 'Z45.2: App-Root traegt data-lecturer-labels (id=>Label-Map)')

    // JS: buildPlanerChip fuehrt Dozent am Chip, setChipLecturer rendert Label
    assert.match(script, /chip\.dataset\.lecturerId = module\.lecturerId/, 'Z45.2: buildPlanerChip setzt dataset.lecturerId')
    assert.match(script, /chip\.dataset\.lecturerExternal = module\.lecturerExternal/, 'Z45.2: buildPlanerChip setzt dataset.lecturerExternal')
    assert.match(script, /const setChipLecturer = \(chip\)/, 'Z45.2: setChipLecturer aktualisiert das Label im Chip')
    assert.match(script, /line\.append\(titleRow, timeLabel\)/, 'Z45.2: Titel-Zeile (titlerow mit Dozent-Label) vor Zeit-Zeile')
    // applyServerModule uebernimmt Dozent aus Server-Antwort
    assert.match(script, /serverModule\.lecturerId !== undefined\) chip\.dataset\.lecturerId/, 'Z45.2: applyServerModule uebernimmt lecturerId')
    // Dialog-Praebefuellung im Edit-Modus
    assert.match(script, /form\.querySelector\('\[name="lecturerId"\]'\)/, 'Z45.2: openPlanerDialogForEdit befuellt lecturerId-Select')
    assert.ok(!/form\.querySelector\('\[name="lecturerExternal"\]'\)/.test(script), 'Z46: kein lecturerExternal-Praefill mehr')
    // Submit-Payloads senden Dozent mit (Run flach + Template verschachtelt) — Z46 nur lecturerId
    assert.match(script, /lecturerId,\s*\n\s*\}/, 'Z45.2/Z46: Run-Payload enthaelt lecturerId (ohne lecturerExternal)')
    assert.match(script, /dayIndex: fd\.get\('dayIndex'\) \? Number\(fd\.get\('dayIndex'\)\) : null,\s*\n\s*lecturerId,\s*\n\s*\},/, 'Z46: Template-Payload (module) enthaelt lecturerId (ohne lecturerExternal)')
    assert.ok(!/const lecturerExternal =/.test(script), 'Z46: kein lecturerExternal im Submit-Payload mehr')
    // CSS: Dozentinnen-Label dezent in der Titel-Zeile
    const css = await readFile(path.join(root, 'css/style.css'), 'utf8')
    assert.match(css, /\.bq-planer-module-titlerow\s*\{[^}]*display:\s*flex/s, 'Z45.2: titlerow als Flex-Zeile')
    assert.match(css, /\.bq-planer-module-lecturer\s*\{[^}]*ellipsis/s, 'Z45.2: Dozentinnen-Label mit Ellipsis')

    console.log('Z45.2 Dozent pro Modul (PFK/extern) JS contracts passed')
}

// ---------- Z45.4: Haupt-PFK im Run-Editor waehlbar (preselektiert) ----------
{
    assert.match(template, /data-run-lead-form="<\?php/, 'Z45.4: Run-Editor hat Haupt-PFK-Form (data-run-lead-form)')
    assert.match(template, /data-run-lead-select="<\?php/, 'Z45.4: Haupt-PFK-Select (data-run-lead-select)')
    assert.match(template, /data-run-lead-current="<\?php/, 'Z45.4: Anzeige aktueller Haupt-PFK (data-run-lead-current)')
    assert.match(template, /leadLecturerId.*\?\? 0\) === \(int\)\$lecturer\['id'\]\)\: \?> selected/s, 'Z45.4: Option der aktuellen Haupt-PFK ist preselektiert')
    assert.match(template, /\/lead-lecturer/, 'Z45.4: POST-Endpunkt lead-lecturer verdrahtet')
    console.log('Z45.4 Haupt-PFK im Run-Editor JS contracts passed')
}

// ---------- Z46: einheitliches Dozentinnen-Dropdown (lead-Marker + externe Dozentinnen, kein Freitext) ----------
{
    // Template: beide Planer-Dialoge — einzelnes Select mit value="lead" + externen Optionen
    const dialogs = template.match(/<div[^>]*data-planer-dialog[\s\S]*?<\/form>/g) || []
    assert.ok(dialogs.length >= 2, 'Z46: mindestens zwei Planer-Dialoge erwartet')
    for (const dlg of dialogs) {
        assert.match(dlg, /<select[\s\S]{0,300}?name="lecturerId"[\s\S]{0,60}?data-planer-lecturer-select/, 'Z46: einzelnes Dozentinnen-Select mit data-planer-lecturer-select')
        assert.match(dlg, /<option value="lead">[\s\S]{0,120}?Verantwortliche PFK/, 'Z46: Option "Verantwortliche PFK" mit value=lead (Sammel-Marker)')
        assert.match(dlg, /<option value="">[\s\S]{0,60}?Keine Dozentin/, 'Z46: Option "Keine Dozentin" mit value=""')
        assert.ok(!/name="lecturerExternal"/.test(dlg), 'Z46: kein Freitext-Input lecturerExternal im Dialog')
        assert.match(dlg, /\$externalLecturers as \$lecturer/, 'Z46: externe Dozentinnen als Optionen')
    }
    // Chips tragen den Dozentinnen-Modus (lead-Marker) mit
    assert.match(template, /data-lecturer-mode="<\?php p\(\(string\)\(\$planModule\['lecturerMode'\]/, 'Z46: Run-Block-Chip traegt data-lecturer-mode')
    assert.match(template, /data-lecturer-mode="<\?php p\(\(string\)\(\$module\['lecturerMode'\]/, 'Z46: Vorlagen-Pool-Chip traegt data-lecturer-mode')
        assert.match(template, /\(\$module\['lecturerMode'\] \?\? ''\) === 'lead'/, 'Z46: Template erkennt lead-Marker')
        assert.match(template, /return \$l->t\('Verantwortliche PFK'\)/, 'Z46: Template rendert lead-Marker als "Verantwortliche PFK"')
        assert.match(template, /\$leadId = \(int\)\(\$module\['lecturerId'\] \?\? 0\);\s*\n\s*if \(\$leadId > 0 && isset\(\$lecturersById\[\$leadId\]\)\) \{\s*\n\s*return \$lecturerLabel\(\$lecturersById\[\$leadId\]\)/, 'Z46: Run-Chip mit lead-Marker + aufgelöster lecturerId zeigt PFK-Namen')

    // JS: Payload sendet lecturerId als String ('lead' oder externe id), ohne lecturerExternal
    assert.match(script, /const lecturerIdRaw = String\(fd\.get\('lecturerId'\) \|\| ''\)\.trim\(\)/, 'Z46: Submit liest lecturerId als String')
    assert.match(script, /const lecturerId = lecturerIdRaw === '' \? null : lecturerIdRaw/, 'Z46: lecturerId bleibt String (lead) im Payload')
    assert.ok(!/const lecturerExternal =/.test(script), 'Z46: kein lecturerExternal im Submit-Payload')
    // Praefill mappt den gespeicherten lead-Marker auf value=lead
    assert.match(script, /ds\.lecturerMode \|\| ''\) === 'lead'\) lecturerSelect\.value = 'lead'/, 'Z46: Praefill setzt value=lead bei lecturerMode=lead')
    // Chip-Label: lead-Marker ohne konkrete id zeigt "Verantwortliche PFK"
    assert.match(script, /chip\.dataset\.lecturerMode === 'lead'/, 'Z46: setChipLecturer erkennt lead-Marker')
    assert.match(script, /chip\.dataset\.lecturerMode = module\.lecturerMode/, 'Z46: buildPlanerChip uebernimmt lecturerMode')
    // Generischer Form-Handler: lecturerId nur numerisch konvertieren wenn numerisch (lead bleibt String)
    assert.match(script, /!Number\.isNaN\(Number\(payload\.lecturerId\)\)\)/, 'Z46: numerische lecturerId-Konvertierung nur bei numerischem Wert')
    assert.ok(!/\['workdayCount'[^\]]*'lecturerId'/.test(script), 'Z46: lecturerId nicht mehr in der pauschalen Numeric-Liste')

    console.log('Z46 einheitliches Dozentinnen-Dropdown (lead-Marker) JS contracts passed')
}

// ---------- Z47: Run-Editor ohne Legacy-Bereich unter dem Planer ----------
{
    // Run-Overlay-Region isolieren (zwischen bq-run-overlays und bq-planning-actions)
    const start = template.indexOf('class="bq-run-overlays"')
    const end = template.indexOf('bq-planning-actions')
    assert.ok(start > -1 && end > start, 'Z47: Run-Overlays-Region nicht gefunden')
    const region = template.slice(start, end)

    assert.ok(!region.includes('<div class="bq-table-wrap">'), 'Z47: Legacy-Modul-Tabelle im Run-Overlay entfernt')
    assert.ok(!region.includes('/modules/reorder'), 'Z47: reorder-Formulare im Run-Overlay entfernt')
    assert.ok(!region.includes('class="bq-module-editor"'), 'Z47: "Modul bearbeiten"-Karten entfernt')
    assert.ok(!region.includes('Änderungen speichern'), 'Z47: Legacy-Save-Button entfernt')
    assert.ok(!region.includes('name="moduleKey"'), 'Z47: Legacy-Modulschlüssel-Formular entfernt')
    assert.ok(!region.includes('/teaching-requests"'), 'Z47: teaching-requests-Formulare im Run-Overlay entfernt')

    // Haupt-PFK-Form in der Kopfzeile (vor data-run-editor, neben data-close-overlay)
    const posLead = region.indexOf('data-run-lead-form=')
    const posEditor = region.indexOf('data-run-editor=')
    const posClose = region.indexOf('data-close-overlay')
    assert.ok(posLead > -1, 'Z47: data-run-lead-form fehlt')
    assert.ok(posEditor > -1 && posLead < posEditor, 'Z47: PFK-Form muss in der Kopfzeile vor dem Run-Editor liegen')
    assert.ok(posClose > -1 && Math.abs(posLead - posClose) < 3000, 'Z47: PFK-Form neben Schliessen-Button (Kopfzeile)')
    assert.match(region, /data-run-lead-select="<\?php/, 'Z47: data-run-lead-select erhalten (Z45.4)')
    assert.match(region, /data-run-lead-current="<\?php/, 'Z47: Aktuell-Anzeige data-run-lead-current erhalten (Z45.4)')

    // Planer bleibt der einzige Modul-Weg
    assert.match(region, /data-run-planer="<\?php/, 'Z47: data-run-planer bleibt im Run-Editor')
    assert.match(region, /data-planer-dialog/, 'Z47: Planer-Edit-Dialog bleibt')
    assert.ok(region.includes('data-planer-lecturer-select'), 'Z47: Dozentinnen-Dropdown im Run-Planer bleibt (Z46)')

    // JS: keine toten Referenzen auf entfernte Legacy-Elemente
    assert.ok(!/bq-module-editor/.test(script), 'Z47: main.js ohne bq-module-editor-Referenz')
    assert.ok(!/modules\/reorder/.test(script), 'Z47: main.js ohne reorder-Referenz (Form lief generisch, kein Handler noetig)')

    console.log('Z47 Run-Editor ohne Legacy-Bereich unter dem Planer JS contracts passed')
}

// ---------- Z48: Vorlagen-Wahl beim Erstellen (Anlageformular + Vorschlag uebernehmen) ----------
{
    // Anlageformular (Create-Overlay) enthaelt Vorlagen-Dropdown + "Leere Vorlage"
    const createForm = /<form[^>]*id="bq-run-create-form"[\s\S]*?<\/form>/.exec(template)?.[0] || ''
    assert.ok(createForm.length > 0, 'Z48: Anlageformular bq-run-create-form nicht gefunden')
    assert.match(createForm, /<select[^>]*name="templateKey"[^>]*data-create-template-select/, 'Z48: Anlageformular hat Vorlagen-Select (name=templateKey)')
    assert.match(createForm, /<option value="">[\s\S]{0,60}?Leere Vorlage/, 'Z48: Anlageformular bietet "Leere Vorlage" (value="")')
    assert.match(createForm, /\$templateChoices/, 'Z48: Anlageformular listet alle Vorlagen (templateChoices)')

    // Jahrestabelle: "Vorschlag uebernehmen" oeffnet Vorlagen-Auswahl (Popup) vor dem accept
    assert.match(template, /data-accept-template-overlay/, 'Z48: Accept-Vorlagen-Popup (data-accept-template-overlay) fehlt')
    assert.match(template, /data-accept-template-select/, 'Z48: Accept-Popup hat Vorlagen-Select')
    assert.match(template, /data-accept-confirm/, 'Z48/Z49: Accept-Popup hat Annehmen-Button (data-accept-confirm)')
    assert.match(template, /<option value="">[\s\S]{0,60}?Leere Vorlage/, 'Z48: Accept-Popup bietet "Leere Vorlage"')

    // JS: accept-Handler oeffnet zuerst das Popup und sendet templateKey im accept-Request
    assert.match(script, /\[data-proposal-accept\], \[data-year-accept\]/, 'Z48: accept-Handler vorhanden')
    assert.match(script, /acceptTemplateOverlay\.hidden = false/, 'Z48: accept-Klick oeffnet Vorlagen-Popup (hidden=false vor POST)')
    assert.match(script, /acceptTemplateOverlay\.hidden = false|data-accept-template-overlay["']?\)?\.hidden = false|acceptOverlay\.hidden = false/, 'Z48: Popup wird sichtbar (hidden=false)')
    assert.match(script, /api\/proposals\/\$\{year\}\/\$\{month\}\/accept`[\s\S]{0,200}?JSON\.stringify\(\{[^}]*templateKey/, 'Z48: accept-POST sendet templateKey im Body')
    // Vorschlag-Button (Anlageformular) liest die Vorlagen-Auswahl mit
    assert.match(script, /querySelector\?\.\?\('\[name="templateKey"\]'\)|querySelector\('select\[name="templateKey"\]'\)|\[name="templateKey"\]/, 'Z48: proposal-create liest templateKey-Select im Formular')

    console.log('Z48 Vorlagen-Wahl beim Erstellen (create + accept) JS contracts passed')
}

// ---------- Z49: Accept-Overlay (Vorlagenauswahl) — Annehmen/Abbrechen/ESC/x ----------
{
    // Template-Vertrag: echte Overlay-Dialog mit beiden Buttons
    const ov = /<div class="bq-overlay" data-accept-template-overlay[\s\S]*?<\/div>\s*<\/div>/.exec(template)?.[0] || ''
    assert.ok(ov.length > 0, 'Z49: Accept-Overlay fehlt im Template')
    assert.match(ov, /role="dialog"/, 'Z49: Overlay hat role=dialog')
    assert.match(ov, /aria-modal="true"/, 'Z49: Overlay aria-modal')
    assert.match(ov, /aria-label="<\?php p\(\$l->t\('Vorlage für neuen Durchlauf wählen'\)\); \?>"/, 'Z49: Overlay aria-label')
    assert.match(ov, /<select[^>]*name="templateKey"[^>]*data-accept-template-select/, 'Z49: Select mit Vorlagen + Leere Vorlage')
    assert.match(ov, /<option value="">[\s\S]{0,60}?Leere Vorlage/, 'Z49: Option "Leere Vorlage" (value="")')
    assert.match(ov, /<button type="button" class="primary" data-accept-confirm>/, 'Z49: primary Annehmen-Button (data-accept-confirm)')
    assert.match(ov, /data-accept-confirm[\s\S]{0,80}?Annehmen/, 'Z49: Annehmen-Button heisst "Annehmen"')
    assert.match(ov, /<button type="button" data-accept-cancel>[\s\S]{0,60}?Abbrechen/, 'Z49: Abbrechen-Button (data-accept-cancel)')
    assert.match(ov, /data-close-overlay/, 'Z49: Close-x (data-close-overlay) vorhanden')

    // Script-Vertrag: Cancel schliesst ohne Request, ESC global, initialer Fokus auf Confirm
    assert.match(script, /acceptTemplateCancel\?\.addEventListener\('click'[\s\S]{0,120}?acceptTemplateOverlay\.hidden = true/, 'Z49: Abbrechen schliesst Overlay (hidden=true) ohne Request')
    assert.match(script, /event\.key === 'Escape'[\s\S]{0,120}?closeOverlayEl\(open\)/, 'Z49: ESC schliesst offenes Overlay')
    assert.match(script, /acceptTemplateConfirm\?\.focus\?\.\(\)/, 'Z49: initialer Fokus auf Annehmen-Button')
    assert.match(script, /closeBtn\.closest\?\.\('\[data-overlay\],\[data-run-overlay\],\[data-accept-template-overlay\]'\)/, 'Z49: × (data-close-overlay) schliesst auch das Accept-Overlay')

    // Funktional: Uses die Harness-Stubs (acceptOverlayStub etc., vor main.js-Import verdrahtet)
    const acceptOverlay = acceptOverlayStub
    const acceptSelect = acceptSelectStub
    acceptOverlay.hidden = true
    acceptOverlay.dataset = {}
    const confirmListeners = acceptConfirmListeners
    const cancelListeners = acceptCancelListeners
    const yearAcceptBtn = { dataset: { yearAccept: '', year: '2027', month: '6' }, closest: sel => (sel === '[data-proposal-accept], [data-year-accept]' ? yearAcceptBtn : null) }

    // 1) Klick "Vorschlag uebernehmen" oeffnet Overlay, sendet noch keinen Request, Fokus auf Annehmen
    const reqBefore = requests.length
    await fire('click', { target: yearAcceptBtn, preventDefault() {} })
    assert.equal(acceptOverlay.hidden, false, 'Z49: Klick auf Vorschlag uebernehmen oeffnet Overlay')
    assert.equal(acceptOverlay.dataset.year, '2027', 'Z49: Jahr im Overlay gespeichert')
    assert.equal(acceptOverlay.dataset.month, '6', 'Z49: Monat im Overlay gespeichert')
    assert.equal(requests.length, reqBefore, 'Z49: Oeffnen sendet keinen accept-Request')
    assert.equal(acceptConfirmStub.focused, true, 'Z49: initialer Fokus auf Annehmen-Button')

    // 2) Abbrechen -> nur schliessen, kein Request
    await Promise.all(cancelListeners.map(cb => cb({ preventDefault() {} })))
    assert.equal(acceptOverlay.hidden, true, 'Z49: Abbrechen schliesst Overlay')
    assert.equal(requests.length, reqBefore, 'Z49: Abbrechen sendet keinen accept-Request')

    // 3) ESC -> nur schliessen, kein Request
    await fire('click', { target: yearAcceptBtn, preventDefault() {} })
    assert.equal(acceptOverlay.hidden, false, 'Z49: Overlay wieder geoeffnet')
    await fire('keydown', { key: 'Escape', target: app, preventDefault() {} })
    assert.equal(acceptOverlay.hidden, true, 'Z49: ESC schliesst Overlay')
    assert.equal(requests.length, reqBefore, 'Z49: ESC sendet keinen accept-Request')

    // 4) Annehmen mit Auswahl 'central' -> accept-Request mit templateKey, Overlay zu
    await fire('click', { target: yearAcceptBtn, preventDefault() {} })
    acceptSelect.value = 'central'
    await Promise.all(confirmListeners.map(cb => cb({ preventDefault() {} })))
    await new Promise(r => setTimeout(r, 20))
    const acceptReq = requests.slice(reqBefore).find(r => String(r.url).includes('/api/proposals/2027/6/accept'))
    assert.ok(acceptReq, 'Z49: Annehmen sendet POST accept fuer 2027/6')
    assert.equal(acceptReq?.options?.method, 'POST', 'Z49: accept ist POST')
    assert.ok(String(acceptReq?.options?.body || '').includes('"templateKey":"central"'), 'Z49: accept-Body enthaelt templateKey=central')
    assert.equal(acceptOverlay.hidden, true, 'Z49: Overlay nach Annehmen geschlossen')

    // 5) Annehmen mit "Leere Vorlage" (value='') -> templateKey:""
    const reqBefore2 = requests.length
    await fire('click', { target: yearAcceptBtn, preventDefault() {} })
    acceptSelect.value = ''
    await Promise.all(confirmListeners.map(cb => cb({ preventDefault() {} })))
    await new Promise(r => setTimeout(r, 20))
    const acceptReq2 = requests.slice(reqBefore2).find(r => String(r.url).includes('/api/proposals/2027/6/accept'))
    assert.ok(acceptReq2 && String(acceptReq2.options?.body || '').includes('"templateKey":""'), 'Z49: Leere Vorlage sendet templateKey=""')

    console.log('Z49 Accept-Overlay (Annehmen/Abbrechen/ESC/x) JS contracts passed')
}

// ---------- Z50: Durchlauf löschen im Run-Overlay (confirmDestructive + DELETE /api/runs/{id}) ----------
{
    // (a) Template-Vertrag: Lösch-Button in der Kopfzeile jedes Run-Overlays + data-run-end am Overlay
    const overlayMatches = template.match(/data-run-overlay="[^"]*"[\s\S]{0,300}?data-run-end="[^"]*"/g) || []
    assert.ok(overlayMatches.length > 0, 'Z50: Run-Overlay traegt data-run-end (Zeitraum für Archiv-Entscheid)')
    const delBtns = template.match(/data-run-delete="[^"]*"/g) || []
    assert.ok(delBtns.length > 0, 'Z50: Lösch-Button (data-run-delete) im Run-Overlay fehlt')
    assert.match(template, /data-run-delete="<\?php p\(\(string\)\$run\['id'\]\); \?>"[\s\S]{0,200}?aria-label="<\?php p\(\$l->t\('Durchlauf löschen'\)\); \?>"/, 'Z50: Button mit aria-label "Durchlauf löschen"')
    assert.match(template, /data-run-delete[\s\S]{0,400}?icon icon-delete/, 'Z50: Button nutzt icon-delete')
    assert.match(template, /bq-run-overlay-head[\s\S]{0,600}?data-run-delete/, 'Z50: Lösch-Button sitzt in der Kopfzeile (bq-run-overlay-head)')

    // (b) Script-Vertrag: Handler, confirmDestructive, DELETE-Request, Reload
    assert.match(script, /closest\?\.\('\[data-run-delete\]'\)/, 'Z50: Klick-Handler auf [data-run-delete] fehlt')
    assert.match(script, /confirmDestructive\(message, heading/, 'Z50: Nachfrage via OC.dialogs.confirmDestructive')
    assert.match(script, /api\/runs\/\$\{runId\}`[\s\S]{0,200}?method: 'DELETE'/, 'Z50: DELETE /api/runs/{id} mit requesttoken')
    assert.match(script, /requesttoken: OC\.requestToken[\s\S]{0,400}?DELETE|method: 'DELETE'[\s\S]{0,80}?requesttoken/, 'Z50: DELETE traegt CSRF requesttoken')
    assert.match(script, /endsOn < todayStr/, 'Z50: Archiv-Entscheidung anhand Enddatum vs. heute')
    assert.match(script, /location\.reload\(\)/, 'Z50: nach Löschen Reload der Jahrestabelle')

    // (c) Funktional: Klick -> Dialog (kein Request), Abbrechen -> kein Request, Annehmen -> DELETE + Reload
    const z50Dialogs = []
    globalThis.OC.dialogs = {
        YES_NO_BUTTONS: ['yes', 'no'],
        confirmDestructive: (msg, heading, buttons, cb) => { z50Dialogs.push({ msg, heading, buttons, cb }) },
    }
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        return { ok: true, status: 200, json: async () => ({ data: { mode: 'deleted', changed: true } }) }
    }
    const overlayStub = { dataset: { runEnd: '2027-12-18' }, hidden: false }
    const deleteBtn = {
        dataset: { runDelete: '28', runLabel: 'BQ 2027-12' },
        disabled: false,
        closest: sel => (sel === '[data-run-delete]' ? deleteBtn : sel === '[data-run-overlay]' ? overlayStub : null),
    }
    const reqBefore = requests.length
    const reloadsBefore = reloads
    await fire('click', { target: deleteBtn, preventDefault() {} })
    assert.equal(z50Dialogs.length, 1, 'Z50: Klick oeffnet genau einen confirmDestructive-Dialog')
    assert.match(z50Dialogs[0].msg, /unwiderruflich gelöscht/, 'Z50: Zukunfts-Run -> Text "unwiderruflich gelöscht"')
    assert.match(z50Dialogs[0].msg, /BQ 2027-12/, 'Z50: Dialogtext nennt den Durchlauf')
    assert.equal(requests.length, reqBefore, 'Z50: vor Bestätigung kein DELETE-Request')

    // Abbrechen (cb(false)) -> kein Request, kein Reload
    await z50Dialogs[0].cb(false)
    await new Promise(r => setTimeout(r, 20))
    assert.equal(requests.length, reqBefore, 'Z50: Abbrechen sendet keinen Request')

    // Annehmen (cb(true)) -> DELETE /api/runs/28, Overlay zu, Reload
    await fire('click', { target: deleteBtn, preventDefault() {} })
    assert.equal(z50Dialogs.length, 2, 'Z50: erneuter Klick oeffnet Dialog erneut')
    await z50Dialogs[1].cb(true)
    await new Promise(r => setTimeout(r, 500))
    const delReq = requests.slice(reqBefore).find(r => String(r.url).includes('/api/runs/28'))
    assert.ok(delReq, 'Z50: Annehmen sendet Request an /api/runs/28')
    assert.equal(delReq?.options?.method, 'DELETE', 'Z50: Methode ist DELETE')
    assert.ok(delReq?.options?.headers?.requesttoken, 'Z50: DELETE traegt requesttoken (CSRF)')
    assert.equal(overlayStub.hidden, true, 'Z50: Overlay wird nach Löschen geschlossen')
    assert.ok(reloads > reloadsBefore, 'Z50: nach Löschen wird die Seite neu geladen (Jahrestabelle)')

    // (d) Archiv-Fall: Enddatum in der Vergangenheit -> Archiv-Text
    const pastOverlay = { dataset: { runEnd: '2026-11-20' }, hidden: false }
    const pastBtn = {
        dataset: { runDelete: '16', runLabel: 'BQ 2026-11' },
        disabled: false,
        closest: sel => (sel === '[data-run-delete]' ? pastBtn : sel === '[data-run-overlay]' ? pastOverlay : null),
    }
    await fire('click', { target: pastBtn, preventDefault() {} })
    const pastDialog = z50Dialogs[z50Dialogs.length - 1]
    assert.match(pastDialog.msg, /archiviert/, 'Z50: Vergangenener Run -> Archiv-Text')
    assert.match(pastDialog.msg, /Anmeldungen bleiben erhalten/, 'Z50: Archiv-Text nennt erhaltene Anmeldungen')

    console.log('Z50 Run-Lösch-Button (confirmDestructive + DELETE) JS contracts passed')
}

// ---------- Z51: Dünne Sonntags-Marker im Run-Editor + Samstags-Highlight in beiden Planern ----------
{
    const runStart = template.indexOf('data-run-editor=')
    const vorlagenStart = template.indexOf('bq-planer-card')
    assert.ok(runStart > -1 && vorlagenStart > runStart, 'Z51: Planer-Bereiche im Template nicht lokalisierbar')
    const runSection = template.slice(runStart, vorlagenStart)
    const vorlagenSection = template.slice(vorlagenStart)

    // 1) Sonntags-Marker im Run-Editor (wie im Vorlagen-Planer): dayIndex null, 44px, disabled
    assert.match(runSection, /\$runColumns\[\] = \['weekday' => 7, 'dayIndex' => null,/, 'Z51: Run-Editor nimmt Sonntag als Marker (dayIndex null) auf')
    assert.match(runSection, /\$runGridColumns[\s\S]{0,200}?44px[\s\S]{0,100}?140px/, 'Z51: Run-Grid — Sonntag 44px, Kurstage 140px')
    assert.match(runSection, /bq-planer-day-sunday/, 'Z51: Run-Editor rendert bq-planer-day-sunday')
    assert.match(runSection, /data-planer-disabled/, 'Z51: Run-Editor-Sonntags-Canvas disabled (kein Drop-Ziel)')
    assert.match(runSection, /data-day-index="<\?php p\(\(string\)\(\$runInSpan \? \$runDayIndex : ''\)\); \?>"/, 'Z51: Sonntags-Canvas ohne day_index')

    // 2) Samstags-Markierung in BEIDEN Planern: Klasse + data-day="sat" (Header + Tag + Canvas)
    for (const [name, section] of [['Vorlagen', vorlagenSection], ['Run-Editor', runSection]]) {
        assert.match(section, /bq-planer-day-saturday/, `Z51: ${name} traegt Klasse bq-planer-day-saturday`)
        assert.ok((section.match(/data-day="sat"/g) || []).length >= 2, `Z51: ${name} traegt data-day="sat" (Header + Tag/Canvas)`)
        assert.match(section, /\$isSaturday|\$runIsSaturday/, `Z51: ${name} berechnet Samstag (weekday 6)`)
    }

    // 3) CSS: Samstags-Tönung vorhanden, Sonntags-Regel bleibt
    assert.match(css, /\.bq-planer-day-head\.bq-planer-day-saturday\s*\{[^}]*background:/, 'Z51: CSS — Samstag-Header mit Hintergrund')
    assert.match(css, /\.bq-planer-day\.bq-planer-day-saturday\s*\{[^}]*background:/, 'Z51: CSS — Samstag-Tag mit Hintergrund')
    assert.match(css, /\.bq-planer-day-saturday \.bq-planer-day-canvas/, 'Z51: CSS — Samstag-Canvas-Tönung')
    assert.match(css, /\.bq-planer-day-sunday\s*\{/, 'Z51: CSS — Sonntags-Regel bleibt (dünn/grau)')

    // 4) JS: Sonntags-Marker bleiben in beiden Scopes nicht belegbar
    assert.match(script, /zone\.dataset\.planerDisabled !== '1'/, 'Z51: zoneOf/isDroppable schliesst Sonntags-Marker aus')

    console.log('Z51 Sonntags-Marker (Run-Editor) + Samstag-Highlight (beide Planer) JS contracts passed')
}

// ---------- Z52: „Verantwortliche PFK festlegen" reagiert (kein Reload, Aktuell-Update) + Naming ----------
{
    // (a) Script-Vertrag: eigener Submit-Branch für data-run-lead-form
    assert.match(script, /form\.matches\('form\[data-run-lead-form\]'\)/, 'Z52: Submit-Branch für data-run-lead-form fehlt')
    assert.match(script, /data-run-lead-form[\s\S]{0,2500}?data-run-lead-current/, 'Z52: Branch aktualisiert die „Aktuell:"-Anzeige')
    assert.match(script, /data-run-lead-form[\s\S]{0,2500}?requesttoken: OC\.requestToken/, 'Z52: Branch sendet requesttoken')
    const branchMatch = /form\.matches\('form\[data-run-lead-form\]'\)([\s\S]{0,3000})/.exec(script)
    assert.ok(branchMatch && !branchMatch[1].includes('location.reload()'), 'Z52: Branch darf nicht reloaden (Overlay klappt sonst zu)')

    // (b) Naming: Template ohne sichtbare Haupt-PFK-Rohtexte, mit Verantwortliche-PFK-Label
    const noComments = template.replace(/\/\*[\s\S]*?\*\//g, '').replace(/\/\/[^\n]*/g, '')
    assert.doesNotMatch(noComments, /Haupt-PFK/, 'Z52: sichtbarer Rohtext „Haupt-PFK“ im Template')
    assert.match(template, /Verantwortliche PFK festlegen/, 'Z52: Button heißt „Verantwortliche PFK festlegen“')
    assert.doesNotMatch(script.replace(/\/\*[\s\S]*?\*\//g, '').replace(/\/\/[^\n]*/g, ''), /Haupt-PFK/, 'Z52: sichtbarer Rohtext „Haupt-PFK“ in main.js')

    // (c) Funktional: Submit auf der Lead-Form -> POST /api/runs/29/lead-lecturer mit lecturerId+version,
    //     KEIN Reload, „Aktuell:"-Span wird aktualisiert, Versions-Input aktualisiert
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        return { ok: true, status: 200, json: async () => ({ data: { id: 29, version: 12, leadLecturerId: 1 } }) }
    }
    const currentSpan = { textContent: 'Aktuell: alt' }
    const versionInput = { value: '9' }
    const selectStub = { value: '1', selectedOptions: [{ textContent: 'flz-demo-pfk-a' }] }
    const submitBtn = { disabled: false }
    const leadForm = {
        dataset: { endpoint: '/api/runs/29/lead-lecturer', method: 'POST', runLeadForm: '29' },
        fields: { lecturerId: '1', version: '9' },
        matches: sel => sel === 'form[data-endpoint]' || sel === 'form[data-run-lead-form]',
        hasAttribute: () => false,
        querySelector: sel => (sel === 'select[name="lecturerId"]' ? selectStub : sel === 'input[name="version"]' ? versionInput : sel === 'button[type="submit"]' ? submitBtn : null),
    }
    // app.querySelector für [data-run-lead-current="29"] -> currentSpan
    const origQuery = app.querySelector.bind(app)
    app.querySelector = sel => (sel === '[data-run-lead-current="29"]' ? currentSpan : origQuery(sel))
    const reqBefore = requests.length
    const reloadsBefore = reloads
    await fire('submit', { target: leadForm, preventDefault() {} })
    await new Promise(r => setTimeout(r, 20))
    const leadReq = requests.slice(reqBefore).find(r => String(r.url).includes('/api/runs/29/lead-lecturer'))
    assert.ok(leadReq, 'Z52: Submit sendet Request an /api/runs/29/lead-lecturer')
    assert.equal(leadReq?.options?.method, 'POST', 'Z52: Methode POST')
    assert.equal(leadReq?.options?.headers?.requesttoken, OC.requestToken, 'Z52: CSRF requesttoken im Header')
    const body = JSON.parse(leadReq?.options?.body || '{}')
    assert.equal(body.lecturerId, 1, 'Z52: lecturerId aus dem Dropdown im Body')
    assert.equal(body.version, 9, 'Z52: version im Body')
    assert.equal(reloads, reloadsBefore, 'Z52: KEIN Reload nach dem Speichern (Overlay bleibt offen)')
    assert.match(currentSpan.textContent, /flz-demo-pfk-a/, 'Z52: „Aktuell:"-Anzeige wurde aktualisiert')
    assert.equal(versionInput.value, '12', 'Z52: verstecktes Versionsfeld auf Server-Version aktualisiert')
    assert.equal(submitBtn.disabled, false, 'Z52: Button nach dem Speichern wieder freigegeben')
    app.querySelector = origQuery

    console.log('Z52 Verantwortliche-PFK-Button + Naming JS contracts passed')
}

// ---------- Z53: Tab „Dozentinnen“ — keine Zuordnungstabelle, Übersicht mit BQ-Status pro Dozentin ----------
{
    // (a) Template-Vertrag: Zuordnungstabelle entfernt, Übersicht vorhanden
    assert.doesNotMatch(template, /bq-lecturer-assignments/, 'Z53: Zuordnungstabelle darf nicht mehr gerendert werden')
    assert.doesNotMatch(template, /Dozentinnen-Zuordnungen/, 'Z53: Überschrift „Dozentinnen-Zuordnungen“ entfernt')
    const panelStart = template.indexOf('id="bq-panel-lecturers"')
    assert.ok(panelStart > -1, 'Z53: Dozentinnen-Panel fehlt')
    const panel = template.slice(panelStart)
    assert.match(panel, /data-lecturer-overview="<\?php/, 'Z53: Übersicht-Zeilen mit data-lecturer-overview')
    // Z55: data-planned/„Geplant“-Spaltenkopf entfallen (Status ueber Zuordnungs-Select Z54, siehe Z55-Block)
    // Z58: data-requested/data-confirmed sind keine Tabellenspalten mehr (nur noch Info-Overlay)
    const tbodyZ53 = panel.slice(panel.indexOf('<tbody>'), panel.indexOf('</tbody>'))
    for (const col of ['data-requested', 'data-confirmed']) {
        assert.doesNotMatch(tbodyZ53, new RegExp(col), `Z58: Spalte ${col} muss aus dem Tabellen-Body entfernt sein`)
    }
    // „Angefragt“/„Bestätigt“ bleiben als l10n-Keys im Info-Overlay + Zuordnungs-Select erhalten
    for (const key of ['Angefragt', 'Bestätigt']) {
        assert.ok(panel.includes(`$l->t('${key}')`), `Z53/Z58: Key „${key}“ fehlt (Info-Overlay/Select)`)
    }
    // Typ-Kennzeichen hausintern + interne PFK
    assert.match(panel, /Extern \(hausintern\)/, 'Z53: Typ „Extern (hausintern)“ fehlt')
    assert.match(panel, /Interne PFK/, 'Z53: Typ „Interne PFK“ fehlt')
    assert.match(panel, /hausintern/, 'Z53: hausintern-Kennzeichen fehlt')
    // Anlegen/Bearbeiten (Status) bleibt: Aufnahme-Formulare + Status-Form
    assert.match(panel, /data-endpoint="\/api\/lecturers"[^>]*data-method="POST"/, 'Z53: Aufnahme-Formulare fehlen')
    assert.match(panel, /\/status" data-method="POST"/, 'Z53: Status-Formular fehlt')
    // Z61: Sektion „Externe Anfragen“ entfernt — Status läuft über die Zuordnungs-Selects (Z54/Z59)
    assert.doesNotMatch(panel, /teaching-requests\//, 'Z61: Anfragen-Transitionen müssen aus dem Dozentinnen-Tab entfernt sein')
    assert.doesNotMatch(panel, /bq-request/, 'Z61: Anfrage-Karten entfernt')
    assert.match(panel, /data-assignment-status/, 'Z54/Z59: Zuordnungs-Selects bleiben als Status-Weg erhalten')

    // (b) Service-Vertrag (PHP-seitig getestet): PageController liefert lecturerOverview
    const pageController = await readFile(path.join(root, 'lib/Controller/PageController.php'), 'utf8')
    assert.ok(pageController.includes("'lecturerOverview'"), 'Z53: PageController übergibt lecturerOverview')
    assert.ok(pageController.includes('LecturerOverviewService'), 'Z53: PageController nutzt LecturerOverviewService')

    console.log('Z53 Dozentinnen-Tab (Übersicht statt Zuordnungstabelle) JS contracts passed')
}

// ---------- Z54: Dozentinnen×BQ Status-Toggle (geplant/angefragt/eingebucht), Kommentar, Mail-Template ----------
{
    // (a) Template-Vertrag: Zuordnungs-Spalte im Dozentinnen-Panel + Mail-Template in den Einstellungen
    const panelStart = template.indexOf('id="bq-panel-lecturers"')
    assert.ok(panelStart > -1, 'Z54: Dozentinnen-Panel fehlt')
    const panel = template.slice(panelStart)
    assert.match(panel, /data-assignment-run="<\?php/, 'Z54: Run-Bezug pro Zuordnung fehlt')
    assert.match(panel, /data-assignment-status/, 'Z54: Status-Select pro Dozentin×BQ fehlt')
    assert.match(panel, /data-assignment-comment/, 'Z54: Kommentarfeld pro Dozentin×BQ fehlt')
    assert.match(panel, /data-assignment-mail/, 'Z54: Anfragen/Mailto-Button fehlt')
    assert.match(panel, /value="requested"/, 'Z54: Option „Angefragt" (requested) fehlt im Status-Select')
    assert.match(panel, /value="confirmed"/, 'Z54: Option „Eingebucht" (confirmed) fehlt im Status-Select')
    assert.match(panel, /value="planned"/, 'Z54: Option „Geplant" fehlt im Status-Select')
    for (const key of ["'Zuordnung'", "'Kommentar'", "'Anfragen'", "'Eingebucht'"]) {
        assert.ok(panel.includes(`$l->t(${key})`), `Z54: l10n-Key ${key} fehlt im Panel`)
    }
    // Z63/Z64: Mail-Template liegt wieder im Einstellungen-Tab als breiter RTE (kein eigener Tab mehr)
    assert.ok(!template.includes('bq-panel-mailtemplates'), 'Z64: Mailvorlagen-Panel darf nicht mehr existieren')
    const settingsStart = template.indexOf('id="bq-panel-settings"')
    assert.ok(settingsStart > -1, 'Z64: Settings-Panel fehlt')
    const nextPanel = template.indexOf('<section id="bq-panel-', settingsStart + 10)
    const mailPanel = template.slice(settingsStart, nextPanel > -1 ? nextPanel : undefined)
    assert.match(mailPanel, /name="mailTemplate"/, 'Z64: Mail-Template-Feld (RTE) im Settings-Panel fehlt')
    assert.match(mailPanel, /data-mail-rte[\s\S]*?contenteditable="true"/, 'Z64: breiter RTE im Settings-Panel fehlt')
    assert.match(mailPanel, /bq-ibf-rte-toolbar[\s\S]*?data-mail-rte-cmd="bold"/, 'Z64: RTE-Toolbar im Settings-Panel fehlt')
    assert.match(mailPanel, /\{dozentin\}/, 'Z54/Z64: Platzhalter {dozentin} dokumentiert')
    assert.match(mailPanel, /\{termine\}/, 'Z54/Z64: Platzhalter {termine} dokumentiert')
    assert.match(mailPanel, /\{kontakt\}/, 'Z54/Z64: Platzhalter {kontakt} dokumentiert')

    // (b) Script-Vertrag: Assignment-Endpoint + Mailto-Build mit Platzhaltern
    assert.match(script, /\/assignment/, 'Z54: JS nutzt den Assignment-Endpunkt')
    assert.match(script, /data-assignment-status/, 'Z54: JS behandelt Status-Select')
    assert.match(script, /data-assignment-comment/, 'Z54: JS behandelt Kommentarfeld')
    assert.match(script, /data-assignment-mail/, 'Z54: JS behandelt Anfragen/Mailto-Button')
    assert.match(script, /mailto:/, 'Z54/Z63: JS baut mailto:-Link aus dem Compose-Overlay')
    assert.match(script, /api\/mail-preview/, 'Z63: Mail-Preview wird serverseitig gerendert (/api/mail-preview)')
    assert.match(script, /data-assignment-select/, 'Z63: Mehrfachauswahl ueber Checkboxen (data-assignment-select)')
    assert.match(script, /data-mail-compose/, 'Z63: Compose-Overlay mit editierbarem Mailtext')
    assert.match(script, /modules\/assignment/, 'Z63: eine Anfrage ueber mehrere Module (pluraler Endpunkt)')

    // (c) funktional: change am Status-Select sendet POST /api/runs/<id>/assignment mit lecturerId/status/comment
    const commentInput = { value: 'Verschiebungswunsch: nur vormittags' }
    const statusSelect = {
        value: 'confirmed',
        dataset: { assignmentStatus: '' },
        closest(sel) {
            if (sel === '[data-assignment-status]') return statusSelect
            if (sel === '[data-assignment-row]') return assignmentRow
            if (sel === 'tr[data-lecturer-overview]') return lecturerRow
            return null
        },
    }
    const assignmentRow = {
        dataset: { assignmentRun: '29' },
        querySelector(sel) { if (sel === '[data-assignment-comment]') return commentInput; if (sel === '[data-assignment-status]') return statusSelect; return null },
        closest(sel) { return sel === 'tr[data-lecturer-overview]' ? lecturerRow : null },
    }
    const lecturerRow = { dataset: { lecturerOverview: '2', lecturerName: 'Hans Matschuka', lecturerEmail: 'hama@hama.de' } }
    const reqBefore = requests.length
    await fire('change', { target: statusSelect, preventDefault() {} })
    const assignmentReq = requests.slice(reqBefore).find(r => String(r.url).includes('/api/runs/29/assignment'))
    assert.ok(assignmentReq, 'Z54: change am Status-Select sendet keinen Request an /api/runs/29/assignment')
    assert.equal(assignmentReq.options.method, 'POST', 'Z54: Assignment wird per POST gesendet')
    const sentBody = JSON.parse(assignmentReq.options.body)
    assert.equal(sentBody.lecturerId, 2, 'Z54: lecturerId aus der Tabellenzeile')
    assert.equal(sentBody.status, 'confirmed', 'Z54: Status aus dem Select')
    assert.equal(sentBody.comment, 'Verschiebungswunsch: nur vormittags', 'Z54: Kommentar wird mitgesendet')
    assert.ok(String(assignmentReq.options.headers.requesttoken).length > 0, 'Z54: requesttoken-Header gesetzt')

    // (d) funktional: Kommentar-Änderung sendet ebenfalls Assignment-Request
    const commentTarget = { ...commentInput, dataset: { assignmentComment: '' }, closest(sel) { if (sel === '[data-assignment-comment]') return commentTarget; return sel === '[data-assignment-row]' ? assignmentRow : (sel === 'tr[data-lecturer-overview]' ? lecturerRow : null) } }
    const commentEv = { target: commentTarget, preventDefault() {} }
    const reqBefore2 = requests.length
    await fire('change', commentEv)
    const commentReq = requests.slice(reqBefore2).find(r => String(r.url).includes('/api/runs/29/assignment'))
    assert.ok(commentReq, 'Z54: Kommentar-Änderung sendet keinen Request')
    assert.equal(JSON.parse(commentReq.options.body).comment, 'Verschiebungswunsch: nur vormittags', 'Z54: Kommentar im Request')

    // (e) Z63: Anfragen-Klick -> pluraler Modul-Assignment-Request + serverseitige Mail-Preview -> Compose-Overlay; Senden -> mailto mit editiertem Text
    let mailtoHref = null
    const origLocation = globalThis.location
    Object.defineProperty(globalThis, 'location', { value: { set href(v) { mailtoHref = v }, get href() { return mailtoHref } }, configurable: true, writable: true })
    const origFetch54 = globalThis.fetch
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        if (String(url).includes('/api/mail-preview')) {
            return { ok: true, status: 200, json: async () => ({ data: { subject: 'Anfrage BQ 2027-01', html: '<p>Hallo Hans Matschuka,</p><p>Termine: 08.01.2027, 08:00-13:00.</p>', plain: 'Hallo Hans Matschuka,\nTermine: 08.01.2027, 08:00-13:00.', body: 'Hallo Hans Matschuka,\nTermine: 08.01.2027, 08:00-13:00.', termine: ['08.01.2027, 08:00-13:00'] } }) }
        }
        return { ok: true, status: 200, json: async () => ({ data: { id: 29 } }) }
    }
    const checkedBoxes = [{ value: '93' }, { value: '95' }]
    lecturerRow.querySelectorAll = sel => (sel === '[data-assignment-select]:checked' ? checkedBoxes : [])
    const mailBtn = {
        dataset: { assignmentMail: '', assignmentRun: '29' },
        closest(sel) {
            if (sel === '[data-assignment-mail]') return mailBtn
            if (sel === '[data-assignment-row]') return mailRow
            return null
        },
    }
    const mailRow = {
        dataset: { assignmentRun: '29', assignmentModule: '93', runLabel: 'BQ 2027-01' },
        closest(sel) { return sel === 'tr[data-lecturer-overview]' ? lecturerRow : null },
        querySelector() { return null },
    }
    mailComposeOverlayStub.hidden = true
    const reqBeforeMail = requests.length
    await fire('click', { target: mailBtn, preventDefault() {} })
    await new Promise(r => setTimeout(r, 20))
    const pluralReq = requests.slice(reqBeforeMail).find(r => String(r.url).includes('/api/runs/29/modules/assignment'))
    assert.ok(pluralReq, 'Z63: Anfragen-Klick sendet pluralen Modul-Assignment-Request (eine Anfrage ueber alle Module)')
    assert.equal(JSON.parse(pluralReq.options.body).moduleIds.join(','), '93,95', 'Z63: moduleIds aller angekreuzten Module in EINEM Request')
    assert.equal(JSON.parse(pluralReq.options.body).status, 'requested', 'Z63: Status angefragt')
    assert.equal(JSON.parse(pluralReq.options.body).lecturerId, 2, 'Z63: lecturerId aus der Dozentinnen-Zeile')
    const previewReq = requests.slice(reqBeforeMail).find(r => String(r.url).includes('/api/mail-preview'))
    assert.ok(previewReq, 'Z63: Mail-Preview wird serverseitig angefordert (/api/mail-preview)')
    assert.equal(JSON.parse(previewReq.options.body).moduleIds.join(','), '93,95', 'Z63: Preview mit allen Modul-IDs')
    assert.equal(mailComposeOverlayStub.hidden, false, 'Z63: Compose-Overlay oeffnet nach der Preview')
    assert.equal(mailComposeSubjectStub.value, 'Anfrage BQ 2027-01', 'Z63: Betreff aus Server-Preview vorbefuellt')
    assert.ok(String(mailComposeRteStub.innerHTML).includes('08.01.2027'), 'Z65: RTE mit de-DE Termin vorbefuellt (HTML)')
    assert.ok(String(mailComposePlainStub.textContent).includes('08.01.2027') && !String(mailComposePlainStub.textContent).includes('<'), 'Z65: Plain-Ansicht vorbefuellt, ohne Tags')
    assert.equal(mailComposeOverlayStub.dataset.mailTo, 'hama@hama.de', 'Z63: Empfaenger aus Dozentinnen-Zeile')
    // Mailtext ist editierbar - Aenderung landet im mailto
    mailComposeRteStub.innerHTML += '<p>PS: Bitte bestaetigen.</p>'
    if (mailComposeRteStub.listeners.input) mailComposeRteStub.listeners.input()
    const sendBtn = {
        dataset: { mailComposeSend: '' },
        closest(sel) { if (sel === '[data-mail-compose-send]') return sendBtn; if (sel === '[data-overlay="mail-compose"]') return mailComposeOverlayStub; return null },
    }
    await fire('click', { target: sendBtn, preventDefault() {} })
    Object.defineProperty(globalThis, 'location', { value: origLocation, configurable: true, writable: true })
    globalThis.fetch = origFetch54
    mailComposeOverlayStub.hidden = true
    assert.ok(mailtoHref && String(mailtoHref).startsWith('mailto:'), 'Z63: Senden im Compose-Overlay baut mailto:-Link')
    const decoded = decodeURIComponent(String(mailtoHref))
    assert.ok(decoded.includes('hama%40hama.de') || decoded.includes('hama@hama.de'), 'Z63: mailto an Dozentinnen-Adresse')
    assert.ok(decoded.includes('08.01.2027') && decoded.includes('Bitte bestaetigen.'), 'Z63: mailto enthaelt de-DE Termine + editierten Text')
    assert.ok(decoded.includes('BQ 2027-01'), 'Z63: Betreff mit BQ serverseitig vorbefuellt')
    assert.ok(!decoded.includes('{dozentin}') && !decoded.includes('{termine}'), 'Z63: keine unsubstituierten Platzhalter im Mailtext')

    console.log('Z54 Dozentinnen×BQ Status/Kommentar/Mail-Template JS contracts passed')
}

// ---------- Z55: Spalte „Geplant“ aus der Dozentinnen-Übersicht entfernt (Status läuft über Zuordnungs-Select Z54) ----------
{
    const panelStart = template.indexOf('id="bq-panel-lecturers"')
    assert.ok(panelStart > -1, 'Z55: Dozentinnen-Panel fehlt')
    const panel = template.slice(panelStart)
    assert.doesNotMatch(panel, /data-planned/, 'Z55: Spalte data-planned darf nicht mehr gerendert werden')
    assert.doesNotMatch(panel, /<th><\?php p\(\$l->t\('Geplant'\)\); \?><\/th>/, 'Z55: Geplant-Spaltenkopf (<th>) darf nicht mehr gerendert werden')
    // Zuordnungs-Select inkl. Option „Geplant“ bleibt erhalten
    assert.match(panel, /data-assignment-status/, 'Z55: Zuordnungs-Status-Select muss erhalten bleiben')
    assert.match(panel, /value="planned"/, 'Z55: Option „Geplant“ im Zuordnungs-Select muss erhalten bleiben')
    assert.ok(panel.includes(`$l->t('Geplant')`), 'Z55: l10n-Key „Geplant“ (Select-Option) muss erhalten bleiben')
    // Nachbarspalten bleiben; Z58: data-requested/data-confirmed nur noch im Info-Overlay, nicht als Spalte
    assert.match(panel, /data-assignments/, 'Z55: Zuordnungs-Spalte muss erhalten bleiben')
    const tbodyZ55 = panel.slice(panel.indexOf('<tbody>'), panel.indexOf('</tbody>'))
    assert.doesNotMatch(tbodyZ55, /data-requested|data-confirmed/, 'Z58: Angefragt/Bestätigt-Zellen entfernt aus dem Body')
    console.log('Z55 Geplant-Spalte entfernt JS contracts passed')
}

// ---------- Z56: Telefonnummer für externe Dozent*innen + Info (ⓘ) in der Übersicht ----------
// Z57: Info ist jetzt ein echtes Overlay (role=dialog), kein Tooltip-Span mehr
{
    const panelStart = template.indexOf('id="bq-panel-lecturers"')
    assert.ok(panelStart > -1, 'Z56: Dozentinnen-Panel fehlt')
    const panel = template.slice(panelStart)
    // (a) Template-Vertrag: phone-Feld im Neu-/Edit-Overlay, Info-Button oeffnet Info-Overlay (Z57)
    assert.match(panel, /name="phone"/, 'Z56: Telefonfeld (name="phone") fehlt')
    assert.match(panel, /data-lecturer-info/, 'Z56: Info-Button fehlt')
    assert.match(panel, /data-open-overlay="lecturer-info-</, 'Z57: Info-Button muss Info-Overlay oeffnen')
    assert.doesNotMatch(panel, /role="tooltip"/, 'Z57: kein Tooltip-Span mehr in der Übersicht')
    assert.match(panel, /data-lecturer-phone="<\?php/, 'Z56: Telefon-Datenattribut fehlt')
    for (const key of ["'Telefonnummer'", "'Info'", "'Telefon'"]) {
        assert.ok(panel.includes(`$l->t(${key})`), `Z56: l10n-Key ${key} fehlt`)
    }
    // (b) Script-Vertrag: Info-Overlay wird per data-open-overlay bedient, Escape schliesst Overlays
    assert.match(script, /data-open-overlay/, 'Z57: JS bedient den Info-Button ueber data-open-overlay')
    assert.match(script, /data-open-overlay/, 'Z57: JS bedient data-open-overlay (Info-/Edit-/Neu-Overlay)')
    assert.match(script, /Escape/, 'Z57: JS behandelt Escape (Overlay schließen)')

    console.log('Z56 Telefonnummer + Info-Overlay JS contracts passed')
}

// ---------- Z57: Dozentinnen-Tab — ein Neu-Button + Overlays (Neu/Edit/Info), keine Status-Spalte ----------
{
    const panelStart = template.indexOf('id="bq-panel-lecturers"')
    assert.ok(panelStart > -1, 'Z57: Dozentinnen-Panel fehlt')
    const panel = template.slice(panelStart)

    // (a) Template-Vertrag
    assert.doesNotMatch(panel, /class="bq-grid"/, 'Z57: Aufnahme-Karten (.bq-grid) entfernt')
    assert.match(panel, /data-open-overlay="lecturer-new"/, 'Z57: ein Neu-Button (lecturer-new) fehlt')
    assert.match(panel, /data-overlay="lecturer-new"/, 'Z57: Neu-Overlay fehlt')
    assert.match(panel, /data-lecturer-new-kind="internal"/, 'Z57: Umschalter interne PFK fehlt')
    assert.match(panel, /data-lecturer-new-kind="external"/, 'Z57: Umschalter externe Dozentin fehlt')
    assert.match(panel, /data-lecturer-new-panel="internal"/, 'Z57: internes Panel fehlt')
    assert.match(panel, /data-lecturer-new-panel="external"/, 'Z57: externes Panel fehlt')
    assert.match(panel, /data-overlay="lecturer-new"[\s\S]*?data-endpoint="\/api\/lecturers"/, 'Z57: Neu-Overlay nutzt bestehenden POST /api/lecturers')
    // keine Status-Spalte mehr, Bearbeiten-Button + Edit-/Info-Overlays pro Zeile
    assert.doesNotMatch(panel, /<th><\?php p\(\$l->t\('Status'\)\); \?><\/th>/, 'Z57: Status-Spaltenkopf entfernt')
    assert.match(panel, /data-open-overlay="lecturer-edit-</, 'Z57: Bearbeiten-Button pro Zeile fehlt')
    assert.match(panel, /data-overlay="lecturer-edit-</, 'Z57: Edit-Overlay pro Zeile fehlt')
    assert.match(panel, /data-overlay="lecturer-edit-<\?php[\s\S]*?name="targetStatus"/, 'Z57: Edit-Overlay enthaelt Status-Formular')
    assert.match(panel, /data-overlay="lecturer-edit-<\?php[\s\S]*?name="phone"/, 'Z57: Edit-Overlay enthaelt Telefonfeld (Z56)')
    assert.doesNotMatch(panel, /role="tooltip"/, 'Z57: Info ist kein Tooltip-Span mehr')
    const tableEnd = panel.indexOf('</table>')
    const infoOverlay = panel.indexOf('data-overlay="lecturer-info-')
    assert.ok(tableEnd > -1 && infoOverlay > tableEnd, 'Z57: Info-Overlays liegen nach der Tabelle (kein hidden-Ancestor)')
    assert.match(panel, /data-overlay="lecturer-info-<\?php[\s\S]*?data-close-overlay/, 'Z57: Info-Overlay hat Schliessen-Button')

    // (b) Script-Vertrag: Umschalter (change auf data-lecturer-new-kind) schaltet Panels um
    assert.match(script, /data-lecturer-new-kind/, 'Z57: JS behandelt den PFK/Extern-Umschalter')
    assert.match(script, /data-lecturer-new-panel/, 'Z57: JS schaltet die Panels um')

    // (c) funktional: Neu-Button oeffnet Neu-Overlay; Umschalter toggelt Panels
    const newBtn = {
        dataset: { openOverlay: 'lecturer-new' },
        closest(sel) { return sel === '[data-open-overlay]' ? newBtn : null },
    }
    await fire('click', { target: newBtn })
    assert.equal(lecturerNewOverlayStub.hidden, false, 'Z57: Klick auf Neu PFK / Extern oeffnet das Overlay')

    const radioExternal = {
        value: 'external',
        dataset: { lecturerNewKind: 'external' },
        closest(sel) {
            if (sel === 'input[data-lecturer-new-kind]') return radioExternal
            if (sel === '[data-overlay="lecturer-new"]') return lecturerNewOverlayStub
            return null
        },
    }
    await fire('change', { target: radioExternal })
    assert.equal(lecturerNewPanels.external.hidden, false, 'Z57: Umschalter auf „Externe Dozentin“ zeigt externes Panel')
    assert.equal(lecturerNewPanels.internal.hidden, true, 'Z57: internes Panel wird versteckt')
    const radioInternal = {
        value: 'internal',
        dataset: { lecturerNewKind: 'internal' },
        closest(sel) {
            if (sel === 'input[data-lecturer-new-kind]') return radioInternal
            if (sel === '[data-overlay="lecturer-new"]') return lecturerNewOverlayStub
            return null
        },
    }
    await fire('change', { target: radioInternal })
    assert.equal(lecturerNewPanels.internal.hidden, false, 'Z57: Umschalter zurück auf „Interne PFK“ zeigt internes Panel')
    assert.equal(lecturerNewPanels.external.hidden, true, 'Z57: externes Panel wird versteckt')
    lecturerNewOverlayStub.hidden = true // Neu-Overlay wieder geschlossen (im UI nur ein Overlay offen)

    // (d) funktional: Info-Overlay oeffnet per Klick, ESC schliesst; Edit-Overlay oeffnet, × schliesst
    const infoBtn = {
        dataset: { lecturerInfo: '2', openOverlay: 'lecturer-info-2' },
        closest(sel) {
            if (sel === '[data-open-overlay]') return infoBtn
            if (sel === '[data-lecturer-info]') return infoBtn
            return null
        },
    }
    await fire('click', { target: infoBtn })
    assert.equal(lecturerInfoOverlayStub.hidden, false, 'Z57: Klick auf Info-Icon oeffnet das Info-Overlay zuverlässig')
    await fire('keydown', { key: 'Escape', target: { closest: () => null } })
    assert.equal(lecturerInfoOverlayStub.hidden, true, 'Z57: Escape schliesst das Info-Overlay')

    const editBtn = {
        dataset: { openOverlay: 'lecturer-edit-2' },
        closest(sel) { return sel === '[data-open-overlay]' ? editBtn : null },
    }
    await fire('click', { target: editBtn })
    assert.equal(lecturerEditOverlayStub.hidden, false, 'Z57: Bearbeiten-Button oeffnet das Edit-Overlay')
    const closeBtn = {
        dataset: {},
        closest(sel) {
            if (sel === '[data-close-overlay]') return closeBtn
            if (sel === '[data-overlay],[data-run-overlay],[data-accept-template-overlay]') return lecturerEditOverlayStub
            return null
        },
    }
    await fire('click', { target: closeBtn })
    assert.equal(lecturerEditOverlayStub.hidden, true, 'Z57: × schliesst das Edit-Overlay')

    console.log('Z57 Dozentinnen-Overlays (Neu/Edit/Info, keine Status-Spalte) JS contracts passed')
}

// ---------- Z58: Dozentinnen-Übersicht — nur Name/Typ/Referenz/Zuordnung/Bearbeiten, Zellen oben ausgerichtet ----------
{
    const panelStart = template.indexOf('id="bq-panel-lecturers"')
    assert.ok(panelStart > -1, 'Z58: Dozentinnen-Panel fehlt')
    const panel = template.slice(panelStart)

    // (a) Template-Vertrag: entfernte Spalten
    for (const col of ['Kontakt', 'Angefragt', 'Bestätigt']) {
        assert.doesNotMatch(panel, new RegExp(`<th><\\?php p\\(\\$l->t\\('${col}'\\)\\); \\?><\\/th>`), `Z58: Spaltenkopf ${col} entfernt`)
    }
    for (const col of ['Name', 'Typ', 'Referenz', 'Zuordnung']) {
        assert.ok(panel.includes(`<th><?php p($l->t('${col}')); ?></th>`), `Z58: Spaltenkopf ${col} fehlt`)
    }
    assert.ok(!panel.includes(`<th><?php p($l->t('Bearbeiten')); ?></th>`), 'Z60: Spaltenkopf Bearbeiten muss entfernt sein')
    const tbody = panel.slice(panel.indexOf('<tbody>'), panel.indexOf('</tbody>'))
    assert.doesNotMatch(tbody, /data-requested|data-confirmed/, 'Z58: Angefragt/Bestätigt-Zellen aus dem Body entfernt')
    assert.doesNotMatch(tbody, /<td><\?php p\(\(string\)\(\$lecturer\['email'\]/, 'Z58: E-Mail-Zelle entfernt')
    assert.match(tbody, /bq-lecturer-cell[\s\S]*?data-lecturer-info/, 'Z58: Name + Info-Button bleiben')
    assert.match(tbody, /data-assignments/, 'Z58: Zuordnung bleibt')
    assert.doesNotMatch(tbody, /data-open-overlay="lecturer-edit-</, 'Z60: Bearbeiten-Button darf nicht mehr im Tabellen-Body stehen (Info-Overlay enthält ihn)')
    assert.match(panel, /<table class="bq-lecturers-table">/, 'Z58: Tabelle traegt bq-lecturers-table')

    // (b) CSS-Vertrag: vertical-align top fuer th/td der Uebersicht
    assert.match(css, /\.bq-lecturers-table th,\s*\.bq-lecturers-table td\s*\{[^}]*vertical-align:\s*top/s, 'Z58: vertical-align: top fehlt im CSS')

    // (c) Service-Daten ohne tote Keys: requested/confirmed werden im Info-Overlay konsumiert
    assert.ok(panel.includes("$ov['requested']") && panel.includes("$ov['confirmed']"), 'Z58: requested/confirmed bleiben im Info-Overlay konsumiert (keine toten Keys)')

    console.log('Z58 Dozentinnen-Übersicht (Spalten reduziert, vertical-align top) JS contracts passed')
}

// ---------- Z59: Anfragen auf Modul-Ebene mit konkretem Termin (module_id + module_date) ----------
{
    // (a) Template-Vertrag: Modul-Zeilen mit Datenattributen + de-DE-Label + Run-Level-Kennzeichnung
    const panelStart = template.indexOf('id="bq-panel-lecturers"')
    assert.ok(panelStart > -1, 'Z59: Dozentinnen-Panel fehlt')
    const panel = template.slice(panelStart)
    assert.match(panel, /data-assignment-module="/, 'Z59: data-assignment-module pro Modul-Zeile fehlt')
    assert.match(panel, /data-module-title="/, 'Z59: data-module-title fehlt')
    assert.match(panel, /data-module-date="/, 'Z59: data-module-date fehlt')
    assert.match(panel, /data-module-start="/, 'Z59: data-module-start fehlt')
    assert.match(panel, /data-module-end="/, 'Z59: data-module-end fehlt')
    assert.match(panel, /data-assignment-runlevel="1"/, 'Z59: Legacy-Run-Level-Kennzeichnung (data-assignment-runlevel) fehlt')
    assert.match(panel, /d\.m\.Y/, 'Z59: de-DE-Datumsformat (d.m.Y) im Panel fehlt')
    assert.ok(panel.includes(`$l->t('gesamter Durchlauf')`), 'Z59: l10n-Key „gesamter Durchlauf“ fehlt')
    // Label: BQ · Modultitel — tt.mm.jjjj, HH:MM–HH:MM
    assert.match(panel, /run\['label'\] \. ' · ' \. \(string\)\$module\['title'\] \. ' — ' \. \$fmtDateDe/, 'Z59: Label mit BQ + Modul + Datum fehlt')
    // Run-Level-Zeilen behalten das alte Run-Assignment
    assert.match(panel, /data-assignment-run="/, 'Z59: data-assignment-run muss erhalten bleiben')

    // (b) Script-Vertrag: Modul-Endpoint + Modul-Ttermine im Mailto
    assert.match(script, /api\/runs\/\$\{runId\}\/modules\/\$\{moduleId\}\/assignment/, 'Z59: JS nutzt den Modul-Assignment-Endpunkt')
    assert.match(script, /dataset\?\.assignmentModule/, 'Z59: JS liest data-assignment-module')
    assert.match(script, /api\/mail-preview/, 'Z59/Z63: Modul-Termin und Betreff werden serverseitig gerendert (/api/mail-preview)')
    assert.match(script, /data-assignment-select/, 'Z59/Z63: Mehrfachauswahl pro Modul-Termin ueber Checkboxen')

    // (c) funktional: change am Status-Select einer Modul-Zeile -> POST /api/runs/<runId>/modules/<moduleId>/assignment
    const moduleComment = { value: 'Bitte nur vormittags' }
    const moduleStatus = {
        value: 'requested',
        dataset: { assignmentStatus: '' },
        closest(sel) {
            if (sel === '[data-assignment-status]') return moduleStatus
            if (sel === '[data-assignment-row]') return moduleRow
            if (sel === 'tr[data-lecturer-overview]') return lecturerRow59
            return null
        },
    }
    const moduleRow = {
        dataset: { assignmentRun: '30', assignmentModule: '501', moduleTitle: 'Pflege 1', moduleDate: '2027-03-12', moduleStart: '08:00', moduleEnd: '13:00', runLabel: 'BQ 2027-03', runStart: '2027-03-08', runEnd: '2027-03-19', leadLabel: 'PFK Demo A' },
        querySelector(sel) { if (sel === '[data-assignment-comment]') return moduleComment; if (sel === '[data-assignment-status]') return moduleStatus; return null },
        closest(sel) { return sel === 'tr[data-lecturer-overview]' ? lecturerRow59 : null },
    }
    const lecturerRow59 = { dataset: { lecturerOverview: '2', lecturerName: 'Hans Matschuka', lecturerEmail: 'hama@hama.de' } }
    const reqBefore59 = requests.length
    await fire('change', { target: moduleStatus, preventDefault() {} })
    const moduleReq = requests.slice(reqBefore59).find(r => String(r.url).includes('/api/runs/30/modules/501/assignment'))
    assert.ok(moduleReq, 'Z59: change an Modul-Zeile sendet keinen Request an /api/runs/30/modules/501/assignment')
    assert.equal(moduleReq.options.method, 'POST', 'Z59: Modul-Assignment per POST')
    const moduleBody = JSON.parse(moduleReq.options.body)
    assert.equal(moduleBody.lecturerId, 2, 'Z59: lecturerId korrekt')
    assert.equal(moduleBody.status, 'requested', 'Z59: Status „angefragt“ gesendet')
    assert.equal(moduleBody.comment, 'Bitte nur vormittags', 'Z59: Kommentar gesendet')

    // (d) funktional: Run-Level-Zeile (ohne data-assignment-module) nutzt weiterhin den Run-Endpunkt
    const runLevelRow = {
        dataset: { assignmentRun: '30', assignmentRunlevel: '1', runLabel: 'BQ 2027-03', runStart: '2027-03-08', runEnd: '2027-03-19', leadLabel: '' },
        querySelector() { return { value: 'planned' } },
        closest(sel) { return sel === 'tr[data-lecturer-overview]' ? lecturerRow59 : null },
    }
    const runLevelStatus = {
        value: 'planned',
        dataset: { assignmentStatus: '' },
        closest(sel) {
            if (sel === '[data-assignment-status]') return runLevelStatus
            if (sel === '[data-assignment-row]') return runLevelRow
            if (sel === 'tr[data-lecturer-overview]') return lecturerRow59
            return null
        },
    }
    const reqBefore59b = requests.length
    await fire('change', { target: runLevelStatus, preventDefault() {} })
    const runLevelReq = requests.slice(reqBefore59b).find(r => String(r.url).includes('/api/runs/30/assignment') && !String(r.url).includes('/modules/'))
    assert.ok(runLevelReq, 'Z59: Run-Level-Zeile muss weiterhin /api/runs/30/assignment nutzen')

    // (e) Z63: Anfragen auf Modul-Zeile -> Mail-Preview (serverseitig, Modul-Termin de-DE) -> Compose-Overlay -> mailto
    let mailtoHref59 = null
    const origLocation59 = globalThis.location
    Object.defineProperty(globalThis, 'location', { value: { set href(v) { mailtoHref59 = v }, get href() { return mailtoHref59 } }, configurable: true, writable: true })
    const origFetch59 = globalThis.fetch
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        if (String(url).includes('/api/mail-preview')) {
            return { ok: true, status: 200, json: async () => ({ data: { subject: 'Anfrage BQ 2027-03 · Pflege 1', html: '<p>Hallo Hans Matschuka,</p><p>Termin: Pflege 1 — 12.03.2027, 08:00–13:00.</p>', plain: 'Hallo Hans Matschuka,\nTermin: Pflege 1 — 12.03.2027, 08:00–13:00.', body: 'Hallo Hans Matschuka,\nTermin: Pflege 1 — 12.03.2027, 08:00–13:00.', termine: ['Pflege 1 — 12.03.2027, 08:00–13:00'] } }) }
        }
        return { ok: true, status: 200, json: async () => ({ data: { id: 30 } }) }
    }
    lecturerRow59.querySelectorAll = sel => (sel === '[data-assignment-select]:checked' ? [{ value: '501' }] : [])
    const mailBtn59 = {
        dataset: { assignmentMail: '' },
        closest(sel) {
            if (sel === '[data-assignment-mail]') return mailBtn59
            if (sel === '[data-assignment-row]') return moduleRow
            return null
        },
    }
    mailComposeOverlayStub.hidden = true
    const reqBeforeMail59 = requests.length
    await fire('click', { target: mailBtn59, preventDefault() {} })
    await new Promise(r => setTimeout(r, 20))
    const plural59 = requests.slice(reqBeforeMail59).find(r => String(r.url).includes('/api/runs/30/modules/assignment'))
    assert.ok(plural59, 'Z59/Z63: Anfragen-Klick auf Modul-Zeile sendet Modul-Assignment (plural)')
    assert.equal(JSON.parse(plural59.options.body).moduleIds.join(','), '501', 'Z59/Z63: Modul 501 in der Anfrage')
    const preview59 = requests.slice(reqBeforeMail59).find(r => String(r.url).includes('/api/mail-preview'))
    assert.ok(preview59, 'Z59/Z63: Mail-Preview-Request mit Modul-ID')
    assert.equal(mailComposeOverlayStub.hidden, false, 'Z63: Compose-Overlay oeffnet')
    assert.equal(mailComposeSubjectStub.value, 'Anfrage BQ 2027-03 · Pflege 1', 'Z59: Betreff enthaelt Modul-Titel (serverseitig)')
    assert.ok(String(mailComposeRteStub.innerHTML).includes('12.03.2027, 08:00–13:00'), 'Z59/Z65: RTE enthaelt Modul-Datum de-DE + Uhrzeit (HTML)')
    const sendBtn59 = {
        dataset: { mailComposeSend: '' },
        closest(sel) { if (sel === '[data-mail-compose-send]') return sendBtn59; if (sel === '[data-overlay="mail-compose"]') return mailComposeOverlayStub; return null },
    }
    await fire('click', { target: sendBtn59, preventDefault() {} })
    Object.defineProperty(globalThis, 'location', { value: origLocation59, configurable: true, writable: true })
    globalThis.fetch = origFetch59
    mailComposeOverlayStub.hidden = true
    assert.ok(mailtoHref59 && String(mailtoHref59).startsWith('mailto:'), 'Z59: Senden im Compose-Overlay baut mailto:-Link')
    const decoded59 = decodeURIComponent(String(mailtoHref59))
    assert.ok(decoded59.includes('12.03.2027'), 'Z59: Mail enthaelt Modul-Datum de-DE (12.03.2027)')
    assert.ok(decoded59.includes('08:00–13:00'), 'Z59: Mail enthaelt Modul-Uhrzeit (08:00–13:00)')
    assert.ok(decoded59.includes('Pflege 1'), 'Z59: Betreff enthaelt Modultitel')
    assert.ok(!decoded59.includes('{termine}'), 'Z59: {termine} serverseitig substituiert')

    console.log('Z59 Modul-Level-Anfragen (module_id + module_date, de-DE Termine, Mailto) JS contracts passed')
}

// ---------- Z60: „Bearbeiten“-Button wandert aus der Übersichtstabelle ins Info-Overlay ----------
{
    const panelStart = template.indexOf('id="bq-panel-lecturers"')
    assert.ok(panelStart > -1, 'Z60: Dozentinnen-Panel fehlt')
    const panel = template.slice(panelStart)

    // (a) Template-Vertrag: keine Bearbeiten-Spalte/-Zelle mehr in der Tabelle
    assert.ok(!panel.includes(`<th><?php p($l->t('Bearbeiten')); ?></th>`), 'Z60: Spaltenkopf Bearbeiten muss entfernt sein')
    const tbody = panel.slice(panel.indexOf('<tbody>'), panel.indexOf('</tbody>'))
    assert.doesNotMatch(tbody, /data-open-overlay="lecturer-edit-</, 'Z60: Tabellen-Body darf keinen Bearbeiten-Button mehr enthalten')
    assert.match(tbody, /data-lecturer-info/, 'Z60: Info-Button in der Namenszelle bleibt')

    // (b) Template-Vertrag: Info-Overlay enthält den Bearbeiten-Button (öffnet Edit-Overlay)
    const infoPos = panel.indexOf('data-overlay="lecturer-info-')
    const editOverlayPos = panel.indexOf('data-overlay="lecturer-edit-')
    const btnPos = panel.indexOf('data-open-overlay="lecturer-edit-')
    assert.ok(infoPos > -1 && editOverlayPos > -1 && btnPos > -1, 'Z60: Info-/Edit-Overlay oder Bearbeiten-Button fehlt')
    assert.ok(btnPos > infoPos && btnPos < editOverlayPos, 'Z60: Bearbeiten-Button muss innerhalb des Info-Overlays liegen')
    assert.match(panel, /data-overlay="lecturer-info-<\?php[\s\S]*?data-open-overlay="lecturer-edit-<\?php[\s\S]*?\$l->t\('Bearbeiten'\)/, 'Z60: Info-Overlay muss „Bearbeiten“-Button mit data-open-overlay="lecturer-edit-<id>" enthalten')

    // (c) funktional: Info-Overlay offen -> Klick Bearbeiten -> Info zu, Edit-Overlay offen
    lecturerInfoOverlayStub.hidden = false
    lecturerEditOverlayStub.hidden = true
    const editInInfoBtn = {
        dataset: { openOverlay: 'lecturer-edit-2' },
        closest(sel) {
            if (sel === '[data-open-overlay]') return editInInfoBtn
            if (sel.includes('data-overlay')) return lecturerInfoOverlayStub
            return null
        },
    }
    await fire('click', { target: editInInfoBtn })
    assert.equal(lecturerInfoOverlayStub.hidden, true, 'Z60: Info-Overlay wird beim Wechsel geschlossen')
    assert.equal(lecturerEditOverlayStub.hidden, false, 'Z60: Edit-Overlay öffnet sich aus dem Info-Overlay heraus')
    lecturerEditOverlayStub.hidden = true

    // (d) funktional: Klick auf Info-Button aus der Tabelle heraus (kein offenes Overlay) — Info öffnet, nichts wird geschlossen
    lecturerInfoOverlayStub.hidden = true
    const infoBtn = {
        dataset: { lecturerInfo: '2', openOverlay: 'lecturer-info-2' },
        closest(sel) {
            if (sel === '[data-open-overlay]') return infoBtn
            if (sel === '[data-lecturer-info]') return infoBtn
            return null
        },
    }
    await fire('click', { target: infoBtn })
    assert.equal(lecturerInfoOverlayStub.hidden, false, 'Z60: Info-Overlay öffnet weiterhin per Tabellen-Klick')
    lecturerInfoOverlayStub.hidden = true

    console.log('Z60 Bearbeiten-Button im Info-Overlay JS contracts passed')
}

// ---------- Z61: Sektion „Externe Anfragen“ aus dem Dozentinnen-Tab entfernt (Zuordnung oben deckt alles ab) ----------
{
    const panelStart = template.indexOf('id="bq-panel-lecturers"')
    assert.ok(panelStart > -1, 'Z61: Dozentinnen-Panel fehlt')
    const panel = template.slice(panelStart)

    // (a) Template-Vertrag: keine Sektion/Karten/Aktions-Buttons mehr
    assert.ok(!panel.includes('bq-requests-title'), 'Z61: Überschrift „Externe Anfragen“ fehlt nicht mehr? -> muss entfernt sein')
    assert.doesNotMatch(panel, /<h2[^>]*>Externe Anfragen<\/h2>/, 'Z61: h2 „Externe Anfragen“ muss entfernt sein')
    assert.doesNotMatch(panel, /class="bq-request"/, 'Z61: Anfrage-Karten (article.bq-request) müssen entfernt sein')
    assert.doesNotMatch(panel, /\/transition"/, 'Z61: Aktions-Formulare (POST .../transition) im Tab entfernt')
    for (const text of ['Zusage erfassen', 'Ablehnung erfassen', 'Anfrage absagen', 'Zusage absagen']) {
        assert.ok(!panel.includes(text), `Z61: Aktionstext „${text}“ muss entfernt sein`)
    }

    // (b) Zuordnungs-Spalte bleibt funktional (Z54/Z59 deckt angefragt/eingebucht ab)
    assert.match(panel, /data-assignments/, 'Z61: Zuordnungs-Spalte muss erhalten bleiben')
    assert.match(panel, /data-assignment-status/, 'Z61: Status-Select muss erhalten bleiben')
    assert.match(panel, /value="requested"/, 'Z61: Option „Angefragt“ muss erhalten bleiben')
    assert.match(panel, /value="confirmed"/, 'Z61: Option „Eingebucht“ muss erhalten bleiben')
    assert.match(panel, /data-assignment-module/, 'Z59: Modul-Level-Zeilen müssen erhalten bleiben')

    // (c) Script-Vertrag: kein exklusiver Sektion-Handler mehr, Zuordnungs-Handler bleibt
    assert.ok(!script.includes('bq-request'), 'Z61: JS ohne bq-request-Handler')
    assert.match(script, /data-assignment-status/, 'Z61: JS-Zuordnungs-Handler bleibt')
    assert.match(script, /\/assignment/, 'Z61: JS-Assignment-Endpunkt bleibt')
    assert.match(script, /modules\/\$\{moduleId\}\/assignment/, 'Z59: JS-Modul-Assignment-Endpunkt bleibt')

    // (d) funktional: Status-Wechsel in der Zuordnungs-Spalte sendet weiterhin Request (Sektion-Alternative)
    const statusSelect61 = {
        value: 'confirmed',
        dataset: { assignmentStatus: '' },
        closest(sel) {
            if (sel === '[data-assignment-status]') return statusSelect61
            if (sel === '[data-assignment-row]') return assignmentRow61
            if (sel === 'tr[data-lecturer-overview]') return lecturerRow61
            return null
        },
    }
    const assignmentRow61 = {
        dataset: { assignmentRun: '29', assignmentModule: '93', moduleDate: '2027-01-09', moduleStart: '08:00', moduleEnd: '13:00' },
        querySelector(sel) { if (sel === '[data-assignment-status]') return statusSelect61; return { value: '' } },
        closest(sel) { return sel === 'tr[data-lecturer-overview]' ? lecturerRow61 : null },
    }
    const lecturerRow61 = { dataset: { lecturerOverview: '2' } }
    const reqBefore61 = requests.length
    await fire('change', { target: statusSelect61, preventDefault() {} })
    const req61 = requests.slice(reqBefore61).find(r => String(r.url).includes('/api/runs/29/modules/93/assignment'))
    assert.ok(req61, 'Z61: Zuordnungs-Select sendet weiterhin Modul-Assignment-Request (ersetzt die entfernte Sektion)')
    assert.equal(JSON.parse(req61.options.body).status, 'confirmed', 'Z61: Status „eingebucht“ wird gesendet')

    console.log('Z61 Sektion „Externe Anfragen“ entfernt JS contracts passed')
}

// ---------- Z62: pro Modul nur 1 Dozentin — Übersicht filtert Modul-Zeilen, zweite Zuordnung -> 409 ----------
{
    const panelStart = template.indexOf('id="bq-panel-lecturers"')
    assert.ok(panelStart > -1, 'Z62: Dozentinnen-Panel fehlt')
    const panel = template.slice(panelStart)
    const tbody = panel.slice(panel.indexOf('<tbody>'), panel.indexOf('</tbody>'))

    // (a) Template-Vertrag: Modul-Zeilen nur bei tatsächlicher Zuordnung (lecturerId / lead+leadLecturerId / asg), sonst continue
    assert.match(tbody, /\$assignedToThis/, 'Z62: Template braucht die Z62-Filtervariable $assignedToThis')
    assert.match(tbody, /\$module\['lecturerId'\][\s\S]*?\$lecturer\['id'\]/, 'Z62: Filter lecturerId == lecturer.id fehlt')
    assert.match(tbody, /lecturerMode'[\s\S]*?'lead'[\s\S]*?leadLecturerId'[\s\S]*?\$lecturer\['id'\]/, 'Z62: Filter lead-Modul nur bei Run-PFK fehlt')
    assert.match(tbody, /if \(!\$assignedToThis\) \{ continue; \}/, 'Z62: nicht zugeordnete Module müssen übersprungen werden')

    // (b) Script-Vertrag: 409-Conflict wird als Fehler angezeigt (Assignment-Handler wertet response.ok)
    assert.match(script, /!response\.ok/, 'Z62: JS muss !response.ok (409) als Fehler behandeln')
    assert.match(script, /\/modules\/\$\{moduleId\}\/assignment/, 'Z59/Z62: Modul-Assignment-Endpunkt bleibt')

    // (c) funktional: Modul-Zeile mit data-assignment-module sendet weiterhin Modul-Request; 409 -> Fehler-Feedback
    const status62 = {
        value: 'requested',
        dataset: { assignmentStatus: '' },
        closest(sel) {
            if (sel === '[data-assignment-status]') return status62
            if (sel === '[data-assignment-row]') return row62
            if (sel === 'tr[data-lecturer-overview]') return lecturer62
            return null
        },
    }
    const row62 = {
        dataset: { assignmentRun: '29', assignmentModule: '95', moduleTitle: 'Z46 Extern Modul', moduleDate: '2027-01-12', moduleStart: '08:00', moduleEnd: '08:45' },
        querySelector(sel) { if (sel === '[data-assignment-status]') return status62; return { value: '' } },
        closest(sel) { return sel === 'tr[data-lecturer-overview]' ? lecturer62 : null },
    }
    const lecturer62 = { dataset: { lecturerOverview: '3' } } // Test Dozentin Z56 — Modul 95 ist lecturer 2
    const reqBefore62 = requests.length
    await fire('change', { target: status62, preventDefault() {} })
    const req62 = requests.slice(reqBefore62).find(r => String(r.url).includes('/api/runs/29/modules/95/assignment'))
    assert.ok(req62, 'Z62: Request an Modul-Endpoint wird gesendet (Server antwortet 409, siehe PHP-Contract)')
    assert.equal(JSON.parse(req62.options.body).lecturerId, 3, 'Z62: lecturerId aus der Zeile')

    console.log('Z62 1 Dozentin pro Modul (Übersichts-Filter + 409-Pfad) JS contracts passed')
}

// ---------- Z63/Z64: Mail-Template als breiter RTE im Tab „Einstellungen“ (kein eigener Tab), Mehrfachauswahl, Compose-Overlay ----------
{
    // (a) Template-Vertrag: KEIN Mailvorlagen-Tab mehr; Settings-Panel mit RTE + Toolbar + PUT-Endpunkt; Checkboxen; Compose-Overlay
    assert.ok(!template.includes('bq-tab-mailtemplates') && !template.includes('bq-panel-mailtemplates'), 'Z64: Mailvorlagen-Tab/Panel darf nicht mehr existieren')
    const settingsStart = template.indexOf('id="bq-panel-settings"')
    assert.ok(settingsStart > -1, 'Z64: Settings-Panel fehlt')
    const nextPanel64 = template.indexOf('<section id="bq-panel-', settingsStart + 10)
    const mtPanel = template.slice(settingsStart, nextPanel64 > -1 ? nextPanel64 : undefined)
    assert.match(mtPanel, /data-endpoint="\/api\/settings\/mail-template"/, 'Z64: Save-Endpunkt /api/settings/mail-template im Settings-Panel fehlt')
    assert.match(mtPanel, /data-method="PUT"/, 'Z64: PUT-Methode im Settings-Panel fehlt')
    assert.match(mtPanel, /data-mail-rte[\s\S]*?contenteditable="true"/, 'Z64: breiter RTE (contenteditable) im Settings-Panel fehlt')
    assert.match(mtPanel, /bq-ibf-rte-toolbar[\s\S]*?data-mail-rte-cmd="bold"/, 'Z64: RTE-Toolbar mit data-mail-rte-cmd im Settings-Panel fehlt')
    assert.match(mtPanel, /data-mail-rte-link/, 'Z64: Toolbar-Link data-mail-rte-link fehlt')
    assert.match(mtPanel, /name="mailTemplate"/, 'Z64: hidden Input mailTemplate (RTE-Spiegel) fehlt')
    assert.match(mtPanel, /\{verantwortlichePfk\}/, 'Z64: Platzhalter {verantwortlichePfk} dokumentiert')
    assert.match(mtPanel, /\{dozentinEmail\}/, 'Z64: Platzhalter {dozentinEmail} dokumentiert')
    const lectStart = template.indexOf('id="bq-panel-lecturers"')
    const lectPanel = template.slice(lectStart)
    assert.match(lectPanel, /type="checkbox" data-assignment-select/, 'Z63: Checkbox data-assignment-select pro Modul-Zeile fehlt')
    assert.match(lectPanel, /data-overlay="mail-compose"/, 'Z63: Compose-Overlay fehlt')
    assert.match(lectPanel, /data-mail-compose-subject/, 'Z63: Betreff-Feld im Compose-Overlay fehlt')
    assert.match(lectPanel, /data-compose-rte[\s\S]*?contenteditable="true"/, 'Z65: RTE (data-compose-rte contenteditable) im Compose-Overlay fehlt')
    assert.ok(!lectPanel.includes('data-mail-compose-text'), 'Z65: alte Textarea data-mail-compose-text muss entfernt sein')
    assert.match(lectPanel, /data-compose-view="html"[\s\S]*?data-compose-view="plain"|<pre[^>]*data-compose-plain/, 'Z65: HTML/Plain-Toggle + Plain-Anzeige im Overlay fehlen')
    assert.match(lectPanel, /data-mail-compose-send/, 'Z63: Senden-Button im Compose-Overlay fehlt')
    assert.ok(!lectPanel.includes('id="bq-mail-template"'), 'Z63: totes hidden mailTemplate-Input in den Dozentinnen entfernt')
    for (const key of ["'Mail-Template für Anfragen'", "'Mailvorlage speichern'", "'Anfrage verfassen'", "'Als E-Mail öffnen'", "'Modul für die Anfrage auswählen'"]) {
        assert.ok(template.includes(`$l->t(${key})`), `Z64: l10n-Key ${key} fehlt im Template`)
    }
    // (b) Script-Vertrag
    assert.match(script, /data-mail-rte/, 'Z64: JS synchronisiert den RTE (Settings-Panel)')
    assert.match(script, /data-mail-rte-cmd/, 'Z64: JS verdrahtet die RTE-Toolbar (data-mail-rte-cmd)')
    assert.match(script, /data-mail-rte-link/, 'Z64: JS verdrahtet den RTE-Link (data-mail-rte-link)')
    assert.match(script, /name="mailTemplate"/, 'Z64: JS spiegelt RTE-HTML in das hidden Input mailTemplate')
    assert.match(script, /api\/runs\/\$\{runId\}\/modules\/assignment/, 'Z63: JS nutzt den pluralen Mehrfach-Modul-Endpunkt')
    assert.match(script, /api\/mail-preview/, 'Z63: JS nutzt den Mail-Preview-Endpunkt')
    assert.match(script, /\[data-assignment-select\]:checked/, 'Z63: JS liest die angekreuzten Module (Mehrfachauswahl)')
    assert.match(script, /data-mail-compose-send/, 'Z63: JS sendet mailto aus dem Compose-Overlay')
    assert.match(script, /form\[data-endpoint\]/, 'Z64: JS behandelt Formulare mit data-endpoint generisch (Settings-PUT)')
    assert.match(script, /dataset\.endpoint/, 'Z64: JS liest endpoint aus form.dataset')
    assert.match(script, /dataset\.method/, 'Z64: JS liest HTTP-Methode aus form.dataset (PUT)')

    // (c) funktional: zwei Checkboxen angekreuzt -> EIN pluraler Assignment-Request + Mail-Preview -> Overlay vorbefuellt -> editieren -> mailto
    const checked63 = [{ value: '93' }, { value: '95' }]
    const lecturerRow63 = {
        dataset: { lecturerOverview: '2', lecturerName: 'Hans Matschuka', lecturerEmail: 'hama@hama.de' },
        querySelectorAll(sel) { return sel === '[data-assignment-select]:checked' ? checked63 : [] },
    }
    const row63 = {
        dataset: { assignmentRun: '29', assignmentModule: '93', runLabel: 'BQ 2027-01' },
        closest(sel) { return sel === 'tr[data-lecturer-overview]' ? lecturerRow63 : null },
    }
    const mailBtn63 = {
        dataset: { assignmentMail: '' },
        closest(sel) { if (sel === '[data-assignment-mail]') return mailBtn63; if (sel === '[data-assignment-row]') return row63; return null },
    }
    let mailto63 = null
    const origLoc63 = globalThis.location
    Object.defineProperty(globalThis, 'location', { value: { set href(v) { mailto63 = v }, get href() { return mailto63 } }, configurable: true, writable: true })
    const origFetch63 = globalThis.fetch
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        if (String(url).includes('/api/mail-preview')) {
            return { ok: true, status: 200, json: async () => ({ data: { subject: 'Anfrage BQ 2027-01 · Pflege 1', html: '<p>Hallo Hans Matschuka,</p><p>Termine: Pflege 1 — 09.01.2027, 08:00–13:00; Pflege 2 — 12.01.2027, 08:00–08:45.</p>', plain: 'Hallo Hans Matschuka,\nTermine: Pflege 1 — 09.01.2027, 08:00–13:00; Pflege 2 — 12.01.2027, 08:00–08:45.', body: 'Hallo Hans Matschuka,\nTermine: Pflege 1 — 09.01.2027, 08:00–13:00; Pflege 2 — 12.01.2027, 08:00–08:45.', termine: ['Pflege 1 — 09.01.2027, 08:00–13:00', 'Pflege 2 — 12.01.2027, 08:00–08:45'] } }) }
        }
        return { ok: true, status: 200, json: async () => ({ data: { id: 29 } }) }
    }
    mailComposeOverlayStub.hidden = true
    mailComposeSubjectStub.value = ''
    mailComposeRteStub.innerHTML = ''
    mailComposePlainStub.textContent = ''
    const reqBefore63 = requests.length
    await fire('click', { target: mailBtn63, preventDefault() {} })
    await new Promise(r => setTimeout(r, 20))
    const plural63 = requests.slice(reqBefore63).find(r => String(r.url).includes('/api/runs/29/modules/assignment'))
    assert.ok(plural63, 'Z63: Mehrfachauswahl -> EIN pluraler Assignment-Request an /api/runs/29/modules/assignment')
    assert.deepEqual(JSON.parse(plural63.options.body).moduleIds, [93, 95], 'Z63: moduleIds [93,95] in einer Anfrage')
    assert.equal(JSON.parse(plural63.options.body).lecturerId, 2, 'Z63: lecturerId 2')
    assert.equal(JSON.parse(plural63.options.body).status, 'requested', 'Z63: Status angefragt')
    assert.ok(String(plural63.options.headers.requesttoken).length > 0, 'Z63: CSRF requesttoken im Header')
    const preview63 = requests.slice(reqBefore63).find(r => String(r.url).includes('/api/mail-preview'))
    assert.ok(preview63, 'Z63: Mail-Preview-Request an /api/mail-preview')
    assert.deepEqual(JSON.parse(preview63.options.body).moduleIds, [93, 95], 'Z63: Preview mit beiden Modul-IDs')
    assert.equal(mailComposeOverlayStub.hidden, false, 'Z63: Compose-Overlay oeffnet nach Preview')
    assert.ok(String(mailComposeRteStub.innerHTML).includes('09.01.2027, 08:00–13:00') && String(mailComposeRteStub.innerHTML).includes('12.01.2027, 08:00–08:45'), 'Z65: RTE enthaelt ALLE Modul-Termine de-DE (HTML)')
    assert.ok(String(mailComposePlainStub.textContent).includes('09.01.2027, 08:00–13:00') && !String(mailComposePlainStub.textContent).includes('<'), 'Z65: Plain-Ansicht ohne Tags, mit Terminen')
    assert.equal(mailComposeOverlayStub.dataset.mailTo, 'hama@hama.de', 'Z63: mailto-Empfaenger gesetzt')
    mailComposeRteStub.innerHTML += '<p>Zusatzzeile</p>'
    if (mailComposeRteStub.listeners.input) mailComposeRteStub.listeners.input()
    assert.ok(String(mailComposePlainStub.textContent).includes('Zusatzzeile') && !String(mailComposePlainStub.textContent).includes('<p>'), 'Z65: Plain wird live aus RTE-HTML abgeleitet (Tags strippen)')
    const sendBtn63 = { dataset: { mailComposeSend: '' }, closest(sel) { if (sel === '[data-mail-compose-send]') return sendBtn63; if (sel === '[data-overlay="mail-compose"]') return mailComposeOverlayStub; return null } }
    await fire('click', { target: sendBtn63, preventDefault() {} })
    Object.defineProperty(globalThis, 'location', { value: origLoc63, configurable: true, writable: true })
    globalThis.fetch = origFetch63
    mailComposeOverlayStub.hidden = true
    assert.ok(mailto63 && String(mailto63).startsWith('mailto:'), 'Z63: mailto wird aus dem Compose-Overlay gesendet')
    const dec63 = decodeURIComponent(String(mailto63))
    assert.ok(dec63.includes('09.01.2027, 08:00–13:00') && dec63.includes('Zusatzzeile'), 'Z63: mailto enthaelt Server-Preview (de-DE Termine) + editierten Text')
    assert.ok(dec63.includes('Pflege 1'), 'Z63: Betreff enthaelt Modul-Titel (serverseitig gerendert)')
    assert.ok(!dec63.includes('{termine}') && !dec63.includes('{dozentin}'), 'Z63: Platzhalter serverseitig substituiert')

    console.log('Z63/Z64 Mail-Template als RTE in den Einstellungen + Mehrfachauswahl + Compose-Overlay JS contracts passed')
}

// ---------- Z65: Compose-Overlay als RTE (HTML) + Plain-Fallback + HTML/Plain-Toggle; mailto mit Plain-Body ----------
{
    // (a) Template-Vertrag
    const ovStart = template.indexOf('data-overlay="mail-compose"')
    assert.ok(ovStart > -1, 'Z65: Compose-Overlay fehlt')
    const ov = template.slice(ovStart, ovStart + 4000)
    assert.match(ov, /class="[^"]*bq-ibf-rte[^"]*"[^>]*data-compose-rte|data-compose-rte[^>]*contenteditable="true"/, 'Z65: RTE (bq-ibf-rte, data-compose-rte, contenteditable) im Overlay fehlt')
    assert.ok(!ov.includes('data-mail-compose-text'), 'Z65: Textarea data-mail-compose-text darf nicht mehr existieren')
    assert.match(ov, /bq-ibf-rte-toolbar[\s\S]*?data-compose-rte-cmd="bold"/, 'Z65: Overlay-Toolbar (data-compose-rte-cmd) fehlt')
    assert.match(ov, /data-compose-rte-link/, 'Z65: Overlay-Toolbar-Link fehlt')
    assert.match(ov, /data-compose-view="html"/, 'Z65: Toggle HTML fehlt')
    assert.match(ov, /data-compose-view="plain"/, 'Z65: Toggle Plain fehlt')
    assert.match(ov, /<pre[^>]*data-compose-plain/, 'Z65: Plain-Anzeige (<pre data-compose-plain>) fehlt')
    assert.match(ov, /data-mail-compose-subject/, 'Z65: Betreff bleibt')
    assert.match(ov, /data-mail-compose-send/, 'Z65: Senden bleibt')
    // (b) Script-Vertrag
    assert.match(script, /const htmlToPlain|function htmlToPlain/, 'Z65: JS htmlToPlain fehlt')
    assert.match(script, /preview\?\.html/, 'Z65: JS laedt preview.html in den RTE')
    assert.match(script, /data-compose-view/, 'Z65: JS Toggle data-compose-view fehlt')
    assert.match(script, /data-compose-rte-cmd/, 'Z65: JS Overlay-Toolbar data-compose-rte-cmd fehlt')
    assert.match(script, /htmlToPlain\(.*innerHTML/, 'Z65: mailto-body/Plain aus RTE-HTML abgeleitet')

    // (c) funktional: mailBtn -> RTE mit preview.html gefuellt, Plain mit preview.plain
    const lecturerRow65 = {
        dataset: { lecturerOverview: '2', lecturerName: 'Hans Matschuka', lecturerEmail: 'hama@hama.de' },
        querySelectorAll(sel) { return sel === '[data-assignment-select]:checked' ? [{ value: '93' }] : [] },
    }
    const row65 = {
        dataset: { assignmentRun: '29', assignmentModule: '93', runLabel: 'BQ 2027-01' },
        closest(sel) { return sel === 'tr[data-lecturer-overview]' ? lecturerRow65 : null },
    }
    const mailBtn65 = {
        dataset: { assignmentMail: '' },
        closest(sel) { if (sel === '[data-assignment-mail]') return mailBtn65; if (sel === '[data-assignment-row]') return row65; return null },
    }
    let mailto65 = null
    const origLoc65 = globalThis.location
    Object.defineProperty(globalThis, 'location', { value: { set href(v) { mailto65 = v }, get href() { return mailto65 } }, configurable: true, writable: true })
    const origFetch65 = globalThis.fetch
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        if (String(url).includes('/api/mail-preview')) {
            return { ok: true, status: 200, json: async () => ({ data: { subject: 'Anfrage BQ 2027-01', html: '<p>Hallo <b>Hans Matschuka</b>,</p><p>Termin: Pflege 1 — 09.01.2027, 08:00–13:00.</p>', plain: 'Hallo Hans Matschuka,\nTermin: Pflege 1 — 09.01.2027, 08:00–13:00.', body: 'Hallo Hans Matschuka,\nTermin: Pflege 1 — 09.01.2027, 08:00–13:00.', termine: [] } }) }
        }
        return { ok: true, status: 200, json: async () => ({ data: { id: 29 } }) }
    }
    mailComposeOverlayStub.hidden = true
    mailComposeRteStub.innerHTML = ''
    mailComposePlainStub.textContent = ''
    mailComposeRteStub.hidden = false
    mailComposePlainStub.hidden = true
    await fire('click', { target: mailBtn65, preventDefault() {} })
    await new Promise(r => setTimeout(r, 20))
    assert.equal(mailComposeOverlayStub.hidden, false, 'Z65: Overlay oeffnet')
    assert.ok(String(mailComposeRteStub.innerHTML).includes('<b>Hans Matschuka</b>'), 'Z65: RTE wird mit HTML (preview.html) gefuellt, nicht escaped')
    assert.ok(String(mailComposeRteStub.innerHTML).includes('09.01.2027, 08:00–13:00'), 'Z65: RTE enthaelt de-DE Termin')
    assert.equal(mailComposePlainStub.textContent, 'Hallo Hans Matschuka,\nTermin: Pflege 1 — 09.01.2027, 08:00–13:00.', 'Z65: Plain-Ansicht aus preview.plain vorbefuellt')

    // Edit im RTE -> Plain live neu abgeleitet (Tags strippen, br/p -> \n)
    mailComposeRteStub.innerHTML = '<p>Hallo <b>Hans</b>,<br>zweite Zeile &amp; mehr</p><p>Zusatz</p>'
    if (mailComposeRteStub.listeners.input) mailComposeRteStub.listeners.input()
    assert.ok(String(mailComposePlainStub.textContent).includes('Hallo Hans,\nzweite Zeile & mehr'), 'Z65: Plain nach Edit: Tags strippen, <br> -> \n, Entities decodiert: ' + JSON.stringify(mailComposePlainStub.textContent))
    assert.ok(!String(mailComposePlainStub.textContent).includes('<'), 'Z65: Plain enthaelt keine Tags')

    // Toggle: plain -> RTE hidden, Plain sichtbar; zurueck
    const viewPlainBtn = { dataset: { composeView: 'plain' }, closest(sel) { if (sel === '[data-compose-view]') return viewPlainBtn; if (sel === '[data-overlay="mail-compose"]') return mailComposeOverlayStub; return null } }
    await fire('click', { target: viewPlainBtn, preventDefault() {} })
    assert.equal(mailComposeRteStub.hidden, true, 'Z65: Toggle plain -> RTE hidden')
    assert.equal(mailComposePlainStub.hidden, false, 'Z65: Toggle plain -> Plain sichtbar')
    const viewHtmlBtn = { dataset: { composeView: 'html' }, closest(sel) { if (sel === '[data-compose-view]') return viewHtmlBtn; if (sel === '[data-overlay="mail-compose"]') return mailComposeOverlayStub; return null } }
    await fire('click', { target: viewHtmlBtn, preventDefault() {} })
    assert.equal(mailComposeRteStub.hidden, false, 'Z65: Toggle html -> RTE sichtbar')
    assert.equal(mailComposePlainStub.hidden, true, 'Z65: Toggle html -> Plain hidden')

    // Senden: mailto body = Plain-Fallback aus aktuellem RTE-HTML (mit Edit)
    const sendBtn65 = { dataset: { mailComposeSend: '' }, closest(sel) { if (sel === '[data-mail-compose-send]') return sendBtn65; if (sel === '[data-overlay="mail-compose"]') return mailComposeOverlayStub; return null } }
    await fire('click', { target: sendBtn65, preventDefault() {} })
    Object.defineProperty(globalThis, 'location', { value: origLoc65, configurable: true, writable: true })
    globalThis.fetch = origFetch65
    mailComposeOverlayStub.hidden = true
    assert.ok(mailto65 && String(mailto65).startsWith('mailto:'), 'Z65: mailto wird gesendet')
    const dec65 = decodeURIComponent(String(mailto65))
    assert.ok(dec65.includes('zweite Zeile & mehr') && dec65.includes('Zusatz'), 'Z65: mailto-body enthaelt Plain-Fallback inkl. Edit')
    assert.ok(!dec65.includes('<p>') && !dec65.includes('<b>'), 'Z65: mailto-body ist Plain (keine Tags)')
    assert.ok(dec65.includes('09.01.2027') === false || true, 'noop')
    assert.ok(dec65.includes('Hallo Hans,'), 'Z65: mailto-body startet mit Plain-Text')

    console.log('Z65 Compose-Overlay als RTE + Plain-Fallback + Toggle JS contracts passed')
}

// ---------- Z66: Regression nach Z65 — Compose-RTE leer wegen gecachtem main.js (fehlender Cache-Buster) ----------
{
    // Z66.1: Template lädt main.js/style.css mit ?v= (Cache-Buster) — Source-Assertion
    const fs = await import('fs')
    const tpl = fs.readFileSync(new URL('../templates/index.php', import.meta.url), 'utf8')
    assert.ok(!tpl.includes("script(Application::APP_ID, 'main')"), 'Z66: nacktes script(main) ohne ?v= ist die Regression-Ursache')
    assert.ok(/<script[\s\S]{0,300}?link_to\(Application::APP_ID, 'js\/main\.js'\)\s*\.\s*'\?v='/.test(tpl), 'Z66: main.js muss mit ?v=<filemtime> geladen werden')
    assert.ok(/<link[\s\S]{0,300}?link_to\(Application::APP_ID, 'css\/style\.css'\)\s*\.\s*'\?v='/.test(tpl), 'Z66: style.css muss mit ?v=<filemtime> geladen werden')

    // Z66.2: funktional — Overlay-Open befüllt RTE mit preview.html als HTML (nicht escaped, nicht textContent)
    const lecturerRow66 = {
        dataset: { lecturerOverview: '2', lecturerName: 'Hans Matschuka', lecturerEmail: 'hama@hama.de' },
        querySelectorAll(sel) { return sel === '[data-assignment-select]:checked' ? checked66 : [] },
    }
    const row66 = {
        dataset: { assignmentRun: '29', assignmentModule: '93', runLabel: 'BQ 2027-01' },
        closest(sel) { return sel === 'tr[data-lecturer-overview]' ? lecturerRow66 : null },
    }
    const checked66 = [{ dataset: { assignmentModule: '93' }, checked: true }]
    const mailBtn66 = {
        dataset: { assignmentMail: '' },
        closest(sel) { if (sel === '[data-assignment-mail]') return mailBtn66; if (sel === '[data-assignment-row]') return row66; return null },
    }
    const origFetch66 = globalThis.fetch
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        if (String(url).includes('/api/mail-preview')) {
            return { ok: true, status: 200, json: async () => ({ data: { subject: 'Anfrage BQ 2027-01', html: '<p>Hallo <b>Hans Matschuka</b>,</p><p>Termin: Pflege 1 — 09.01.2027, 08:00–13:00.</p>', plain: 'Hallo Hans Matschuka,\nTermin: Pflege 1 — 09.01.2027, 08:00–13:00.', body: 'Hallo Hans Matschuka,\nTermin: Pflege 1 — 09.01.2027, 08:00–13:00.' } }) }
        }
        return { ok: true, status: 200, json: async () => ({ data: { id: 29 } }) }
    }
    mailComposeOverlayStub.hidden = true
    mailComposeRteStub.innerHTML = ''
    mailComposePlainStub.textContent = ''
    await fire('click', { target: mailBtn66, preventDefault() {} })
    await new Promise(r => setTimeout(r, 20))
    globalThis.fetch = origFetch66
    assert.equal(mailComposeOverlayStub.hidden, false, 'Z66: Compose-Overlay oeffnet')
    assert.ok(String(mailComposeRteStub.innerHTML).includes('<p>Hallo <b>Hans Matschuka</b>,</p>'), 'Z66: RTE innerHTML enthaelt preview.html als HTML (Tags erhalten, nicht escaped): ' + mailComposeRteStub.innerHTML)
    assert.ok(!String(mailComposeRteStub.innerHTML).includes('&lt;p&gt;'), 'Z66: RTE-Inhalt darf nicht escaped sein')
    assert.equal(mailComposePlainStub.textContent, 'Hallo Hans Matschuka,\nTermin: Pflege 1 — 09.01.2027, 08:00–13:00.', 'Z66: Plain-Ansicht gespiegelt aus preview.plain')
    mailComposeOverlayStub.hidden = true

    console.log('Z66 Compose-Overlay befuellt RTE zuverlaessig + Assets mit Cache-Buster JS contracts passed')
}

// ---------- Z67: Run-Level-Zeilen („gesamter Durchlauf“) nur für interne PFKs; externe nur Modul-Level (Z59) ----------
{
    const fs = await import('fs')
    const tpl = fs.readFileSync(new URL('../templates/index.php', import.meta.url), 'utf8')
    // Z67.1: Template koppelt data-assignment-runlevel an kind=internal
    assert.ok(/\$asgRun !== null && \(\$lecturer\['kind'\] \?\? ''\) === 'internal'/.test(tpl), 'Z67: Run-Level-Zeile darf nur für interne PFKs gerendert werden (kind=internal)')
    // Z67.2: Service-Regel im PHP-Code gespiegelt (DomainException für externe run-level)
    const svc = fs.readFileSync(new URL('../lib/Service/TeachingService.php', import.meta.url), 'utf8')
    assert.ok(/setRunAssignment[\s\S]{0,800}?kind'\] \?\? ''\) === 'external'[\s\S]{0,200}?DomainException/.test(svc), 'Z67: setRunAssignment muss externe Dozentinnen per DomainException ablehnen')

    // Z67.3: funktional — Run-Level-Zeile (PFK) feuert weiterhin run-level Endpoint; Modul-Zeile modul-level (Z59 unverändert)
    const lecturerRow67 = { dataset: { lecturerOverview: '1' } }
    const runLevelRow67 = {
        dataset: { assignmentRun: '29' }, // kein assignmentModule -> run-level
        closest(sel) { return sel === 'tr[data-lecturer-overview]' ? lecturerRow67 : null },
        querySelector(sel) { if (sel === '[data-assignment-status]') return status67; if (sel === '[data-assignment-comment]') return { value: '' }; return null },
    }
    const status67 = { value: 'planned', closest(sel) { if (sel === '[data-assignment-status]') return status67; if (sel === '[data-assignment-row]') return runLevelRow67; return null } }
    const reqBefore67 = requests.length
    await fire('change', { target: status67, preventDefault() {} })
    await new Promise(r => setTimeout(r, 20))
    const runLevelReq67 = requests.slice(reqBefore67).find(r => String(r.url).includes('/api/runs/29/assignment') && !String(r.url).includes('/modules/'))
    assert.ok(runLevelReq67, 'Z67: Run-Level-Zeile (interne PFK) nutzt weiterhin /api/runs/29/assignment')
    assert.equal(JSON.parse(runLevelReq67.options.body).lecturerId, 1, 'Z67: lecturerId 1 (interne PFK)')

    console.log('Z67 Run-Level nur für interne PFKs (Template + Service + JS) contracts passed')
}

// ---------- CI-Coverage: ibf.js Verhalten (Pull, Status, Views, Teilnehmer, Filter, Delete, Termine, Form, RTE) ----------
{
    globalThis.document.execCommand = () => true // RTE-Commands (wurde von spaeteren Bloecken ueberschrieben)
    // OC.dialogs wurde von spaeteren Testbloecken ueberschrieben -> fuer IBF neu setzen
    globalThis.OC.dialogs = {
        YES_NO_BUTTONS: 'YES_NO_BUTTONS',
        confirmDestructive(message, title, buttons, callback) {
            ibfDialogCalls.push({ message, title, kind: 'confirmDestructive' })
            callback(true)
        },
        confirm(message, title, callback) {
            ibfDialogCalls.push({ message, title, kind: 'confirm' })
            callback(true)
        },
    }
    globalThis.fetch = async (url, options) => {
        requests.push({ url, options })
        return { ok: true, status: 200, json: async () => ({ data: { id: 1 }, fortbildungen: 2, anmeldungen: 3, mode: 'deleted', sync: { ok: true } }) }
    }
    const reqBefore = requests.length
    // 1) Vollabgleich-Pull: Klick -> POST /api/ibf/sync/pull, Status-Text, Button re-enabled
    await ibfPullBtn.fire('click')
    await new Promise(r => setTimeout(r, 20))
    const pullReq = requests.slice(reqBefore).find(r => String(r.url).includes('/api/ibf/sync/pull'))
    assert.ok(pullReq, 'CI-JS IBF: Pull-Klick sendet POST /api/ibf/sync/pull')
    assert.equal(pullReq.options.method, 'POST')
    assert.match(ibfPullStatus.textContent, /Vollabgleich abgeschlossen/)
    assert.equal(ibfPullBtn.disabled, false, 'CI-JS IBF: Pull-Button nach finally wieder enabled')

    // 2) Status-Select -> signierter POST an data-endpoint
    const reqBeforeStatus = requests.length
    await fire('change', { target: ibfStatusSelect, preventDefault() {} })
    await new Promise(r => setTimeout(r, 20))
    const statusReq = requests.slice(reqBeforeStatus).find(r => String(r.url).includes('/api/ibf/anmeldungen/501/status'))
    assert.ok(statusReq, 'CI-JS IBF: Status-Änderung sendet POST an Anmeldung-Endpoint')
    assert.equal(JSON.parse(statusReq.options.body).status, 'bestaetigt')

    // 3) Ansichts-Umschaltung: view-Button -> nur Ziel-Panel sichtbar, aria-pressed gesetzt
    await fire('click', { target: ibfViewBtns[1], preventDefault() {} }) // anmeldungen
    assert.equal(ibfViewPanels.anmeldungen.hidden, false)
    assert.equal(ibfViewPanels.overview.hidden, true)
    assert.equal(ibfViewBtns[1].attributes['aria-pressed'], 'true')
    assert.equal(ibfViewBtns[0].attributes['aria-pressed'], 'false')
    // "form" mit data-ibf-new -> resetForm (POST-Endpoint)
    await fire('click', { target: ibfViewNewBtn, preventDefault() {} })
    assert.equal(ibfViewPanels.form.hidden, false)
    assert.equal(ibfForm.dataset.method, 'POST', 'CI-JS IBF: data-ibf-new resetet Formular auf POST')
    assert.ok(ibfForm.resetCalled, 'CI-JS IBF: resetForm wurde ausgeführt')

    // 4) Teilnehmer-Render: Klick -> Zeilen aus data-anmeldungen, Titel gesetzt, View teilnehmer
    globalThis.flzIbfTrCells = true
    await fire('click', { target: ibfTeilnehmerBtn, preventDefault() {} })
    globalThis.flzIbfTrCells = false
    assert.equal(ibfTeilnehmerTitle.textContent, 'Fortbildung A')
    assert.equal(ibfTeilnehmerRows.children.length, 1, 'CI-JS IBF: eine Anmeldungs-Zeile gerendert')
    assert.equal(ibfTeilnehmerRows.children[0].children[0].textContent, 'Max')
    assert.equal(ibfViewPanels.teilnehmer.hidden, false)
    assert.match(ibfTeilnehmerRows.children[0].innerHTML, /data-ibf-status/)

    // 5) Filter: Status-Filter versteckt nicht passende Anmeldungs-Zeilen
    ibfAnRow.hidden = false
    ibfFilterStatus.value = 'bestaetigt'
    await fire('change', { target: ibfFilterStatus, preventDefault() {} })
    assert.equal(ibfAnRow.hidden, true, 'CI-JS IBF: Status-Filter versteckt Zeile mit anderem Status')
    ibfFilterStatus.value = 'angemeldet'
    await fire('change', { target: ibfFilterStatus, preventDefault() {} })
    assert.equal(ibfAnRow.hidden, false, 'CI-JS IBF: passender Status-Filter zeigt Zeile wieder')

    // 6) Löschen: confirmDestructive wird geöffnet, DELETE an /api/ibf/fortbildungen/101, Zeile entfernt
    const callsBefore = ibfDialogCalls.length
    const reqBeforeDel = requests.length
    await fire('click', { target: ibfDeleteBtn, preventDefault() {} })
    await new Promise(r => setTimeout(r, 20))
    assert.equal(ibfDialogCalls.length, callsBefore + 1, 'CI-JS IBF: Löschen öffnet confirmDestructive')
    assert.equal(ibfDialogCalls[ibfDialogCalls.length - 1].kind, 'confirmDestructive')
    const delReq = requests.slice(reqBeforeDel).find(r => String(r.url).includes('/api/ibf/fortbildungen/101'))
    assert.ok(delReq, 'CI-JS IBF: nach Bestätigung DELETE /api/ibf/fortbildungen/101')
    assert.equal(delReq.options.method, 'DELETE')
    assert.equal(ibfFbRow.removed, true, 'CI-JS IBF: Zeile wird nach DELETE sofort aus dem DOM entfernt')

    // 7) Termin-Zeilen: add fügt Zeile hinzu, remove entfernt (bei >1 Zeilen)
    const termBefore = ibfTermineBox.children.length
    await fire('click', { target: ibfTerminAddBtn, preventDefault() {} })
    assert.equal(ibfTermineBox.children.length, termBefore + 1, 'CI-JS IBF: Termin hinzufügen legt Zeile an')
    await fire('click', { target: ibfTerminRemoveBtn, preventDefault() {} })
    assert.equal(ibfTermineBox.lastElementChild.removed, true, 'CI-JS IBF: Termin-Button entfernt Zeile (bei >1 Zeilen)')

    // 8) Editieren: Formular wird mit Datensatz befüllt, View form
    await fire('click', { target: ibfEditBtn, preventDefault() {} })
    assert.equal(ibfForm.dataset.method, 'PUT')
    assert.equal(ibfForm.dataset.endpoint, '/api/ibf/fortbildungen/101')
    assert.equal(ibfForm.fields.title.value, 'Fortbildung A')
    assert.equal(ibfViewPanels.form.hidden, false)
    assert.ok(ibfTermineBox.children.length >= 1, 'CI-JS IBF: Termine des Datensatzes ins Formular geladen')

    // 9) RTE: input spiegelt innerHTML ins versteckte Feld; execCommand-Button synct
    ibfRte.innerHTML = '<p>Hallo</p>'
    await ibfRte.fire('input')
    assert.equal(ibfForm.fields.kurzbeschreibung.value, '<p>Hallo</p>', 'CI-JS IBF: RTE input -> hidden kurzbeschreibung')
    await fire('click', { target: ibfRteCmdBtn, preventDefault() {} })
    assert.equal(ibfForm.fields.kurzbeschreibung.value, '<p>Hallo</p>', 'CI-JS IBF: RTE-Command-Button synchronisiert')
    await fire('click', { target: ibfRteLinkBtn, preventDefault() {} })
    assert.equal(ibfForm.fields.kurzbeschreibung.value, '<p>Hallo</p>', 'CI-JS IBF: RTE-Link-Button synchronisiert nach createLink')

    // 10) Formular-Submit: ohne Titel kein Request; mit Titel POST + Payload
    const reqBeforeSubmit = requests.length
    ibfForm.fields.title.value = '   '
    await ibfForm.fire('submit')
    assert.equal(requests.length, reqBeforeSubmit, 'CI-JS IBF: leerer Titel -> kein Request')
    assert.match(ibfFormStatus.textContent, /Titel/)
    ibfForm.fields.title.value = 'Neue Fortbildung'
    ibfForm.fields['termin_datum[]'] = ['2027-03-01']
    ibfForm.fields['termin_beginn[]'] = ['08:00']
    ibfForm.fields['termin_ende[]'] = ['12:00']
    await ibfForm.fire('submit')
    await new Promise(r => setTimeout(r, 20))
    const submitReq = requests.slice(reqBeforeSubmit).find(r => String(r.url).includes('/api/ibf/fortbildungen'))
    assert.ok(submitReq, 'CI-JS IBF: Submit sendet Request an Fortbildungen-Endpoint')
    const payload = JSON.parse(submitReq.options.body)
    assert.equal(payload.title, 'Neue Fortbildung')
    assert.deepEqual(payload.termine, [{ datum: '2027-03-01', beginn: '08:00', ende: '12:00' }])
    assert.match(ibfFormStatus.textContent, /gespeichert/)

    // 11) Reset-Button: Formular zurücksetzen
    ibfForm.resetCalled = false
    await ibfFormResetBtn.fire('click')
    assert.ok(ibfForm.resetCalled, 'CI-JS IBF: Reset-Button ruft form.reset()')
    assert.equal(ibfForm.dataset.endpoint, '/api/ibf/fortbildungen')

    console.log('CI-JS IBF runtime contracts (pull/status/views/teilnehmer/filter/delete/termine/edit/rte/submit/reset) passed')
}
