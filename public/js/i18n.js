(() => {
    'use strict';

    const config = window.MaturaKorki || {};
    const messages = config.js && typeof config.js === 'object' ? config.js : {};
    const data = config.data && typeof config.data === 'object' ? config.data : {};

    function interpolate(value, params) {
        let text = value;

        Object.keys(params || {}).forEach((name) => {
            text = text.replaceAll(`{${name}}`, String(params[name]));
        });

        return text;
    }

    function t(key, params = {}) {
        return interpolate(messages[key] ?? key, params);
    }

    function translateData(value) {
        if (typeof value !== 'string') {
            return value;
        }

        return data[value] ?? value;
    }

    window.MK = {
        locale: config.locale || 'pl',
        t,
        data: translateData,
    };
})();
