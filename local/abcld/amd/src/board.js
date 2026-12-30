// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Drag and drop of ABC Learning Design cards between weeks.
 *
 * @module     local_abcld/board
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';

let dragged = null;

/**
 * Index of the card to insert before, from the pointer's vertical position.
 *
 * @param {HTMLElement} zone Week container.
 * @param {number} y Pointer clientY.
 * @returns {HTMLElement|null} The card after the pointer, or null to append.
 */
const getCardAfter = (zone, y) => {
    const cards = [...zone.querySelectorAll('.abcld-card:not(.abcld-dragging)')];
    return cards.find(card => {
        const box = card.getBoundingClientRect();
        return y < box.top + box.height / 2;
    }) || null;
};

/**
 * Initialise drag and drop on the storyboard.
 */
export const init = () => {
    const root = document.querySelector('[data-region="abcld"]');
    if (!root || root.dataset.canmanage !== '1') {
        return;
    }
    const courseid = parseInt(root.dataset.courseid, 10);

    root.addEventListener('dragstart', e => {
        const card = e.target.closest('.abcld-card');
        if (!card) {
            return;
        }
        dragged = card;
        card.classList.add('abcld-dragging');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', card.dataset.cardid);
    });

    root.addEventListener('dragover', e => {
        const zone = e.target.closest('[data-region="abcld-cards"]');
        if (!dragged || !zone) {
            return;
        }
        e.preventDefault();
        root.querySelectorAll('.abcld-dragover').forEach(el => el.classList.remove('abcld-dragover'));
        zone.classList.add('abcld-dragover');
        zone.insertBefore(dragged, getCardAfter(zone, e.clientY));
    });

    root.addEventListener('dragend', () => {
        if (dragged) {
            dragged.classList.remove('abcld-dragging');
        }
        root.querySelectorAll('.abcld-dragover').forEach(el => el.classList.remove('abcld-dragover'));
        dragged = null;
    });

    root.addEventListener('drop', e => {
        const zone = e.target.closest('[data-region="abcld-cards"]');
        if (!dragged || !zone) {
            return;
        }
        e.preventDefault();
        const card = dragged;
        const position = [...zone.querySelectorAll('.abcld-card')].indexOf(card);
        Ajax.call([{
            methodname: 'local_abcld_move_card',
            args: {
                courseid: courseid,
                cardid: parseInt(card.dataset.cardid, 10),
                week: parseInt(zone.dataset.week, 10),
                position: position,
            },
        }])[0].then(() => window.location.reload()).catch(Notification.exception);
    });
};
