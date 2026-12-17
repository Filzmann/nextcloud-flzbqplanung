(function() {
    window.OCA = window.OCA || {};
    window.OCA.FlzBqPlanning = window.OCA.FlzBqPlanning || {};
    window.OCA.FlzBqPlanning.Shared = window.OCA.FlzBqPlanning.Shared || {};
    const shared = window.OCA.FlzBqPlanning.Shared;

    // globales NC-t, sonst lokale Interpolation (gleiches Muster wie main.js)
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((acc, [k, v]) => acc.split('{' + k + '}').join(String(v)), text)

    function byId(id) {
        return document.getElementById(id);
    }

    function esc(value) {
        return String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char]));
    }

    function textOrNull(value) {
        const text = String(value || '').trim();
        return text === '' ? null : text;
    }

    function errorMessage(error, fallback = translate('flzbqplanung', 'Die Aktion konnte nicht ausgeführt werden.')) {
        if (typeof error === 'string') {
            return textOrNull(error) || fallback;
        }
        if (error && error.data) {
            const dataMessage = textOrNull(error.data.message);
            if (dataMessage) {
                return dataMessage;
            }
        }
        if (error) {
            const message = textOrNull(error.message);
            if (message) {
                return message;
            }
        }
        return fallback;
    }

    class Notice {
        constructor(target, options = {}) {
            this.target = target;
            this.baseClass = options.baseClass || '';
            this.typeClassPrefix = options.typeClassPrefix || '';
        }

        element() {
            return typeof this.target === 'string' ? byId(this.target) : this.target;
        }

        show(message, type = 'info') {
            const element = this.element();
            if (!element) {
                return;
            }
            const text = String(message || '');
            element.textContent = text;
            element.hidden = text === '';
            if (this.baseClass !== '') {
                element.className = this.typeClassPrefix && text !== ''
                    ? this.baseClass + ' ' + this.typeClassPrefix + type
                    : this.baseClass;
            }
        }

        info(message) { this.show(message, 'info'); }
        success(message) { this.show(message, 'success'); }
        warning(message) { this.show(message, 'warning'); }
        error(error, fallback = translate('flzbqplanung', 'Die Aktion konnte nicht ausgeführt werden.')) { this.show(errorMessage(error, fallback), 'error'); }
        clear() { this.show(''); }
    }

    shared.ui = shared.ui || {};
    shared.ui.Notice = Notice;
    shared.ui.byId = byId;
    shared.ui.errorMessage = errorMessage;
    shared.ui.esc = esc;
})();
