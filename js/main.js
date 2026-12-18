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
// Z65: HTML -> Plaintext (Fallback): <br>/<p>/... -> Zeilenumbruch, Tags strippen, Entities decodieren
const htmlToPlain = html => {
    const named = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'", nbsp: ' ' }
    return String(html)
        .replace(/<br\s*\/?>/gi, '\n')
        .replace(/<\/(p|div|li|ul|ol|h[1-6]|tr|blockquote)\s*>/gi, '\n')
        .replace(/<[^>]+>/g, '')
        .replace(/&(#x[0-9a-f]+|#[0-9]+|[a-z][a-z0-9]*);/gi, (m, ent) => {
            if (ent[0] === '#') {
                const code = ent[1] === 'x' || ent[1] === 'X' ? parseInt(ent.slice(2), 16) : parseInt(ent.slice(1), 10)
                return Number.isFinite(code) ? String.fromCodePoint(code) : m
            }
            return Object.prototype.hasOwnProperty.call(named, ent.toLowerCase()) ? named[ent.toLowerCase()] : m
        })
        .replace(/[ \t]+\n/g, '\n')
        .replace(/\n{3,}/g, '\n\n')
        .trim()
}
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
    // Z48: Vorlagen-Auswahl vor dem Uebernehmen eines Vorschlags (Jahrestabelle/Anlageformular)
    const acceptTemplateOverlay = app.querySelector('[data-accept-template-overlay]')
    const acceptTemplateSelect = app.querySelector('[data-accept-template-select]')
    // Z49: Annehmen (data-accept-confirm, primary) / Abbrechen (data-accept-cancel)
    const acceptTemplateConfirm = app.querySelector('[data-accept-confirm]')
    const acceptTemplateCancel = app.querySelector('[data-accept-cancel]')
    const acceptTemplateStatus = app.querySelector('[data-accept-template-status]')
    const acceptTemplateMonth = app.querySelector('[data-accept-template-month]')

    // Terminvorschlag uebernehmen (POST accept, idempotent serverseitig); Z48: templateKey im Body.
    const acceptProposalFor = async (year, month, templateKey, btn) => {
        btn.disabled = true
        if (feedback) {
            feedback.textContent = translate('flzbqplanung', 'Der Vorschlag wird übernommen …')
            feedback.dataset.state = 'pending'
        }
        try {
            const response = await fetch(OC.generateUrl(`/apps/flzbqplanung/api/proposals/${year}/${month}/accept`), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                body: JSON.stringify({ templateKey }),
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
            // Z41: Jahr des Uebernehmen-Buttons in die URL (?year=) schreiben, damit der
            // Reload im gewählten Jahr bleibt (statt auf das aktuelle Jahr zurueckzuspringen).
            try {
                const url = new URL(location.href)
                url.searchParams.set('year', String(year))
                globalThis.history?.replaceState?.(null, '', url.toString())
            } catch (_) { /* URL nicht manipulierbar — Jahr bleibt clientseitig */ }
            // Run-Liste aktualisieren (server-gerendert -> kurzer Reload).
            setTimeout(() => { location.reload() }, 1200)
        } catch (error) {
            btn.disabled = false
            if (feedback) {
                feedback.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Der Vorschlag konnte nicht übernommen werden.')
                feedback.dataset.state = 'error'
            }
        }
    }

    // Z48: Klick auf "Vorschlag uebernehmen" oeffnet zuerst die Vorlagen-Auswahl (Popup),
    // erst der Confirm-Button schickt den accept-Request mit templateKey.
    app.addEventListener('click', async event => {
        const acceptBtn = event.target?.closest?.('[data-proposal-accept], [data-year-accept]')
        if (!acceptBtn) return
        event.preventDefault()
        const year = Number(acceptBtn.dataset?.year)
        const month = Number(acceptBtn.dataset?.month)
        if (!Number.isInteger(year) || !Number.isInteger(month)) return
        if (acceptTemplateOverlay) {
            acceptTemplateOverlay.dataset.year = String(year)
            acceptTemplateOverlay.dataset.month = String(month)
            if (acceptTemplateMonth) acceptTemplateMonth.textContent = `${String(month).padStart(2, '0')}/${year}`
            if (acceptTemplateStatus) acceptTemplateStatus.textContent = ''
            acceptTemplateOverlay.hidden = false
            acceptTemplateConfirm?.focus?.()
            return
        }
        await acceptProposalFor(year, month, '', acceptBtn)
    })

    // Z49: Abbrechen (data-accept-cancel) schliesst das Overlay ohne accept-Request; ESC/× siehe globaler Overlay-Handler.
    acceptTemplateCancel?.addEventListener('click', () => {
        if (acceptTemplateOverlay) acceptTemplateOverlay.hidden = true
    })

    // Z48: Confirm im Vorlagen-Popup — gewaehlte Vorlage (oder "Leere Vorlage" = '') als templateKey.
    acceptTemplateConfirm?.addEventListener('click', async () => {
        const overlay = acceptTemplateOverlay
        const year = Number(overlay?.dataset?.year)
        const month = Number(overlay?.dataset?.month)
        if (!Number.isInteger(year) || !Number.isInteger(month)) return
        const templateKey = String(acceptTemplateSelect?.value ?? '')
        acceptTemplateConfirm.disabled = true
        if (acceptTemplateStatus) acceptTemplateStatus.textContent = translate('flzbqplanung', 'Der Vorschlag wird übernommen …')
        try {
            await acceptProposalFor(year, month, templateKey, acceptTemplateConfirm)
            if (overlay) overlay.hidden = true
        } catch (error) {
            if (acceptTemplateStatus) acceptTemplateStatus.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Der Vorschlag konnte nicht übernommen werden.')
        } finally {
            acceptTemplateConfirm.disabled = false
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
    // Z43: Es gibt mehrere Planer-Scopes — den Vorlagen-Planer (Tab "Vorlagen") und je
    // BQ-Durchlauf einen Run-Planer ([data-run-planer]) mit denselben Hooks (data-planer-*).
    const planerZones = Array.from(app.querySelectorAll('[data-planer-zone]') || [])
    const planerScopes = Array.from(app.querySelectorAll('[data-planer]') || [])
    const templatePlaner = planerScopes.find(scope => !scope.dataset.runPlaner) || planerScopes[0] || null
    const scopeOfChip = chip => chip?.closest?.('[data-planer]') || null
    const zonesOfScope = scope => Array.from((scope || app).querySelectorAll('[data-planer-zone]') || [])
    // Z43: Dialog eines Scopes aufloesen (Run-Dialog liegt als sibling neben [data-run-planer]).
    const dialogOfScope = scope => {
        if (scope && scope.dataset.runPlaner) {
            return scope.parentElement?.querySelector(':scope > [data-planer-dialog]')
                || scope.parentElement?.querySelector('[data-planer-dialog]')
                || null
        }
        return app.querySelector('#bq-planer-dialog')
    }
    const formOfDialog = dialog => dialog ? dialog.querySelector('[data-planer-form]') : null
    // Modul-Pool ein-/ausklappbar (details/summary); Zustand lokal merken (pro Scope getrennt).
    for (const planerPool of Array.from(app.querySelectorAll('[data-planer-pool]') || [])) {
        // aria-expanded + Collapse-Leiste synchronisieren (Z15)
        const planerSide = planerPool.closest?.('.bq-planer-side') || null
        const poolKey = 'flzbqplanung.planerPoolOpen' + (planerPool.closest?.('[data-run-planer]')?.dataset.runPlaner ? `.run${planerPool.closest('[data-run-planer]').dataset.runPlaner}` : '')
        const syncPoolState = () => {
            planerPool.setAttribute('aria-expanded', planerPool.open ? 'true' : 'false')
            planerSide?.classList?.toggle('bq-planer-side-collapsed', !planerPool.open)
        }
        try {
            const savedPool = globalThis.localStorage?.getItem(poolKey)
            if (savedPool !== null && savedPool !== undefined) planerPool.open = savedPool === '1'
        } catch (_) { /* localStorage nicht verfuegbar: Default (open) bleibt */ }
        syncPoolState()
        planerPool.addEventListener('toggle', () => {
            try { globalThis.localStorage?.setItem(poolKey, planerPool.open ? '1' : '0') } catch (_) { /* ignorieren */ }
            syncPoolState()
        })
    }
    const planerDialog = app.querySelector('#bq-planer-dialog')
    const planerForm = planerDialog ? planerFormOf(planerDialog) : app.querySelector('[data-planer-form]')
    function planerFormOf(dialog) { return dialog ? dialog.querySelector('[data-planer-form]') : null }
    // Z19: Preset-Farb-Swatches an ALLEN Modul-Farb-Inputs (Vorlagen- + Run-Planer-Overlays)
    for (const colorInput of Array.from(app.querySelectorAll('[data-planer-form] [name="color"]') || [])) {
        globalThis.OCA.FlzBqPlanning.ColorSwatches?.attach(colorInput)
    }
    const planerDialogStatus = planerDialog ? planerDialog.querySelector('[data-planer-dialog-status]') : null
    // Belegbare Kurstage: day_index 1..workdayCount (aus den Planungs-Settings,
    // im Scroll-Wrapper als data-workday-count). Sonntag-Spalten und Spalten
    // jenseits der Kursdauer tragen data-planer-disabled und sind keine Drop-Ziele.
    const planerScroll = (templatePlaner || app).querySelector('.bq-planer-scroll')
    const planerWorkdayCount = Math.max(1, Number(planerScroll?.dataset.workdayCount ?? 10))
    const planerDays = Array.from({ length: planerWorkdayCount }, (_, i) => i + 1)
    const daysOfScope = scope => {
        const count = Math.max(1, Number((scope || templatePlaner || app).querySelector('.bq-planer-scroll')?.dataset.workdayCount ?? planerWorkdayCount))
        return Array.from({ length: count }, (_, i) => i + 1)
    }
    // Z20: zoneOf('') liefert die Pool-Zone (nicht die deaktivierten Sonntags-Marker).
    // Z43: scope-bezogen, damit Run-Pool und Vorlagen-Pool nicht kollidieren.
    const zoneOf = (dayIndex, scope) => zonesOfScope(scope).find(zone => String(zone.dataset.dayIndex || '') === String(dayIndex ?? '') && (String(dayIndex ?? '') !== '' || zone.dataset.planerDisabled !== '1')) || null
    // Z20: Pool (dayIndex '') ist zulaessiges Drop-Ziel; deaktivierte Zonen (Sonntag) nicht.
    const isDroppableZone = (zone) => !!zone && zone.dataset.planerDisabled !== '1'
    // Zeitachse der Wochentabelle (aus den data-Attributen des Planer-Rasters gelesen;
    // jede Wochenzeile hat eine identische Achse).
    const planerWeeks = Array.from(app.querySelectorAll('[data-planer-week]') || [])
    // Z43: Referenz-Woche ist die des Vorlagen-Planers (Run-Wochen tragen dieselben Werte)
    const planerWeek = (templatePlaner ? templatePlaner.querySelector('[data-planer-week]') : null) || planerWeeks[0] || null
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
    // Nächster/vorheriger Kurstag (1..workdayCount), zyklisch. Z43: scope-bezogen (Run-Planer
    // kann eine andere Kurstag-Anzahl haben als der Vorlagen-Planer).
    const stepDay = (dayIndex, delta, scope) => {
        const days = daysOfScope(scope)
        let day = dayIndex === '' || dayIndex === null || dayIndex === undefined ? 1 : Number(dayIndex)
        if (!days.includes(day)) day = 1
        let idx = days.indexOf(day)
        idx = (idx + delta + days.length) % days.length
        return days[idx]
    }
    // Z45.2: Dozentinnen-Label aus der serverseitigen id=>Label-Map (data-lecturer-labels)
    // bzw. externer Freitext; leer = keine Dozentin zugeordnet.
    const lecturerLabelMap = (() => { try { return JSON.parse(app.dataset.lecturerLabels || '{}') } catch (_) { return {} } })()
    const lecturerLabelOf = (id, external) => {
        const lid = Number(id || 0)
        if (lid > 0 && lecturerLabelMap[String(lid)]) return String(lecturerLabelMap[String(lid)])
        return String(external || '').trim()
    }
    const setChipLecturer = (chip) => {
        const el = chip.querySelector?.('[data-planer-lecturer]')
        if (!el) return
        // Z46: Marker 'lead' zeigt die Sammelauswahl "Verantwortliche PFK" (Run: aufgelöste Haupt-PFK via lecturerId)
        const label = chip.dataset.lecturerMode === 'lead' && !chip.dataset.lecturerId
            ? translate('flzbqplanung', 'Verantwortliche PFK')
            : lecturerLabelOf(chip.dataset.lecturerId, chip.dataset.lecturerExternal)
        el.textContent = label
        el.hidden = label === ''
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
        // Z45.2/Z46: Dozent-Zuordnung am Chip mitfuehren (Modus lead/external/none + id ODER Legacy-Name)
        chip.dataset.lecturerMode = module.lecturerMode === null || module.lecturerMode === undefined ? 'none' : String(module.lecturerMode)
        chip.dataset.lecturerId = module.lecturerId === null || module.lecturerId === undefined ? '' : String(module.lecturerId)
        chip.dataset.lecturerExternal = module.lecturerExternal === null || module.lecturerExternal === undefined ? '' : String(module.lecturerExternal)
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
        // Z45.2: kleines Dozentinnen-Label in der TITEL-Zeile (Ellipsis erlaubt);
        // Titel + Label teilen sich Zeile 1 (titlerow), Zeit bleibt Zeile 2.
        const lecturer = document.createElement('span')
        lecturer.className = 'bq-planer-module-lecturer'
        lecturer.setAttribute('data-planer-lecturer', '')
        const titleRow = document.createElement('span')
        titleRow.className = 'bq-planer-module-titlerow'
        titleRow.append(title, lecturer)
        line.append(titleRow, timeLabel)
        setChipLecturer(chip)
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
    const movePlanerModule = async (moduleId, dayIndex, beforeModuleId, startsAt, chip) => {
        // Z43: Run-Scope ([data-run-planer]) -> PUT place am Run, sonst Vorlagen-Template-Move.
        const scope = chip ? scopeOfChip(chip) : null
        const runPlaner = scope && scope.dataset.runPlaner ? scope : null
        if (runPlaner) {
            const payload = {
                dayIndex: dayIndex === '' || dayIndex === null || dayIndex === undefined ? '' : String(dayIndex),
                // Z43-Fix: startsAt undefined (horizontaler Tag-Wechsel per Pfeiltaste) -> bisherige
                // Startzeit des Chips mitsenden; nur explizit null (Pool) sendet '' (ungeplant).
                startsAt: startsAt === null ? '' : (startsAt === undefined ? String(chip?.dataset.startsAt ?? '') : String(startsAt)),
                runVersion: Number(runPlaner.dataset.runVersion || 0),
                moduleVersion: Number(chip?.dataset.moduleVersion || 0),
            }
            const response = await fetch(OC.generateUrl(`/apps/flzbqplanung/api/runs/${encodeURIComponent(runPlaner.dataset.runPlaner)}/modules/${encodeURIComponent(moduleId)}/place`), {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                body: JSON.stringify(payload),
            })
            let result = {}
            try { result = await response.json() } catch (_) { result = {} }
            if (!response.ok) throw new Error(result.error || translate('flzbqplanung', 'Die Platzierung konnte nicht gespeichert werden.'))
            // Jede erfolgreiche Platzierung erhoeht die Run-Version serverseitig um 1
            runPlaner.dataset.runVersion = String(Number(runPlaner.dataset.runVersion || 0) + 1)
            if (chip && result.data && result.data.version !== undefined) chip.dataset.moduleVersion = String(result.data.version)
            // Antwort an das einheitliche applyServerModule-Format angleichen
            return { modules: [result.data || { id: Number(moduleId), dayIndex: payload.dayIndex === '' ? null : Number(payload.dayIndex), startsAt: payload.startsAt === '' ? null : payload.startsAt }] }
        }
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
            // Z45.2: Dozent-Zuordnung uebernehmen
            if (serverModule.lecturerMode !== undefined) chip.dataset.lecturerMode = serverModule.lecturerMode === null ? 'none' : String(serverModule.lecturerMode)
            if (serverModule.lecturerId !== undefined) chip.dataset.lecturerId = serverModule.lecturerId === null ? '' : String(serverModule.lecturerId)
            if (serverModule.lecturerExternal !== undefined) chip.dataset.lecturerExternal = serverModule.lecturerExternal === null ? '' : String(serverModule.lecturerExternal)
            setChipLecturer(chip)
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
        // Z43: Zone innerhalb des Chips-Scopes suchen (Run-Pool vs. Vorlagen-Pool getrennt)
        const scope = scopeOfChip(chip)
        const zone = zoneOf(dayIndex, scope)
        if (!zone) return
        chip.dataset.dayIndex = dayIndex === null || dayIndex === undefined ? '' : String(dayIndex)
        // Z20: Block-Layout nur in Tages-Spalten, im Pool einfacher Chip
        chip.classList?.toggle('bq-planer-block', dayIndex !== '')
        const beforeChip = beforeModuleId ? zone.querySelector?.(`[data-planer-module][data-module-id="${beforeModuleId}"]`) : null
        zone.append(chip)
        if (beforeChip && beforeChip !== chip && zone.insertBefore) zone.insertBefore(chip, beforeChip)
        positionChip(chip)
        // Z20: Pool-Zaehler sofort aktualisieren (ohne Reload) — im Scope des Chips
        const poolCount = (scope || app).querySelector('[data-planer-pool-count]')
        if (poolCount) {
            const pool = zoneOf('', scope)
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
            const zoneScope = zone.closest?.('[data-planer]') || null
            const chip = (zoneScope || app).querySelector(`[data-planer-module][data-module-id="${planerDragModuleId}"]`)
                || app.querySelector(`[data-planer-module][data-module-id="${planerDragModuleId}"]`)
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
                // Z43: gezogenen Chip am Drag-Source-Marker erkennen (Scope-uebergreifend eindeutig)
                const chip = app.querySelector('[data-planer-module].bq-planer-drag-source')
                    || app.querySelector(`[data-planer-module][data-module-id="${planerDragModuleId}"]`)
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
            // Z43: Chip im Scope der Ziel-Zone suchen (Run- und Vorlagen-IDs getrennt halten)
            const zoneScope = zone.closest?.('[data-planer]') || null
            const chip = (zoneScope || app).querySelector(`[data-planer-module][data-module-id="${moduleId}"]`)
                || app.querySelector(`[data-planer-module][data-module-id="${moduleId}"]`)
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
            movePlanerModule(moduleId, dayIndex, beforeModuleId, dayIndex === '' ? null : (startsAt === null ? undefined : startsAt), chip).then(data => {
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
                movePlanerModule(chip.dataset.moduleId, null, null, null, chip).then(data => {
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
                const chipScope = scopeOfChip(chip)
                const zone = zoneOf(chip.dataset.dayIndex, chipScope)
                const current = minutesOfClock(chip.dataset.startsAt) ?? Number(zone?.dataset.dayStart ?? planerRangeStart)
                const delta = event.key === 'ArrowUp' ? -15 : 15
                const startsAt = clockOfMinutes(clampStartForZone(zone, chip, snapQuarter(current + delta)))
                if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modulzuordnung wird gespeichert …'); feedback.dataset.state = 'pending' }
                movePlanerModule(chip.dataset.moduleId, chip.dataset.dayIndex, null, startsAt, chip).then(data => {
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
            const chipScope = scopeOfChip(chip)
            const next = stepDay(chip.dataset.dayIndex, event.key === 'ArrowRight' ? 1 : -1, chipScope)
            if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modulzuordnung wird gespeichert …'); feedback.dataset.state = 'pending' }
            movePlanerModule(chip.dataset.moduleId, next, null, undefined, chip).then(data => {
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
            movePlanerModule(chip.dataset.moduleId, chip.dataset.dayIndex, null, startsAt, chip).then(data => {
                chip.dataset.startsAt = startsAt
                applyServerModule(chip, data)
            }).catch(() => {})
        })
        const planerDialogTitle = app.querySelector('#bq-planer-dialog-title')
        const curriculumVersionInput = app.querySelector('form[data-curriculum-template-form] input[name="expectedVersion"]')
        // Z43: Run-Planer-Scope eines Dialogs aufloesen (Run-Dialog liegt im [data-run-editor]
        // neben seinem [data-run-planer]); null = Vorlagen-Scope.
        const runPlanerOfDialog = dialog => {
            const editor = dialog?.closest?.('[data-run-editor]')
            return editor ? editor.querySelector('[data-run-planer]') : null
        }
        const titleOfDialog = dialog => dialog ? dialog.querySelector('h3') : null
        const statusOfDialog = dialog => dialog ? dialog.querySelector('[data-planer-dialog-status]') : null
        const resetPlanerDialog = (dialog) => {
            const dlg = dialog || planerDialog
            const form = formOfDialog(dlg)
            if (!form) return
            const runPlaner = runPlanerOfDialog(dlg)
            form.reset()
            form.dataset.mode = 'create'
            form.dataset.moduleId = ''
            form.dataset.globalModuleId = ''
            form.dataset.moduleVersion = ''
            const delBtnReset = form.querySelector('[data-planer-module-delete]')
            if (delBtnReset) delBtnReset.hidden = true
            form.dataset.endpoint = runPlaner
                ? `/api/runs/${encodeURIComponent(runPlaner.dataset.runPlaner)}/modules`
                : '/api/curriculum-template/modules' + templateQuery()
            form.dataset.method = 'POST'
            const title = titleOfDialog(dlg)
            if (title) title.textContent = translate('flzbqplanung', 'Neues Modul')
        }
        const openPlanerDialogForEdit = (chip) => {
            const scope = scopeOfChip(chip)
            const dialog = dialogOfScope(scope)
            const form = formOfDialog(dialog)
            if (!dialog || !form) return
            const runPlaner = scope && scope.dataset.runPlaner ? scope : null
            const ds = chip.dataset
            form.dataset.mode = 'edit'
            form.dataset.moduleId = String(ds.moduleId || '')
            form.dataset.globalModuleId = String(ds.globalModuleId || ds.moduleId || '')
            // Z43: Run-Scope — Versionen/Datumswerte des Chips fuer das flache Run-Payload mitfuehren
            form.dataset.moduleVersion = String(ds.moduleVersion || '0')
            form.dataset.date = String(ds.date || '')
            form.dataset.startsAt = String(ds.startsAt || '')
            form.dataset.endsAt = String(ds.endsAt || '')
            form.dataset.additionalCapacity = String(ds.additionalCapacity || '0')
            const delBtn = form.querySelector('[data-planer-module-delete]')
            if (delBtn) delBtn.hidden = false
            form.dataset.endpoint = runPlaner
                ? `/api/runs/${encodeURIComponent(runPlaner.dataset.runPlaner)}/modules/${encodeURIComponent(ds.moduleId || '')}`
                : `/api/curriculum-template/modules/${encodeURIComponent(ds.moduleId || '')}` + templateQuery()
            form.dataset.method = 'PUT'
            form.querySelector('[name="title"]').value = ds.title || ''
            form.querySelector('[name="minutes"]').value = ds.minutes || '45'
            form.querySelector('[name="color"]').value = ds.color || '#4a90d9'
            globalThis.OCA.FlzBqPlanning.ColorSwatches?.sync(form.querySelector('[name="color"]'))
            const dayIndexInput = form.querySelector('[name="dayIndex"]')
            if (dayIndexInput) dayIndexInput.value = ds.dayIndex || ds.weekday || ''
            // Z46: Dozentin vorbefuellen — einzelnes Dropdown; Marker 'lead' wird als value=lead gesetzt
            const lecturerSelect = form.querySelector('[name="lecturerId"]')
            if (lecturerSelect) {
                if ((ds.lecturerMode || '') === 'lead') lecturerSelect.value = 'lead'
                else if (ds.lecturerId && lecturerSelect.querySelector(`option[value="${ds.lecturerId}"]`)) lecturerSelect.value = String(ds.lecturerId)
                else lecturerSelect.value = ''
            }
            const title = titleOfDialog(dialog)
            if (title) title.textContent = translate('flzbqplanung', 'Modul bearbeiten')
            const status = statusOfDialog(dialog)
            if (status) status.textContent = ''
            dialog.hidden = false
            form.querySelector('[name="title"]')?.focus()
        }
        // Z43: "Neues Modul" pro Scope binden (Vorlagen-Planer + jeder Run-Planer)
        for (const newBtn of Array.from(app.querySelectorAll('[data-planer-new]') || [])) {
            newBtn.addEventListener('click', () => {
                const scope = newBtn.closest?.('[data-run-planer]') || templatePlaner
                const dialog = dialogOfScope(scope)
                const form = formOfDialog(dialog)
                if (!dialog || !form) return
                resetPlanerDialog(dialog)
                dialog.hidden = false
                const status = statusOfDialog(dialog)
                if (status) status.textContent = ''
                form.querySelector('[name="title"]')?.focus()
            })
        }
        // Edit-Button pro Chip: Dialog mit aktuellen Modul-Daten vorausgefüllt öffnen.
        app.addEventListener('click', event => {
            const editBtn = event.target?.closest?.('[data-planer-edit]')
            if (!editBtn) return
            const chip = editBtn.closest?.('[data-planer-module]')
            if (!chip) return
            event.preventDefault()
            openPlanerDialogForEdit(chip)
        })
        // Z43: Close-Buttons pro Dialog binden (Vorlagen- + Run-Planer)
        for (const closeBtn of Array.from(app.querySelectorAll('[data-planer-dialog-close]') || [])) {
            closeBtn.addEventListener('click', () => {
                const dialog = closeBtn.closest?.('[data-planer-dialog]')
                if (!dialog) return
                dialog.hidden = true
                resetPlanerDialog(dialog)
            })
        }
        // Z30: globales Modul löschen — nur nach Bestaetigungs-Dialog mit Konsequenztext.
        // Z43: im Run-Scope wird stattdessen das Run-Snapshot-Modul gelöscht (DELETE run module).
        for (const delBtn of Array.from(app.querySelectorAll('[data-planer-form] [data-planer-module-delete]') || [])) {
            delBtn.addEventListener('click', () => {
                const form = delBtn.closest?.('[data-planer-form]')
                const dialog = delBtn.closest?.('[data-planer-dialog]')
                if (!form) return
                const runPlaner = runPlanerOfDialog(dialog)
                const moduleId = String(form.dataset.moduleId || '')
                const globalModuleId = String(form.dataset.globalModuleId || '')
                if (!moduleId && !globalModuleId) return
                const title = String(form.querySelector('[name="title"]')?.value || '')
                const minutes = String(form.querySelector('[name="minutes"]')?.value || '0')
                const message = runPlaner
                    ? translate('flzbqplanung', 'Modul „{title}“ ({minutes} Min.) wird aus diesem BQ-Durchlauf entfernt. Dieser Schritt kann nicht rückgängig gemacht werden.', { title, minutes })
                    : translate('flzbqplanung', 'Modul „{title}“ ({minutes} Min.) wird GLOBal gelöscht — in der Bibliothek und in ALLEN Vorlagen inkl. aller Platzierungen. Dieser Schritt kann nicht rückgängig gemacht werden.', { title, minutes })
                const heading = translate('flzbqplanung', 'Modul löschen?')
                const run = async (ok) => {
                    if (!ok) return
                    try {
                        let response
                        if (runPlaner) {
                            const runVersion = Number(runPlaner.dataset.runVersion || 0)
                            response = await fetch(OC.generateUrl(`/apps/flzbqplanung/api/runs/${encodeURIComponent(runPlaner.dataset.runPlaner)}/modules/${encodeURIComponent(moduleId)}?runVersion=${runVersion}`), {
                                method: 'DELETE',
                                headers: { requesttoken: OC.requestToken },
                            })
                        } else {
                            response = await fetch(OC.generateUrl(`/apps/flzbqplanung/api/curriculum-template/modules/${encodeURIComponent(globalModuleId)}${templateQuery()}`), {
                                method: 'DELETE',
                                headers: { requesttoken: OC.requestToken },
                            })
                        }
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
        }
        // Z43: Escape schliesst jeden offenen Planer-Dialog (alle Scopes)
        document.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return
            for (const dlg of Array.from(app.querySelectorAll('[data-planer-dialog]') || [])) {
                if (dlg && !dlg.hidden) {
                    dlg.hidden = true
                    resetPlanerDialog(dlg)
                }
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
            // Z43: nur den Vorlagen-Planer umstellen (Run-Planer liest die Zeiten serverseitig)
            const weeks = planerWeeks.filter(w => !(w.closest?.('[data-run-planer]')))
            const zones = planerZones.filter(z => !(z.closest?.('[data-run-planer]')))
            const rangeStart = Math.max(360, Math.floor(startMin / 60) * 60)
            let rangeEnd = Math.min(1320, (Math.floor(endMin / 60) + 1) * 60)
            if (rangeEnd <= rangeStart) rangeEnd = Math.min(1320, rangeStart + 60)
            for (const week of weeks) {
                week.dataset.rangeStart = String(rangeStart)
                week.dataset.rangeEnd = String(rangeEnd)
            }
            for (const zone of zones) {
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
        // Z57: Info-/Edit-Overlays der Dozentinnen-Uebersicht werden ueber die zentrale
        // data-open-overlay-Delegation (Z37) geoeffnet — kein Tooltip-Span mehr (Z56-Tooltip entfernt).
        // Z54/Z59: Zuordnung Dozentin×BQ bzw. Dozentin×Modul mit konkretem Termin — Status (geplant/angefragt/eingebucht) und Kommentar serverseitig persistieren
        const saveAssignment = async (rowEl) => {
            const runId = String(rowEl?.dataset?.assignmentRun || '')
            const moduleId = String(rowEl?.dataset?.assignmentModule || '')
            const lecturerRow = rowEl?.closest?.('tr[data-lecturer-overview]')
            const lecturerId = Number(lecturerRow?.dataset?.lecturerOverview || 0)
            if (!runId || !lecturerId) return
            const statusEl = rowEl.querySelector('[data-assignment-status]')
            const commentEl = rowEl.querySelector('[data-assignment-comment]')
            const status = String(statusEl?.value || 'planned')
            const comment = String(commentEl?.value ?? '')
            if (feedback) {
                feedback.textContent = translate('flzbqplanung', 'Zuordnung wird gespeichert …')
                feedback.dataset.state = 'pending'
            }
            try {
                // Z59: Modul-Level-Zeilen (data-assignment-module) speichern pro Modul inkl. Termin
                const assignmentUrl = moduleId
                    ? `/apps/flzbqplanung/api/runs/${runId}/modules/${moduleId}/assignment`
                    : `/apps/flzbqplanung/api/runs/${runId}/assignment`
                const response = await fetch(OC.generateUrl(assignmentUrl), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                    body: JSON.stringify({ lecturerId, status, comment }),
                })
                let result = {}
                try { result = await response.json() } catch (_) { result = {} }
                if (!response.ok) throw new Error(result.error || translate('flzbqplanung', 'Die Zuordnung konnte nicht gespeichert werden.'))
                if (feedback) {
                    feedback.textContent = translate('flzbqplanung', 'Zuordnung gespeichert.')
                    feedback.dataset.state = 'ok'
                }
            } catch (error) {
                if (feedback) {
                    feedback.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Die Zuordnung konnte nicht gespeichert werden.')
                    feedback.dataset.state = 'error'
                }
            }
        }
        app.addEventListener('change', async event => {
            const statusEl = event.target?.closest?.('[data-assignment-status]')
            const commentEl = event.target?.closest?.('[data-assignment-comment]')
            const rowEl = (statusEl || commentEl)?.closest?.('[data-assignment-row]')
            if (!rowEl) return
            await saveAssignment(rowEl)
        })
        // Z63: RTE im Tab „Mailvorlagen“ — HTML wird in das versteckte Input gespiegelt (wie IBF-Kurzbeschreibung)
        for (const rte of Array.from(app.querySelectorAll('[data-mail-rte]') || [])) {
            const form = rte.closest?.('form')
            const hidden = form ? form.querySelector('input[name="mailTemplate"]') : null
            const syncRte = () => { if (hidden) hidden.value = rte.innerHTML }
            rte.addEventListener('input', syncRte)
            rte.addEventListener('blur', syncRte)
            rte.addEventListener('paste', event => {
                event.preventDefault()
                const text = event.clipboardData ? String(event.clipboardData.getData('text/plain') || '') : ''
                if (typeof document.execCommand === 'function') {
                    document.execCommand('insertText', false, text)
                } else {
                    rte.textContent = (rte.textContent || '') + text
                }
                syncRte()
            })
            syncRte()
        }
        // Z65: Compose-RTE im Overlay „Anfrage verfassen“ — Plain-Anzeige live aus dem HTML ableiten
        for (const rte of Array.from(app.querySelectorAll('[data-compose-rte]') || [])) {
            const overlay = rte.closest?.('[data-overlay="mail-compose"]')
            const plain = overlay && typeof overlay.querySelector === 'function' ? overlay.querySelector('[data-compose-plain]') : null
            rte.addEventListener('input', () => { if (plain) plain.textContent = htmlToPlain(rte.innerHTML) })
        }
        // Z65: Toolbar des Compose-RTE (Overlay) — wie IBF/Einstellungen
        app.addEventListener('click', event => {
            const cmdBtn = event.target?.closest?.('[data-compose-rte-cmd]')
            const linkBtn = event.target?.closest?.('[data-compose-rte-link]')
            const btn = cmdBtn || linkBtn
            if (!btn) return
            const overlay = btn.closest?.('[data-overlay="mail-compose"]')
            const rte = overlay && typeof overlay.querySelector === 'function' ? overlay.querySelector('[data-compose-rte]') : null
            if (!rte) return
            event.preventDefault()
            rte.focus?.()
            if (cmdBtn) {
                if (typeof document.execCommand === 'function') document.execCommand(cmdBtn.dataset.composeRteCmd, false)
            } else {
                const url = typeof prompt === 'function' ? String(prompt(translate('flzbqplanung', 'Link-Adresse eingeben (https://…):'), 'https://') || '').trim() : ''
                if (!/^https?:\/\/.+/i.test(url)) return
                if (typeof document.execCommand === 'function') document.execCommand('createLink', false, url)
            }
            const plain = overlay.querySelector('[data-compose-plain]')
            if (plain) plain.textContent = htmlToPlain(rte.innerHTML)
        })
        // Z65: HTML/Plain-Toggle im Compose-Overlay
        app.addEventListener('click', event => {
            const viewBtn = event.target?.closest?.('[data-compose-view]')
            if (!viewBtn) return
            const overlay = viewBtn.closest?.('[data-overlay="mail-compose"]')
            if (!overlay || typeof overlay.querySelector !== 'function') return
            const rte = overlay.querySelector('[data-compose-rte]')
            const plain = overlay.querySelector('[data-compose-plain]')
            const showHtml = viewBtn.dataset.composeView !== 'plain'
            if (rte) rte.hidden = !showHtml
            if (plain) plain.hidden = showHtml
        })
        // Z64: Toolbar des Mail-RTE im Tab „Einstellungen“ (wie IBF-Kurzbeschreibung) —
        // delegiert, damit sie unabhaengig vom aktiven Tab greift.
        app.addEventListener('click', event => {
            const cmdBtn = event.target?.closest?.('[data-mail-rte-cmd]')
            const linkBtn = event.target?.closest?.('[data-mail-rte-link]')
            const btn = cmdBtn || linkBtn
            if (!btn) return
            const form = btn.closest?.('form')
            const rte = form && typeof form.querySelector === 'function' ? form.querySelector('[data-mail-rte]') : null
            if (!rte) return
            event.preventDefault()
            rte.focus()
            if (cmdBtn) {
                if (typeof document.execCommand === 'function') document.execCommand(cmdBtn.dataset.mailRteCmd, false)
            } else {
                const url = typeof prompt === 'function' ? String(prompt(translate('flzbqplanung', 'Link-Adresse eingeben (https://…):'), 'https://') || '').trim() : ''
                if (!/^https?:\/\/.+/i.test(url)) return
                if (typeof document.execCommand === 'function') document.execCommand('createLink', false, url)
            }
            const hidden = form.querySelector('input[name="mailTemplate"]')
            if (hidden) hidden.value = rte.innerHTML
        })
        // Z63: Anfrage-Mail — Compose-Overlay mit änderbarer Copy-Vorlage (serverseitig gerendertes Template,
        // mehrere Modul-Termine de-DE); Mehrfachauswahl über Checkboxen (data-assignment-select) fasst eine Anfrage zusammen.
        app.addEventListener('click', async event => {
            const mailBtn = event.target?.closest?.('[data-assignment-mail]')
            if (!mailBtn) return
            event.preventDefault()
            const rowEl = mailBtn.closest?.('[data-assignment-row]')
            const lecturerRow = rowEl?.closest?.('tr[data-lecturer-overview]')
            if (!rowEl || !lecturerRow) return
            const lecturerId = Number(lecturerRow.dataset?.lecturerOverview || 0)
            const email = String(lecturerRow.dataset?.lecturerEmail || '')
            const runId = String(rowEl.dataset?.assignmentRun || '')
            // Z63: alle angekreuzten Module dieser Dozentin (Mehrfachauswahl); Fallback: das Modul der Klick-Zeile
            const checked = Array.from(typeof lecturerRow.querySelectorAll === 'function' ? lecturerRow.querySelectorAll('[data-assignment-select]:checked') : [])
                .map(cb => Number(cb.value || 0)).filter(id => id > 0)
            const moduleIds = checked.length > 0 ? checked : (Number(rowEl.dataset?.assignmentModule || 0) > 0 ? [Number(rowEl.dataset.assignmentModule)] : [])
            if (!lecturerId || moduleIds.length === 0) return // kein sinnvoller Kontext -> kein Overlay
            // eine Anfrage über alle ausgewählten Module persistieren (Z62-Regel pro Modul serverseitig)
            if (runId && lecturerId && moduleIds.length > 0) {
                try {
                    await fetch(OC.generateUrl(`/apps/flzbqplanung/api/runs/${runId}/modules/assignment`), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                        body: JSON.stringify({ moduleIds, lecturerId, status: 'requested', comment: '' }),
                    })
                } catch (_) { /* Status-Update ist best effort; Mail-Overlay öffnet trotzdem */ }
            }
            // Mail-Preview serverseitig rendern (Template + Platzhalter + Modul-Termine de-DE)
            let preview = null
            if (lecturerId && moduleIds.length > 0) {
                try {
                    const res = await fetch(OC.generateUrl('/apps/flzbqplanung/api/mail-preview'), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                        body: JSON.stringify({ lecturerId, moduleIds, template: '' }),
                    })
                    if (res.ok) {
                        const json = await res.json()
                        preview = json.data || null
                    }
                } catch (_) { preview = null }
            }
            const overlay = app.querySelector('[data-overlay="mail-compose"]')
            if (!overlay) return
            const subjectEl = overlay.querySelector('[data-mail-compose-subject]')
            const rteEl = overlay.querySelector('[data-compose-rte]')
            const plainEl = overlay.querySelector('[data-compose-plain]')
            if (subjectEl) subjectEl.value = String(preview?.subject || `Anfrage ${rowEl.dataset?.runLabel || ''}`)
            // Z65: RTE wird mit der HTML-Version vorbefuellt (nicht escaped); Plain-Ansicht mit preview.plain
            if (rteEl) rteEl.innerHTML = String(preview?.html ?? preview?.body ?? '')
            if (plainEl) plainEl.textContent = String(preview?.plain ?? (rteEl ? htmlToPlain(rteEl.innerHTML) : ''))
            overlay.dataset.mailTo = email
            openOverlayEl(overlay)
        })
        // Z63: mailto: aus dem Compose-Overlay mit dem (editierbaren) Text
        app.addEventListener('click', event => {
            const sendBtn = event.target?.closest?.('[data-mail-compose-send]')
            if (!sendBtn) return
            event.preventDefault()
            const overlay = sendBtn.closest?.('[data-overlay="mail-compose"]')
            if (!overlay || typeof overlay.querySelector !== 'function') return
            const email = String(overlay.dataset?.mailTo || '')
            const subject = String(overlay.querySelector('[data-mail-compose-subject]')?.value || '')
            // Z65: mailto kann kein HTML — body ist der Plain-Fallback, live aus dem RTE-HTML abgeleitet
            const rte = overlay.querySelector('[data-compose-rte]')
            const html = rte ? String(rte.innerHTML || '') : String(overlay.querySelector('[data-mail-compose-text]')?.value || '')
            const body = htmlToPlain(html)
            globalThis.location.href = `mailto:${encodeURIComponent(email)}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`
        })
        // Z43: Submit pro Form binden (Vorlagen-Dialog + Run-Dialoge); Payload je Scope.
        for (const form of Array.from(app.querySelectorAll('[data-planer-form]') || [])) {
            form.addEventListener('submit', async event => {
                event.preventDefault()
                const dialog = form.closest?.('[data-planer-dialog]')
                const status = statusOfDialog(dialog)
                const runPlaner = runPlanerOfDialog(dialog)
                const fd = new FormData(form)
                const isEdit = form.dataset.mode === 'edit'
                const title = String(fd.get('title') || '')
                const minutes = Number(fd.get('minutes') || 0)
                const color = String(fd.get('color') || '')
                // Z46: Dozentin als einzelnes Dropdown — '' (keine), 'lead' (verantwortliche PFK) oder externe id als String
                const lecturerIdRaw = String(fd.get('lecturerId') || '').trim()
                const lecturerId = lecturerIdRaw === '' ? null : lecturerIdRaw
                let payload
                if (runPlaner) {
                    // Run-Scope: flaches Payload an run#addModule / run#updateModule
                    const slugBase = String(title).toLowerCase()
                        .replace(/\u00e4/g, 'ae').replace(/\u00f6/g, 'oe').replace(/\u00fc/g, 'ue').replace(/\u00df/g, 'ss')
                        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 50) || 'modul'
                    const zoneWithStart = (runPlaner || app).querySelector('[data-planer-zone][data-day-start]')
                    const dayStartMin = Number(zoneWithStart?.dataset.dayStart ?? 480)
                    const startClock = clockOfMinutes(dayStartMin)
                    const endClock = clockOfMinutes(dayStartMin + minutes)
                    payload = isEdit
                        ? {
                            title,
                            minutes,
                            color,
                            date: String(form.dataset.date || runPlaner.dataset.runStart || ''),
                            startsAt: String(form.dataset.startsAt || startClock),
                            endsAt: String(form.dataset.endsAt || endClock),
                            additionalCapacity: Number(form.dataset.additionalCapacity || 0),
                            runVersion: Number(runPlaner.dataset.runVersion || 0),
                            moduleVersion: Number(form.dataset.moduleVersion || 0),
                            lecturerId,
                        }
                        : {
                            moduleKey: `${slugBase}-${Math.random().toString(16).slice(2, 6)}`.slice(0, 64),
                            title,
                            minutes,
                            color,
                            date: String(runPlaner.dataset.runStart || ''),
                            startsAt: startClock,
                            endsAt: endClock,
                            additionalCapacity: 0,
                            version: Number(runPlaner.dataset.runVersion || 0),
                            lecturerId,
                        }
                } else {
                    payload = {
                        module: {
                            title,
                            minutes,
                            color,
                            dayIndex: fd.get('dayIndex') ? Number(fd.get('dayIndex')) : null,
                            lecturerId,
                        },
                    }
                    if (isEdit && curriculumVersionInput) {
                        payload.expectedVersion = Number(curriculumVersionInput.value || 0)
                    }
                }
                const endpoint = form.dataset.endpoint || '/api/curriculum-template/modules'
                const method = form.dataset.method || 'POST'
                if (status) status.textContent = isEdit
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
                    if (runPlaner) {
                        // Z43: Run-Version serverseitig erhoeht — lokal mitfuehren
                        runPlaner.dataset.runVersion = String(Number(runPlaner.dataset.runVersion || 0) + 1)
                    }
                    if (isEdit) {
                        // Bestehenden Chip ohne Reload aktualisieren (Titel/Farbe/Minuten/Wochentag).
                        const moduleId = String(form.dataset.moduleId || '')
                        const module = modules.find(m => String(m.id) === moduleId) || (runPlaner ? { title, minutes, color } : payload.module)
                        const scope = scopeOfChip(form) || runPlaner
                        const chip = (scope || app).querySelector(`[data-planer-module][data-module-id="${moduleId}"]`)
                            || app.querySelector(`[data-planer-module][data-module-id="${moduleId}"]`)
                        if (chip) {
                            chip.dataset.title = String(module.title ?? title)
                            chip.dataset.minutes = String(module.minutes ?? minutes)
                            chip.dataset.color = String(module.color ?? color)
                            if (module.lecturerMode !== undefined) chip.dataset.lecturerMode = module.lecturerMode === null ? 'none' : String(module.lecturerMode)
                            if (module.lecturerId !== undefined) chip.dataset.lecturerId = module.lecturerId === null ? '' : String(module.lecturerId)
                            if (module.lecturerExternal !== undefined) chip.dataset.lecturerExternal = module.lecturerExternal === null ? '' : String(module.lecturerExternal)
                            setChipLecturer(chip)
                            if (module.version !== undefined) chip.dataset.moduleVersion = String(module.version)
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
                        if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modul „{title}“ wurde gespeichert.', { title: chip ? chip.dataset.title : title }); feedback.dataset.state = 'ok' }
                    } else if (runPlaner) {
                        // Z43: neues Run-Modul landet im Pool des Run-Planers (ohne Reload)
                        const newModule = {
                            id: Number(result.data?.id || 0),
                            title,
                            minutes,
                            color,
                            dayIndex: null,
                            startsAt: '',
                            lecturerId,
                        }
                        const chip = buildPlanerChip(newModule)
                        if (chip && newModule.id) chip.dataset.moduleVersion = '1'
                        placeChip(chip, '', null)
                        chip?.focus?.()
                        if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modul „{title}“ wurde angelegt.', { title }); feedback.dataset.state = 'ok' }
                    } else {
                        // Antwort ist die gesamte Vorlage (requireCurrent) — neues Modul darin finden.
                        const module = modules.find(m => String(m.title) === title) || modules[modules.length - 1] || {}
                        const chip = buildPlanerChip(module)
                        placeChip(chip, module.dayIndex === null || module.dayIndex === undefined ? (module.weekday === null || module.weekday === undefined ? '' : String(module.weekday)) : String(module.dayIndex), null)
                        chip.focus?.()
                        if (feedback) { feedback.textContent = translate('flzbqplanung', 'Modul „{title}“ wurde angelegt.', { title: String(module.title || '') }); feedback.dataset.state = 'ok' }
                    }
                    if (dialog) dialog.hidden = true
                    resetPlanerDialog(dialog)
                } catch (error) {
                    if (status) status.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Das Modul konnte nicht gespeichert werden.')
                }
            })
        }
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
            // Z48: gewaehlte Vorlage aus dem Anlageformular als templateKey mitsenden ("" = Leere Vorlage)
            const createTemplateSelect = createBtn.closest?.('form')?.querySelector?.('select[name="templateKey"]')
            const templateKey = String(createTemplateSelect?.value ?? '')
            const acceptResponse = await fetch(OC.generateUrl(`/apps/flzbqplanung/api/proposals/${year}/${month}/accept`), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                body: JSON.stringify({ templateKey }),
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
            // Z41: gewaehltes Jahr in die URL (?year=) schreiben — Reload nach
            // accept/bearbeiten/loeschen und Jahresnavigation bleibt im Jahr.
            try {
                const url = new URL(location.href)
                url.searchParams.set('year', String(year))
                globalThis.history?.replaceState?.(null, '', url.toString())
            } catch (_) { /* URL nicht manipulierbar — Jahr bleibt clientseitig */ }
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
                    // Z38: Monat mit vorhandenem BQ-Durchlauf -> Run-Zeile mit Edit-Button
                    // (oeffnet das bestehende Run-Overlay aus Z37), kein Uebernehmen-Button.
                    if (month.run) {
                        const run = month.run
                        // Z45.3: Run-Zeile zeigt Titel + Zeitraum (Status nur Nebenhinweis in der Status-Spalte)
                        proposalCell.textContent = `${run.label} · ${formatDateDe(run.startsOn)} bis ${formatDateDe(run.endsOn)}`
                        const editBtn = document.createElement('button')
                        editBtn.type = 'button'
                        editBtn.className = 'bq-ibf-icon-btn'
                        editBtn.dataset.runEdit = String(run.id)
                        editBtn.setAttribute('aria-label', translate('flzbqplanung', 'Durchlauf bearbeiten'))
                        editBtn.title = translate('flzbqplanung', 'Durchlauf bearbeiten')
                        const icon = document.createElement('span')
                        icon.className = 'icon icon-edit'
                        icon.setAttribute('aria-hidden', 'true')
                        editBtn.append(icon)
                        proposalCell.append(document.createElement('br'), editBtn)
                        // Z45.3: Teilnehmer-Spalte "x/y" (aktive Anmeldungen / Kapazität)
                        const teilnehmerCell = document.createElement('td')
                        teilnehmerCell.dataset.yearTeilnehmer = String(run.id)
                        teilnehmerCell.textContent = `${Number(run.participants || 0)}/${Number(run.capacity || 0)}`
                        const statusCell = document.createElement('td')
                        const sourceText = (month.calendar?.sources || [])
                            .map(source => `${source.label}: ${sourceStatusLabel(source)}`)
                            .join('; ')
                        const coverage = month.calendar?.complete
                            ? `${translate('flzbqplanung', 'Kalender vollständig.')} ${translate('flzbqplanung', 'konfliktfrei')}`
                            : translate('flzbqplanung', 'Kalenderstand eingeschränkt.')
                        const fallbackNote = month.fallback
                            ? ` ${translate('flzbqplanung', 'Ferienkriterium entfernt, da sonst kein konfliktfreier Termin gefunden wurde.')}`
                            : ''
                        // Z45.3: Status (run.status) nur als dezenten Nebenhinweis, nicht blockierend
                        statusCell.textContent = `${translate('flzbqplanung', 'BQ-Durchlauf für diesen Monat vorhanden.')} (${run.status})${fallbackNote}${sourceText === '' ? '' : ` ${sourceText}`}`
                        statusCell.classList?.add('bq-year-minor-note')
                        row.append(monthCell, proposalCell, teilnehmerCell, statusCell)
                        return row
                    }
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
                    const teilnehmerCell = document.createElement('td')
                    teilnehmerCell.textContent = '—'
                    row.append(monthCell, proposalCell, teilnehmerCell, statusCell)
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
        // Z52: Verantwortliche PFK im Run-Editor (Kopfzeile) — eigener Pfad: KEIN
        // location.reload() (sonst klappt das Overlay sofort zu und der Klick wirkt
        // „tot“); stattdessen „Aktuell:"-Anzeige in place aktualisieren.
        if (form.matches('form[data-run-lead-form]')) {
            event.preventDefault()
            const runId = String(form.dataset.runLeadForm || '')
            const select = form.querySelector('select[name="lecturerId"]')
            const versionInput = form.querySelector('input[name="version"]')
            const current = app.querySelector(`[data-run-lead-current="${runId}"]`)
            const submitBtn = form.querySelector('button[type="submit"]')
            const lecturerId = String(select?.value ?? '')
            if (!runId || lecturerId === '') return
            if (submitBtn) submitBtn.disabled = true
            if (feedback) {
                feedback.textContent = translate('flzbqplanung', 'Änderung wird gespeichert …')
                feedback.dataset.state = 'pending'
            }
            try {
                const response = await fetch(OC.generateUrl(`/apps/flzbqplanung${form.dataset.endpoint}`), {
                    method: form.dataset.method || 'POST',
                    headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                    body: JSON.stringify({ lecturerId: Number(lecturerId), version: Number(versionInput?.value || 0) }),
                })
                let result = {}
                try { result = await response.json() } catch (_) { result = {} }
                if (!response.ok) throw new Error(result.error || translate('flzbqplanung', 'Die Änderung konnte nicht gespeichert werden.'))
                const run = result.data || {}
                if (current) {
                    const label = select?.selectedOptions?.[0]?.textContent || ''
                    current.textContent = `${translate('flzbqplanung', 'Aktuell:')} ${label}`
                }
                if (versionInput && run.version !== undefined) versionInput.value = String(run.version)
                if (feedback) {
                    feedback.textContent = translate('flzbqplanung', 'Verantwortliche PFK gespeichert.')
                    feedback.dataset.state = 'ok'
                }
            } catch (error) {
                if (feedback) {
                    feedback.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Die Änderung konnte nicht gespeichert werden.')
                    feedback.dataset.state = 'error'
                }
            } finally {
                if (submitBtn) submitBtn.disabled = false
            }
            return
        }
        event.preventDefault()
        const formData = new FormData(form)
        const payload = Object.fromEntries(formData.entries())
        if (form.matches('form[data-curriculum-template-form]')) {
            // Titelfeld oben im Vorlagen-Tab: nur title + expectedVersion (Titel-only-Update, Module bleiben serverseitig unveraendert).
            payload.expectedVersion = Number(formData.get('expectedVersion'))
            // Z32: Ziel-Vorlage aus dem Dropdown mitfuehren (?template=<key>)
            form.dataset.endpoint = '/api/curriculum-template' + templateQuery()
        }
        for (const field of ['workdayCount', 'startWeekday', 'defaultCapacity', 'capacity', 'version', 'minutes', 'additionalCapacity', 'responsibleLecturerId', 'runVersion', 'moduleVersion', 'moduleId', 'expectedVersion']) {
            if (field in payload) payload[field] = Number(payload[field])
        }
        // Z46: lecturerId bleibt String ('lead'); nur numerische ids (z. B. Teaching-Requests) werden konvertiert
        if ('lecturerId' in payload && payload.lecturerId !== null && payload.lecturerId !== '' && !Number.isNaN(Number(payload.lecturerId))) {
            payload.lecturerId = Number(payload.lecturerId)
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
    // Z37: Overlays (Modal-Dialoge) — oeffnen/schliessen, Fokus, ESC
    const openOverlayEl = overlay => {
        if (!overlay) return
        // Z42: versteckte Ancestor-Container (z. B. [hidden]) aufheben — sonst bleibt
        // das Overlay trotz hidden=false unsichtbar (Regressionsquelle nach Z40).
        let ancestor = overlay.parentElement
        while (ancestor && ancestor !== app) {
            // Z43: [data-run-editor] bleibt bei Run ohne Vorlage hidden — zuerst muss der
            // Template-Picker ([data-run-template-picker]) bedient werden.
            if (ancestor.hidden && !ancestor.hasAttribute?.('data-run-editor')) ancestor.hidden = false
            ancestor = ancestor.parentElement
        }
        overlay.hidden = false
        const focusable = overlay.querySelector?.('button, input, select, textarea, [tabindex]')
        focusable?.focus?.()
    }
    const closeOverlayEl = overlay => { if (overlay) overlay.hidden = true }
    app.addEventListener('click', event => {
        const openBtn = event.target?.closest?.('[data-open-overlay]')
        if (openBtn) {
            event.preventDefault()
            // Z60: Wechsel aus einem offenen Overlay heraus (z. B. Info -> Bearbeiten -> Edit)
            // schließt das aktuell offene Overlay, damit nur eines gleichzeitig sichtbar ist.
            const current = openBtn.closest?.('[data-overlay],[data-run-overlay],[data-accept-template-overlay]')
            const target = app.querySelector(`[data-overlay="${openBtn.dataset.openOverlay}"]`)
            if (current && current !== target) closeOverlayEl(current)
            openOverlayEl(target)
            return
        }
        const editBtn = event.target?.closest?.('[data-run-edit]')
        if (editBtn) {
            event.preventDefault()
            openOverlayEl(app.querySelector(`[data-run-overlay="${editBtn.dataset.runEdit}"]`))
            return
        }
        const closeBtn = event.target?.closest?.('[data-close-overlay]')
        if (closeBtn) {
            event.preventDefault()
            // Z49: auch das Accept-Vorlagen-Overlay (data-accept-template-overlay) schliesst per ×
            closeOverlayEl(closeBtn.closest?.('[data-overlay],[data-run-overlay],[data-accept-template-overlay]'))
        }
    })
    // Z57: Neu-Overlay der Dozentinnen — Umschalter „Interne PFK“ / „Externe Dozentin"
    // schaltet die Formular-Panels im Overlay um (delegiert, damit auch nach Re-Render greifend)
    app.addEventListener('change', event => {
        const radio = event.target?.closest?.('input[data-lecturer-new-kind]')
        if (!radio) return
        const overlay = radio.closest?.('[data-overlay="lecturer-new"]')
        if (!overlay) return
        const kind = String(radio.value || '')
        for (const panel of overlay.querySelectorAll('[data-lecturer-new-panel]')) {
            panel.hidden = String(panel.dataset.lecturerNewPanel || '') !== kind
        }
    })
    // Z50: Durchlauf löschen — confirmDestructive mit Konsequenztext je nach Zeitraum
    // (vergangen/historisch = Archiv: Datensatz, Module und Anmeldungen bleiben
    // erhalten; zukünftig/aktuell = totale Löschung), dann DELETE /api/runs/{id},
    // Overlay schliessen, Seite neu laden (?year= bleibt erhalten, Z41).
    app.addEventListener('click', async event => {
        const deleteBtn = event.target?.closest?.('[data-run-delete]')
        if (!deleteBtn) return
        event.preventDefault()
        const runId = String(deleteBtn.dataset.runDelete || '')
        if (!runId) return
        const overlay = deleteBtn.closest?.('[data-run-overlay]')
        const runLabel = String(deleteBtn.dataset.runLabel || '')
        const endsOn = String(overlay?.dataset.runEnd || '')
        const now = new Date()
        const todayStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
        const archived = endsOn !== '' && endsOn < todayStr
        const heading = translate('flzbqplanung', 'Durchlauf löschen')
        const message = archived
            ? translate('flzbqplanung', 'Der Durchlauf „{label}“ liegt in der Vergangenheit und wird archiviert: Datensatz, Modul-Platzierungen und Anmeldungen bleiben erhalten, der Durchlauf erscheint aber nicht mehr in der Jahresübersicht.', { label: runLabel })
            : translate('flzbqplanung', 'Der Durchlauf „{label}“ wird unwiderruflich gelöscht — inklusive aller Modul-Platzierungen und Anmeldungen.', { label: runLabel })
        const run = async (confirmed) => {
            if (!confirmed) return
            deleteBtn.disabled = true
            try {
                const response = await fetch(OC.generateUrl(`/apps/flzbqplanung/api/runs/${runId}`), {
                    method: 'DELETE',
                    headers: { 'requesttoken': OC.requestToken },
                })
                let result = {}
                try { result = await response.json() } catch (_) { result = {} }
                if (!response.ok && response.status !== 204) throw new Error(result.error || translate('flzbqplanung', 'Der Durchlauf konnte nicht gelöscht werden.'))
                if (overlay) closeOverlayEl(overlay)
                // Z41: ?year= bleibt in der URL — der Reload landet im gewählten Jahr
                setTimeout(() => { location.reload() }, 400)
            } catch (error) {
                deleteBtn.disabled = false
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
    // Z43: Template-Picker im Run-Editor — „BQ bearbeiten“ bei Run ohne zugewiesene
    // Curriculum-Vorlage zeigt zuerst die Wahl: bestehende Vorlage (Snapshot) ODER
    // „Leere Vorlage“ (0 Module). POST /api/runs/{id}/template, danach Reload (der
    // Run-Editor mit Planer wird serverseitig gerendert; ?tab/?year bleiben erhalten).
    app.addEventListener('click', async event => {
        const chooseBtn = event.target?.closest?.('[data-run-template-choose]')
        const emptyBtn = event.target?.closest?.('[data-run-template-empty]')
        const btn = chooseBtn || emptyBtn
        if (!btn) return
        event.preventDefault()
        const runId = String(chooseBtn ? chooseBtn.dataset.runTemplateChoose : emptyBtn.dataset.runTemplateEmpty || '')
        if (!runId) return
        const picker = btn.closest?.('[data-run-template-picker]')
        const select = picker?.querySelector?.(`[data-run-template-select="${runId}"]`)
        const status = picker?.querySelector?.(`[data-run-template-status="${runId}"]`)
        const payload = { version: Number(select?.dataset.version || 0) }
        if (emptyBtn) {
            payload.empty = true
        } else {
            payload.templateKey = String(select?.value || '')
        }
        if (status) { status.textContent = translate('flzbqplanung', 'Curriculum-Vorlage wird übernommen …'); }
        try {
            const response = await fetch(OC.generateUrl(`/apps/flzbqplanung/api/runs/${encodeURIComponent(runId)}/template`), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                body: JSON.stringify(payload),
            })
            let result = {}
            try { result = await response.json() } catch (_) { result = {} }
            if (!response.ok) throw new Error(result.error || translate('flzbqplanung', 'Die Curriculum-Vorlage konnte nicht übernommen werden.'))
            location.reload()
        } catch (error) {
            if (status) status.textContent = error instanceof Error ? error.message : translate('flzbqplanung', 'Die Curriculum-Vorlage konnte nicht übernommen werden.')
        }
    })
    app.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            const open = app.querySelector?.('.bq-overlay:not([hidden])')
            if (open) closeOverlayEl(open)
        }
        // Z37: Jahresnavigation — Vor/Zurueck aendert das Jahr und laedt die Tabelle neu
        const nav = event.target?.closest?.('[data-year-prev],[data-year-next]')
        if (nav) {
            event.preventDefault()
            const form = nav.closest?.('form')
            const input = form?.querySelector?.('input[name="proposalYear"]')
            if (input && form) {
                const current = Number(input.value) || new Date().getFullYear()
                const next = 'yearNext' in (nav.dataset || {}) ? 1 : -1
                input.value = String(Math.min(2200, Math.max(2000, current + next)))
                form.requestSubmit?.()
            }
        }
    })
    app.addEventListener('click', event => {
        const nav = event.target?.closest?.('[data-year-prev],[data-year-next]')
        if (!nav) return
        event.preventDefault()
        const form = nav.closest?.('form')
        const input = form?.querySelector?.('input[name="proposalYear"]')
        if (input && form) {
            const current = Number(input.value) || new Date().getFullYear()
            const next = 'yearNext' in (nav.dataset || {}) ? 1 : -1
            input.value = String(Math.min(2200, Math.max(2000, current + next)))
            form.requestSubmit?.()
        }
    })

    // Z39: Jahrestabelle automatisch mit dem aktuellen Jahr laden (Default aus Z37),
    // damit die Jahresübersicht direkt nach dem Laden befüllt ist — ohne dass
    // „Jahr vollständig prüfen“ geklickt werden muss. „Noch keine Jahresvorschau
    // erstellt.“ bleibt nur als initialer Platzhalter stehen, bis Daten da sind.
    const yearForm = document.getElementById('bq-year-proposal-form')
    if (yearForm && yearProposalRows && yearProposalRows.children.length === 0) {
        // Z41: explizites Jahr aus der URL (?year=) respektieren — Auto-Load sonst nur
        // mit Default (aktuelles Jahr, serverseitig via currentYear vorbefuellt).
        try {
            const urlYear = Number(new URL(location.href).searchParams.get('year'))
            const yearInput = yearForm.querySelector('input[name="proposalYear"]')
            if (yearInput && Number.isInteger(urlYear) && urlYear >= 2000 && urlYear <= 2200) yearInput.value = String(urlYear)
        } catch (_) { /* URL nicht lesbar — Default bleibt */ }
        yearForm.requestSubmit?.()
    }
})
