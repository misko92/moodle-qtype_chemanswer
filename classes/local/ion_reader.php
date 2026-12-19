<?php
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

namespace qtype_chemanswer\local;

/**
 * Reads typed ions and formulas, like "Ca^2+ + 2Cl^-".
 *
 * A plus sign can be a charge or stand between two ions, so every possible reading is returned and the caller takes the best one.
 * No Moodle dependencies.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ion_reader {
    /**
     * Every way to read the text as a list of ions and other substances.
     *
     * @param string $text
     * @param bool $plus must there be a plus sign between them?
     * @param string $states the states that can follow a formula, as a regular expression
     * @return array[] lists of terms, like parser::side()
     */
    public static function readings(string $text, bool $plus = true, string $states = 'aq'): array {
        static $formulas = [];
        // What can follow the letters and numbers of a formula: a charge, (aq), and the plus sign before the next ion.
        $ways = ['', '(?<n>\d*)(?<s>[+-])', '(?<s>[+-])(?<n>\d+)', '\((?<n>\d*)(?<s>[+-])\)', '\((?<s>[+-])(?<n>\d+)\)'];
        // Readings of the text from each position, the last one first.
        $from = [strlen($text) => [[]]];
        for ($i = strlen($text) - 1; $i >= 0; $i--) {
            $from[$i] = [];
            if (!preg_match('/^(\d*)([A-Z(\[][A-Za-z\d()\[\]]*)/', substr($text, $i), $m) || $m[1] !== '' && (int)$m[1] === 0) {
                continue;
            }
            for ($length = strlen($m[2]); $length > 0; $length--) {
                $body = substr($m[2], 0, $length);
                try {
                    $formula = $formulas[$body] ??= parser::formula($body);
                } catch (parse_exception $e) {
                    continue;
                }
                $next = $i + strlen($m[1]) + $length;
                foreach ($ways as $way) {
                    $pattern = $way === '' ? "/^(\\(($states)\\))?/i" : "/^(?<caret>\\^?)$way(\\(($states)\\))?/i";
                    if (!preg_match($pattern, substr($text, $next), $c)) {
                        continue;
                    }
                    $size = ($c['n'] ?? '') === '' ? 1 : (int)$c['n'];
                    $charge = $way === '' ? 0 : ($c['s'] === '-' ? -$size : $size);
                    if ($way !== '' && $charge === 0) {
                        continue;
                    }
                    $end = $next + strlen($c[0]);
                    $separator = substr($text, $end, 1) === '+' ? 1 : 0;
                    if ($end < strlen($text) && !$separator && $plus || $separator && $end + 1 === strlen($text)) {
                        continue;
                    }
                    $term = ['coef' => $m[1] === '' ? 1 : (int)$m[1], 'formula' => ['charge' => $charge] + $formula,
                        'caret' => ($c['caret'] ?? '^') === '^'];
                    foreach (array_slice($from[$end + $separator] ?? [], 0, 200) as $rest) {
                        $from[$i][] = array_merge([$term], $rest);
                    }
                }
            }
        }
        return $text === '' ? [] : $from[0];
    }

    /**
     * The same substance written twice counts once, with the coefficients added.
     *
     * @param array $terms one of readings()
     * @return array terms without repeats
     */
    public static function merge(array $terms): array {
        $out = [];
        foreach ($terms as $t) {
            ksort($t['formula']['atoms']);
            $id = json_encode([$t['formula']['atoms'], $t['formula']['charge']]);
            $out[$id] = isset($out[$id]) ? ['coef' => $out[$id]['coef'] + $t['coef']] + $out[$id] : $t;
        }
        return $out;
    }

    /**
     * A formula with its charge, as it is typed.
     *
     * @param array $f formula of a reading
     * @return string "Ca^2+"
     */
    public static function text(array $f): string {
        if ($f['charge'] === 0) {
            return $f['norm'];
        }
        return $f['norm'] . '^' . (abs($f['charge']) > 1 ? abs($f['charge']) : '') . ($f['charge'] > 0 ? '+' : '-');
    }
}
