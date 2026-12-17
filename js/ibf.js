(function () {
    'use strict'
const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)
// Z23: Deutsches Datumsformat tt.mm.jjjj als guarded global (main.js definiert ihn zuerst).
globalThis.flzBqFormatDateDe = globalThis.flzBqFormatDateDe || ((iso) => {
    const m = /^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/.exec(String(iso || ''))
    if (!m) return String(iso || '')
    return `${m[3]}.${m[2]}.${m[1]}` + (m[4] ? ` ${m[4]}:${m[5]}` : '')
})
const formatDateDe = globalThis.flzBqFormatDateDe
const initIbf = () => {
    const app = document.getElementById('flzbqplanung-app')
    if (!app) return
    const feedback = document.getElementById('bq-feedback')
    const say = (text) => { if (feedback) feedback.textContent = text }
    const appUrl = (ep) => (typeof OC !== 'undefined' && OC.generateUrl) ? OC.generateUrl('/apps/flzbqplanung' + ep) : ep
    const postJson = (endpoint, method, payload) => fetch(appUrl(endpoint), {
        method,
        headers: { 'Content-Type': 'application/json', 'OCS-APIRequest': 'true', 'requesttoken': (typeof OC !== 'undefined' && OC.requestToken) || '' },
        body: JSON.stringify(payload || {}),
    }).then(async response => {
        let data = {}
        try { data = await response.json() } catch (_) { data = {} }
        return { ok: response.ok, status: response.status, data }
    })

    // Rückkanal NC→WP: Statusänderung signiert an WordPress zurückmelden.
    app.addEventListener('change', event => {
        const select = event.target?.closest?.('[data-ibf-status]')
        if (!select) return
        const row = select.closest('[data-ibf-anmeldung]')
        const endpoint = select.dataset.endpoint
        if (!row || !endpoint) return
        postJson(endpoint, 'POST', { status: select.value }).then(({ ok }) => {
            if (!ok) throw new Error(String(ok))
            say(translate('flzbqplanung', 'Status gespeichert und an WordPress gemeldet.'))
        }).catch(() => {
            say(translate('flzbqplanung', 'Status konnte nicht gespeichert werden.'))
        })
    })

    // Initialer Vollabgleich: signierten Pull von WordPress auslösen (Feedback mit Anzahlen).
    const pull = app.querySelector('[data-ibf-pull]')
    const pullStatus = document.getElementById('bq-ibf-pull-status')
    pull?.addEventListener('click', () => {
        pull.disabled = true
        if (pullStatus) pullStatus.textContent = translate('flzbqplanung', 'Vollabgleich läuft …')
        postJson(pull.dataset.endpoint || '/api/ibf/sync/pull', 'POST', {}).then(({ ok, data }) => {
            if (!ok) throw new Error(String(data?.error || 'http'))
            if (pullStatus) pullStatus.textContent = translate('flzbqplanung', 'Vollabgleich abgeschlossen: {fb} Fortbildungen, {an} Anmeldungen synchronisiert.', { fb: data.fortbildungen ?? 0, an: data.anmeldungen ?? 0 })
            say(translate('flzbqplanung', 'Vollabgleich abgeschlossen: {fb} Fortbildungen, {an} Anmeldungen synchronisiert.', { fb: data.fortbildungen ?? 0, an: data.anmeldungen ?? 0 }))
        }).catch(err => {
            if (pullStatus) pullStatus.textContent = translate('flzbqplanung', 'Vollabgleich fehlgeschlagen ({error}).', { error: err.message })
        }).finally(() => { pull.disabled = false })
    })

    /* ---------- Fortbildungs-Stammdatenpflege (NC-seitig, Rückkanal an WP) ---------- */
    const form = app.querySelector('[data-ibf-fortbildung-form]')
    const formStatus = document.getElementById('bq-ibf-form-status')
    const termineBox = app.querySelector('[data-ibf-termine]')

    // Rich-Text-Editor (contenteditable-Fallback, funktioniert ohne Text-App):
    // HTML-Wert wird in ein verstecktes Input gespiegelt (FormData-Pfad name="kurzbeschreibung").
    const rte = form ? form.querySelector('[data-ibf-rte]') : null
    const rteHidden = form ? form.querySelector('input[name="kurzbeschreibung"]') : null
    const syncRte = () => { if (rte && rteHidden) rteHidden.value = rte.innerHTML }
    // Farbfeld: leer lassen, wenn beim Editieren keine Farbe gesetzt war und der
    // Wert nicht angefasst wurde (Farbe ist optional, Vertrag §12 v1.2).
    let farbeTouched = false
    const farbeInput = form ? form.querySelector('[name="farbe"]') : null
    farbeInput?.addEventListener('input', () => { farbeTouched = true })
    farbeInput?.addEventListener('change', () => { farbeTouched = true })
    // Z19: Preset-Farb-Swatches am IBF-Farb-Input
    if (farbeInput) globalThis.OCA?.FlzBqPlanning?.ColorSwatches?.attach?.(farbeInput)
    if (rte) {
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
    }

    const terminRow = () => {
        const row = document.createElement('div')
        row.className = 'bq-ibf-termin-row'
        row.setAttribute('data-ibf-termin-row', '')
        row.innerHTML =
            '<label>' + translate('flzbqplanung', 'Datum') + ' <input type="date" name="termin_datum[]" required placeholder="tt.mm.jjjj"></label>' +
            '<label>' + translate('flzbqplanung', 'Beginn') + ' <input type="time" name="termin_beginn[]" required></label>' +
            '<label>' + translate('flzbqplanung', 'Ende') + ' <input type="time" name="termin_ende[]" required></label>' +
            '<button type="button" data-ibf-termin-remove>' + translate('flzbqplanung', 'Terminblock entfernen') + '</button>'
        return row
    }

    /* ---------- Ansichts-Umschaltung (overview | form | teilnehmer | anmeldungen) ---------- */
    const viewPanels = {}
    app.querySelectorAll('[data-ibf-view-panel]').forEach(panel => { viewPanels[panel.dataset.ibfViewPanel] = panel })
    const showView = (name) => {
        Object.entries(viewPanels).forEach(([key, panel]) => { panel.hidden = key !== name })
        app.querySelectorAll('[data-ibf-view]').forEach(btn => {
            btn.setAttribute('aria-pressed', String(btn.dataset.ibfView === name))
        })
    }

    // Teilnehmerverwaltung: Anmeldungsliste einer Fortbildung aus den Zeilen-Daten rendern.
    const teilnehmerTitle = document.getElementById('bq-ibf-teilnehmer-title')
    const teilnehmerRows = app.querySelector('[data-ibf-teilnehmer-rows]')
    const renderTeilnehmer = (row) => {
        if (teilnehmerTitle) teilnehmerTitle.textContent = row.dataset.title || ''
        if (!teilnehmerRows) return
        let labels = {}
        try { labels = JSON.parse(viewPanels.anmeldungen?.dataset.statusLabels || '{}') } catch (_) { labels = {} }
        teilnehmerRows.innerHTML = ''
        let anmeldungen = []
        try { anmeldungen = JSON.parse(row.dataset.anmeldungen || '[]') } catch (_) { anmeldungen = [] }
        for (const an of Array.isArray(anmeldungen) ? anmeldungen : []) {
            const id = String(an.wpAnmeldungId ?? 0)
            let options = ''
            for (const [value, label] of Object.entries(labels)) {
                options += '<option value="' + value + '"' + (value === an.status ? ' selected' : '') + '>' + label + '</option>'
            }
            const tr = document.createElement('tr')
            tr.setAttribute('data-ibf-anmeldung', '')
            tr.setAttribute('data-wp-anmeldung-id', id)
            tr.innerHTML = '<td></td><td></td><td><label class="bq-visually-hidden" for="bq-ibf-status-' + id + '">' + translate('flzbqplanung', 'Status ändern') + '</label>'
                + '<select id="bq-ibf-status-' + id + '" data-ibf-status data-endpoint="/api/ibf/anmeldungen/' + id + '/status">' + options + '</select></td>'
            tr.children[0].textContent = String(an.name ?? '')
            tr.children[1].textContent = String(an.email ?? '')
            teilnehmerRows.appendChild(tr)
        }
    }

    // Gesamtübersicht: clientseitiger Filter nach Fortbildung und/oder Status.
    const applyAnmeldungenFilter = () => {
        const view = viewPanels.anmeldungen
        if (!view) return
        const fb = app.querySelector('[data-ibf-filter="fortbildung"]')?.value || ''
        const st = app.querySelector('[data-ibf-filter="status"]')?.value || ''
        view.querySelectorAll('[data-ibf-anmeldung]').forEach(row => {
            row.hidden = !((!fb || row.dataset.fb === fb) && (!st || row.dataset.status === st))
        })
    }
    app.addEventListener('change', event => {
        if (event.target?.closest?.('[data-ibf-filter]')) applyAnmeldungenFilter()
    })

    // Löschen mit Bestätigungs-Dialog: Konsequenztext je nach Modus (historisch = Archiv,
    // aktuell/zukünftig = totale Löschung inkl. Anmeldungen). Serverseitig wird der Modus
    // authoritative aus Terminen/Anmeldeschluss vs. heute bestimmt.
    const isHistoricalRow = (row) => {
        let termine = []
        try { termine = JSON.parse(row.dataset.termine || '[]') } catch (_) { termine = [] }
        const dates = (Array.isArray(termine) ? termine : []).map(t => t?.datum || '').filter(Boolean)
        if (row.dataset.anmeldeschluss) dates.push(row.dataset.anmeldeschluss)
        if (!dates.length) return false
        const today = new Date().toISOString().slice(0, 10) // UTC wie serverseitig
        return dates.every(d => d < today)
    }
    // Zähler (Fortbildungen/Anmeldungen) + Leer-Zustand sofort clientseitig aktualisieren.
    const updateIbfCounts = () => {
        const ovRows = viewPanels.overview ? viewPanels.overview.querySelectorAll('[data-ibf-fortbildung]').length : 0
        const ovCount = document.getElementById('bq-ibf-overview-count')
        if (ovCount) ovCount.textContent = translate('flzbqplanung', '{count} Fortbildungen', { count: ovRows })
        const ovEmpty = document.getElementById('bq-ibf-overview-empty')
        if (ovEmpty) ovEmpty.hidden = ovRows > 0
        const anRows = viewPanels.anmeldungen ? viewPanels.anmeldungen.querySelectorAll('[data-ibf-anmeldung]').length : 0
        const anCount = document.getElementById('bq-ibf-anmeldungen-count')
        if (anCount) anCount.textContent = translate('flzbqplanung', '{count} Anmeldungen', { count: anRows })
    }

    // Sofort-Aktualisierung des DOM nach erfolgreichem DELETE (kein Reload):
    // Übersichts-Zeile wird in beiden Modi entfernt; bei mode=deleted fallen die
    // Anmeldungs-Zeilen der Fortbildung aus der Gesamtübersicht, bei mode=archived
    // bleiben sie mit Archiv-Markierung. Zähler + Filter-Optionen mitpflegen.
    const applyDeleteToDom = (wpPostId, mode, row) => {
        const id = String(wpPostId)
        const overviewRow = row || (viewPanels.overview ? viewPanels.overview.querySelector('[data-ibf-fortbildung][data-wp-post-id="' + id + '"]') : null)
        if (overviewRow) overviewRow.remove()
        const anRows = viewPanels.anmeldungen ? viewPanels.anmeldungen.querySelectorAll('[data-ibf-anmeldung][data-fb="' + id + '"]') : []
        if (mode === 'archived') {
            for (const anRow of anRows) {
                anRow.setAttribute('data-archived', '1')
                if (anRow.className) anRow.className += ' bq-ibf-anmeldung-archived'; else anRow.className = 'bq-ibf-anmeldung-archived'
                const fbCell = anRow.children && anRow.children[0]
                if (fbCell && !/\(Archiv\)/.test(fbCell.textContent)) fbCell.textContent = fbCell.textContent + ' (' + translate('flzbqplanung', 'Archiv') + ')'
            }
        } else {
            for (const anRow of anRows) anRow.remove()
        }
        const filter = app.querySelector('[data-ibf-filter="fortbildung"]')
        if (filter) filter.querySelectorAll('option').forEach(o => { if (o.getAttribute('value') === id) o.remove() })
        applyAnmeldungenFilter()
        updateIbfCounts()
    }

    const deleteFortbildung = (wpPostId, row) => {
        postJson('/api/ibf/fortbildungen/' + encodeURIComponent(wpPostId), 'DELETE', {}).then(({ ok, data }) => {
            if (!ok) throw new Error(String(data?.error || 'http'))
            const mode = data.mode === 'archived' ? 'archived' : 'deleted'
            const msg = mode === 'archived'
                ? translate('flzbqplanung', 'Fortbildung wird archiviert (Anmeldungen bleiben als Archiv erhalten).')
                : translate('flzbqplanung', 'Fortbildung und alle Anmeldungen wurden endgültig gelöscht.')
            say(msg)
            if (formStatus) formStatus.textContent = msg
            applyDeleteToDom(wpPostId, mode, row)
        }).catch(err => {
            say(translate('flzbqplanung', 'Fortbildung konnte nicht gelöscht werden ({error}).', { error: err.message }))
        })
    }

    app.addEventListener('click', event => {
        const deleteBtn = event.target?.closest?.('[data-ibf-delete]')
        if (deleteBtn) {
            const row = deleteBtn.closest('[data-ibf-fortbildung]')
            if (!row) return
            const wpPostId = row.dataset.wpPostId || ''
            const title = row.dataset.title || ''
            const historical = isHistoricalRow(row)
            const message = historical
                ? translate('flzbqplanung', '„{title}“ liegt in der Vergangenheit und wird aus den aktiven Ansichten entfernt. Die Anmeldungen bleiben als Archiv in Nextcloud (und in der Gesamtübersicht) erhalten. In WordPress wird der Post samt Anmeldungen gelöscht.', { title })
                : translate('flzbqplanung', '„{title}“ und ALLE Anmeldungen (personenbezogene Daten) werden endgültig gelöscht — in Nextcloud und via signiertem Rückkanal in WordPress (dort Post + Anmeldungen, DSGVO-Löschung).', { title })
            const heading = translate('flzbqplanung', 'Fortbildung löschen')
            const run = (ok) => { if (ok) deleteFortbildung(wpPostId, row) }
            if (typeof OC !== 'undefined' && OC.dialogs && typeof OC.dialogs.confirmDestructive === 'function') {
                // Signatur in dieser NC-Version: confirmDestructive(text, title, buttons, callback)
                OC.dialogs.confirmDestructive(message, heading, OC.dialogs.YES_NO_BUTTONS, run)
            } else if (typeof OC !== 'undefined' && OC.dialogs && typeof OC.dialogs.confirm === 'function') {
                OC.dialogs.confirm(message, heading, run)
            } else if (typeof confirm === 'function') {
                run(confirm(message))
            }
            return
        }
        const viewBtn = event.target?.closest?.('[data-ibf-view]')
        if (viewBtn) {
            const target = viewBtn.dataset.ibfView
            if (target === 'form' && viewBtn.hasAttribute('data-ibf-new')) resetForm()
            showView(target)
            if (target === 'form') form?.querySelector('[name="title"]')?.focus()
            return
        }
        const teilnehmerBtn = event.target?.closest?.('[data-ibf-teilnehmer]')
        if (teilnehmerBtn) {
            const row = teilnehmerBtn.closest('[data-ibf-fortbildung]')
            if (row) {
                renderTeilnehmer(row)
                showView('teilnehmer')
            }
            return
        }
        const rteCmd = event.target?.closest?.('[data-ibf-rte-cmd]')
        if (rteCmd && rte) {
            if (event.preventDefault) event.preventDefault()
            rte.focus()
            document.execCommand(rteCmd.dataset.ibfRteCmd, false)
            syncRte()
            return
        }
        const rteLink = event.target?.closest?.('[data-ibf-rte-link]')
        if (rteLink && rte) {
            if (event.preventDefault) event.preventDefault()
            const url = typeof prompt === 'function' ? String(prompt(translate('flzbqplanung', 'Link-Adresse eingeben (https://…):'), 'https://') || '').trim() : ''
            if (!/^https?:\/\/.+/i.test(url)) {
                say(translate('flzbqplanung', 'Ungültige Link-Adresse – nur http:// und https:// sind erlaubt.'))
                return
            }
            rte.focus()
            document.execCommand('createLink', false, url)
            syncRte()
            return
        }
        const addBtn = event.target?.closest?.('[data-ibf-termin-add]')
        if (addBtn && termineBox) {
            termineBox.appendChild(terminRow())
            termineBox.lastElementChild?.querySelector('input')?.focus()
            return
        }
        const removeBtn = event.target?.closest?.('[data-ibf-termin-remove]')
        if (removeBtn) {
            const row = removeBtn.closest('[data-ibf-termin-row]')
            if (row && termineBox.querySelectorAll('[data-ibf-termin-row]').length > 1) row.remove()
            return
        }
        const editBtn = event.target?.closest?.('[data-ibf-edit]')
        if (editBtn && form) {
            const card = editBtn.closest('[data-ibf-fortbildung]')
            if (!card) return
            const ds = card.dataset
            form.dataset.endpoint = '/api/ibf/fortbildungen/' + encodeURIComponent(ds.wpPostId || '')
            form.dataset.method = 'PUT'
            const set = (name, value) => { const el = form.querySelector('[name="' + name + '"]'); if (el) el.value = value ?? '' }
            set('title', ds.title)
            set('kurzbeschreibung', ds.kurzbeschreibung)
            set('ort', ds.ort)
            set('zielgruppe', ds.zielgruppe)
            set('kapazitaet', ds.kapazitaet)
            set('anmeldeschluss', ds.anmeldeschluss)
            set('kategorie', ds.kategorie)
            farbeTouched = false
            if (farbeInput) {
                farbeInput.dataset.originalFarbe = ds.farbe || ''
                farbeInput.value = ds.farbe || '#cccccc'
                globalThis.OCA?.FlzBqPlanning?.ColorSwatches?.sync?.(farbeInput)
            }
            const sichtbar = form.querySelector('[name="sichtbar"]')
            if (sichtbar) sichtbar.checked = ds.sichtbar === '1'
            if (rte && rteHidden) rte.innerHTML = rteHidden.value || ''
            if (termineBox) {
                termineBox.innerHTML = ''
                let termine = []
                try { termine = JSON.parse(ds.termine || '[]') } catch (_) { termine = [] }
                if (!Array.isArray(termine) || termine.length === 0) termine = [{}]
                for (const t of termine) {
                    const row = terminRow()
                    row.querySelector('[name="termin_datum[]"]').value = t.datum || ''
                    row.querySelector('[name="termin_beginn[]"]').value = t.beginn || ''
                    row.querySelector('[name="termin_ende[]"]').value = t.ende || ''
                    termineBox.appendChild(row)
                }
            }
            if (formStatus) formStatus.textContent = ''
            showView('form')
            form.querySelector('[name="title"]')?.focus()
        }
    })

    const resetForm = () => {
        if (!form) return
        form.reset()
        form.dataset.endpoint = '/api/ibf/fortbildungen'
        form.dataset.method = 'POST'
        farbeTouched = false
        if (farbeInput) {
            farbeInput.dataset.originalFarbe = ''
            farbeInput.value = '#cccccc'
            globalThis.OCA?.FlzBqPlanning?.ColorSwatches?.sync?.(farbeInput)
        }
        if (rte) rte.innerHTML = ''
        if (rteHidden) rteHidden.value = ''
        if (termineBox) { termineBox.innerHTML = ''; termineBox.appendChild(terminRow()) }
    }
    app.querySelector('[data-ibf-form-reset]')?.addEventListener('click', resetForm)
    resetForm()
    showView('overview')

    form?.addEventListener('submit', event => {
        event.preventDefault()
        syncRte()
        const fd = new FormData(form)
        const termine = []
        const datums = fd.getAll('termin_datum[]')
        const beginns = fd.getAll('termin_beginn[]')
        const endes = fd.getAll('termin_ende[]')
        for (let i = 0; i < datums.length; i++) {
            if (datums[i] && beginns[i] && endes[i]) termine.push({ datum: datums[i], beginn: beginns[i], ende: endes[i] })
        }
        const payload = {
            title: fd.get('title') || '',
            kurzbeschreibung: fd.get('kurzbeschreibung') || '',
            ort: fd.get('ort') || '',
            zielgruppe: fd.get('zielgruppe') || '',
            kapazitaet: Number(fd.get('kapazitaet') || 0),
            anmeldeschluss: fd.get('anmeldeschluss') || '',
            sichtbar: fd.get('sichtbar') === '1' || fd.get('sichtbar') === 'on',
            kategorie: fd.get('kategorie') || '',
            farbe: (farbeTouched || !farbeInput || !farbeInput.dataset.originalFarbe) ? (fd.get('farbe') || '') : (farbeInput.dataset.originalFarbe || ''),
            termine,
        }
        if (!payload.title.trim()) {
            if (formStatus) formStatus.textContent = translate('flzbqplanung', 'Bitte einen Titel eingeben.')
            form.querySelector('[name="title"]')?.focus()
            return
        }
        const endpoint = form.dataset.endpoint || '/api/ibf/fortbildungen'
        const method = form.dataset.method || 'POST'
        if (formStatus) formStatus.textContent = translate('flzbqplanung', 'Fortbildung wird gespeichert …')
        postJson(endpoint, method, payload).then(({ ok, data }) => {
            if (!ok) throw new Error(String(data?.error || 'http'))
            const syncOk = data.sync?.ok !== false
            if (formStatus) formStatus.textContent = syncOk
                ? translate('flzbqplanung', 'Fortbildung gespeichert und an WordPress gemeldet.')
                : translate('flzbqplanung', 'Fortbildung gespeichert, WordPress meldete: {code}.', { code: data.sync?.code || 'unbekannt' })
            say(translate('flzbqplanung', 'Seite neu laden für aktualisierte Daten.'))
        }).catch(err => {
            if (formStatus) formStatus.textContent = translate('flzbqplanung', 'Fortbildung konnte nicht gespeichert werden ({error}).', { error: err.message })
        })
    })
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initIbf)
} else {
    initIbf()
}
})()
