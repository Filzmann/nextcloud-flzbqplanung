const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)
document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('flzbqplanung-app')
    if (!app) return
    const feedback = document.getElementById('bq-feedback')
    const say = (text) => { if (feedback) feedback.textContent = text }

    // Rückkanal NC→WP: Statusänderung signiert an WordPress zurückmelden.
    app.addEventListener('change', event => {
        const select = event.target?.closest?.('[data-ibf-status]')
        if (!select) return
        const row = select.closest('[data-ibf-anmeldung]')
        const endpoint = select.dataset.endpoint
        if (!row || !endpoint) return
        fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'OCS-APIRequest': 'true', 'requesttoken': window.oc_requesttoken || '' },
            body: JSON.stringify({ status: select.value }),
        }).then(response => {
            if (!response.ok) throw new Error(String(response.status))
            say(translate('flzbqplanung', 'Status gespeichert und an WordPress gemeldet.'))
        }).catch(() => {
            say(translate('flzbqplanung', 'Status konnte nicht gespeichert werden.'))
        })
    })

    // Initialer Vollabgleich: signierten Pull von WordPress auslösen.
    const pull = app.querySelector('[data-ibf-pull]')
    const pullStatus = document.getElementById('bq-ibf-pull-status')
    pull?.addEventListener('click', () => {
        pull.disabled = true
        if (pullStatus) pullStatus.textContent = translate('flzbqplanung', 'Vollabgleich läuft …')
        fetch(pull.dataset.endpoint || '/api/ibf/sync/pull', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'OCS-APIRequest': 'true', 'requesttoken': window.oc_requesttoken || '' },
            body: '{}',
        }).then(response => {
            if (!response.ok) throw new Error(String(response.status))
            if (pullStatus) pullStatus.textContent = translate('flzbqplanung', 'Vollabgleich abgeschlossen. Seite neu laden für aktualisierte Daten.')
        }).catch(() => {
            if (pullStatus) pullStatus.textContent = translate('flzbqplanung', 'Vollabgleich fehlgeschlagen (WordPress nicht erreichbar?).')
        }).finally(() => { pull.disabled = false })
    })
})
