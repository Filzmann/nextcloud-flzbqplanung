/*
 * Z19: Preset-Farb-Swatches im Stil des Nextcloud-Office-Farbpickers.
 * Gemeinsames Widget innerhalb der App (kein flz_shared-Extrakt):
 * zu einem bestehenden <input type="color"> wird eine Palette vordefinierter
 * Farben als klickbare Swatch-Buttons gerendert. Klick setzt den Hex-Wert im
 * Input und feuert input+change (damit bestehende Listener greifen).
 * Der Input bleibt erhalten — reiner Custom-Hex-Wert weiterhin moeglich.
 */
(function () {
    'use strict'

    const g = globalThis
    g.OCA = g.OCA || {}
    g.OCA.FlzBqPlanning = g.OCA.FlzBqPlanning || {}

    // gleiches Muster wie main.js/ibf.js: globales NC-t, sonst lokale Interpolation
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)
    const tr = (key, params) => translate('flzbqplanung', key, params)

    // NC-Office-aehnliche Preset-Palette (Namen sind l10n-Keys).
    const PRESETS = [
        { hex: '#0082c9', name: translate('flzbqplanung', 'Blau') },
        { hex: '#46ba61', name: translate('flzbqplanung', 'Grün') },
        { hex: '#f5c211', name: translate('flzbqplanung', 'Gelb') },
        { hex: '#e8862e', name: translate('flzbqplanung', 'Orange') },
        { hex: '#e9322d', name: translate('flzbqplanung', 'Rot') },
        { hex: '#8f4fb8', name: translate('flzbqplanung', 'Lila') },
        { hex: '#8d6e63', name: translate('flzbqplanung', 'Braun') },
        { hex: '#9e9e9e', name: translate('flzbqplanung', 'Grau') },
    ]

    const wrapOf = (input) => input.__bqColorSwatches || null

    // Markiert den Swatch, dessen Farbe zum aktuellen input.value passt.
    const sync = (input) => {
        const wrap = wrapOf(input)
        if (!wrap || typeof wrap.querySelectorAll !== 'function') return
        const val = String(input.value || '').toLowerCase()
        for (const btn of wrap.querySelectorAll('.bq-color-swatch')) {
            const sel = String(btn.dataset.color || '').toLowerCase() === val && val !== ''
            btn.classList.toggle('bq-color-swatch-selected', sel)
            btn.setAttribute('aria-pressed', sel ? 'true' : 'false')
        }
    }

    // Rendert die Swatch-Leiste hinter den Input. Idempotent (dataset-Guard).
    const attach = (input) => {
        if (!input || typeof input.addEventListener !== 'function' || input.dataset.colorSwatches === '1') return wrapOf(input)
        if (typeof document === 'undefined' || typeof document.createElement !== 'function') return null
        input.dataset.colorSwatches = '1'
        const wrap = document.createElement('span')
        wrap.className = 'bq-color-swatches'
        wrap.setAttribute('role', 'group')
        wrap.setAttribute('aria-label', translate('flzbqplanung', 'Farbauswahl'))
        for (const preset of PRESETS) {
            const btn = document.createElement('button')
            btn.type = 'button'
            btn.className = 'bq-color-swatch'
            btn.style.backgroundColor = preset.hex
            btn.dataset.color = preset.hex
            const label = translate('flzbqplanung', 'Farbe {name} ({hex})', { name: preset.name, hex: preset.hex })
            btn.setAttribute('aria-label', label)
            btn.setAttribute('aria-pressed', 'false')
            btn.title = label
            btn.addEventListener('click', () => {
                input.value = preset.hex
                input.dispatchEvent(new Event('input', { bubbles: true }))
                input.dispatchEvent(new Event('change', { bubbles: true }))
                sync(input)
            })
            wrap.append(btn)
        }
        if (input.parentNode && typeof input.parentNode.insertBefore === 'function') {
            input.parentNode.insertBefore(wrap, input.nextSibling || null)
        }
        input.__bqColorSwatches = wrap
        input.addEventListener('input', () => sync(input))
        input.addEventListener('change', () => sync(input))
        sync(input)
        return wrap
    }

    g.OCA.FlzBqPlanning.ColorSwatches = { PRESETS, attach, sync }
})()
