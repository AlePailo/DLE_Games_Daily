/**
 * Escapes a value for safe insertion in HTML (text and attribute values).
 * Used only when a HTML string in unavoidable (if not, textContent and createElement are preferred).
 * @param {*} value
 * @returns {string}
 */

export function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[char]))
}