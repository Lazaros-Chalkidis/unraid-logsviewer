/* ============================================================================
   LOGS VIEWER
   Copyright (C) 2026-27 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

window.LVI18n = (function () {
'use strict';

function has(object, key) {
    return Object.prototype.hasOwnProperty.call(object, key);
}

function fill(text, params) {
    if (!params) return text;
    return text.replace(/\{([a-zA-Z0-9_]+)\}/g, function (all, key) {
        return has(params, key) ? String(params[key]) : all;
    });
}

function t(message, params) {
    var messages = window.lvI18nMessages || {};
    var text = has(messages, message) ? messages[message] : '';
    return fill(typeof text === 'string' && text ? text : String(message), params);
}

function escapeHtml(text) {
    return text.replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

function e(message, params) {
    return escapeHtml(t(message, params));
}

function h(message, markup) {
    return fill(e(message), markup);
}

return { t: t, e: e, h: h };
})();
