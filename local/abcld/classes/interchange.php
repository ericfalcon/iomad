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
 * Exchange formats compatible with ABC Scéno (JSON scenario and CSV spreadsheet).
 *
 * Column names and keys are part of the ABC Scéno file format, so they are
 * deliberately in French whatever the language of the site.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class interchange {

    /** @var int Maximum number of activities in one imported file. */
    const MAX_CARDS = 2000;

    /** @var int Highest storyboard column an imported file may use. */
    const MAX_UNITS = 100;

    /** @var string[] Our learning type => ABC Scéno key. */
    const TYPE_KEYS = [
        'acquisition' => 'acquisition', 'collaboration' => 'collaboration', 'discussion' => 'discussion',
        'investigation' => 'investigation', 'practice' => 'pratique', 'production' => 'production',
    ];

    /** @var string[] Our modality => ABC Scéno key. */
    const MODALITY_KEYS = ['inperson' => 'presentiel', 'synchronous' => 'sync', 'asynchronous' => 'async'];

    /** @var string[] Our modality => ABC Scéno spreadsheet label. */
    const MODALITY_LABELS = [
        'inperson' => 'Présentiel', 'synchronous' => 'Distanciel synchrone', 'asynchronous' => 'Distanciel asynchrone',
    ];

    /**
     * Read a JSON or CSV file.
     *
     * @param string $content File content.
     * @return array ['units' => [number => name], 'cards' => \stdClass[], 'replaced' => int]
     *               "replaced" counts unrecognised values swapped for a default.
     */
    public static function parse(string $content): array {
        if (!mb_check_encoding($content, 'UTF-8')) {
            // Spreadsheets saved by Excel on Windows.
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $result = strpos(ltrim($content), '{') === 0 ? self::parse_json($content) : self::parse_csv($content);
        if (!$result['cards']) {
            throw new \moodle_exception('importnocards', 'local_abcld');
        }
        if (count($result['cards']) > self::MAX_CARDS) {
            throw new \moodle_exception('importtoomany', 'local_abcld', '', self::MAX_CARDS);
        }
        return $result;
    }

    /**
     * Read an ABC Scéno JSON scenario.
     *
     * @param string $content
     * @return array See parse().
     */
    protected static function parse_json(string $content): array {
        $data = json_decode($content, true);
        if (!is_array($data) || !isset($data['cartes']) || !is_array($data['cartes'])) {
            throw new \moodle_exception('importbadfile', 'local_abcld');
        }
        $units = [];
        $numbers = [];
        $number = 0;
        foreach (is_array($data['seqs'] ?? null) ? $data['seqs'] : [] as $seq) {
            if (!is_array($seq)) {
                continue;
            }
            [$number, $name] = self::unit(self::title($seq['nom'] ?? ''), $number);
            $numbers[self::text($seq['id'] ?? '')] = $number;
            if ($name !== '') {
                $units[$number] = $name;
            }
        }

        $cards = [];
        $replaced = 0;
        foreach ($data['cartes'] as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $cards[] = self::card($raw, $numbers[self::text($raw['seq'] ?? '')] ?? 1, $replaced);
        }
        return ['units' => $units, 'cards' => $cards, 'replaced' => $replaced];
    }

    /**
     * Read an ABC Scéno spreadsheet saved as CSV.
     *
     * @param string $content
     * @return array See parse().
     */
    protected static function parse_csv(string $content): array {
        $firstline = strtok($content, "\r\n");
        $delimiter = ';';
        foreach ([',', "\t"] as $candidate) {
            if (substr_count((string) $firstline, $candidate) > substr_count((string) $firstline, $delimiter)) {
                $delimiter = $candidate;
            }
        }

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        $header = fgetcsv($handle, 0, $delimiter, '"', '') ?: [];
        $columns = [];
        $aliases = [
            'seq' => ['sequence', 'module', 'partie'],
            'titre' => ['activite', 'titre', 'titredelactivite', 'nom'],
            'mod' => ['modalite', 'modalites'],
            'abc' => ['modeabc', 'abc', 'modedapprentissage', 'modedapprentissageabc'],
            'duree' => ['dureemin', 'duree', 'dureeminutes', 'dureeenminutes'],
            'objectifs' => ['objectifsdapprentissage', 'objectifs', 'objectif'],
            'description' => ['description'],
            'prod' => ['productionattendue', 'production'],
            'consignes' => ['consignes'],
        ];
        foreach ($header as $index => $name) {
            foreach ($aliases as $key => $names) {
                if (!isset($columns[$key]) && in_array(self::normalise($name), $names, true)) {
                    $columns[$key] = $index;
                }
            }
        }
        if (!isset($columns['titre'])) {
            fclose($handle);
            throw new \moodle_exception('importnotitlecolumn', 'local_abcld');
        }

        $units = [];
        $numbers = [];
        $cards = [];
        $replaced = 0;
        $current = 1;
        while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false && count($cards) <= self::MAX_CARDS) {
            $raw = [];
            foreach ($columns as $key => $index) {
                // Remove the apostrophe that protects spreadsheets against formulas.
                $raw[$key] = preg_replace('/^\'(?=[=+\-@\t])/', '', trim((string) ($row[$index] ?? '')));
            }
            if (($raw['titre'] ?? '') === '' && ($raw['description'] ?? '') === '') {
                continue;
            }
            $name = self::title(preg_replace('/^\s*\d+\s*(?:·|\.|:|-|–|—|\))\s*/u', '', $raw['seq'] ?? ''));
            if ($name !== '') {
                if (!isset($numbers[$name])) {
                    [$numbers[$name], $kept] = self::unit($name, $numbers ? max($numbers) : 0);
                    if ($kept !== '') {
                        $units[$numbers[$name]] = $kept;
                    }
                }
                $current = $numbers[$name];
            }
            $cards[] = self::card($raw, $current, $replaced);
        }
        fclose($handle);
        return ['units' => $units, 'cards' => $cards, 'replaced' => $replaced];
    }

    /**
     * Column number and name of the next sequence of a file.
     *
     * "Séquence N" is the placeholder our export writes for an unnamed column:
     * it keeps its position and is not stored as a name.
     *
     * @param string $name Sequence name in the file.
     * @param int $previous Number of the previous sequence.
     * @return array [number, name to keep]
     */
    protected static function unit(string $name, int $previous): array {
        $number = $previous + 1;
        if (preg_match('/^Séquence (\d+)$/u', $name, $matches)) {
            $number = max($number, (int) $matches[1]);
            $name = '';
        }
        return [min(self::MAX_UNITS, $number), $name];
    }

    /**
     * Convert one ABC Scéno activity into a card.
     *
     * @param array $raw Values indexed by ABC Scéno key.
     * @param int $week Storyboard column.
     * @param int $replaced Counter of unrecognised values, updated.
     * @return \stdClass
     */
    protected static function card(array $raw, int $week, int &$replaced): \stdClass {
        $abc = self::normalise($raw['abc'] ?? '');
        $type = $abc === 'practice' ? 'practice' : array_search($abc, self::TYPE_KEYS, true);
        if ($type === false) {
            $type = 'acquisition';
            $replaced += $abc === '' ? 0 : 1;
        }

        $mod = self::normalise($raw['mod'] ?? '');
        if (strpos($mod, 'asynchr') !== false || $mod === 'async') {
            $modality = 'asynchronous';
        } else if (strpos($mod, 'synchr') !== false || $mod === 'sync') {
            $modality = 'synchronous';
        } else {
            $modality = 'inperson';
            $replaced += ($mod === '' || strpos($mod, 'presen') !== false) ? 0 : 1;
        }

        $duration = self::text($raw['duree'] ?? '');
        if (preg_match('/^(\d+)\s*h\s*(\d+)?/i', $duration, $matches)) {
            $duration = (int) $matches[1] * 60 + (int) ($matches[2] ?? 0);
        }

        $description = self::text($raw['description'] ?? '');
        foreach (['prod' => 'Production attendue', 'consignes' => 'Consignes'] as $key => $label) {
            $extra = self::text($raw[$key] ?? '');
            if ($extra !== '') {
                $description = trim($description . "\n\n" . $label . ' : ' . $extra);
            }
        }

        return (object) [
            'title' => self::title($raw['titre'] ?? '') ?: 'Activité sans titre',
            'description' => $description,
            'objective' => self::text($raw['objectifs'] ?? ''),
            'type' => $type,
            'modality' => $modality,
            'duration' => min(10080, max(0, (int) $duration)),
            'week' => $week,
        ];
    }

    /**
     * Build an ABC Scéno JSON scenario.
     *
     * @param string $title
     * @param \stdClass[] $cards
     * @param string[] $units Column names indexed by number.
     * @param bool $weekly Whether columns are weeks.
     * @return string
     */
    public static function to_json(string $title, array $cards, array $units, bool $weekly): string {
        $seqs = [];
        foreach (self::unit_numbers($cards) as $number) {
            $seq = ['id' => 's' . $number, 'nom' => $units[$number] ?? 'Séquence ' . $number];
            if ($weekly) {
                $seq['sem'] = (string) $number;
            }
            $seqs[] = $seq;
        }
        $cartes = [];
        foreach ($cards as $card) {
            $cartes[] = [
                'id' => 'c' . $card->id,
                'seq' => 's' . $card->week,
                'mod' => self::MODALITY_KEYS[$card->modality] ?? 'async',
                'titre' => $card->title,
                'abc' => self::TYPE_KEYS[$card->type],
                'duree' => (string) $card->duration,
                'objectifs' => (string) $card->objective,
                'description' => (string) $card->description,
            ];
        }
        return json_encode(['v' => 1, 'titre' => $title, 'seqs' => $seqs, 'cartes' => $cartes],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Build a spreadsheet with ABC Scéno column names (UTF-8 with BOM, ";" separated).
     *
     * @param \stdClass[] $cards
     * @param string[] $units Column names indexed by number.
     * @param bool $weekly Whether columns are weeks.
     * @return string
     */
    public static function to_csv(array $cards, array $units, bool $weekly): string {
        $rows = [['Séquence', 'Semaine(s)', 'Modalité', 'Activité', 'Mode ABC', 'Durée (min)',
            'Objectifs d’apprentissage', 'Description']];
        $positions = array_flip(self::unit_numbers($cards));
        foreach ($cards as $card) {
            $number = (int) $card->week;
            $rows[] = [
                ($positions[$number] + 1) . ' · ' . ($units[$number] ?? 'Séquence ' . $number),
                $weekly ? $number : '',
                self::MODALITY_LABELS[$card->modality] ?? '',
                $card->title,
                ucfirst(self::TYPE_KEYS[$card->type]),
                $card->duration,
                $card->objective,
                $card->description,
            ];
        }
        $lines = array_map(function ($row) {
            return implode(';', array_map([self::class, 'csv_cell'], $row));
        }, $rows);
        return "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n";
    }

    /**
     * Escape one spreadsheet cell, neutralising formulas.
     *
     * @param mixed $value
     * @return string
     */
    protected static function csv_cell($value): string {
        $text = str_replace(["\r\n", "\r"], "\n", (string) $value);
        if (preg_match('/^[=+\-@\t]/', $text)) {
            $text = "'" . $text;
        }
        return preg_match('/[;"\n]/', $text) ? '"' . str_replace('"', '""', $text) . '"' : $text;
    }

    /**
     * Column numbers used by the cards, in order.
     *
     * @param \stdClass[] $cards
     * @return int[]
     */
    protected static function unit_numbers(array $cards): array {
        $numbers = array_unique(array_map(function ($card) {
            return (int) $card->week;
        }, $cards));
        sort($numbers);
        return $numbers;
    }

    /**
     * Clean imported text.
     *
     * @param mixed $value
     * @return string
     */
    protected static function text($value): string {
        return is_scalar($value) ? trim(clean_param((string) $value, PARAM_TEXT)) : '';
    }

    /**
     * Clean an imported value that must fit in a 255 character field.
     *
     * @param mixed $value
     * @return string
     */
    protected static function title($value): string {
        return \core_text::substr(self::text($value), 0, 255);
    }

    /**
     * Lowercase, unaccented, alphanumeric form used to compare labels.
     *
     * @param mixed $value
     * @return string
     */
    protected static function normalise($value): string {
        $text = \core_text::strtolower(is_scalar($value) ? (string) $value : '');
        $text = strtr($text, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c']);
        return preg_replace('/[^a-z0-9]/', '', $text);
    }
}
