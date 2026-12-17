(function() {
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((acc, [k, v]) => acc.split('{' + k + '}').join(String(v)), text)
    'use strict';

    window.OCA = window.OCA || {};
    window.OCA.FlzBqPlanning = window.OCA.FlzBqPlanning || {};
    window.OCA.FlzBqPlanning.Shared = window.OCA.FlzBqPlanning.Shared || {};
    const shared = window.OCA.FlzBqPlanning.Shared;

    // Lädt die app-lokale pdfjs-Kopie (js/vendor/pdfjs, gebaut via
    // --component=pdfjs) und konfiguriert den Worker samt Font-/CMap-URLs.
    function assetUrl(path) {
        if (!window.OC?.linkTo) {
            throw new Error(translate('flzbqplanung', 'Die lokale PDF.js-Adresse konnte nicht erzeugt werden.'));
        }
        return window.OC.linkTo('flzbqplanung', `js/vendor/pdfjs/${path}`);
    }

    let pdfModulePromise = null;

    shared.pdfjs = {
        assetUrl,
        load(options = {}) {
            if (!options.fresh && pdfModulePromise) {
                return pdfModulePromise;
            }
            pdfModulePromise = import(assetUrl('pdf.min.mjs')).then((module) => {
                module.GlobalWorkerOptions.workerSrc = assetUrl('pdf.worker.min.mjs');
                module.GlobalWorkerOptions.standardFontDataUrl = assetUrl('standard_fonts/');
                module.GlobalWorkerOptions.cMapUrl = assetUrl('cmaps/');
                module.GlobalWorkerOptions.cMapPacked = true;
                return module;
            });
            return pdfModulePromise;
        },
    };
})();
