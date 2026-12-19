// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Helps with typing chemistry: buttons for symbols, and a line that shows the typed text with subscripts and superscripts.
 *
 * The line shows what was typed, without correcting it: "Ca2+" gets a subscript 2, because the caret is missing.
 * It never says whether the answer is right.
 *
 * @module     qtype_chemanswer/input
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * The parts of a formula or equation, tried in this order at each position: pattern, type, other text to show, and what
 * must come before it (older tablets cannot look back inside a pattern).
 */
const FORMULA_RULES = [
    // In "Cl^-->AgCl" the first minus sign is the charge.
    [/^\^(\d*-)(?=-*>|→)/, 'sup'],
    [/^\s*(?:<-*>|<=+>|⇌|⇄)\s*/, 'text', () => ' ⇌ '],
    [/^\s*(?:[-=]+>|→)\s*/, 'text', () => ' → '],
    [/^\^\((\d*[+-]|[+-]\d*)\)/, 'sup'],
    [/^\^([+-]\d+|\d*[+-]|\d+)/, 'sup'],
    [/^_?(\d+)/, 'sub', null, /[A-Za-z)\]]$/],
    [/^[.*·](?=\d*H2O)/i, 'text', () => '·'],
];

/** The same for electron configurations: the number after the letter is raised, with or without a caret. */
const CONFIGURATION_RULES = [
    [/^\^?(\d)/, 'sup', null, /\d[sp]$/],
    [/^\^?(10|\d)/, 'sup', null, /\dd$/],
    [/^\^?(1[0-4]|\d)/, 'sup', null, /\df$/],
];

/**
 * Splits typed chemistry into plain, raised and lowered pieces.
 *
 * @param {string} text what the student typed
 * @param {string} mode "configuration" or "formula"
 * @returns {Array<{type: string, text: string}>}
 */
export const pieces = (text, mode) => {
    const rules = mode === 'configuration' ? CONFIGURATION_RULES : FORMULA_RULES;
    const out = [];
    const add = (type, piece) => {
        const last = out[out.length - 1];
        if (type === 'text' && last?.type === 'text') {
            last.text += piece;
        } else {
            out.push({type, text: piece});
        }
    };
    let pos = 0;
    while (pos < text.length) {
        let found = false;
        for (const [pattern, type, change, after] of rules) {
            const match = pattern.exec(text.slice(pos));
            if (match && (!after || after.test(text.slice(0, pos)))) {
                add(type, (change ? change() : match[1]).replace(/-/g, type === 'sup' ? '−' : '-'));
                pos += match[0].length;
                found = true;
                break;
            }
        }
        if (!found) {
            add('text', text[pos]);
            pos++;
        }
    }
    return out;
};

/**
 * What a button types at this place.
 *
 * @param {string} key the symbol on the button
 * @param {string} before the text before the cursor
 * @returns {string}
 */
export const keyText = (key, before) => {
    const space = before === '' || before.endsWith(' ') ? '' : ' ';
    if (key === '→') {
        return space + '-> ';
    }
    // After a caret the plus sign is a charge, otherwise it stands between two substances.
    if (key === '+' && !/\^\(?\d*$/.test(before)) {
        return space + '+ ';
    }
    return key;
};

/**
 * Starts the buttons and the line for one box.
 *
 * @param {string} inputId
 */
export const init = (inputId) => {
    const input = document.getElementById(inputId);
    const tools = document.getElementById(inputId + '_tools');
    if (!input || !tools) {
        return;
    }
    const line = tools.querySelector('[data-region="typed"]');
    const show = () => {
        const text = input.value.trim();
        line.hidden = text === '';
        line.querySelector('[data-region="text"]').replaceChildren(...pieces(text, tools.dataset.mode).map((piece) => {
            if (piece.type === 'text') {
                return document.createTextNode(piece.text);
            }
            const element = document.createElement(piece.type);
            element.textContent = piece.text;
            return element;
        }));
    };
    tools.querySelectorAll('button[data-key]').forEach((button) => {
        // The box keeps the cursor, so the keyboard of a tablet stays open.
        button.addEventListener('mousedown', (e) => e.preventDefault());
        button.addEventListener('click', () => {
            const start = input.selectionStart ?? input.value.length;
            const end = input.selectionEnd ?? start;
            input.focus();
            input.setRangeText(keyText(button.dataset.key, input.value.slice(0, start)), start, end, 'end');
            // For the line below, and for the quiz to save the answer.
            input.dispatchEvent(new Event('input', {bubbles: true}));
            input.dispatchEvent(new Event('change', {bubbles: true}));
        });
    });
    input.addEventListener('input', show);
    tools.hidden = false;
    show();
};
