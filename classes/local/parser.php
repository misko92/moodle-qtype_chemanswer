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
 * Parses chemistry typed as plain text (the filter_chemformula style): formulas, terms, sides, equations.
 *
 * No Moodle dependencies, so it can be tested with plain PHP.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class parser {
    /** @var string[] All element symbols. */
    const ELEMENTS = ['H', 'He', 'Li', 'Be', 'B', 'C', 'N', 'O', 'F', 'Ne', 'Na', 'Mg', 'Al', 'Si', 'P', 'S', 'Cl', 'Ar',
        'K', 'Ca', 'Sc', 'Ti', 'V', 'Cr', 'Mn', 'Fe', 'Co', 'Ni', 'Cu', 'Zn', 'Ga', 'Ge', 'As', 'Se', 'Br', 'Kr', 'Rb', 'Sr',
        'Y', 'Zr', 'Nb', 'Mo', 'Tc', 'Ru', 'Rh', 'Pd', 'Ag', 'Cd', 'In', 'Sn', 'Sb', 'Te', 'I', 'Xe', 'Cs', 'Ba', 'La', 'Ce',
        'Pr', 'Nd', 'Pm', 'Sm', 'Eu', 'Gd', 'Tb', 'Dy', 'Ho', 'Er', 'Tm', 'Yb', 'Lu', 'Hf', 'Ta', 'W', 'Re', 'Os', 'Ir', 'Pt',
        'Au', 'Hg', 'Tl', 'Pb', 'Bi', 'Po', 'At', 'Rn', 'Fr', 'Ra', 'Ac', 'Th', 'Pa', 'U', 'Np', 'Pu', 'Am', 'Cm', 'Bk', 'Cf',
        'Es', 'Fm', 'Md', 'No', 'Lr', 'Rf', 'Db', 'Sg', 'Bh', 'Hs', 'Mt', 'Ds', 'Rg', 'Cn', 'Nh', 'Fl', 'Mc', 'Lv', 'Ts', 'Og'];

    /** @var string[] Elements that exist as diatomic molecules. */
    const DIATOMIC = ['H', 'N', 'O', 'F', 'Cl', 'Br', 'I'];

    /**
     * Tidies what a student typed: unicode subscripts and superscripts, arrows, dots, extra spaces.
     *
     * @param string $s
     * @return string
     */
    public static function tidy(string $s): string {
        $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = strtr($s, [
            '₀' => '0', '₁' => '1', '₂' => '2', '₃' => '3', '₄' => '4', '₅' => '5', '₆' => '6', '₇' => '7', '₈' => '8', '₉' => '9',
            '⁰' => '^0', '¹' => '^1', '²' => '^2', '³' => '^3', '⁴' => '^4', '⁵' => '^5', '⁶' => '^6', '⁷' => '^7', '⁸' => '^8',
            '⁹' => '^9', '⁺' => '+', '⁻' => '-', '−' => '-', '–' => '-', '＋' => '+', "\u{00A0}" => ' ',
            '⟶' => '→', '⇒' => '→', '-->' => '→', '->' => '→', '=>' => '→', '•' => '·', '∙' => '·',
        ]);
        $s = preg_replace('/\^\^+/', '^', $s); // From superscript digits after a caret.
        return trim(preg_replace('/\s+/', ' ', $s));
    }

    /**
     * The first ion whose charge has a number but no sign, as in "Cu^2 + Ag".
     *
     * @param string $typed the text as it was typed, with its spaces
     * @return string "Cu^2", or '' if there is none
     */
    public static function unsigned(string $typed): string {
        $pattern = '/(?!\d)[A-Za-z0-9()_]+\s*\^\s*(\(\d+\)|\d+)(?=\s+(?![+-](\s*[+→]|\s*-+>|\s*$))|→|=|\((aq|s|l|g)\)|$)/u';
        return preg_match($pattern, trim(self::superscripts($typed)), $m) ? str_replace(' ', '', $m[0]) : '';
    }

    /**
     * Puts a caret in front of real superscripts, as in SO4²⁻, so that they count as a charge typed after a caret.
     *
     * @param string $s
     * @return string
     */
    public static function superscripts(string $s): string {
        $s = preg_replace('/(?<!\^)[⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻]+/u', '^$0', $s) ?? '';
        return strtr($s, array_combine(preg_split('//u', '⁰¹²³⁴⁵⁶⁷⁸⁹', -1, PREG_SPLIT_NO_EMPTY), range(0, 9)));
    }

    /**
     * Parses one formula, e.g. Ca(OH)2, SO4^2-, CuSO4·5H2O, Mn^2+.
     *
     * @param string $s
     * @return array ['atoms' => [symbol => count], 'charge' => int, 'norm' => canonical text, 'raw' => as typed]
     * @throws parse_exception
     */
    public static function formula(string $s): array {
        $raw = $s;
        $s = str_replace(' ', '', self::tidy($s));
        if ($s === '') {
            throw new parse_exception('empty', $raw);
        }
        // Charge at the end: ^2+, ^+, ^-, ^3-, ^+2, ^-2.
        $charge = 0;
        if (preg_match('/\^(\d*)([+-])$/', $s, $m) || preg_match('/\^([+-])(\d+)$/', $s, $m2)) {
            [$digits, $sign] = isset($m2) && $m2 ? [$m2[2], $m2[1]] : [$m[1], $m[2]];
            $n = $digits === '' ? 1 : (int)$digits;
            if ($n === 0) {
                throw new parse_exception('charge', $raw);
            }
            $charge = $sign === '+' ? $n : -$n;
            $m = isset($m2) && $m2 ? $m2 : $m;
            $s = substr($s, 0, -strlen($m[0]));
        }
        // Hydrates: CuSO4·5H2O (also CuSO4*5H2O or CuSO4.5H2O).
        $parts = preg_split('/[·*.]/u', $s);
        $atoms = [];
        $norm = [];
        foreach ($parts as $k => $part) {
            $mult = 1;
            if ($k > 0 && preg_match('/^(\d+)(.*)$/', $part, $mm)) {
                $mult = (int)$mm[1];
                $part = $mm[2];
            }
            $pos = 0;
            $a = self::group($part, $pos, $raw);
            if ($pos !== strlen($part)) {
                throw new parse_exception(ctype_lower($part[$pos] ?? '') ? 'case' : 'syntax', $raw);
            }
            foreach ($a as $el => $n) {
                $atoms[$el] = ($atoms[$el] ?? 0) + $n * $mult;
            }
            $norm[] = ($mult > 1 ? $mult : '') . $part;
        }
        if (!$atoms) {
            throw new parse_exception('syntax', $raw);
        }
        $chargetext = $charge ? '^' . (abs($charge) > 1 ? abs($charge) : '') . ($charge > 0 ? '+' : '-') : '';
        return ['atoms' => $atoms, 'charge' => $charge, 'norm' => implode('·', $norm) . $chargetext, 'raw' => $raw];
    }

    /**
     * Reads elements and bracketed groups until a closing bracket or the end.
     *
     * @param string $s
     * @param int $pos moved past what was read
     * @param string $raw for error messages
     * @return array symbol => count
     */
    private static function group(string $s, int &$pos, string $raw): array {
        $atoms = [];
        $len = strlen($s);
        while ($pos < $len) {
            $c = $s[$pos];
            if ($c === '(' || $c === '[') {
                $pos++;
                $inner = self::group($s, $pos, $raw);
                if ($pos >= $len || !in_array($s[$pos], [')', ']'], true)) {
                    throw new parse_exception('brackets', $raw);
                }
                $pos++;
                $n = self::count($s, $pos);
                foreach ($inner as $el => $k) {
                    $atoms[$el] = ($atoms[$el] ?? 0) + $k * $n;
                }
            } else if ($c === ')' || $c === ']') {
                return $atoms;
            } else if (ctype_upper($c)) {
                $two = $pos + 1 < $len && ctype_lower($s[$pos + 1]) ? $c . $s[$pos + 1] : null;
                if ($two !== null && in_array($two, self::ELEMENTS, true)) {
                    $el = $two;
                } else if (in_array($c, self::ELEMENTS, true)) {
                    $el = $c;
                } else {
                    throw new parse_exception('element', $raw, $two ?? $c);
                }
                $pos += strlen($el);
                if ($pos < $len && ctype_lower($s[$pos])) {
                    throw new parse_exception('element', $raw, $el . $s[$pos]);
                }
                $n = self::count($s, $pos);
                $atoms[$el] = ($atoms[$el] ?? 0) + $n;
            } else {
                // A lower-case start (co, h2o) or anything else.
                return $atoms;
            }
        }
        return $atoms;
    }

    /**
     * Reads a subscript; 1 if there is none.
     *
     * @param string $s
     * @param int $pos
     * @return int
     */
    private static function count(string $s, int &$pos): int {
        if (preg_match('/^\d+/', substr($s, $pos), $m)) {
            $pos += strlen($m[0]);
            if ((int)$m[0] === 0) {
                throw new parse_exception('syntax', $s);
            }
            return (int)$m[0];
        }
        return 1;
    }

    /**
     * Parses one term: an optional coefficient and a formula ("2 H2O", "2H2O", "H2O", "1 H2O").
     *
     * @param string $s
     * @return array ['coef' => int|null (null when none typed), 'formula' => formula()]
     */
    public static function term(string $s): array {
        $s = self::tidy($s);
        $coef = null;
        if (preg_match('/^(\d+)\s*(.*)$/s', $s, $m)) {
            $coef = (int)$m[1];
            $s = $m[2];
            if ($coef === 0) {
                throw new parse_exception('coefficient', $s);
            }
        }
        return ['coef' => $coef, 'formula' => self::formula($s)];
    }

    /**
     * Splits one side of an equation at the plus signs that are not charges.
     *
     * @param string $s e.g. "CaSO4 + 2 H2O" or "Na^+ + Cl^-"
     * @return string[]
     */
    public static function split_side(string $s): array {
        $s = self::tidy($s);
        $out = [];
        $cur = '';
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $c = $s[$i];
            if ($c === '+' && preg_match('/\^\d*$/', $cur)) {
                $cur .= $c; // Part of a charge: ^+ or ^2+.
            } else if ($c === '+') {
                $out[] = trim($cur);
                $cur = '';
            } else {
                $cur .= $c;
            }
        }
        $out[] = trim($cur);
        return $out;
    }

    /**
     * Parses one side of an equation into terms.
     *
     * @param string $s
     * @return array of term()
     */
    public static function side(string $s): array {
        $terms = [];
        foreach (self::split_side($s) as $t) {
            if ($t === '') {
                throw new parse_exception('syntax', $s);
            }
            $terms[] = self::term($t);
        }
        return $terms;
    }

    /**
     * Parses a whole equation with → (or ->, -->, =>).
     *
     * @param string $s
     * @return array ['left' => side(), 'right' => side()]
     */
    public static function equation(string $s): array {
        $parts = explode('→', self::tidy($s));
        if (count($parts) !== 2) {
            throw new parse_exception('arrow', $s);
        }
        return ['left' => self::side($parts[0]), 'right' => self::side($parts[1])];
    }

    /**
     * Total atoms and charge of a list of terms (a missing coefficient counts as 1).
     *
     * @param array $terms of term()
     * @return array [atoms, charge]
     */
    public static function totals(array $terms): array {
        $atoms = [];
        $charge = 0;
        foreach ($terms as $t) {
            $c = $t['coef'] ?? 1;
            foreach ($t['formula']['atoms'] as $el => $n) {
                $atoms[$el] = ($atoms[$el] ?? 0) + $c * $n;
            }
            $charge += $c * $t['formula']['charge'];
        }
        ksort($atoms);
        return [$atoms, $charge];
    }
}
