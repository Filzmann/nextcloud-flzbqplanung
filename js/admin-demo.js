const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)
document.addEventListener('DOMContentLoaded', () => {
    const confirmation = document.getElementById('flz-bq-demo-confirm')
    const button = document.getElementById('flz-bq-demo-install')
    const cleanupConfirmation = document.getElementById('flz-bq-demo-cleanup-confirm')
    const cleanupButton = document.getElementById('flz-bq-demo-cleanup')
    const notice = document.getElementById('flz-bq-demo-notice')
    const status = document.getElementById('flz-bq-demo-status')
    if (!confirmation || !button || !cleanupConfirmation || !cleanupButton || !notice || !status) return

    function setStatus(text) {
        status.textContent = text
    }

    function wireAction(confirmBox, actionButton, path, pendingText, successText, failureText, onSuccess) {
        confirmBox.addEventListener('change', () => { actionButton.disabled = !confirmBox.checked })
        actionButton.addEventListener('click', async () => {
            if (!confirmBox.checked || actionButton.disabled) return
            actionButton.disabled = true
            notice.hidden = false
            notice.textContent = pendingText
            try {
                const response = await fetch(OC.generateUrl(`/apps/flzbqplanung${path}`), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        requesttoken: OC.requestToken,
                    },
                    body: '{"confirmed":true}',
                })
                const result = await response.json()
                if (!response.ok) throw new Error(result.error || failureText)
                notice.textContent = successText(result)
                confirmBox.checked = false
                if (onSuccess) onSuccess(result)
            } catch (error) {
                notice.textContent = error instanceof Error && error.message ? error.message : failureText
                actionButton.disabled = false
            }
        })
    }

    wireAction(
        confirmation,
        button,
        '/api/admin/demo-pack/install',
        translate('flzbqplanung', 'Demo-Pack wird geprüft und installiert …'),
        (result) => `${result.result.runs.length} ${translate('flzbqplanung', 'Demo-Durchläufe wurden als synthetische Demodaten installiert.')}`,
        translate('flzbqplanung', 'Das Demo-Pack konnte nicht installiert werden.'),
        () => setStatus(translate('flzbqplanung', 'Demo-Pack ist aktiv.'))
    )
    wireAction(
        cleanupConfirmation,
        cleanupButton,
        '/api/admin/demo-pack/cleanup',
        translate('flzbqplanung', 'Demo-Pack wird entfernt …'),
        (result) => `${result.result.deletedRuns} ${translate('flzbqplanung', 'Demo-Durchläufe wurden entfernt.')}`,
        translate('flzbqplanung', 'Das Demo-Pack konnte nicht entfernt werden.'),
        () => setStatus(translate('flzbqplanung', 'Demo-Pack ist nicht aktiv.'))
    )
})
