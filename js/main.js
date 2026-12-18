const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)
// Z23: Deutsches Datumsformat tt.mm.jjjj (z. B. 17.12.2026) für alle sichtbaren
// Datums-Ausgaben. Reine Ziffern-Umstellung (identisch zu de-DE/tt.mm.jjjj,
// locale-unabhängig). Als guarded global, damit ibf.js (separates Bundle) mitnutzt.
globalThis.flzBqFormatDateDe = globalThis.flzBqFormatDateDe || ((iso) => {
    const m = /^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/.exec(String(iso || ''))
    if (!m) return String(iso || '')
    return `${m[3]}.${m[2]}.${m[1]}` + (m[4] ? ` ${m[4]}:${m[5]}` : '')
})
const formatDateDe = globalThis.flzBqFormatDateDe
document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('flzbqplanung-app')
    const feedback = document.getElementById('bq-feedback')
    const proposalResult = document.getElementById('bq-proposal-result')
    // Z36.1: bq-proposal-accept entfaellt — der Vorschlag wird direkt im Anlageformular angelegt.
    const yearProposalRows = document.getElementById('bq-year-proposal-rows')
    const yearProposalStatus = document.getElementById('bq-year-proposal-status')
    const calendarSources = document.getElementById('bq-calendar-sources')
    const runsMonthsInput = document.getElementById('bq-runs-months')
    // Monate ("JJJJ-MM"), fuer die bereits ein BQ-Durchlauf existiert (serverseitig
    // gerendert). Akzeptieren ist da serverseitig 409 und der Button deaktiviert.
    const readRunsMonths = () => {
        try {
            const parsed = JSON.parse(String(runsMonthsInput?.value || '[]'))
            return new Set(Array.isArray(parsed) ? parsed.map(String) : [])
        } catch (_) {
            return new Set()
        }
    }
    const monthKeyOf = (year, month) => `${Number(year)}-${String(Number(month)).padStart(2, '0')}`
    const monthTakenText = () => translate('flzbqplanung', 'Für diesen Monat existiert bereits ein BQ-Durchlauf.')
    if (!app) return
    // Terminvorschlag uebernehmen (Monats- und Jahresansicht): POST accept, idempotent serverseitig.
    app.addEventListener('click', async event => {
        const acceptBtn = event.target?.closest?.('[data-proposal-accept], [data-year-accept]')
        if (!acceptBtn) return
        event.preventDefault()
        const year = Number(acceptBtn.dataset?.year)
        const month = Number(acceptBtn.dataset?.month)
        if (!Number.isInteger(year) || !Number.isInteger(month)) return
        acceptBtn.disabled = true
        if (feedback) {
            feedback.textContent = translate('flzbqplanung', 'Der Vorschlag wird übernommen …')
            feedback.dataset.state = 'pending'
        }
        try {
            const response = await fetch(OC.generateUrl(`/apps/flzbqplanung/api/proposals/${year}/${month}/accept`), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                body: '{}',
            })
            let result = {}
            try { result = await response.json() } catch (_) { result = {} }
            if (!response.ok) throw new Error(result.error || translate('flzbqplanung', 'Der Vorschlag konnte nicht übernommen werden.'))
            const run = result.data?.run || {}
            if (feedback) {
                feedback.textContent = result.data?.created
                    ? translate('flzbqplanung', 'Durchlauf „{label}“ wurde angelegt (ID {id}).', { label: String(run.label || ''), id: String(run.id || '') })
                    : translate('flzbqplanung', 'Durchlauf „{label}“ existiert bereits — kein Doppel-Anlegen (ID {id}).', { label: String(run.label || ''), id: String(run.id || '') })
                feedback.dataset.state = 'ok'
            }
            // Run-Liste aktualisieren (server-gerendert -> kurzer Reload).
            setTimeout(() => { location.reload() }, 1200)
        } catch (error) {
            acceptBtn.disabled = false
            if (feedback) {
                feedback.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Der Vorschlag konnte nicht übernommen werden.')
                feedback.dataset.state = 'error'
            }
        }
    })


    // ---- Z17/Z28: Vorlagen-Dropdown — gewaehlte Vorlage per ?template=<key> laden ----
    const templateSelect = app.querySelector('[data-template-select]')
    const templatesBar = app.querySelector('[data-templates-bar]')
    const navigateToTemplate = (key) => {
        // Z29: Vorlagen-Wechsel landet auf dem Tab "Vorlagen" (?tab=vorlagen&template=<key>)
        const url = new URL(location.href)
        url.searchParams.set('tab', 'vorlagen')
        url.searchParams.set('template', key || 'central')
        location.assign(url.toString())
    }
    // Z30: Ziel-Vorlage (ausgewählt im Dropdown) an alle Modul-Endpunkte mitgeben
    const templateQuery = () => {
        const k = templatesBar?.dataset?.selectedTemplateKey || 'central'
        return `?template=${encodeURIComponent(k)}`
    }
    templateSelect?.addEventListener('change', async () => {
        const key = templateSelect.value || 'central'
        if (key === '__new') {
            // Z28: "+ Neue Vorlage …" — serverseitig anlegen, dann auf sie wechseln.
            const previous = templatesBar?.dataset?.selectedTemplateKey || 'central'
            templateSelect.value = previous
            try {
                const response = await fetch(OC.generateUrl('/apps/flzbqplanung/api/curriculum-template/create'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                    body: JSON.stringify({ title: translate('flzbqplanung', 'Neue Vorlage') }),
                })
                let result = {}
                try { result = await response.json() } catch (_) { result = {} }
                if (!response.ok) throw new Error(result.error || translate('flzbqplanung', 'Die Vorlage konnte nicht angelegt werden.'))
                const newKey = result.data?.template_key || result.data?.key || ''
                if (newKey) navigateToTemplate(newKey)
            } catch (error) {
                templateSelect.value = previous
                if (typeof OC !== 'undefined' && OC.Notification) {
                    OC.Notification.showTemporary(error instanceof Error ? error.message : String(error))
                }
            }
            return
        }
        navigateToTemplate(key)
    })

    // ---- Z28: Vorlage löschen (nur nach Bestaetigungs-Dialog) ----
    const templateDeleteBtn = app.querySelector('[data-template-delete]')
    templateDeleteBtn?.addEventListener('click', () => {
        if (templateDeleteBtn.disabled) return
        const key = templatesBar?.dataset?.selectedTemplateKey || templateSelect?.value || 'central'
        if (!key || key === 'central') return
        const title = templatesBar?.dataset?.selectedTemplateTitle || ''
        const version = templatesBar?.dataset?.templateVersion || '?'
        const moduleCount = templatesBar?.dataset?.templateModuleCount || '0'
        const message = translate('flzbqplanung', 'Vorlage „{title}“ (Version {version}, {count} Module) wird unwiderruflich gelöscht. Bereits angelegte Durchläufe behalten ihren Snapshot und bleiben unverändert.', { title, version, count: moduleCount })
        const heading = translate('flzbqplanung', 'Vorlage löschen?')
        const run = async (ok) => {
            if (!ok) return
            try {
                const response = await fetch(OC.generateUrl(`/apps/flzbqplanung/api/curriculum-template/${encodeURIComponent(key)}`), {
                    method: 'DELETE',
                    headers: { requesttoken: OC.requestToken },
                })
                let result = {}
                try { result = await response.json() } catch (_) { result = {} }
                if (!response.ok && response.status !== 204) throw new Error(result.error || translate('flzbqplanung', 'Die Vorlage konnte nicht gelöscht werden.'))
                navigateToTemplate('central')
            } catch (error) {
                if (typeof OC !== 'undefined' && OC.Notification) {
                    OC.Notification.showTemporary(error instanceof Error ? error.message : String(error))
                }
            }
        }
        if (typeof OC !== 'undefined' && OC.dialogs && typeof OC.dialogs.confirmDestructive === 'function') {
            OC.dialogs.confirmDestructive(message, heading, OC.dialogs.YES_NO_BUTTONS, run)
        } else if (typeof OC !== 'undefined' && OC.dialogs && typeof OC.dialogs.confirm === 'function') {
            OC.dialogs.confirm(message, heading, run)
        } else if (typeof confirm === 'function') {
            run(confirm(message))
        }
    })

    // ---- Vorlagen-Planer: Wochenansicht, Drag & Drop + tastatur-Alternative ----
    const planerZones = Array.from(app.querySelectorAll('[data-planer-zone]') || [])
    // Modul-Pool ein-/ausklappbar (details/summary); Zustand lokal merken.
    const planerPool = app.querySelector('[data-planer-pool]')
    if (planerPool) {
        // aria-expanded + Collapse-Leiste synchronisieren (Z15)
        const planerSide = planerPool.closest?.('.bq-planer-side') || null
        const syncPoolState = () => {
            planerPool.setAttribute('aria-expanded', planerPool.open ? 'true' : 'false')
            planerSide?.classList?.toggle('bq-planer-side-collapsed', !planerPool.open)
        }
        try {
            const savedPool = globalThis.localStorage?.getItem('flzbqplanung.planerPoolOpen')
            if (savedPool !== null && savedPool !== undefined) planerPool.open = savedPool === '1'
        } catch (_) { /* localStorage nicht verfuegbar: Default (open) bleibt */ }
        syncPoolState()
        planerPool.addEventListener('toggle', () => {
            try { globalThis.localStorage?.setItem('flzbqplanung.planerPoolOpen', planerPool.open ? '1' : '0') } catch (_) { /* ignorieren */ }
            syncPoolState()
        })
    }
    const planerDialog = app.querySelector('[data-planer-dialog]')
    const planerForm = app.querySelector('[data-planer-form]')
    // Z19: Preset-Farb-Swatches am Modul-Farb-Input (Planer-Overlay)
    const planerColorInput = planerForm ? planerForm.querySelector('[name="color"]') : null
    if (planerColorInput) globalThis.OCA.FlzBqPlanning.ColorSwatches?.attach(planerColorInput)
    const planerDialogStatus = app.querySelector('[data-planer-dialog-status]')
    // Belegbare Kurstage: day_index 1..workdayCount (aus den Planungs-Settings,
    // im Scroll-Wrapper als data-workday-count). Sonntag-Spalten und Spalten
    // jenseits der Kursdauer tragen data-planer-disabled und sind keine Drop-Ziele.
    const planerScroll = app.querySelector('.bq-planer-scroll')
    const planerWorkdayCount = Math.max(1, Number(planerScroll?.dataset.workdayCount ?? 10))
    const planerDays = Array.from({ length: planerWorkdayCount }, (_, i) => i + 1)
    // Z20: zoneOf('') liefert die Pool-Zone (nicht die deaktivierten Sonntags-Marker).
    const zoneOf = (dayIndex) => planerZones.find(zone => String(zone.dataset.dayIndex || '') === String(dayIndex ?? '') && (String(dayIndex ?? '') !== '' || zone.dataset.planerDisabled !== '1')) || null
    // Z20: Pool (dayIndex '') ist zulaessiges Drop-Ziel; deaktivierte Zonen (Sonntag) nicht.
    const isDroppableZone = (zone) => !!zone && zone.dataset.planerDisabled !== '1'
    // Zeitachse der Wochentabelle (aus den data-Attributen des Planer-Rasters gelesen;
    // jede Wochenzeile hat eine identische Achse).
    const planerWeeks = Array.from(app.querySelectorAll('[data-planer-week]') || [])
    const planerWeek = planerWeeks[0] || null
    const planerRangeStart = Number(planerWeek?.dataset.rangeStart ?? 480)
    const planerRangeEnd = Number(planerWeek?.dataset.rangeEnd ?? 1080)
    const planerPxPerMin = Number(planerWeek?.dataset.pxPerMin ?? 1)
    // Z25: Abstand Mauszeiger -> Oberkante des gezogenen Blocks (beim dragstart gemerkt),
    // damit beim Drop die OBERKANTE des Blocks die Startzeit bestimmt, nicht der Mauszeiger.
    let planerDragOffsetY = 0
    // Z26: Live-Vorschau waehrend des Drags — je Zone ein Ghost-Marker, der zur Laufzeit
    // (init) angelegt und waehrend dragover nur per hidden/style ein-/ausgeblendet wird.
    // WICHTIG: waehrend einer laufenden Drag-Session darf die DOM-Struktur nicht veraendert werden
    // (append/remove bricht den Drag ab) — der gezogene Block selbst bleibt unberuehrt.
    let planerDragModuleId = null
    let planerPreviewSlot = null
    const planerGhosts = new Map() // zone -> ghost element (hidden)
    const minutesOfClock = (time) => {
        const m = /^(\d{2}):(\d{2})$/.exec(String(time || ''))
        return m ? Number(m[1]) * 60 + Number(m[2]) : null
    }
    const clockOfMinutes = (minutes) => `${String(Math.floor(minutes / 60)).padStart(2, '0')}:${String(minutes % 60).padStart(2, '0')}`
    const snapQuarter = (minutes) => Math.floor(minutes / 15) * 15
    // Startzeit eines Chips an einen Ziel-Tag klemmen (Tagesbeginn/-ende, Dauer beruecksichtigen).
    // Z34: Clamp-Ende ist das Ende des SICHTBAREN Rasters (planerRangeEnd — derselbe Wert, den
    // Achse und Zonenhoehe rendern), nicht nur das Tagesende: ein Modul darf bis zum letzten
    // Rasterpunkt enden (z. B. Tagesende 16:00 -> Raster bis 17:00 -> 60-Min-Modul startet 16:00).
    const clampStartForZone = (zone, chip, startMinutes) => {
        const dayStart = Number(zone?.dataset.dayStart ?? planerRangeStart)
        const axisEnd = Math.max(Number(zone?.dataset.dayEnd ?? planerRangeEnd), planerRangeEnd)
        const minutes = Number(chip.dataset.minutes || 0)
        return Math.min(Math.max(startMinutes, dayStart), Math.max(dayStart, axisEnd - minutes))
    }
    // Z22: Die vertikale Position eines Modul-Blocks bildet seine Startzeit ab
    // (top = max(zeitbasierter Offset, bisheriges Block-Ende)): spaetere Starts sitzen
    // sichtbar tiefer, zeitlich nahe beieinanderliegende Bloecke ueberlappen nie, aber
    // stapeln kompakt (flzcalendar-artig, keine riesigen Luecken). Nach einem Drop sitzt
    // der Block dort, wo er losgelassen wurde (top = clientY - Zonen-Top).
    const layoutZone = (zone) => {
        if (!zone || typeof zone.querySelectorAll !== 'function' || typeof zone.append !== 'function') return
        const chips = Array.from(zone.querySelectorAll('[data-planer-module]'))
        chips.sort((a, b) => (minutesOfClock(a.dataset?.startsAt) ?? Infinity) - (minutesOfClock(b.dataset?.startsAt) ?? Infinity))
        const zoneHeight = (planerRangeEnd - planerRangeStart) * planerPxPerMin
        const minBlockHeight = 52 // Z27: Bedienbarkeits-Floor fuer ZWEI Zeilen (Titel + Zeit voll lesbar)
        let cursor = 0
        for (const chip of chips) {
            const start = minutesOfClock(chip.dataset?.startsAt)
            const timeOffset = start === null ? 0 : Math.max(0, (start - planerRangeStart) * planerPxPerMin)
            const top = Math.max(timeOffset, cursor)
            // Z24: Höhe = Dauer in px (gleiche Skala wie top), mindestens minBlockHeight,
            // am Tagesende geklemmt (nie kürzer als minBlockHeight, damit der Block bedienbar bleibt).
            const isBlock = !chip.classList || chip.classList.contains('bq-planer-block')
            const full = Math.max(minBlockHeight, Number(chip.dataset?.minutes || 0) * planerPxPerMin)
            const height = Math.min(full, Math.max(minBlockHeight, zoneHeight - top))
            if (chip.style && isBlock) {
                chip.style.top = top + 'px'
                chip.style.height = height + 'px'
            }
            cursor = top + height + 2
            zone.append(chip)
        }
        if (zone.style) {
            zone.style.height = Math.max(zoneHeight, cursor) + 'px'
        }
    }
    const positionChip = (chip) => {
        if (!chip) return
        const zone = chip.closest?.('[data-planer-zone]')
        if (zone) layoutZone(zone)
    }
    // Z22: initiales Layout — serverseitig gerenderte Bloecke haben kein inline-top;
    // ohne diesen Lauf wuerden alle Bloecke oben in der Spalte kleben (top: auto = 0).
    for (const zone of planerZones) layoutZone(zone)
    // Z24/Z26: Zeit-Label-Text "HH:MM–HH:MM · N Min." (Ende = Start + Dauer; Zeit vor Titel, voll lesbar)
    const timeLabelText = (start, minutes) => `${clockOfMinutes(start)}–${clockOfMinutes(start + minutes)} · ${minutes} ${translate('flzbqplanung', 'Min.')}`
    const setChipTimeLabel = (chip) => {
        const label = chip.querySelector?.('.bq-planer-module-time')
        if (!label) return
        const start = minutesOfClock(chip.dataset.startsAt)
        if (start === null) { label.textContent = ''; return }
        label.textContent = timeLabelText(start, Number(chip.dataset.minutes || 0))
    }
    // Nächster/vorheriger Kurstag (1..workdayCount), zyklisch.
    const stepDay = (dayIndex, delta) => {
        let day = dayIndex === '' || dayIndex === null || dayIndex === undefined ? 1 : Number(dayIndex)
        if (!planerDays.includes(day)) day = 1
        let idx = planerDays.indexOf(day)
        idx = (idx + delta + planerDays.length) % planerDays.length
        return planerDays[idx]
    }
    const buildPlanerChip = (module) => {
        const dayIndex = module.dayIndex === null || module.dayIndex === undefined ? (module.weekday === null || module.weekday === undefined ? '' : String(module.weekday)) : String(module.dayIndex)
        const chip = document.createElement('div')
        chip.className = dayIndex === '' ? 'bq-planer-module' : 'bq-planer-module bq-planer-block'
        chip.setAttribute('draggable', 'true')
        chip.tabIndex = 0
        chip.setAttribute('data-planer-module', '')
        chip.dataset.moduleId = String(module.id || 0)
        // Z30: globale Modul-ID (für globales Löschen) mitführen
        chip.dataset.globalModuleId = String(module.moduleId || module.id || 0)
        chip.dataset.dayIndex = dayIndex
        chip.dataset.startsAt = module.startsAt === null || module.startsAt === undefined ? '' : String(module.startsAt)
        chip.dataset.color = String(module.color || '')
        chip.dataset.title = String(module.title || '')
        chip.dataset.minutes = String(module.minutes || 0)
        chip.title = translate('flzbqplanung', 'Pfeiltasten ←/→: Tag wechseln, ↑/↓: Startzeit um 15 Minuten')
        const badge = document.createElement('span')
        badge.className = 'bq-planer-chip'
        badge.setAttribute('data-planer-chip', '')
        badge.setAttribute('aria-hidden', 'true')
        if (module.color) badge.style.backgroundColor = String(module.color)
        const title = document.createElement('span')
        title.className = 'bq-planer-module-title'
        title.textContent = dayIndex === '' ? `${module.title || ''} (${module.minutes || 0} ${translate('flzbqplanung', 'Min.')})` : `${module.title || ''}`
        const timeLabel = document.createElement('span')
        timeLabel.className = 'bq-planer-module-time'
        // Z27: ZWEI Zeilen im Block — Zeile 1 TITEL (Ellipsis erlaubt), Zeile 2 ZEIT
        // (nowrap, nie abgeschnitten), damit beide immer lesbar sind (CSS: .bq-planer-module-line).
        const line = document.createElement('span')
        line.className = 'bq-planer-module-line'
        line.append(title, timeLabel)
        const edit = document.createElement('button')
        edit.type = 'button'
        edit.className = 'bq-ibf-icon-btn'
        edit.setAttribute('data-planer-edit', '')
        edit.setAttribute('draggable', 'false') // Z22: Button darf den Block-Drag nicht abfangen
        edit.setAttribute('aria-label', translate('flzbqplanung', 'Modul bearbeiten'))
        edit.title = translate('flzbqplanung', 'Modul bearbeiten')
        const editIcon = document.createElement('span')
        editIcon.className = 'icon icon-edit'
        editIcon.setAttribute('aria-hidden', 'true')
        edit.append(editIcon)
        chip.append(badge, line, edit)
        if (dayIndex !== '') {
            // Z16: dreieckige Chevron-Zeit-Buttons an oberer/unterer Blockkante (volle Breite)
            const earlier = document.createElement('button')
            earlier.type = 'button'
            earlier.className = 'bq-planer-time-btn bq-planer-time-btn-up'
            earlier.setAttribute('data-planer-earlier', '')
            earlier.setAttribute('draggable', 'false') // Z22: Chevron-Streifen darf den Block-Drag nicht abfangen
            earlier.setAttribute('aria-label', translate('flzbqplanung', 'Startzeit 15 Minuten früher'))
            earlier.title = translate('flzbqplanung', 'Startzeit 15 Minuten früher')
            const earlierIcon = document.createElement('span')
            earlierIcon.className = 'bq-planer-chevron bq-planer-chevron-up'
            earlierIcon.setAttribute('aria-hidden', 'true')
            earlier.append(earlierIcon)
            const later = document.createElement('button')
            later.type = 'button'
            later.className = 'bq-planer-time-btn bq-planer-time-btn-down'
            later.setAttribute('data-planer-later', '')
            later.setAttribute('draggable', 'false') // Z22: Chevron-Streifen darf den Block-Drag nicht abfangen
            later.setAttribute('aria-label', translate('flzbqplanung', 'Startzeit 15 Minuten später'))
            later.title = translate('flzbqplanung', 'Startzeit 15 Minuten später')
            const laterIcon = document.createElement('span')
            laterIcon.className = 'bq-planer-chevron bq-planer-chevron-down'
            laterIcon.setAttribute('aria-hidden', 'true')
            later.append(laterIcon)
            chip.append(earlier, later)
            setChipTimeLabel(chip)
            positionChip(chip)
        }
        return chip
    }
    const movePlanerModule = async (moduleId, dayIndex, beforeModuleId, startsAt) => {
        const payload = { dayIndex: dayIndex === '' || dayIndex === null ? null : Number(dayIndex), beforeModuleId: beforeModuleId ? Number(beforeModuleId) : null }
        // Z20: startsAt null explizit mitsenden (Pool = ungeplant ohne Zeit); undefined = unveraendert lassen.
        if (startsAt !== undefined) payload.startsAt = startsAt === null ? null : String(startsAt)
        const response = await fetch(OC.generateUrl(`/apps/flzbqplanung/api/curriculum-template/modules/${encodeURIComponent(moduleId)}/move${templateQuery()}`), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
            body: JSON.stringify(payload),
        })
        let result = {}
        try { result = await response.json() } catch (_) { result = {} }
        if (!response.ok) throw new Error(result.error || translate('flzbqplanung', 'Die Modulzuordnung konnte nicht gespeichert werden.'))
        return result.data || null
    }
    // Chip nach serverseitigem Move aktualisieren (Wochentag + Startzeit aus der Antwort).
    const applyServerModule = (chip, data) => {
        const modules = Array.isArray(data?.modules) ? data.modules : []
        // Z31: Server-Zeile matchen per Platzierungs-ID ODER globaler Modul-ID
        // (Pool-Chips tragen anfangs die globale ID, bis die Platzierung angelegt ist).
        const serverModule = modules.find(m => String(m.id) === String(chip.dataset.moduleId) || String(m.moduleId ?? '') === String(chip.dataset.moduleId))
        if (serverModule) {
            if (serverModule.moduleId !== undefined) chip.dataset.globalModuleId = String(serverModule.moduleId)
            // Z31: Platzierungs-ID uebernehmen, damit kuenftige Moves/Updates die Zeile treffen
            chip.dataset.moduleId = String(serverModule.id)
            if (serverModule.dayIndex !== undefined) chip.dataset.dayIndex = serverModule.dayIndex === null ? '' : String(serverModule.dayIndex)
            else if (serverModule.weekday !== undefined) chip.dataset.dayIndex = serverModule.weekday === null ? '' : String(serverModule.weekday)
            if (serverModule.startsAt !== undefined) chip.dataset.startsAt = serverModule.startsAt === null ? '' : String(serverModule.startsAt)
            if (serverModule.minutes !== undefined) chip.dataset.minutes = String(serverModule.minutes)
            // Z18: Titel konsistent mitfuehren (Block: nur Titel, Pool: "Titel (N Min.)")
            if (serverModule.title !== undefined) {
                chip.dataset.title = String(serverModule.title)
                const titleEl = chip.querySelector?.('.bq-planer-module-title')
                if (titleEl) titleEl.textContent = chip.dataset.dayIndex === '' ? `${serverModule.title} (${chip.dataset.minutes || 0} ${translate('flzbqplanung', 'Min.')})` : String(serverModule.title)
            }
        }
        // Z16: Label + kompakte Sortierung der Zone werden immer neu berechnet,
        // auch wenn die Server-Antwort das Modul nicht echo't.
        setChipTimeLabel(chip)
        positionChip(chip)
    }
    const placeChip = (chip, dayIndex, beforeModuleId) => {
        const zone = zoneOf(dayIndex)
        if (!zone) return
        chip.dataset.dayIndex = dayIndex === null || dayIndex === undefined ? '' : String(dayIndex)
        // Z20: Block-Layout nur in Tages-Spalten, im Pool einfacher Chip
        chip.classList?.toggle('bq-planer-block', dayIndex !== '')
        const beforeChip = beforeModuleId ? zone.querySelector?.(`[data-planer-module][data-module-id="${beforeModuleId}"]`) : null
        zone.append(chip)
        if (beforeChip && beforeChip !== chip && zone.insertBefore) zone.insertBefore(chip, beforeChip)
        positionChip(chip)
        // Z20: Pool-Zaehler sofort aktualisieren (ohne Reload)
        const poolCount = app.querySelector('[data-planer-pool-count]')
        if (poolCount) {
            const pool = zoneOf('')
            // Z31: nur Modul-Chips zaehlen (das <details>-Pool enthaelt z. B. noch das <summary>)
            const kids = pool && pool.children ? Array.from(pool.children) : []
            const chipCount = kids.filter(c => c.matches && c.matches('[data-planer-module]')).length
            poolCount.textContent = String(chipCount || (pool && pool.children ? pool.children.length : ''))
        }
    }
    if (planerZones.length > 0) {
        // Z26: Ghost-Marker je Zone VORAB anlegen (hidden) — waehrend einer Drag-Session darf
        // keine DOM-Struktur-Aenderung (append/remove) erfolgen, das bricht den Drag ab.
        if (typeof document !== 'undefined' && document.createElement) {
            for (const zone of planerZones) {
                if (String(zone.dataset.dayIndex || '') === '') continue // Pool/Sonntags-Marker: kein Ghost (Pool-Zaehler nicht stoeren)
                const ghost = document.createElement('div')
                if (!ghost) continue
                ghost.className = 'bq-planer-ghost'
                ghost.setAttribute?.('aria-hidden', 'true')
                ghost.hidden = true
                if (typeof zone.append === 'function') zone.append(ghost)
                planerGhosts.set(zone, ghost)
            }
        }
        // Z34: alle Ghost-Marker sofort verstecken (dragstart-Reset, dragleave ausserhalb aller Zonen)
        const hideAllGhosts = () => {
            for (const g of planerGhosts.values()) { if (g) g.hidden = true }
            planerPreviewSlot = null
        }
        app.addEventListener('dragstart', event => {
            const chip = event.target?.closest?.('[data-planer-module]')
            if (!chip || !event.dataTransfer) return
            event.dataTransfer.setData('text/plain', chip.dataset.moduleId || '')
            event.dataTransfer.effectAllowed = 'move'
            hideAllGhosts() // Z34: Ghosts aus frueheren/abgebrochenen Drags zuruecksetzen
            // Z25: Offset Mauszeiger -> Block-Oberkante merken (Fallback 0 = Mauszeiger an der Oberkante)
            if (typeof event.clientY === 'number' && typeof chip.getBoundingClientRect === 'function') {
                planerDragOffsetY = event.clientY - chip.getBoundingClientRect().top
            } else {
                planerDragOffsetY = 0
            }
            planerDragModuleId = chip.dataset.moduleId || null
            planerPreviewSlot = null
            // Z33: gezogener Block waehrend des Drags halbtransparent markieren —
            // der Ghost-Marker (z-index 6) bleibt darueber sichtbar.
            chip.classList?.add?.('bq-planer-drag-source')
        })
        // Z26: Live-Vorschau beim dragover — gerasterte Oberkante (blockTop = clientY - dragOffset,
        // siehe Z25) als Ghost-Marker in der Ziel-Zone + aktualisiertes Zeit-Label; nur bei 15-Min-Slot-Wechsel.
        const previewDragPosition = (event, zone) => {
            if (!planerDragModuleId || zone.dataset.dayIndex === '' || typeof event.clientY !== 'number') return
            const chip = app.querySelector(`[data-planer-module][data-module-id="${planerDragModuleId}"]`)
            if (!chip || typeof zone.getBoundingClientRect !== 'function') return
            const rect = zone.getBoundingClientRect()
            const blockTop = event.clientY - planerDragOffsetY
            const raw = planerRangeStart + ((blockTop - rect.top) / planerPxPerMin)
            const snapped = clampStartForZone(zone, chip, snapQuarter(raw))
            if (snapped === planerPreviewSlot) return // Anti-Zitter: Slot unveraendert
            planerPreviewSlot = snapped
            let ghost = planerGhosts.get(zone)
            if (!ghost && typeof document !== 'undefined' && document.createElement && typeof zone.append === 'function') {
                ghost = document.createElement('div')
                if (ghost) {
                    ghost.className = 'bq-planer-ghost'
                    ghost.setAttribute?.('aria-hidden', 'true')
                    ghost.hidden = true
                    zone.append(ghost) // nur VOR dem ersten Drag (Init) — siehe initPlanerGhosts()
                    planerGhosts.set(zone, ghost)
                }
            }
            if (ghost) {
                // nur bei Slot-Wechsel (s. o.): andere Ghosts ausblenden, diesen positionieren
                for (const [gz, g] of planerGhosts) { if (gz !== zone && g) g.hidden = true }
                ghost.style.top = (snapped - planerRangeStart) * planerPxPerMin + 'px'
                ghost.style.height = Math.max(52, Number(chip.dataset?.minutes || 0) * planerPxPerMin) + 'px'
                // Z26: Vorsichts-Zeit-Label im Ghost — der Drag-Source-Block bleibt unberuehrt,
                // damit die Drag-Session nicht abbricht.
                ghost.textContent = timeLabelText(snapped, Number(chip.dataset?.minutes || 0))
                ghost.hidden = false
            }
        }
        const clearDragPreview = () => {
            if (planerDragModuleId) {
                const chip = app.querySelector(`[data-planer-module][data-module-id="${planerDragModuleId}"]`)
                if (chip) {
                    setChipTimeLabel(chip)
                    chip.classList?.remove?.('bq-planer-drag-source') // Z33: Drag-Source-Markierung aufraeumen
                }
            }
            for (const g of planerGhosts.values()) { if (g) g.hidden = true }
            planerDragModuleId = null
            planerDragOffsetY = 0
            planerPreviewSlot = null
        }
        app.addEventListener('dragend', () => { clearDragPreview(); for (const zone of planerZones) layoutZone(zone) })
        // Z34: pagehide (Tab weg, Reload) — Ghosts und Drag-State aufraeumen
        document.addEventListener('pagehide', () => clearDragPreview())
        app.addEventListener('dragover', event => {
            const zone = event.target?.closest?.('[data-planer-zone]')
            if (!isDroppableZone(zone) || !event.dataTransfer) return
            event.preventDefault()
            event.dataTransfer.dropEffect = 'move'
            // Z26: Live-Vorschau der eingerasteten Startzeit (Ghost-Position + Zeit-Label)
            previewDragPosition(event, zone)
        })
        // Z20: visuelles Feedback beim Drag ueber einer Drop-Zone (inkl. Pool)
        app.addEventListener('dragenter', event => {
            const zone = event.target?.closest?.('[data-planer-zone]')
            if (isDroppableZone(zone) && zone.classList) zone.classList.add('bq-planer-dragover')
        })
        app.addEventListener('dragleave', event => {
            const zone = event.target?.closest?.('[data-planer-zone]')
            if (zone && zone.classList) zone.classList.remove('bq-planer-dragover')
            // Z34: Drag verlaesst ALLE Zonen (relatedTarget ausserhalb/null) -> Ghosts verstecken,
            // planerDragModuleId bleibt gesetzt, damit ein Wiedereintritt in eine Zone erneut previewt.
            const to = event.relatedTarget
            if (planerDragModuleId && (!to || typeof to.closest !== 'function' || !to.closest('[data-planer-zone]'))) {
                hideAllGhosts()
            }
        })
        app.addEventListener('drop', event => {
            const zone = event.target?.closest?.('[data-planer-zone]')
            if (!isDroppableZone(zone)) return
            event.preventDefault()
            zone.classList?.remove?.('bq-planer-dragover')
            const moduleId = event.dataTransfer?.getData('text/plain') || ''
            const chip = app.querySelector(`[data-planer-module][data-module-id="${moduleId}"]`)
            if (!chip || moduleId === '') return
            const beforeChip = event.target?.closest?.('[data-planer-module]')
            const beforeModuleId = beforeChip && beforeChip !== chip ? beforeChip.dataset.moduleId : null
            const dayIndex = zone.dataset.dayIndex || ''
            // Vertikales Dropziel: Startzeit aus der Mausposition (15-Minuten-Raster, im Tagesbereich geklemmt).
            // Z20: Im Pool (dayIndex '') wird keine Startzeit berechnet — das Modul landet ungeplant ohne Zeit.
            let startsAt = null
            if (dayIndex !== '' && typeof event.clientY === 'number' && typeof zone.getBoundingClientRect === 'function') {
                const rect = zone.getBoundingClientRect()
                // Z25: die OBERKANTE des Blocks rastet an der Zielposition ein
                // (blockTop = clientY - dragOffset), nicht der Mauszeiger selbst.
                const blockTop = event.clientY - planerDragOffsetY
                const raw = planerRangeStart + ((blockTop - rect.top) / planerPxPerMin)
                startsAt = clockOfMinutes(clampStartForZone(zone, chip, snapQuarter(raw)))
            }
            if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modulzuordnung wird gespeichert …'); feedback.dataset.state = 'pending' }
            // Z20: Pool -> startsAt null (ungeplant ohne Zeit); Tages-Zone ohne Maus-Y -> startsAt unveraendert (undefined).
            movePlanerModule(moduleId, dayIndex, beforeModuleId, dayIndex === '' ? null : (startsAt === null ? undefined : startsAt)).then(data => {
                placeChip(chip, dayIndex, beforeModuleId)
                applyServerModule(chip, data)
                clearDragPreview()
                if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modulzuordnung gespeichert.'); feedback.dataset.state = 'ok' }
            }).catch(error => {
                clearDragPreview()
                if (feedback) { feedback.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Die Modulzuordnung konnte nicht gespeichert werden.'); feedback.dataset.state = 'error' }
            })
        })
        // Tastatur-Alternative ohne Dropdown: ←/→ wechseln den Tag, ↑/↓ die Startzeit um 15 Minuten.
        app.addEventListener('keydown', event => {
            // Z34: Escape bricht einen laufenden Drag ab — Ghost + Drag-Source-Markierung aufraeumen.
            if (event.key === 'Escape' && planerDragModuleId) {
                clearDragPreview()
                return
            }
            // Z20: Taste P verschiebt ein Modul aus einem Kurstag zurueck in den Pool (ungeplant, ohne Zeit).
            if (event.key === 'p' || event.key === 'P') {
                const chip = event.target?.closest?.('[data-planer-module]')
                if (!chip) return
                if (chip.dataset.dayIndex === '' || chip.dataset.dayIndex === undefined || chip.dataset.dayIndex === null) return
                event.preventDefault()
                if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modulzuordnung wird gespeichert …'); feedback.dataset.state = 'pending' }
                movePlanerModule(chip.dataset.moduleId, null, null, null).then(data => {
                    placeChip(chip, '', null)
                    applyServerModule(chip, data)
                    chip.focus?.()
                    if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modulzuordnung gespeichert.'); feedback.dataset.state = 'ok' }
                }).catch(error => {
                    if (feedback) { feedback.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Die Modulzuordnung konnte nicht gespeichert werden.'); feedback.dataset.state = 'error' }
                })
                return
            }
            if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight' && event.key !== 'ArrowUp' && event.key !== 'ArrowDown') return
            const chip = event.target?.closest?.('[data-planer-module]')
            if (!chip) return
            if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
                if (chip.dataset.dayIndex === '' || chip.dataset.dayIndex === undefined || chip.dataset.dayIndex === null) return
                event.preventDefault()
                const zone = zoneOf(chip.dataset.dayIndex)
                const current = minutesOfClock(chip.dataset.startsAt) ?? Number(zone?.dataset.dayStart ?? planerRangeStart)
                const delta = event.key === 'ArrowUp' ? -15 : 15
                const startsAt = clockOfMinutes(clampStartForZone(zone, chip, snapQuarter(current + delta)))
                if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modulzuordnung wird gespeichert …'); feedback.dataset.state = 'pending' }
                movePlanerModule(chip.dataset.moduleId, chip.dataset.dayIndex, null, startsAt).then(data => {
                    chip.dataset.startsAt = startsAt
                    applyServerModule(chip, data)
                    chip.focus?.()
                    if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modulzuordnung gespeichert.'); feedback.dataset.state = 'ok' }
                }).catch(error => {
                    if (feedback) { feedback.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Die Modulzuordnung konnte nicht gespeichert werden.'); feedback.dataset.state = 'error' }
                })
                return
            }
            event.preventDefault()
            const next = stepDay(chip.dataset.dayIndex, event.key === 'ArrowRight' ? 1 : -1)
            if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modulzuordnung wird gespeichert …'); feedback.dataset.state = 'pending' }
            movePlanerModule(chip.dataset.moduleId, next, null).then(data => {
                placeChip(chip, next, null)
                applyServerModule(chip, data)
                chip.focus?.()
                if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modulzuordnung gespeichert.'); feedback.dataset.state = 'ok' }
            }).catch(error => {
                if (feedback) { feedback.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Die Modulzuordnung konnte nicht gespeichert werden.'); feedback.dataset.state = 'error' }
            })
        })
        // Z21: Klick auf einen Modul-Block markiert ihn exklusiv (selected-Ring);
        // Klicks auf Buttons (Chevron/Edit) sollen den Select-Zustand nicht aendern.
        app.addEventListener('click', event => {
            if (event.target?.closest?.('button')) return
            const chip = event.target?.closest?.('[data-planer-module]')
            if (!chip) return
            const on = !chip.classList.contains('bq-planer-module-selected')
            for (const other of app.querySelectorAll('[data-planer-module]')) {
                other.classList?.remove?.('bq-planer-module-selected')
            }
            if (on && chip.classList) chip.classList.add('bq-planer-module-selected')
        })
        // Z16: Chevron-Zeit-Buttons (▲/▼ an den Block-Kanten, −15/+15 Min.) als mausbedienbare Alternative zu ↑/↓.
        app.addEventListener('click', event => {
            const btn = event.target?.closest?.('[data-planer-earlier], [data-planer-later]')
            if (!btn || typeof btn.closest !== 'function') return
            const chip = btn.closest('[data-planer-module]')
            const zone = btn.closest('[data-planer-zone]')
            if (!chip || !zone || chip.dataset.dayIndex === '' || chip.dataset.dayIndex === undefined || chip.dataset.dayIndex === null) return
            const current = minutesOfClock(chip.dataset.startsAt) ?? Number(zone.dataset.dayStart ?? planerRangeStart)
            const delta = btn.hasAttribute('data-planer-earlier') ? -15 : 15
            const startsAt = clockOfMinutes(clampStartForZone(zone, chip, snapQuarter(current + delta)))
            movePlanerModule(chip.dataset.moduleId, chip.dataset.dayIndex, null, startsAt).then(data => {
                chip.dataset.startsAt = startsAt
                applyServerModule(chip, data)
            }).catch(() => {})
        })
        const planerDialogTitle = app.querySelector('#bq-planer-dialog-title')
        const curriculumVersionInput = app.querySelector('form[data-curriculum-template-form] input[name="expectedVersion"]')
        const resetPlanerDialog = () => {
            if (!planerForm) return
            planerForm.reset()
            planerForm.dataset.mode = 'create'
            planerForm.dataset.moduleId = ''
            planerForm.dataset.globalModuleId = ''
            const delBtnReset = planerForm.querySelector('[data-planer-module-delete]')
            if (delBtnReset) delBtnReset.hidden = true
            planerForm.dataset.endpoint = '/api/curriculum-template/modules' + templateQuery()
            planerForm.dataset.method = 'POST'
            if (planerDialogTitle) planerDialogTitle.textContent = translate('flzbqplanung', 'Neues Modul')
        }
        const openPlanerDialogForEdit = (chip) => {
            if (!planerDialog || !planerForm) return
            const ds = chip.dataset
            planerForm.dataset.mode = 'edit'
            planerForm.dataset.moduleId = String(ds.moduleId || '')
            planerForm.dataset.globalModuleId = String(ds.globalModuleId || ds.moduleId || '')
            const delBtn = planerForm.querySelector('[data-planer-module-delete]')
            if (delBtn) delBtn.hidden = false
            planerForm.dataset.endpoint = `/api/curriculum-template/modules/${encodeURIComponent(ds.moduleId || '')}` + templateQuery()
            planerForm.dataset.method = 'PUT'
            planerForm.querySelector('[name="title"]').value = ds.title || ''
            planerForm.querySelector('[name="minutes"]').value = ds.minutes || '45'
            planerForm.querySelector('[name="color"]').value = ds.color || '#4a90d9'
            globalThis.OCA.FlzBqPlanning.ColorSwatches?.sync(planerForm.querySelector('[name="color"]'))
            planerForm.querySelector('[name="dayIndex"]').value = ds.dayIndex || ds.weekday || ''
            if (planerDialogTitle) planerDialogTitle.textContent = translate('flzbqplanung', 'Modul bearbeiten')
            if (planerDialogStatus) planerDialogStatus.textContent = ''
            planerDialog.hidden = false
            planerForm.querySelector('[name="title"]')?.focus()
        }
        app.querySelector('[data-planer-new]')?.addEventListener('click', () => {
            if (!planerDialog || !planerForm) return
            resetPlanerDialog()
            planerDialog.hidden = false
            if (planerDialogStatus) planerDialogStatus.textContent = ''
            planerForm.querySelector('[name="title"]')?.focus()
        })
        // Edit-Button pro Chip: Dialog mit aktuellen Modul-Daten vorausgefüllt öffnen.
        app.addEventListener('click', event => {
            const editBtn = event.target?.closest?.('[data-planer-edit]')
            if (!editBtn) return
            const chip = editBtn.closest?.('[data-planer-module]')
            if (!chip) return
            event.preventDefault()
            openPlanerDialogForEdit(chip)
        })
        app.querySelector('[data-planer-dialog-close]')?.addEventListener('click', () => {
            if (!planerDialog) return
            planerDialog.hidden = true
            resetPlanerDialog()
        })
        // Z30: globales Modul löschen — nur nach Bestaetigungs-Dialog mit Konsequenztext
        app.querySelector('[data-planer-module-delete]')?.addEventListener('click', () => {
            if (!planerForm) return
            const globalModuleId = String(planerForm.dataset.globalModuleId || '')
            if (!globalModuleId) return
            const title = String(planerForm.querySelector('[name="title"]')?.value || '')
            const minutes = String(planerForm.querySelector('[name="minutes"]')?.value || '0')
            const message = translate('flzbqplanung', 'Modul „{title}“ ({minutes} Min.) wird GLOBal gelöscht — in der Bibliothek und in ALLEN Vorlagen inkl. aller Platzierungen. Dieser Schritt kann nicht rückgängig gemacht werden.', { title, minutes })
            const heading = translate('flzbqplanung', 'Modul löschen?')
            const run = async (ok) => {
                if (!ok) return
                try {
                    const response = await fetch(OC.generateUrl(`/apps/flzbqplanung/api/curriculum-template/modules/${encodeURIComponent(globalModuleId)}${templateQuery()}`), {
                        method: 'DELETE',
                        headers: { requesttoken: OC.requestToken },
                    })
                    let result = {}
                    try { result = await response.json() } catch (_) { result = {} }
                    if (!response.ok && response.status !== 204) throw new Error(result.error || translate('flzbqplanung', 'Das Modul konnte nicht gelöscht werden.'))
                    location.reload()
                } catch (error) {
                    if (typeof OC !== 'undefined' && OC.Notification) {
                        OC.Notification.showTemporary(error instanceof Error ? error.message : String(error))
                    }
                }
            }
            if (typeof OC !== 'undefined' && OC.dialogs && typeof OC.dialogs.confirmDestructive === 'function') {
                OC.dialogs.confirmDestructive(message, heading, OC.dialogs.YES_NO_BUTTONS, run)
            } else if (typeof OC !== 'undefined' && OC.dialogs && typeof OC.dialogs.confirm === 'function') {
                OC.dialogs.confirm(message, heading, run)
            } else if (typeof confirm === 'function') {
                run(confirm(message))
            }
        })
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && planerDialog && !planerDialog.hidden) {
                planerDialog.hidden = true
                resetPlanerDialog()
            }
        })
        // Zentrale Tages-Uhrzeiten im Planer (ein Paar gilt fuer alle Tage Mo-Sa):
        // Aenderung -> PUT day-times (signiert via requesttoken, CSRF serverseitig)
        const planerNotice = new globalThis.OCA.FlzBqPlanning.Shared.ui.Notice(feedback)
        // Achse, Wochen-Range und Drop-Zonen auf ein neues zentrales Paar umstellen.
        const applyPlanerDayTimes = (startClock, endClock) => {
            const startMin = minutesOfClock(startClock)
            const endMin = minutesOfClock(endClock)
            if (startMin === null || endMin === null || endMin <= startMin) return
            const pxPerMin = Number(planerWeek?.dataset.pxPerMin || 1)
            const weeks = planerWeeks.length > 0 ? planerWeeks : (planerWeek ? [planerWeek] : [])
            const rangeStart = Math.max(360, Math.floor(startMin / 60) * 60)
            let rangeEnd = Math.min(1320, (Math.floor(endMin / 60) + 1) * 60)
            if (rangeEnd <= rangeStart) rangeEnd = Math.min(1320, rangeStart + 60)
            for (const week of weeks) {
                week.dataset.rangeStart = String(rangeStart)
                week.dataset.rangeEnd = String(rangeEnd)
            }
            for (const zone of planerZones) {
                if (zone.dataset.planerDisabled === '1') continue
                zone.dataset.dayStart = String(startMin)
                zone.dataset.dayEnd = String(endMin)
                if (zone.style) zone.style.height = String((rangeEnd - rangeStart) * pxPerMin) + 'px'
            }
            for (const week of weeks) {
                const axis = week && typeof week.querySelector === 'function' ? week.querySelector('.bq-planer-time-axis') : null
                if (axis && typeof axis.replaceChildren === 'function') {
                    const labels = []
                    for (let hour = rangeStart; hour <= rangeEnd; hour += 60) {
                        const label = document.createElement('span')
                        label.className = 'bq-planer-hour-label'
                        label.style.top = String((hour - rangeStart) * pxPerMin) + 'px'
                        label.textContent = clockOfMinutes(hour)
                        labels.push(label)
                    }
                    axis.replaceChildren(...labels)
                }
            }
        }
        app.addEventListener('change', async event => {
            const input = event.target?.closest?.('[data-planer-day-time]')
            if (!input) return
            const startInput = app.querySelector('[data-planer-day-time="start"]')
            const endInput = app.querySelector('[data-planer-day-time="end"]')
            const dayTimes = {
                start: String(startInput?.value || '08:00'),
                end: String(endInput?.value || '16:00'),
            }
            const expectedVersion = Number(curriculumVersionInput?.value || 0)
            planerNotice.info(translate('flzbqplanung', 'Tageszeiten werden gespeichert …'))
            try {
                const response = await fetch(OC.generateUrl('/apps/flzbqplanung/api/curriculum-template/day-times' + templateQuery()), {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                    body: JSON.stringify({ dayTimes, expectedVersion }),
                })
                let result = {}
                try { result = await response.json() } catch (_) { result = {} }
                if (!response.ok) throw new Error(result.error || translate('flzbqplanung', 'Die Tageszeiten konnten nicht gespeichert werden.'))
                if (curriculumVersionInput && result.data && result.data.version !== undefined) {
                    curriculumVersionInput.value = String(result.data.version)
                }
                if (result.data && result.data.dayTimes) {
                    applyPlanerDayTimes(String(result.data.dayTimes.start), String(result.data.dayTimes.end))
                }
                planerNotice.success(translate('flzbqplanung', 'Tageszeiten gespeichert.'))
            } catch (error) {
                planerNotice.error(error, translate('flzbqplanung', 'Die Tageszeiten konnten nicht gespeichert werden.'))
            }
        })
        planerForm?.addEventListener('submit', async event => {
            event.preventDefault()
            const fd = new FormData(planerForm)
            const isEdit = planerForm.dataset.mode === 'edit'
            const payload = {
                module: {
                    title: String(fd.get('title') || ''),
                    minutes: Number(fd.get('minutes') || 0),
                    color: String(fd.get('color') || ''),
                    dayIndex: fd.get('dayIndex') ? Number(fd.get('dayIndex')) : null,
                },
            }
            if (isEdit && curriculumVersionInput) {
                payload.expectedVersion = Number(curriculumVersionInput.value || 0)
            }
            const endpoint = planerForm.dataset.endpoint || '/api/curriculum-template/modules'
            const method = planerForm.dataset.method || 'POST'
            if (planerDialogStatus) planerDialogStatus.textContent = isEdit
                ? translate('flzbqplanung', 'Modul wird gespeichert …')
                : translate('flzbqplanung', 'Modul wird angelegt …')
            try {
                const response = await fetch(OC.generateUrl(`/apps/flzbqplanung${endpoint}`), {
                    method,
                    headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                    body: JSON.stringify(payload),
                })
                let result = {}
                try { result = await response.json() } catch (_) { result = {} }
                if (!response.ok) throw new Error(result.error || (isEdit ? translate('flzbqplanung', 'Das Modul konnte nicht gespeichert werden.') : translate('flzbqplanung', 'Das Modul konnte nicht angelegt werden.')))
                const modules = Array.isArray(result.data?.modules) ? result.data.modules : []
                if (isEdit) {
                    // Bestehenden Chip ohne Reload aktualisieren (Titel/Farbe/Minuten/Wochentag).
                    const moduleId = String(planerForm.dataset.moduleId || '')
                    const module = modules.find(m => String(m.id) === moduleId) || payload.module
                    const chip = app.querySelector(`[data-planer-module][data-module-id="${moduleId}"]`)
                    if (chip) {
                        chip.dataset.title = String(module.title ?? payload.module.title)
                        chip.dataset.minutes = String(module.minutes ?? payload.module.minutes)
                        chip.dataset.color = String(module.color ?? payload.module.color)
                        const badge = chip.querySelector?.('[data-planer-chip]')
                        if (badge) badge.style.backgroundColor = chip.dataset.color ? String(chip.dataset.color) : ''
                        const di = module.dayIndex === null || module.dayIndex === undefined ? (module.weekday === null || module.weekday === undefined ? '' : String(module.weekday)) : String(module.dayIndex)
                        const titleEl = chip.querySelector?.('.bq-planer-module-title')
                        if (titleEl) titleEl.textContent = di === '' ? `${chip.dataset.title} (${chip.dataset.minutes} ${translate('flzbqplanung', 'Min.')})` : String(chip.dataset.title)
                        if (module.startsAt !== undefined) chip.dataset.startsAt = module.startsAt === null ? '' : String(module.startsAt)
                        setChipTimeLabel(chip)
                        if (di !== chip.dataset.dayIndex) placeChip(chip, di, null)
                        else positionChip(chip)
                    }
                    if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modul „{title}“ wurde gespeichert.', { title: chip ? chip.dataset.title : String(module.title || '') }); feedback.dataset.state = 'ok' }
                } else {
                    // Antwort ist die gesamte Vorlage (requireCurrent) — neues Modul darin finden.
                    const module = modules.find(m => String(m.title) === String(payload.module.title)) || modules[modules.length - 1] || {}
                    const chip = buildPlanerChip(module)
                    placeChip(chip, module.dayIndex === null || module.dayIndex === undefined ? (module.weekday === null || module.weekday === undefined ? '' : String(module.weekday)) : String(module.dayIndex), null)
                    chip.focus?.()
                    if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modul „{title}“ wurde angelegt.', { title: String(module.title || '') }); feedback.dataset.state = 'ok' }
                }
                planerDialog.hidden = true
                resetPlanerDialog()
            } catch (error) {
                if (planerDialogStatus) planerDialogStatus.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Das Modul konnte nicht gespeichert werden.')
            }
        })
    }

    let horizontalScrollCleanup = () => {}
    const bindPersistentHorizontalScroll = () => {
        horizontalScrollCleanup()
        const target = app.querySelector?.('.bq-tab-panel:not([hidden]) .bq-table-wrap')
        if (!target) return
        const proxy = document.createElement('div')
        proxy.className = 'app-horizontal-scroll-proxy'
        proxy.tabIndex = 0
        proxy.setAttribute('role', 'region')
        proxy.setAttribute('aria-label', translate('flzbqplanung', 'Horizontal durch die sichtbare BQ-Ansicht scrollen'))
        const track = document.createElement('div')
        track.className = 'app-horizontal-scroll-proxy__track'
        track.setAttribute('aria-hidden', 'true')
        proxy.append(track)
        app.append(proxy)
        const update = () => {
            const visible = target.scrollWidth > target.clientWidth
            proxy.hidden = !visible
            track.style.width = `${target.scrollWidth}px`
            if (visible) proxy.scrollLeft = target.scrollLeft
        }
        const fromProxy = () => { target.scrollLeft = proxy.scrollLeft }
        const fromTarget = () => { proxy.scrollLeft = target.scrollLeft }
        proxy.addEventListener('scroll', fromProxy)
        target.addEventListener('scroll', fromTarget)
        const observer = typeof ResizeObserver === 'function' ? new ResizeObserver(update) : null
        observer?.observe(app)
        observer?.observe(target)
        globalThis.addEventListener('resize', update)
        update()
        horizontalScrollCleanup = () => {
            observer?.disconnect()
            globalThis.removeEventListener('resize', update)
            proxy.removeEventListener('scroll', fromProxy)
            target.removeEventListener('scroll', fromTarget)
            proxy.remove()
            horizontalScrollCleanup = () => {}
        }
    }

    app.dataset.planningCore = 'ready'
    // Tab-Logik (Klick, ArrowLeft/Right/Home/End, roving tabindex, aria-selected,
    // Panel-Umschaltung ueber aria-controls) via flz_shared-Browser-Bundle
    // (shared.ui.Tabs). Tabs werden nicht dynamisch neu erzeugt (Neuladen der
    // Seite via location.reload()), daher ist keine refresh()-Nachbehandlung noetig.
    new globalThis.OCA.FlzBqPlanning.Shared.ui.Tabs({
        root: app,
        tabSelector: '[role="tab"][data-tab-target]',
        onChange: () => bindPersistentHorizontalScroll(),
    })
    bindPersistentHorizontalScroll()

    const sourceStatusLabel = source => {
        if (source.complete) return translate('flzbqplanung', 'vollständig')
        if (source.status === 'stale') return translate('flzbqplanung', 'veraltet, nicht vollständig')
        if (source.status === 'incompatible') return translate('flzbqplanung', 'inkompatibel, nicht verwendbar')
        return translate('flzbqplanung', 'nicht verfügbar')
    }
    const renderCalendarSources = sources => {
        if (!calendarSources) return
        const items = Array.isArray(sources) ? sources.map(source => {
            const item = document.createElement('li')
            item.textContent = `${source.label}: ${sourceStatusLabel(source)}`
            item.dataset.complete = String(Boolean(source.complete))
            return item
        }) : []
        calendarSources.replaceChildren(...items)
    }

    for (const input of app.querySelectorAll('[data-pfk-search]')) {
        const options = document.getElementById(input.dataset.pfkOptions)
        const status = document.getElementById(input.dataset.pfkStatus)
        const search = async () => {
            const query = String(input.value || '').trim()
            if (status) status.textContent = translate('flzbqplanung', 'Mitglieder der Organigrammrolle Pflegefachkräfte werden gesucht …')
            try {
                const url = OC.generateUrl('/apps/flzbqplanung/api/internal-pfk-members')
                const response = await fetch(`${url}?search=${encodeURIComponent(query)}`)
                const result = await response.json()
                if (!response.ok) throw new Error(result.error || translate('flzbqplanung', 'Die PFK-Suche ist nicht verfügbar.'))
                const candidates = Array.isArray(result.data) ? result.data : []
                const entries = candidates.map(candidate => {
                    const option = document.createElement('option')
                    option.value = candidate.uid
                    option.label = candidate.displayName === candidate.uid
                        ? candidate.uid
                        : `${candidate.displayName} (${candidate.uid})`
                    return option
                })
                options?.replaceChildren(...entries)
                if (status) status.textContent = candidates.length === 0
                    ? translate('flzbqplanung', 'Keine passenden Mitglieder der Organigrammrolle Pflegefachkräfte gefunden.')
                    : translate('flzbqplanung', '{count} passende PFK-Auswahlmöglichkeiten gefunden.', { count: candidates.length })
            } catch (error) {
                options?.replaceChildren()
                if (status) status.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Die PFK-Suche ist nicht verfügbar.')
            }
        }
        input.addEventListener('input', search)
        input.addEventListener('focus', search)
    }

    // Z36.1: Terminvorschlag direkt im Durchlauf-Anlageformular — Klick auf [data-proposal-create]
    // prueft den gewaehlten Planungsmonat und legt bei Konfliktfreiheit sofort eine BQ an
    // (POST accept, auto-Titel BQ JJJJ-MM; kein Entwurf). Monat bereits belegt -> 409 serverseitig.
    app.addEventListener('click', async event => {
        const createBtn = event.target?.closest?.('[data-proposal-create]')
        if (!createBtn) return
        event.preventDefault()
        const monthInput = createBtn.closest?.('form')?.querySelector?.('input[name="proposalMonth"]')
        const match = /^(\d{4})-(\d{2})$/.exec(String(monthInput?.value || ''))
        if (!match) {
            if (proposalResult) proposalResult.textContent = translate('flzbqplanung', 'Bitte einen gültigen Planungsmonat auswählen.')
            return
        }
        const year = Number(match[1])
        const month = Number(match[2])
        if (readRunsMonths().has(monthKeyOf(year, month))) {
            if (proposalResult) proposalResult.textContent = monthTakenText()
            return
        }
        createBtn.disabled = true
        if (proposalResult) proposalResult.textContent = translate('flzbqplanung', 'Ferien, Feiertage und Brückentage werden geprüft …')
        renderCalendarSources([])
        try {
            const url = OC.generateUrl('/apps/flzbqplanung/api/proposals')
            const response = await fetch(`${url}?year=${year}&month=${month}`)
            const result = await response.json()
            if (!response.ok) throw new Error(result.error || translate('flzbqplanung', 'Der Terminvorschlag konnte nicht erstellt werden.'))
            const proposal = result.data?.proposal
            const calendar = result.data?.calendar
            renderCalendarSources(calendar?.sources)
            if (!proposal) {
                if (proposalResult) proposalResult.textContent = calendar?.message || translate('flzbqplanung', 'Die Kalenderquelle ist nicht vollständig verfügbar.')
                return
            }
            // AGENTS.md: konfliktfrei darf nur bei vollstaendigem Kalender behauptet werden.
            const prefix = calendar?.complete
                ? translate('flzbqplanung', 'Kalender vollständig geprüft — der Vorschlag ist konfliktfrei.')
                : (calendar?.status === 'stale'
                    ? translate('flzbqplanung', 'Kalenderstand eingeschränkt (veraltet) — der Vorschlag ist nur eingeschränkt konfliktfrei.')
                    : translate('flzbqplanung', 'Kalenderstand eingeschränkt.'))
            // Z36.3: dokumentierter Ferien-Fallback sichtbar melden
            const fallbackNote = result.data?.fallback
                ? ` ${translate('flzbqplanung', 'Ferienkriterium entfernt, da sonst kein konfliktfreier Termin gefunden wurde.')}`
                : ''
            if (proposalResult) proposalResult.textContent = `${prefix} Vorschlag: ${formatDateDe(proposal.startsOn)} bis ${formatDateDe(proposal.endsOn)}.${fallbackNote}`
            // direkt anlegen (kein Entwurf/Save als Entwurf): signierter POST an accept
            const acceptResponse = await fetch(OC.generateUrl(`/apps/flzbqplanung/api/proposals/${year}/${month}/accept`), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                body: '{}',
            })
            let acceptResult = {}
            try { acceptResult = await acceptResponse.json() } catch (_) { acceptResult = {} }
            if (!acceptResponse.ok) throw new Error(acceptResult.error || translate('flzbqplanung', 'Der Vorschlag konnte nicht übernommen werden.'))
            const run = acceptResult.data?.run || {}
            if (feedback) {
                feedback.textContent = acceptResult.data?.created
                    ? translate('flzbqplanung', 'Durchlauf „{label}“ wurde angelegt (ID {id}).', { label: String(run.label || ''), id: String(run.id || '') })
                    : translate('flzbqplanung', 'Durchlauf „{label}“ existiert bereits — kein Doppel-Anlegen (ID {id}).', { label: String(run.label || ''), id: String(run.id || '') })
                feedback.dataset.state = 'ok'
            }
            setTimeout(() => { location.reload() }, 1200)
        } catch (error) {
            if (proposalResult) proposalResult.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Der Terminvorschlag konnte nicht erstellt werden.')
        } finally {
            createBtn.disabled = false
        }
    })

    app.addEventListener('submit', async event => {
        const form = event.target
        // Z36.1: das alte Monats-Panel wurde in das Anlageformular
        // integriert und wird ueber den Klick-Handler auf [data-proposal-create] bedient.
        if (form.matches('form[data-year-proposal-form]')) {
            event.preventDefault()
            const year = Number(new FormData(form).get('proposalYear'))
            if (!Number.isInteger(year) || year < 2000 || year > 2200) {
                if (yearProposalStatus) yearProposalStatus.textContent = translate('flzbqplanung', 'Bitte ein gültiges Planungsjahr zwischen 2000 und 2200 eingeben.')
                return
            }
            if (yearProposalStatus) yearProposalStatus.textContent = translate('flzbqplanung', 'Alle zwölf Monate werden geprüft …')
            try {
                const url = OC.generateUrl('/apps/flzbqplanung/api/proposals/year')
                const response = await fetch(`${url}?year=${year}`)
                const result = await response.json()
                if (!response.ok) throw new Error(result.error || translate('flzbqplanung', 'Die Jahresvorschau konnte nicht erstellt werden.'))
                const monthNames = [
                    translate('flzbqplanung', 'Januar'), translate('flzbqplanung', 'Februar'), translate('flzbqplanung', 'März'),
                    translate('flzbqplanung', 'April'), translate('flzbqplanung', 'Mai'), translate('flzbqplanung', 'Juni'),
                    translate('flzbqplanung', 'Juli'), translate('flzbqplanung', 'August'), translate('flzbqplanung', 'September'),
                    translate('flzbqplanung', 'Oktober'), translate('flzbqplanung', 'November'), translate('flzbqplanung', 'Dezember'),
                ]
                const rows = result.data.map(month => {
                    const row = document.createElement('tr')
                    const monthCell = document.createElement('th')
                    monthCell.scope = 'row'
                    monthCell.textContent = monthNames[month.month - 1] || translate('flzbqplanung', 'Monat {month}', { month: month.month })
                    const proposalCell = document.createElement('td')
                    proposalCell.textContent = month.proposal
                        ? `${formatDateDe(month.proposal.startsOn)} bis ${formatDateDe(month.proposal.endsOn)}`
                        : translate('flzbqplanung', 'Kein automatischer Vorschlag')
                    const statusCell = document.createElement('td')
                    const sourceText = (month.calendar?.sources || [])
                        .map(source => `${source.label}: ${sourceStatusLabel(source)}`)
                        .join('; ')
                    if (!month.proposal) {
                        const reason = month.error || month.calendar?.message || translate('flzbqplanung', 'Kalenderquelle nicht vollständig.')
                        statusCell.textContent = sourceText === '' ? reason : `${reason} ${sourceText}`
                    } else {
                        const rejected = month.proposal.rejectedCandidates || []
                        const labels = [...new Set(rejected.flatMap(candidate => candidate.conflicts || []).map(conflict => conflict.label))]
                        const conflictText = rejected.length === 0
                            ? translate('flzbqplanung', 'Keine verworfenen Starttermine.')
                            : `${rejected.length} verworfene Starttermine${labels.length > 0 ? `: ${labels.join(', ')}` : '.'}`
                        // AGENTS.md: konfliktfrei nur bei vollstaendigem Kalender behaupten.
                        const coverage = month.calendar?.complete
                            ? `${translate('flzbqplanung', 'Kalender vollständig.')} ${translate('flzbqplanung', 'konfliktfrei')}`
                            : translate('flzbqplanung', 'Kalenderstand eingeschränkt.')
                        // Z36.3: Fallback (Ferienkriterium entfernt) in der Jahreszeile sichtbar
                        const fallbackNote = month.fallback
                            ? ` ${translate('flzbqplanung', 'Ferienkriterium entfernt, da sonst kein konfliktfreier Termin gefunden wurde.')}`
                            : ''
                        statusCell.textContent = `${coverage} ${conflictText}${fallbackNote}${sourceText === '' ? '' : ` ${sourceText}`}`
                        const acceptBtn = document.createElement('button')
                        acceptBtn.type = 'button'
                        acceptBtn.dataset.yearAccept = ''
                        acceptBtn.dataset.year = String(year)
                        acceptBtn.dataset.month = String(month.month)
                        acceptBtn.textContent = translate('flzbqplanung', 'Vorschlag übernehmen')
                        // Monat bereits belegt (runExists vom Server oder lokaler Stand): deaktiviert + Tooltip.
                        if (month.runExists === true || readRunsMonths().has(monthKeyOf(year, month.month))) {
                            acceptBtn.disabled = true
                            acceptBtn.title = monthTakenText()
                            statusCell.textContent += ` ${translate('flzbqplanung', 'BQ-Durchlauf für diesen Monat vorhanden.')}`
                        } else {
                            acceptBtn.disabled = false
                            acceptBtn.title = ''
                        }
                        proposalCell.append(document.createElement('br'), acceptBtn)
                    }
                    row.append(monthCell, proposalCell, statusCell)
                    return row
                })
                if (yearProposalRows) yearProposalRows.replaceChildren(...rows)
                if (yearProposalStatus) yearProposalStatus.textContent = translate('flzbqplanung', 'Jahresvorschau {year} mit {count} Monaten erstellt.', { year: year, count: rows.length })
            } catch (error) {
                if (yearProposalStatus) yearProposalStatus.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Die Jahresvorschau konnte nicht erstellt werden.')
            }
            return
        }
        if (!form.matches('form[data-endpoint]')) return
        if (form.hasAttribute?.('data-planer-form')) return // Planer-Formular hat eigenen Submit-Handler (Edit/Anlegen)
        event.preventDefault()
        const formData = new FormData(form)
        const payload = Object.fromEntries(formData.entries())
        if (form.matches('form[data-curriculum-template-form]')) {
            // Titelfeld oben im Vorlagen-Tab: nur title + expectedVersion (Titel-only-Update, Module bleiben serverseitig unveraendert).
            payload.expectedVersion = Number(formData.get('expectedVersion'))
            // Z32: Ziel-Vorlage aus dem Dropdown mitfuehren (?template=<key>)
            form.dataset.endpoint = '/api/curriculum-template' + templateQuery()
        }
        for (const field of ['workdayCount', 'startWeekday', 'defaultCapacity', 'capacity', 'version', 'minutes', 'additionalCapacity', 'lecturerId', 'runVersion', 'moduleVersion', 'moduleId', 'expectedVersion']) {
            if (field in payload) payload[field] = Number(payload[field])
        }
        if ('reflectionMonthOffsets' in payload) {
            payload.reflectionMonthOffsets = String(payload.reflectionMonthOffsets)
                .split(',')
                .map(value => Number(value.trim()))
        }
        if ('bridgeDays' in payload) {
            payload.bridgeDays = String(payload.bridgeDays)
                .split(',')
                .map(value => value.trim())
                .filter(Boolean)
        }

        if (feedback) {
            feedback.textContent = translate('flzbqplanung', 'Änderung wird gespeichert …')
            feedback.dataset.state = 'pending'
        }
        try {
            const response = await fetch(OC.generateUrl(`/apps/flzbqplanung${form.dataset.endpoint}`), {
                method: form.dataset.method,
                headers: {
                    'Content-Type': 'application/json',
                    requesttoken: OC.requestToken,
                },
                body: JSON.stringify(payload),
            })
            // Robustes Parsen: nicht-JSON-Bodies (z. B. leere 400-Antwort oder
            // PHP-Warning vor dem JSON) duerfen keine rohe V8-SyntaxError-Meldung
            // ins UI liefern, sondern eine verstaendliche Meldung mit HTTP-Status.
            let result
            try {
                result = await response.json()
            } catch (parseError) {
                throw new Error(translate('flzbqplanung', 'Die Antwort des Servers war nicht lesbar (HTTP {status}).', { status: response.status }))
            }
            if (!response.ok) throw new Error((result && result.error) || translate('flzbqplanung', 'Die Änderung konnte nicht gespeichert werden.'))
            location.reload()
        } catch (error) {
            if (feedback) {
                feedback.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Die Änderung konnte nicht gespeichert werden.')
                feedback.dataset.state = 'error'
            }
        }
    })

    // Z36.2: Run-Curriculum-Editor — Durchlauf bearbeiten zeigt Planer-Ansicht mit
    // Run-Snapshot-Modulen; Platzierung (day_index/starts_at) lebt auf Run-Ebene und
    // wird serverseitig ueber PUT /api/runs/{id}/modules/{moduleId}/place persistiert.
    const timeToMinutes = value => {
        const m = /^(\d{1,2}):(\d{2})$/.exec(String(value || ''))
        return m ? Number(m[1]) * 60 + Number(m[2]) : null
    }
    const minutesToTime = total => {
        const clamped = Math.max(0, Math.min(24 * 60 - 1, Math.round(total)))
        return `${String(Math.floor(clamped / 60)).padStart(2, '0')}:${String(clamped % 60).padStart(2, '0')}`
    }
    const snap15 = total => Math.round(total / 15) * 15
    const runZoneOf = target => target?.closest?.('[data-run-planer] [data-run-zone]')
    const runChipOf = target => target?.closest?.('[data-run-module]')
    let runDragChip = null

    const runPlaceModule = async (chip, planer, dayIndex, startsAt) => {
        if (planer.dataset.busy === '1') return null
        planer.dataset.busy = '1'
        const moduleId = chip.dataset.moduleId
        const response = await fetch(OC.generateUrl(`/apps/flzbqplanung/api/runs/${planer.dataset.runPlaner}/modules/${moduleId}/place`), {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
            body: JSON.stringify({
                dayIndex: dayIndex === null || dayIndex === undefined ? '' : String(dayIndex),
                startsAt,
                runVersion: Number(planer.dataset.runVersion || 0),
                moduleVersion: Number(chip.dataset.moduleVersion || 0),
            }),
        })
        const result = await response.json().catch(() => ({}))
        if (!response.ok) throw new Error(result.error || translate('flzbqplanung', 'Die Platzierung konnte nicht gespeichert werden.'))
        const placed = result.data || {}
        chip.dataset.dayIndex = placed.dayIndex === null || placed.dayIndex === undefined ? '' : String(placed.dayIndex)
        chip.dataset.startsAt = String(placed.startsAt || '')
        chip.dataset.moduleVersion = String(placed.version || chip.dataset.moduleVersion || 0)
        const zone = dayIndex === null || dayIndex === ''
            ? planer.querySelector('[data-run-zone][data-day-index=""]')
            : planer.querySelector(`[data-run-zone][data-day-index="${dayIndex}"]`)
        if (zone && chip.parentNode !== zone) zone.appendChild(chip)
        const label = chip.querySelector?.('.bq-planer-module-time')
        if (label && placed.dayIndex !== null && placed.dayIndex !== undefined && placed.dayIndex !== '') {
            label.textContent = `${placed.startsAt || ''}–${placed.endsAt || ''} · ${chip.dataset.minutes || ''} ${translate('flzbqplanung', 'Min.')}`
        }
        // Jede erfolgreiche Platzierung erhoeht die Run-Version serverseitig um 1
        if (planer.dataset.runVersion !== undefined) {
            planer.dataset.runVersion = String(Number(planer.dataset.runVersion || 0) + 1)
        }
        planer.dataset.busy = '0'
        return placed
    }

    app.addEventListener('dragstart', event => {
        const chip = runChipOf(event.target)
        if (!chip || !chip.closest?.('[data-run-planer]')) return
        runDragChip = chip
        event.dataTransfer?.setData?.('text/plain', String(chip.dataset.moduleId || ''))
    })
    app.addEventListener('dragover', event => {
        if (!runDragChip) return
        if (runZoneOf(event.target)) event.preventDefault()
    })
    app.addEventListener('drop', async event => {
        if (!runDragChip) return
        const zone = runZoneOf(event.target)
        if (!zone) return
        event.preventDefault()
        const chip = runDragChip
        runDragChip = null
        const planer = chip.closest('[data-run-planer]')
        const dayIndex = zone.dataset.dayIndex === '' ? null : Number(zone.dataset.dayIndex)
        const dayStart = timeToMinutes(zone.dataset.dayStart || planer.dataset.dayStart || '08:00') ?? 480
        const dayEnd = timeToMinutes(zone.dataset.dayEnd || planer.dataset.dayEnd || '17:00') ?? 1020
        const rect = typeof zone.getBoundingClientRect === 'function' ? zone.getBoundingClientRect() : { top: 0, height: Math.max(1, dayEnd - dayStart) }
        const pxPerMin = rect.height > 0 ? rect.height / Math.max(1, dayEnd - dayStart) : 1
        const raw = dayStart + (event.clientY - rect.top) / pxPerMin
        const minutes = Math.max(dayStart, Math.min(dayEnd, snap15(raw)))
        try {
            await runPlaceModule(chip, planer, dayIndex, minutesToTime(minutes))
        } catch (error) {
            if (planer) planer.dataset.busy = '0'
            if (feedback) {
                feedback.textContent = error instanceof Error ? error.message : String(error)
                feedback.dataset.state = 'error'
            }
        }
    })
    app.addEventListener('dragend', () => { runDragChip = null })
    app.addEventListener('keydown', async event => {
        const chip = runChipOf(event.target)
        if (!chip || !chip.closest?.('[data-run-planer]')) return
        const planer = chip.closest('[data-run-planer]')
        const zones = Array.from(planer.querySelectorAll('[data-run-zone]') || [])
        const dayZones = zones.filter(z => z.dataset.dayIndex !== '')
        const currentIndex = chip.dataset.dayIndex === '' ? 0 : Number(chip.dataset.dayIndex)
        const dayStart = timeToMinutes(planer.dataset.dayStart || '08:00') ?? 480
        const dayEnd = timeToMinutes(planer.dataset.dayEnd || '17:00') ?? 1020
        let dayIndex = null
        let startsAt = null
        if (event.key === 'ArrowRight') {
            const next = currentIndex + 1
            if (next >= 1 && next <= dayZones.length) dayIndex = next
        } else if (event.key === 'ArrowLeft') {
            const prev = currentIndex - 1
            dayIndex = prev < 1 ? null : prev
        } else if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
            const base = timeToMinutes(chip.dataset.startsAt) ?? dayStart
            const delta = event.key === 'ArrowUp' ? -15 : 15
            startsAt = minutesToTime(Math.max(dayStart, Math.min(dayEnd, snap15(base + delta))))
            dayIndex = currentIndex >= 1 ? currentIndex : null
        } else {
            return
        }
        if (dayIndex === null && startsAt === null) return
        event.preventDefault()
        const currentStart = timeToMinutes(chip.dataset.startsAt)
        try {
            await runPlaceModule(
                chip,
                planer,
                dayIndex === null ? (startsAt === null ? null : currentIndex >= 1 ? currentIndex : null) : dayIndex,
                startsAt ?? (currentStart !== null ? chip.dataset.startsAt : minutesToTime(dayStart)),
            )
        } catch (error) {
            if (planer) planer.dataset.busy = '0'
            if (feedback) {
                feedback.textContent = error instanceof Error ? error.message : String(error)
                feedback.dataset.state = 'error'
            }
        }
    })
})
