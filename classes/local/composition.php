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
 * Checks an empirical or molecular formula found from data, and says what is wrong with it.
 *
 * Only the number of atoms of each element counts: the elements may come in any order.
 * No Moodle dependencies.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class composition {
    /** @var array Molar masses of the elements in g/mol. */
    const MASSES = [
        'H' => 1.008, 'He' => 4.003, 'Li' => 6.94, 'Be' => 9.012, 'B' => 10.81, 'C' => 12.01, 'N' => 14.01, 'O' => 16.00,
        'F' => 19.00, 'Ne' => 20.18, 'Na' => 22.99, 'Mg' => 24.31, 'Al' => 26.98, 'Si' => 28.09, 'P' => 30.97, 'S' => 32.06,
        'Cl' => 35.45, 'Ar' => 39.95, 'K' => 39.10, 'Ca' => 40.08, 'Sc' => 44.96, 'Ti' => 47.87, 'V' => 50.94, 'Cr' => 52.00,
        'Mn' => 54.94, 'Fe' => 55.85, 'Co' => 58.93, 'Ni' => 58.69, 'Cu' => 63.55, 'Zn' => 65.38, 'Ga' => 69.72, 'Ge' => 72.63,
        'As' => 74.92, 'Se' => 78.97, 'Br' => 79.90, 'Kr' => 83.80, 'Rb' => 85.47, 'Sr' => 87.62, 'Y' => 88.91, 'Zr' => 91.22,
        'Nb' => 92.91, 'Mo' => 95.95, 'Ru' => 101.1, 'Rh' => 102.9, 'Pd' => 106.4, 'Ag' => 107.9, 'Cd' => 112.4, 'In' => 114.8,
        'Sn' => 118.7, 'Sb' => 121.8, 'Te' => 127.6, 'I' => 126.9, 'Xe' => 131.3, 'Cs' => 132.9, 'Ba' => 137.3, 'La' => 138.9,
        'Ce' => 140.1, 'W' => 183.8, 'Re' => 186.2, 'Os' => 190.2, 'Ir' => 192.2, 'Pt' => 195.1, 'Au' => 197.0, 'Hg' => 200.6,
        'Tl' => 204.4, 'Pb' => 207.2, 'Bi' => 209.0, 'Th' => 232.0, 'U' => 238.0,
    ];

    /** @var string[] Accepted formulas, the first one is shown as the right answer. */
    public array $formulas;

    /** @var string The empirical formula given in the question, or ''. */
    public string $empirical = '';

    /** @var string The molar mass given in the question, as written in the key, or ''. */
    public string $molarmass = '';

    /** @var array The percentages given in the question, as written in the key: symbol => percentage. */
    public array $percents = [];

    /** @var array The right number of atoms: symbol => count. */
    protected array $atoms;

    /**
     * Constructor.
     *
     * @param string $line "C4H8O2 = empirical C2H4O, 88 g/mol" or "C2H4Cl2 = 24.27% C, 4.07% H, 71.65% Cl, 98.96 g/mol"
     * @param bool $molecular is the molecular formula asked for, not the empirical one?
     */
    public function __construct(string $line, /** @var bool the molecular formula is asked for */ protected bool $molecular) {
        $parts = explode('=', $line);
        if (count($parts) !== 2 || trim($parts[0]) === '' || trim($parts[1]) === '') {
            throw new parse_exception('data', $line);
        }
        $this->formulas = array_map(fn($f) => parser::formula($f)['norm'], grader::alternatives($parts[0]));
        $this->atoms = parser::formula($this->formulas[0])['atoms'];
        foreach (explode(',', $parts[1]) as $item) {
            $item = trim($item);
            if (preg_match('/^empirical\s+(\S+)$/i', $item, $m)) {
                $this->empirical = parser::formula($m[1])['norm'];
            } else if (preg_match('~^([\d.]+)\s*g/mol$~', $item, $m)) {
                $this->molarmass = $m[1];
            } else if (preg_match('/^([\d.]+)\s*%\s*([A-Z][a-z]?)$/', $item, $m)) {
                $this->percents[$m[2]] = $m[1];
            } else {
                throw new parse_exception('data', $item);
            }
        }
        if (!$this->percents && $this->empirical === '' || $molecular && $this->molarmass === '') {
            throw new parse_exception('data', $line);
        }
    }

    /**
     * Problems with the line itself, for the edit form.
     *
     * @return array of codes
     */
    public function problems(): array {
        $out = [];
        $mass = self::molar_mass($this->atoms);
        foreach ($this->formulas as $f) {
            if (!self::same(parser::formula($f)['atoms'], $this->atoms)) {
                $out[] = ['code' => 'key_data_formulas'];
            }
        }
        if (!$this->molecular && self::divisor($this->atoms) > 1) {
            $out[] = ['code' => 'key_data_not_smallest'];
        }
        if ($this->empirical !== '' && !self::same(parser::formula($this->empirical)['atoms'], self::smallest($this->atoms))) {
            $out[] = ['code' => 'key_data_empirical'];
        }
        if ($this->molarmass !== '' && abs((float)$this->molarmass - $mass) > 0.01 * $mass) {
            $out[] = ['code' => 'key_data_mass'];
        }
        if ($this->percents) {
            $wrong = array_diff_key($this->percents, $this->atoms) || array_diff_key($this->atoms, $this->percents);
            foreach ($this->percents as $el => $percent) {
                $wrong = $wrong || abs((float)$percent - 100 * (self::MASSES[$el] ?? 0) * ($this->atoms[$el] ?? 0) / $mass) > 0.5;
            }
            if ($wrong) {
                $out[] = ['code' => 'key_data_percents'];
            }
        }
        return $out;
    }

    /**
     * Checks a typed formula.
     *
     * @param string $typed
     * @return array ['fraction' => 0|1, 'codes' => [['code' => ..., 'a' => [...]], ...], 'spots' => []]
     */
    public function grade(string $typed): array {
        $input = trim($typed);
        $clean = str_replace(['_', ' '], '', parser::tidy($input));
        $lower = array_map('strtolower', $this->formulas);
        try {
            $f = parser::formula($clean);
        } catch (parse_exception $e) {
            if (preg_match('/^\d/', $clean)) {
                return self::wrong('formula_coefficient', ['input' => $input]);
            }
            $code = in_array(strtolower($clean), $lower, true) ? 'case_error' : 'invalid_' . $e->errorcode;
            return self::wrong($code, ['input' => $input]);
        }
        $got = $f['atoms'];
        $a = ['input' => $input];
        if ($f['charge'] !== 0) {
            return self::wrong('data_charge', $a);
        }
        if (self::same($got, $this->atoms)) {
            return ['fraction' => 1.0, 'codes' => [], 'spots' => []];
        }
        if (in_array(strtolower($clean), $lower, true)) {
            return self::wrong('case_error', $a);
        }
        if ($missing = array_diff_key($this->atoms, $got)) {
            return self::wrong('data_missing', $a + ['elements' => implode(', ', array_keys($missing))]);
        }
        if ($extra = array_diff_key($got, $this->atoms)) {
            return self::wrong('data_extra', $a + ['elements' => implode(', ', array_keys($extra))]);
        }

        // The right elements. Is it the right ratio?
        if (self::same(self::smallest($got), self::smallest($this->atoms))) {
            if (!$this->molecular) {
                return self::wrong('data_not_smallest', $a);
            }
            $a += ['mass' => self::show(self::molar_mass($got), 4), 'molarmass' => $this->molarmass];
            return self::wrong(self::divisor($got) === 1 ? 'data_is_empirical' : 'data_wrong_multiple', $a);
        }
        if (!$this->molecular || $this->percents) {
            $least = min($this->atoms);
            $ratio = array_map(fn($n) => $n / $least, $this->atoms);
            $whole = !array_filter($ratio, fn($r) => abs($r - round($r)) > 0.01);
            $near = !array_filter($ratio, fn($r, $el) => abs($r - $got[$el]) > 0.99, ARRAY_FILTER_USE_BOTH);
            if (!$whole && $near) {
                return self::wrong('data_rounded', $a + ['elements' => implode(' : ', array_keys($ratio)),
                    'ratio' => implode(' : ', array_map(fn($r) => self::show($r, 3), $ratio))]);
            }
        }
        $off = array_keys(array_filter($this->atoms, fn($n, $el) => $got[$el] !== $n, ARRAY_FILTER_USE_BOTH));
        if (count($off) === 1) {
            return self::wrong('data_subscript', $a + ['element' => $off[0]]);
        }
        return self::wrong($this->empirical !== '' ? 'data_wrong_molecular' : 'data_wrong', $a);
    }

    /**
     * The molar mass of a formula.
     *
     * @param array $atoms symbol => count
     * @return float g/mol
     */
    public static function molar_mass(array $atoms): float {
        $sum = 0.0;
        foreach ($atoms as $el => $n) {
            if (!isset(self::MASSES[$el])) {
                throw new parse_exception('element', $el, $el);
            }
            $sum += self::MASSES[$el] * $n;
        }
        return $sum;
    }

    /**
     * The largest whole number that divides every count.
     *
     * @param array $atoms symbol => count
     * @return int
     */
    protected static function divisor(array $atoms): int {
        $d = 0;
        foreach ($atoms as $n) {
            while ($n) {
                [$d, $n] = [$n, $d % $n];
            }
        }
        return $d;
    }

    /**
     * The same ratio in the smallest whole numbers.
     *
     * @param array $atoms symbol => count
     * @return array symbol => count
     */
    protected static function smallest(array $atoms): array {
        $d = self::divisor($atoms);
        return array_map(fn($n) => intdiv($n, $d), $atoms);
    }

    /**
     * Do two formulas have the same number of atoms of each element, in any order?
     *
     * @param array $a symbol => count
     * @param array $b symbol => count
     * @return bool
     */
    protected static function same(array $a, array $b): bool {
        return $a == $b;
    }

    /**
     * A number with the given significant figures, without zeros at the end.
     *
     * @param float $x
     * @param int $figures
     * @return string
     */
    protected static function show(float $x, int $figures): string {
        return (string)round($x, max(0, $figures - 1 - (int)floor(log10(abs($x)))));
    }

    /**
     * The result for a wrong answer with one hint.
     *
     * @param string $code
     * @param array $a
     * @return array see grade()
     */
    protected static function wrong(string $code, array $a): array {
        return ['fraction' => 0.0, 'codes' => [['code' => $code, 'a' => $a]], 'spots' => []];
    }
}
