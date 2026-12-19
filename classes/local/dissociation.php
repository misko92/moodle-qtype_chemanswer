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
 * Checks the ions a compound gives when it dissolves, and says what is wrong with them.
 *
 * A charge is typed after a caret: Ca^2+ or Ca^+2 (or Ca²⁺ with real superscripts). Without the caret the ion does not count,
 * but the hint should say so. There a plus sign can be a charge or stand between two ions, so every possible reading of the
 * typed text is tried, and the best one counts.
 * No Moodle dependencies.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dissociation {
    /** @var int Longest answer that is read. */
    const MAX_LENGTH = 100;

    /** @var string The compound. */
    public string $compound;

    /** @var array Terms of the key: the compound on the left, the ions on the right. */
    protected array $key;

    /**
     * Constructor.
     *
     * @param string $line "CaCl2 → Ca^2+ + 2 Cl^-"
     * @param float $ionsweight share of the mark for the right ions, the rest is for the coefficients
     * @param float $notlowestcredit share of the coefficient mark when every coefficient is multiplied by the same number
     */
    public function __construct(
        string $line,
        /** @var float share of the mark for the right ions */
        protected float $ionsweight = 0.5,
        /** @var float share of the coefficient mark for multiples of the right coefficients */
        protected float $notlowestcredit = 0.5
    ) {
        $this->key = parser::equation($line);
        if (count($this->key['left']) !== 1) {
            throw new parse_exception('dissociation', $line);
        }
        $this->compound = $this->key['left'][0]['formula']['norm'];
    }

    /**
     * Problems with the line itself, for the edit form.
     *
     * @return array of codes
     */
    public function problems(): array {
        $out = [];
        if (($this->key['left'][0]['coef'] ?? 1) !== 1 || !grader::balance($this->key['left'], $this->key['right'])['ok']) {
            $out[] = ['code' => 'key_dissociation_balance'];
        }
        foreach ($this->key['right'] as $t) {
            if ($t['formula']['charge'] === 0) {
                return array_merge($out, [['code' => 'key_dissociation_charge']]);
            }
        }
        return $out;
    }

    /**
     * The right answer, as it is typed.
     *
     * @return string "Ca^2+ + 2 Cl^-"
     */
    public function answer(): string {
        $ions = [];
        foreach ($this->key['right'] as $t) {
            $ions[] = (($t['coef'] ?? 1) > 1 ? $t['coef'] . ' ' : '') . $t['formula']['norm'];
        }
        return implode(' + ', $ions);
    }

    /**
     * Checks the typed ions.
     *
     * @param string $typed
     * @return array ['fraction' => 0..1, 'codes' => [['code' => ..., 'a' => [...]], ...], 'spots' => []]
     */
    public function grade(string $typed): array {
        $text = $this->clean($typed);
        $best = $this->best($text);
        if ($best === null || $best['fraction'] < 1) {
            // With the capital letters of the key it may be right.
            $bare = array_map(fn($t) => explode('^', $t['formula']['norm'])[0], $this->key['right']);
            usort($bare, fn($x, $y) => strlen($y) <=> strlen($x));
            $cased = preg_replace_callback('/' . implode('|', array_map('preg_quote', $bare)) . '/i', function ($m) use ($bare) {
                return current(array_filter($bare, fn($b) => strcasecmp($b, $m[0]) === 0));
            }, $text);
            if ($cased !== $text && ($this->best($cased)['fraction'] ?? 0) >= 1) {
                return ['fraction' => 0.0, 'codes' => [['code' => 'case_error', 'a' => ['input' => trim($typed)]]], 'spots' => []];
            }
            if (($this->best($text, false)['fraction'] ?? 0) >= 1) {
                return ['fraction' => $best['fraction'] ?? 0.0, 'codes' => [['code' => 'ions_plus', 'a' => []]], 'spots' => []];
            }
        }
        return $best ?? ['fraction' => 0.0, 'codes' => [['code' => 'ions_unreadable', 'a' => ['input' => trim($typed)]]],
            'spots' => []];
    }

    /**
     * Tidies the typed text: without spaces, and without the compound if the whole equation was typed.
     *
     * @param string $typed
     * @return string
     */
    protected function clean(string $typed): string {
        $s = parser::tidy(parser::superscripts(mb_substr($typed, 0, self::MAX_LENGTH)));
        $s = preg_replace('/\s+(and|y)\s+|\s*[,;&]\s*/i', ' + ', $s);
        $s = preg_replace('/^.*→/u', '', $s);
        return str_replace([' ', '_'], '', $s);
    }

    /**
     * The result for the best reading of the text.
     *
     * @param string $text see clean()
     * @param bool $plus must there be a plus sign between the ions?
     * @return array|null see grade(); null if it cannot be read at all
     */
    protected function best(string $text, bool $plus = true): ?array {
        $best = null;
        foreach ($this->readings($text, $plus) as $terms) {
            $result = $this->grade_terms($terms);
            if ($best === null || $result['rank'] > $best['rank']) {
                $best = $result;
            }
        }
        unset($best['rank']);
        return $best;
    }

    /**
     * Every way to read the text as a list of ions.
     *
     * @param string $text
     * @param bool $plus must there be a plus sign between the ions?
     * @return array[] lists of terms, like parser::side()
     */
    protected function readings(string $text, bool $plus): array {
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
                    $pattern = $way === '' ? '/^(\(aq\))?/i' : "/^(?<caret>\\^?)$way(\\(aq\\))?/i";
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
     * Grades one reading.
     *
     * @param array $terms see readings()
     * @return array see grade(), and 'rank' to compare readings
     */
    protected function grade_terms(array $terms): array {
        // The same ion written twice counts as one, for the ions but not for the coefficients.
        $ions = [];
        foreach ($terms as $t) {
            ksort($t['formula']['atoms']);
            $id = json_encode([$t['formula']['atoms'], $t['formula']['charge']]);
            $ions[$id] = isset($ions[$id]) ? ['coef' => $ions[$id]['coef'] + $t['coef']] + $ions[$id] : $t;
        }
        $twice = count($ions) < count($terms);
        $left = $this->key['right'];
        $wrong = [];
        $factors = [];
        $off = '';
        $carets = 0;
        foreach ($ions as $t) {
            foreach ($left as $j => $k) {
                if ($t['formula']['atoms'] == $k['formula']['atoms'] && $t['formula']['charge'] === $k['formula']['charge']) {
                    if (!$t['caret']) {
                        $carets++;
                        unset($left[$j]);
                        continue 2;
                    }
                    $factors[] = $t['coef'] / ($k['coef'] ?? 1);
                    if ($off === '' && $t['coef'] !== ($k['coef'] ?? 1)) {
                        $off = $k['formula']['norm'];
                    }
                    unset($left[$j]);
                    continue 2;
                }
            }
            $wrong[] = $t;
        }
        $codes = $carets ? [['code' => 'ions_caret', 'a' => []]] : [];
        $known = 2 * $carets;
        foreach ($wrong as $t) {
            $codes[] = $code = $this->diagnose($t['formula'], $left);
            $known += $code['code'] === 'ions_other' ? 0 : 1;
        }
        $count = count($this->key['right']);
        if (count($ions) < $count && !in_array('ions_not_separated', array_column($codes, 'code'), true)) {
            $codes[] = ['code' => 'ions_missing', 'a' => []];
        }
        $matched = count($factors);
        $share = $matched / max($count, count($ions));
        $coefficients = 0.0;
        if ($share == 1) {
            if ($twice) {
                $codes[] = ['code' => 'ions_twice', 'a' => []];
            } else if ($off === '') {
                $coefficients = 1.0;
            } else if (count(array_unique($factors)) === 1 && $factors[0] > 1) {
                $coefficients = $this->notlowestcredit;
                $codes[] = ['code' => 'ions_multiple', 'a' => ['compound' => $this->compound]];
            } else {
                $codes[] = ['code' => 'ions_coefficient', 'a' => ['ion' => $off, 'compound' => $this->compound]];
            }
        }
        $fraction = round($this->ionsweight * $share + (1 - $this->ionsweight) * $coefficients, 7);
        return ['fraction' => $fraction, 'codes' => $codes, 'spots' => [], 'rank' => [$fraction, $known, -count($terms)]];
    }

    /**
     * Why an ion is wrong.
     *
     * @param array $f the typed formula
     * @param array $left terms of the key that were not found yet
     * @return array a code
     */
    protected function diagnose(array $f, array $left): array {
        $charge = $f['charge'] === 0 ? '' : '^' . (abs($f['charge']) > 1 ? abs($f['charge']) : '') . ($f['charge'] > 0 ? '+' : '-');
        $a = ['input' => $f['norm'] . $charge, 'compound' => $this->compound];
        if ($f['atoms'] == $this->key['left'][0]['formula']['atoms']) {
            return ['code' => 'ions_not_separated', 'a' => $a];
        }
        $elements = [];
        foreach ($left as $k) {
            $atoms = $k['formula']['atoms'];
            if ($f['atoms'] == $atoms) {
                return ['code' => $f['charge'] === 0 ? 'ions_no_charge' : 'ions_charge', 'a' => $a];
            }
            $times = $k['coef'] ?? 1;
            if ($times > 1 && $f['atoms'] == array_map(fn($n) => $n * $times, $atoms)) {
                return ['code' => 'ions_subscript', 'a' => $a];
            }
            if (count($atoms) > 1) {
                $elements += $atoms;
            }
        }
        if ($elements && !array_diff_key($f['atoms'], $elements)) {
            return ['code' => count($f['atoms']) === 1 ? 'ions_split' : 'ions_polyatomic', 'a' => $a];
        }
        return ['code' => 'ions_other', 'a' => $a];
    }
}
