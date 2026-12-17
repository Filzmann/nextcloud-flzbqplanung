(function () {
    'use strict'
const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)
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

    const terminRow = () => {
        const row = document.createElement('div')
        row.className = 'bq-ibf-termin-row'
        row.setAttribute('data-ibf-termin-row', '')
        row.innerHTML =
            '<label>' + translate('flzbqplanung', 'Datum') + ' <input type="date" name="termin_datum[]" required></label>' +
            '<label>' + translate('flzbqplanung', 'Beginn') + ' <input type="time" name="termin_beginn[]" required></label>' +
            '<label>' + translate('flzbqplanung', 'Ende') + ' <input type="time" name="termin_ende[]" required></label>' +
            '<button type="button" data-ibf-termin-remove>' + translate('flzbqplanung', 'Terminblock entfernen') + '</button>'
        return row
    }

    app.addEventListener('click', event => {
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
            const sichtbar = form.querySelector('[name="sichtbar"]')
            if (sichtbar) sichtbar.checked = ds.sichtbar === '1'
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
            form.querySelector('[name="title"]')?.focus()
        }
    })

    const resetForm = () => {
        if (!form) return
        form.reset()
        form.dataset.endpoint = '/api/ibf/fortbildungen'
        form.dataset.method = 'POST'
        if (termineBox) { termineBox.innerHTML = ''; termineBox.appendChild(terminRow()) }
    }
    app.querySelector('[data-ibf-form-reset]')?.addEventListener('click', resetForm)
    resetForm()

    form?.addEventListener('submit', event => {
        event.preventDefault()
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
