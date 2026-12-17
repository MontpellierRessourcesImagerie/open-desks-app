/**
 * Constants and helpers shared by the scripts of the different pages.
 * This file must be included before the other scripts.
 */

/// Used to convert month index to string before displaying dates.
const _MONTHS_LIST = [
    '---',
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December'
];

/**
 * Converts a date "yyyy-mm-dd" to a literal date, ex: "05 March 2025".
 *
 * @param {String} dateString - The date to convert.
 * @returns {String} - The literal date.
 */
function literalDate(dateString) {
    const parts = dateString.split("-");
    if (parts.length !== 3) { return dateString; }
    return `${parts[2]} ${_MONTHS_LIST[parseInt(parts[1], 10)]} ${parts[0]}`;
}
