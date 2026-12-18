(function() {
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((acc, [k, v]) => acc.split('{' + k + '}').join(String(v)), text)
    window.OCA = window.OCA || {};
    window.OCA.FlzBqPlanning = window.OCA.FlzBqPlanning || {};
    window.OCA.FlzBqPlanning.Shared = window.OCA.FlzBqPlanning.Shared || {};
    const shared = window.OCA.FlzBqPlanning.Shared;

    class Model {
        static get(data) {
            if (data == null) {
                return null;
            }
            return data instanceof this ? data : new this(data || {});
        }

        static get_all(items = []) {
            if (!Array.isArray(items)) {
                return [];
            }
            return items.map(item => this.get(item)).filter(Boolean);
        }

        toArray() {
            throw new Error(`${this.constructor.name} muss toArray implementieren.`);
        }

        to_array() {
            return this.toArray();
        }

        save() {
            throw new Error(translate('flzbqplanung', '{name} kann nicht direkt gespeichert werden.', { name: this.constructor.name }));
        }
    }

    shared.models = shared.models || {};
    shared.models.Model = Model;
})();
