<?php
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


namespace local_abcld;

/**
 * Printable PDF of the storyboard.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pdf_export {

    /**
     * Send the storyboard as a PDF download.
     *
     * @param \stdClass $course
     * @param \stdClass $design
     * @param \stdClass[] $cards
     * @param string $filename
     */
    public static function send(\stdClass $course, \stdClass $design, array $cards, string $filename): void {
        global $CFG;
        require_once($CFG->libdir . '/pdflib.php');

        $pdf = new \pdf('L');
        $pdf->SetTitle($design->name);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(12, 12, 12);
        $pdf->AddPage();
        $pdf->writeHTML(self::html($course, $design, $cards), true, false, true, false, '');
        $pdf->Output($filename, 'D');
    }

    /**
     * HTML rendered into the PDF.
     *
     * @param \stdClass $course
     * @param \stdClass $design
     * @param \stdClass[] $cards
     * @return string
     */
    public static function html(\stdClass $course, \stdClass $design, array $cards): string {
        $types = types::get_names();
        $modalities = types::get_modality_names();
        $units = manager::get_unit_names($design);
        $stats = manager::compute_stats($cards);

        $html = '<h1>' . s($design->name) . '</h1>';
        $summary = [];
        foreach ($stats['types'] as $type => $minutes) {
            $percent = $stats['total'] ? round(100 * $minutes / $stats['total']) : 0;
            $summary[] = s($types[$type]) . ' : ' . $minutes . ' min (' . $percent . '%)';
        }
        $html .= '<p>' . implode(' · ', $summary) . '</p>';

        $byunit = [];
        foreach ($cards as $card) {
            $byunit[(int) $card->week][] = $card;
        }
        foreach ($byunit as $number => $unitcards) {
            $title = manager::unit_label($course, $number);
            if (!empty($units[$number])) {
                $title .= ' — ' . $units[$number];
            }
            $html .= '<h2>' . s($title) . ' (' . $stats['weeks'][$number]['total'] . ' min)</h2>';
            $html .= '<table border="1" cellpadding="4"><thead><tr style="background-color:#e9ecef;">'
                . '<th width="30%"><b>' . get_string('cardtitle', 'local_abcld') . '</b></th>'
                . '<th width="14%"><b>' . get_string('cardtype', 'local_abcld') . '</b></th>'
                . '<th width="14%"><b>' . get_string('cardmodality', 'local_abcld') . '</b></th>'
                . '<th width="8%"><b>' . get_string('minutes', 'local_abcld') . '</b></th>'
                . '<th width="34%"><b>' . get_string('cardobjective', 'local_abcld') . '</b></th></tr></thead>';
            foreach ($unitcards as $card) {
                $html .= '<tr><td width="30%">' . s($card->title) . '</td>'
                    . '<td width="14%">' . s($types[$card->type]) . '</td>'
                    . '<td width="14%">' . s($modalities[$card->modality] ?? '') . '</td>'
                    . '<td width="8%">' . (int) $card->duration . '</td>'
                    . '<td width="34%">' . nl2br(s($card->objective)) . '</td></tr>';
            }
            $html .= '</table>';
        }
        return $html;
    }
}
