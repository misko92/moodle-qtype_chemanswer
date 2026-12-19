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
 * Checks a typed net ionic equation, and says what is wrong with it.
 *
 * Substances can be in any order on their side. Charges need a caret. States such as (aq) are optional and are not graded.
 * No Moodle dependencies.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class net_ionic {
    /** @var int Longest answer that is read. */
    const MAX_LENGTH = 150;

    /** @var string[] The two sides. */
    const SIDES = ['left', 'right'];

    /** @var string[] Strong acids: always written as ions. */
    const STRONG_ACIDS = ['HCl', 'HBr', 'HI', 'HNO3', 'HClO4', 'H2SO4'];

    /** @var string What is mixed, shown to students. */
    public string $given;

    /** @var array[] Accepted equations, parsed: ['left' => terms, 'right' => terms]. The first one is shown as the right answer. */
    protected array $keys;

    /**
     * Constructor.
     *
     * @param string $line "Ag^+ + Cl^- → AgCl = silver nitrate and sodium chloride";
     *        other equations can follow the first after " or "
     * @param float $speciesweight share of the mark for the right substances, the rest is for the coefficients
     * @param float $notlowestcredit share of the coefficient mark when every coefficient is multiplied by the same number
     */
    public function __construct(
        string $line,
        /** @var float share of the mark for the right substances */
        protected float $speciesweight = 0.5,
        /** @var float share of the coefficient mark for multiples of the right coefficients */
        protected float $notlowestcredit = 0.5
    ) {
        $parts = array_map('trim', explode('=', $line, 2));
        if (count($parts) !== 2 || $parts[1] === '') {
            throw new parse_exception('net_ionic', $line);
        }
        $this->given = $parts[1];
        $this->keys = array_map(fn($e) => parser::equation($e), grader::alternatives($parts[0]));
    }

    /**
     * Problems with the line itself, for the edit form.
     *
     * @return array of codes
     */
    public function problems(): array {
        $out = [];
        foreach ($this->keys as $key) {
            if (!grader::balance($key['left'], $key['right'])['ok']) {
                $out['balance'] = ['code' => 'key_net_balance'];
            }
            if (grader::gcd_all(array_map(fn($t) => $t['coef'] ?? 1, array_merge($key['left'], $key['right']))) > 1) {
                $out['lowest'] = ['code' => 'key_not_lowest'];
            }
            $names = fn($side) => array_map(fn($t) => $t['formula']['norm'], $key[$side]);
            if (array_intersect($names('left'), $names('right'))) {
                $out['spectator'] = ['code' => 'key_net_spectator'];
            }
        }
        return array_values($out);
    }

    /**
     * The right answer, as it is typed.
     *
     * @return string "Ag^+ + Cl^- → AgCl"
     */
    public function answer(): string {
        $side = fn($terms) => implode(' + ', array_map(
            fn($t) => (($t['coef'] ?? 1) > 1 ? $t['coef'] . ' ' : '') . $t['formula']['norm'],
            $terms
        ));
        return $side($this->keys[0]['left']) . ' → ' . $side($this->keys[0]['right']);
    }

    /**
     * Checks a typed equation.
     *
     * @param string $typed
     * @return array ['fraction' => 0..1, 'codes' => [['code' => ..., 'a' => [...]], ...], 'spots' => []]
     */
    public function grade(string $typed): array {
        $text = self::clean($typed);
        $sides = explode('→', $text);
        if (count($sides) !== 2 || $sides[0] === '' || $sides[1] === '') {
            return self::wrong(count($sides) > 2 ? 'net_two_arrows' : 'net_arrow', []);
        }
        $result = $this->best($sides, $typed);
        if ($result['fraction'] < 1) {
            $cased = $this->fix_case($text);
            if ($cased !== $text && $this->best(explode('→', $cased), $typed)['fraction'] >= 1) {
                return self::wrong('case_error', ['input' => trim($typed)]);
            }
        }
        return $result;
    }

    /**
     * Tidies the typed text: one kind of arrow, no spaces.
     *
     * @param string $typed
     * @return string
     */
    protected static function clean(string $typed): string {
        $s = parser::superscripts(mb_substr($typed, 0, self::MAX_LENGTH));
        $s = strtr($s, ['<-->' => '→', '<->' => '→', '<=>' => '→', '⇌' => '→', '⇄' => '→', '−' => '-', '–' => '-']);
        // In "Cl^-->AgCl" the first minus sign is the charge.
        $s = preg_replace('/\^(\d*)-(?=-*>|→)-*>?(→?)/u', '^$1-→', $s);
        $s = str_replace([' ', '_'], '', parser::tidy($s));
        if (!str_contains($s, '→') && substr_count($s, '=') === 1) {
            $s = str_replace('=', '→', $s);
        }
        return preg_replace('/→+/u', '→', $s);
    }

    /**
     * Writes the formulas of the key with their own capital letters wherever the text has the same letters.
     *
     * @param string $text
     * @return string
     */
    protected function fix_case(string $text): string {
        $bare = [];
        foreach ($this->keys as $key) {
            foreach (array_merge($key['left'], $key['right']) as $t) {
                $bare[] = explode('^', $t['formula']['norm'])[0];
            }
        }
        usort($bare, fn($x, $y) => strlen($y) <=> strlen($x));
        $pattern = '/' . implode('|', array_map(fn($b) => preg_quote($b, '/'), array_unique($bare))) . '/i';
        return preg_replace_callback($pattern, fn($m) => current(array_filter($bare, fn($b) => !strcasecmp($b, $m[0]))), $text);
    }

    /**
     * The result for the best reading, compared with every accepted equation.
     *
     * @param string[] $sides the text of the left and the right side
     * @param string $typed the whole answer as it was typed
     * @return array see grade()
     */
    protected function best(array $sides, string $typed): array {
        $read = [];
        foreach (self::SIDES as $i => $side) {
            $read[$side] = ion_reader::readings($sides[$i], true, 'aq|s|l|g');
            if (!$read[$side]) {
                $ion = parser::unsigned($typed);
                return $ion === '' ? self::wrong('net_unreadable', ['input' => $sides[$i]])
                    : self::wrong('ions_sign', ['input' => $ion]);
            }
        }
        $best = null;
        foreach ($this->keys as $key) {
            // The two sides do not depend on each other, so the best reading of each one is enough.
            $chosen = [];
            foreach (self::SIDES as $side) {
                $top = null;
                foreach ($read[$side] as $terms) {
                    $compared = self::compare($terms, $key[$side]);
                    if ($top === null || $compared['rank'] > $top['rank']) {
                        $top = $compared;
                    }
                }
                $chosen[$side] = $top;
            }
            $result = $this->grade_sides($chosen, $key);
            if ($best === null || $result['fraction'] > $best['fraction']) {
                $best = $result;
            }
        }
        return $best;
    }

    /**
     * Finds the substances of one side of the key in a reading.
     *
     * @param array $terms the reading
     * @param array $key terms of the key
     * @return array ['ions' => typed terms, 'twice' => bool, 'found' => [key index => typed term], 'caret' => terms without
     *         a caret, 'extra' => typed terms that are not in the key, 'missing' => terms of the key,
     *         'rank' => to compare readings]
     */
    protected static function compare(array $terms, array $key): array {
        $ions = ion_reader::merge($terms);
        $out = ['ions' => $ions, 'twice' => count($ions) < count($terms), 'missing' => $key];
        $out += ['found' => [], 'caret' => [], 'extra' => []];
        foreach ($ions as $t) {
            foreach ($out['missing'] as $j => $k) {
                if (self::same($t, $k)) {
                    if ($t['caret']) {
                        $out['found'][$j] = $t;
                    } else {
                        $out['caret'][] = $t;
                    }
                    unset($out['missing'][$j]);
                    continue 2;
                }
            }
            $out['extra'][] = $t;
        }
        $nocaret = count(array_filter($ions, fn($t) => !$t['caret']));
        $known = count(array_filter($out['extra'], fn($t) => array_filter(
            $out['missing'],
            fn($k) => $t['formula']['atoms'] == $k['formula']['atoms']
        )));
        $out['rank'] = [count($out['found']), count($out['caret']), $known, -$nocaret, -count($ions)];
        return $out;
    }

    /**
     * Grades an equation, side by side with the key.
     *
     * @param array $sides see compare(), for the left and the right side
     * @param array $key the parsed equation
     * @return array see grade()
     */
    protected function grade_sides(array $sides, array $key): array {
        $found = count($sides['left']['found']) + count($sides['right']['found']);
        $wanted = count($key['left']) + count($key['right']);
        $typed = count($sides['left']['ions']) + count($sides['right']['ions']);
        $share = $found / max($wanted, $typed);
        if ($share < 1) {
            return ['fraction' => round($this->speciesweight * $share, 7), 'codes' => $this->diagnose($sides, $key), 'spots' => []];
        }

        $factors = [];
        $terms = [];
        foreach (self::SIDES as $side) {
            foreach ($key[$side] as $j => $k) {
                $terms[$side][] = $sides[$side]['found'][$j];
                $factors[] = $sides[$side]['found'][$j]['coef'] / ($k['coef'] ?? 1);
            }
        }
        $coefficients = 0.0;
        $codes = [];
        $balance = grader::balance($terms['left'], $terms['right']);
        if ($sides['left']['twice'] || $sides['right']['twice']) {
            $codes[] = ['code' => 'net_twice', 'a' => []];
        } else if ($factors === array_fill(0, count($factors), $factors[0]) && $factors[0] >= 1) {
            $coefficients = $factors[0] == 1 ? 1.0 : $this->notlowestcredit;
            if ($factors[0] > 1) {
                $codes[] = ['code' => 'net_lowest', 'a' => []];
            }
        } else if ($balance['off']) {
            $el = array_key_first($balance['off']);
            [$l, $r] = $balance['off'][$el];
            $codes[] = ['code' => 'net_atoms', 'a' => ['element' => $el, 'left' => $l, 'right' => $r]];
        } else {
            $sign = fn($q) => $q > 0 ? "+$q" : (string)$q;
            $codes[] = ['code' => 'net_charge', 'a' => ['left' => $sign($balance['charge'][0]),
                'right' => $sign($balance['charge'][1])]];
        }
        $fraction = $this->speciesweight + (1 - $this->speciesweight) * $coefficients;
        return ['fraction' => round($fraction, 7), 'codes' => $codes, 'spots' => []];
    }

    /**
     * Why the substances are not right.
     *
     * @param array $sides see compare(), for the left and the right side
     * @param array $key the parsed equation
     * @return array codes
     */
    protected function diagnose(array $sides, array $key): array {
        // The whole equation the wrong way around.
        $has = fn($ions, $terms) => !array_filter($terms, fn($k) => !array_filter($ions, fn($t) => self::same($t, $k)));
        if ($has($sides['left']['ions'], $key['right']) && $has($sides['right']['ions'], $key['left'])) {
            return [['code' => 'net_reversed', 'a' => []]];
        }
        $codes = $sides['left']['caret'] || $sides['right']['caret'] ? [['code' => 'ions_caret', 'a' => []]] : [];
        $explained = ['left' => 0, 'right' => 0];
        foreach (self::SIDES as $side) {
            $other = $side === 'left' ? 'right' : 'left';
            foreach ($sides[$side]['extra'] as $t) {
                $code = $this->diagnose_term($t, $side, $sides[$side]['missing'], $sides[$other]['ions'], $key);
                $explained[$side] += in_array($code, ['net_spectator', 'net_other'], true) ? 0 : 1;
                $codes[] = ['code' => $code, 'a' => ['input' => ion_reader::text($t['formula'])]];
            }
        }
        foreach (self::SIDES as $side) {
            if (count($sides[$side]['missing']) > $explained[$side]) {
                $codes[] = ['code' => 'net_missing_' . $side, 'a' => []];
            }
        }
        // A spectator ion is on both sides; one hint is enough.
        return array_values(array_unique($codes, SORT_REGULAR));
    }

    /**
     * Why one substance is wrong.
     *
     * @param array $t the typed term
     * @param string $side left or right
     * @param array $missing terms of the key that were not found on this side
     * @param array $across typed terms of the other side
     * @param array $key the parsed equation
     * @return string a code
     */
    protected function diagnose_term(array $t, string $side, array $missing, array $across, array $key): string {
        $atoms = $t['formula']['atoms'];
        $charge = $t['formula']['charge'];
        foreach ($missing as $k) {
            if ($atoms == $k['formula']['atoms']) {
                return $charge === 0 ? 'ions_no_charge' : ($k['formula']['charge'] === 0 ? 'net_neutral' : 'ions_charge');
            }
        }
        foreach ($missing as $k) {
            $wanted = $k['formula']['atoms'];
            // HPO4^2- instead of H2PO4^-: the same ion or molecule with another number of H^+.
            $rest = fn($x) => array_diff_key($x, ['H' => 0]);
            if ($side === 'right' && $rest($atoms) == $rest($wanted) && array_diff_key($wanted, ['H' => 0, 'O' => 0])) {
                return 'net_protons';
            }
            // A molecule, a solid or a weak acid that was split into ions.
            if ($charge !== 0 && $k['formula']['charge'] === 0 && count($wanted) > 1 && !array_diff_key($atoms, $wanted)) {
                return $side === 'left' ? 'net_weak' : 'net_together';
            }
            if (count($wanted) === 1 && count($atoms) === 1 && array_key_first($wanted) === array_key_first($atoms)) {
                return in_array(array_key_first($atoms), parser::DIATOMIC, true) && $charge === 0 && reset($wanted) === 2
                    ? 'net_diatomic' : 'net_formula';
            }
            if (!array_diff_key($atoms, $wanted) && !array_diff_key($wanted, $atoms)) {
                return 'net_formula';
            }
        }
        if (array_filter($across, fn($o) => self::same($o, $t))) {
            return 'net_spectator';
        }
        if ($charge === 0 && $side === 'right' && in_array($t['formula']['norm'], ['H2CO3', 'H2SO3'], true)) {
            return 'net_carbonic';
        }
        $hydrogen = fn($k) => in_array($k['formula']['atoms'], [['H' => 1], ['H' => 3, 'O' => 1]]) && $k['formula']['charge'] === 1;
        if (in_array($t['formula']['norm'], self::STRONG_ACIDS, true) && array_filter($missing, $hydrogen)) {
            return 'net_dissolved';
        }
        if ($charge === 0 && count($atoms) > 1) {
            foreach ($missing as $k) {
                if ($k['formula']['charge'] !== 0 && !array_diff_key($k['formula']['atoms'], $atoms)) {
                    return 'net_dissolved';
                }
            }
        }
        return 'net_other';
    }

    /**
     * Are two terms the same substance?
     *
     * @param array $x
     * @param array $y
     * @return bool
     */
    protected static function same(array $x, array $y): bool {
        return $x['formula']['atoms'] == $y['formula']['atoms'] && $x['formula']['charge'] === $y['formula']['charge'];
    }

    /**
     * The result for an answer without any credit.
     *
     * @param string $code
     * @param array $a
     * @return array see grade()
     */
    protected static function wrong(string $code, array $a): array {
        return ['fraction' => 0.0, 'codes' => [['code' => $code, 'a' => $a]], 'spots' => []];
    }
}
