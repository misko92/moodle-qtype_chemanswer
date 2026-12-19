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
 * Grades a typed equation against a key: products in any order, optional balancing, partial credit, feedback codes.
 *
 * No Moodle dependencies. Feedback is returned as codes with values; the qtype turns them into language strings.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class grader {
    /** @var array Charges of cations that have only one common charge. */
    const CATIONS = ['Li' => 1, 'Na' => 1, 'K' => 1, 'Rb' => 1, 'Cs' => 1, 'Fr' => 1, 'Ag' => 1, 'NH4' => 1,
        'Be' => 2, 'Mg' => 2, 'Ca' => 2, 'Sr' => 2, 'Ba' => 2, 'Ra' => 2, 'Zn' => 2, 'Cd' => 2, 'Al' => 3, 'Ga' => 3];

    /** @var array Charges of monatomic anions. */
    const ANIONS = ['F' => -1, 'Cl' => -1, 'Br' => -1, 'I' => -1, 'O' => -2, 'S' => -2, 'Se' => -2, 'N' => -3, 'P' => -3];

    /** @var array Charges of polyatomic ions (as written in formulas). */
    const POLYATOMIC = ['OH' => -1, 'NO3' => -1, 'NO2' => -1, 'ClO4' => -1, 'ClO3' => -1, 'ClO2' => -1, 'ClO' => -1,
        'HCO3' => -1, 'HSO4' => -1, 'H2PO4' => -1, 'CN' => -1, 'MnO4' => -1, 'C2H3O2' => -1, 'CH3COO' => -1,
        'SO4' => -2, 'SO3' => -2, 'CO3' => -2, 'CrO4' => -2, 'Cr2O7' => -2, 'C2O4' => -2, 'HPO4' => -2,
        'PO4' => -3, 'PO3' => -3];

    /** @var array Default settings. */
    const DEFAULTS = [
        'balance' => true, // Grade the coefficients (false: products only, e.g. predicting products unbalanced).
        'speciesweight' => 0.5, // Share of the mark for the right products (the rest is for the coefficients).
        'notlowestcredit' => 0.5, // Share of the coefficient mark for a balanced equation not in lowest terms.
        'blankisone' => true, // An empty coefficient means 1 (false: the student must type 1).
    ];

    /** @var array The key: reactant terms and product terms, or 'nr' => true for no reaction. */
    protected array $key;

    /** @var array Settings, see DEFAULTS. */
    protected array $opt;

    /** @var grader[] One grader per other equation that is accepted too ("... or ..."). */
    protected array $others = [];

    /**
     * Constructor.
     *
     * @param string $key the answer, e.g. "H2SO4 + Ca(OH)2 → CaSO4 + 2 H2O", or "Ag + HCl → NR";
     *        several accepted equations are joined with " or ", e.g. "Fe + CuCl2 → FeCl2 + Cu or 2 Fe + 3 CuCl2 → 2 FeCl3 + 3 Cu"
     * @param array $options see DEFAULTS
     */
    public function __construct(string $key, array $options = []) {
        $this->opt = $options + self::DEFAULTS;
        $equations = self::alternatives($key);
        $key = array_shift($equations);
        foreach ($equations as $equation) {
            $this->others[] = new self($equation, $options);
        }
        $parts = explode('→', parser::tidy($key));
        if (count($parts) !== 2) {
            throw new parse_exception('arrow', $key);
        }
        $nr = self::is_nr($parts[1]);
        $this->key = ['left' => parser::side($parts[0]), 'right' => $nr ? [] : parser::side($parts[1]), 'nr' => $nr];
    }

    /**
     * The accepted equations of a key: "A → B or C → D" gives both, the main one first.
     *
     * @param string $key
     * @return string[]
     */
    public static function alternatives(string $key): array {
        return array_map('trim', preg_split('/\s+or\s+/i', $key));
    }

    /**
     * Is this "no reaction"?
     *
     * @param string $s
     * @return bool
     */
    public static function is_nr(string $s): bool {
        return in_array(strtolower(preg_replace('/[\s.\/]/', '', $s)), ['nr', 'noreaction'], true);
    }

    /**
     * Problems with the key itself, for the edit form: not balanced, not in lowest terms, repeated species.
     *
     * @return array of codes, empty when the key is fine
     */
    public function key_problems(): array {
        $out = [];
        $reactants = fn(grader $g) => array_map(fn($t) => $t['formula']['norm'], $g->key['left']);
        foreach ($this->others as $other) {
            $out = array_merge($out, $other->key_problems());
            if ($reactants($other) !== $reactants($this)) {
                $out[] = ['code' => 'key_other_reactants'];
            }
        }
        if ($this->key['nr']) {
            return $out;
        }
        $norms = array_map(fn($t) => $t['formula']['norm'], array_merge($this->key['left'], $this->key['right']));
        if (count($norms) !== count(array_unique($norms))) {
            $out[] = ['code' => 'key_duplicate'];
        }
        if ($this->opt['balance']) {
            $b = self::balance($this->key['left'], $this->key['right']);
            if (!$b['ok']) {
                $out[] = ['code' => 'key_not_balanced', 'a' => $b];
            }
            $coefs = array_map(fn($t) => $t['coef'] ?? 1, array_merge($this->key['left'], $this->key['right']));
            if (self::gcd_all($coefs) > 1) {
                $out[] = ['code' => 'key_not_lowest'];
            }
        }
        return $out;
    }

    /**
     * Grades a response.
     *
     * @param array $response ['reactants' => [coefficient text, ...] in the key's order,
     *        'products' => [product text such as "2 H2O", ...] in any order] (or 'products' as one string "CaSO4 + 2 H2O")
     * @return array ['fraction' => 0..1, 'codes' => [['code' => ..., 'a' => [...]], ...],
     *         'spots' => [i => right|wrong|extra|invalid|duplicate]]
     */
    public function grade(array $response): array {
        $best = $this->grade_one($response);
        foreach ($this->others as $other) {
            $result = $other->grade_one($response);
            if ($result['fraction'] > $best['fraction']) {
                $best = $result;
            }
        }
        return $best;
    }

    /**
     * Grades coefficients typed in front of the key's own substances (the whole equation is shown).
     *
     * @param string[] $reactants coefficients as typed, in the key's order
     * @param string[] $products coefficients as typed, in the key's order
     * @return array see grade()
     */
    public function grade_given_equation(array $reactants, array $products): array {
        $terms = [];
        foreach ($this->key['right'] as $i => $k) {
            $typed = trim((string)($products[$i] ?? ''));
            $c = $this->read_coef($typed);
            if ($c === false) {
                $codes = [['code' => 'invalid_coefficient', 'a' => ['input' => $typed]]];
                return ['fraction' => 0.0, 'codes' => $codes, 'spots' => []];
            }
            $terms[$i] = ['coef' => $c, 'formula' => $k['formula']];
        }
        $match = array_combine(array_keys($terms), array_keys($terms));
        [$fraction, $codes] = $this->grade_coefficients($reactants, $terms, $match);
        return ['fraction' => round($fraction, 7), 'codes' => $codes, 'spots' => []];
    }

    /**
     * Is every coefficient of the key 1? Such an equation is no use when only coefficients are typed: blank is already right.
     *
     * @return bool
     */
    public function key_all_ones(): bool {
        return max(array_map(fn($t) => $t['coef'] ?? 1, array_merge($this->key['left'], $this->key['right'])) ?: [1]) === 1;
    }

    /**
     * Grades a response against one equation of the key.
     *
     * @param array $response see grade()
     * @return array see grade()
     */
    protected function grade_one(array $response): array {
        $codes = [];
        $spots = [];
        $prods = $response['products'] ?? [];
        if (is_string($prods)) {
            $prods = parser::split_side($prods);
        }
        $prods = array_values(array_filter(array_map(fn($p) => trim(parser::tidy((string)$p)), $prods), fn($p) => $p !== ''));

        // No reaction.
        if ($this->key['nr'] || (count($prods) === 1 && self::is_nr($prods[0]))) {
            $right = $this->key['nr'] && count($prods) === 1 && self::is_nr($prods[0]);
            if (!$right) {
                $codes[] = ['code' => $this->key['nr'] ? 'should_be_nr' : 'not_nr'];
            }
            return ['fraction' => $right ? 1.0 : 0.0, 'codes' => $codes, 'spots' => [0 => $right ? 'right' : 'wrong']];
        }
        if (!$prods) {
            return ['fraction' => 0.0, 'codes' => [['code' => 'blank']], 'spots' => []];
        }

        // Read what the student typed.
        $terms = [];
        foreach ($prods as $i => $p) {
            try {
                $terms[$i] = parser::term($p);
            } catch (parse_exception $e) {
                $spots[$i] = 'invalid';
                $codes[] = ['code' => 'invalid_' . $e->errorcode, 'a' => ['input' => $p, 'detail' => $e->detail]];
                // A case slip that does not even parse (co2, h2o) still gets the case hint below.
                foreach ($this->key['right'] as $k) {
                    $bare = self::squash(preg_replace('/^\d+\s*/', '', $p));
                    if (self::squash($p) !== '' && $bare === self::squash($k['formula']['norm'])) {
                        $codes[] = ['code' => 'case_error', 'a' => ['input' => $p, 'expected' => $k['formula']['norm']]];
                    }
                }
            }
        }

        // Match products by formula, in any order.
        $keyleft = array_keys($this->key['right']);
        $match = [];  // Student index => key index.
        $seen = [];
        foreach ($terms as $i => $t) {
            $n = $t['formula']['norm'];
            if (isset($seen[$n])) {
                $spots[$i] = 'duplicate';
                $codes[] = ['code' => 'duplicate', 'a' => ['input' => $prods[$i]]];
                continue;
            }
            $seen[$n] = true;
            foreach ($keyleft as $j => $k) {
                if ($this->key['right'][$k]['formula']['norm'] === $n) {
                    $match[$i] = $k;
                    $spots[$i] = 'right';
                    unset($keyleft[$j]);
                    continue 2;
                }
            }
        }

        // Explain the ones that did not match.
        foreach ($terms as $i => $t) {
            if (isset($spots[$i])) {
                continue;
            }
            $spots[$i] = 'wrong';
            $hint = $this->diagnose($t['formula'], array_map(fn($k) => $this->key['right'][$k]['formula'], $keyleft));
            $codes = array_merge($codes, $hint ?: [['code' => 'wrong_species', 'a' => ['input' => $t['formula']['raw']]]]);
        }
        $nkey = count($this->key['right']);
        $nstudent = count($prods);
        if (count($match) < $nkey) {
            $codes[] = ['code' => 'missing_species', 'a' => ['count' => $nkey - count($match)]];
        }
        if ($nstudent > $nkey) {
            $codes[] = ['code' => 'extra_species', 'a' => ['count' => $nstudent - $nkey]];
        }
        $species = count($match) / max($nkey, $nstudent);

        if (!$this->opt['balance']) {
            return ['fraction' => round($species, 7), 'codes' => $codes, 'spots' => $spots];
        }

        // Coefficients: only when every product is right.
        $coef = 0.0;
        if ($species == 1.0) {
            [$coef, $ccodes] = $this->grade_coefficients($response['reactants'] ?? [], $terms, $match);
            $codes = array_merge($codes, $ccodes);
        }
        $w = $this->opt['speciesweight'];
        return ['fraction' => round($w * $species + (1 - $w) * $coef, 7), 'codes' => $codes, 'spots' => $spots];
    }

    /**
     * Grades the coefficients once the products are right.
     *
     * @param array $rcoefs reactant coefficients as typed, in the key's order
     * @param array $terms student product terms
     * @param array $match student index => key index
     * @return array [0..1, codes]
     */
    protected function grade_coefficients(array $rcoefs, array $terms, array $match): array {
        $codes = [];
        $left = [];
        foreach ($this->key['left'] as $j => $k) {
            $typed = trim((string)($rcoefs[$j] ?? ''));
            $c = $this->read_coef($typed);
            if ($c === false) {
                return [0.0, [['code' => 'invalid_coefficient', 'a' => ['input' => $typed]]]];
            }
            $left[] = ['coef' => $c, 'formula' => $k['formula']];
        }
        $right = [];
        foreach ($match as $i => $k) {
            $c = $terms[$i]['coef'];
            if ($c === null && !$this->opt['blankisone']) {
                return [0.0, [['code' => 'coefficient_missing']]];
            }
            $right[$k] = ['coef' => $c ?? 1, 'formula' => $terms[$i]['formula']];
        }
        ksort($right);
        $student = array_map(fn($t) => $t['coef'], array_merge($left, $right));
        $key = array_map(fn($t) => $t['coef'] ?? 1, array_merge($this->key['left'], $this->key['right']));
        if ($student === $key) {
            return [1.0, []];
        }
        $b = self::balance($left, array_values($right));
        if (!$b['ok']) {
            return [0.0, [['code' => 'not_balanced', 'a' => $b]]];
        }
        if (self::gcd_all($student) > 1) {
            $factor = self::gcd_all($student);
            return [(float)$this->opt['notlowestcredit'], [['code' => 'not_lowest_terms', 'a' => ['factor' => $factor]]]];
        }
        return [1.0, []]; // Another balanced set in lowest terms (only possible in unusual equations).
    }

    /**
     * Reads a typed coefficient.
     *
     * @param string $typed
     * @return int|false
     */
    protected function read_coef(string $typed) {
        if ($typed === '') {
            return $this->opt['blankisone'] ? 1 : false;
        }
        return preg_match('/^\d+$/', $typed) && (int)$typed > 0 ? (int)$typed : false;
    }

    /**
     * Atom and charge counts on both sides.
     *
     * @param array $left terms
     * @param array $right terms
     * @return array ['ok' => bool, 'left' => atoms, 'right' => atoms, 'off' => [symbol => [left, right]],
     *         'charge' => [left, right]]
     */
    public static function balance(array $left, array $right): array {
        [$la, $lc] = parser::totals($left);
        [$ra, $rc] = parser::totals($right);
        $off = [];
        foreach (array_unique(array_merge(array_keys($la), array_keys($ra))) as $el) {
            if (($la[$el] ?? 0) !== ($ra[$el] ?? 0)) {
                $off[$el] = [$la[$el] ?? 0, $ra[$el] ?? 0];
            }
        }
        return ['ok' => !$off && $lc === $rc, 'left' => $la, 'right' => $ra, 'off' => $off, 'charge' => [$lc, $rc]];
    }

    /**
     * Why a product is wrong, compared with the products still unmatched in the key.
     *
     * @param array $f student formula
     * @param array $keys key formulas not matched yet
     * @return array codes (empty: nothing specific to say)
     */
    protected function diagnose(array $f, array $keys): array {
        $out = [];
        $raw = $f['raw'];
        foreach ($keys as $k) {
            if (self::squash($raw) === self::squash($k['norm'])) {
                return [['code' => 'case_error', 'a' => ['input' => $raw, 'expected' => $k['norm']]]];
            }
            if (str_replace(' ', '', parser::tidy($raw)) === preg_replace('/[()\[\]]/', '', $k['norm'])) {
                return [['code' => 'missing_parentheses', 'a' => ['input' => $raw, 'expected' => $k['norm']]]];
            }
            if ($f['atoms'] == $k['atoms'] && $f['charge'] === $k['charge']) {
                return [['code' => 'written_differently', 'a' => ['input' => $raw, 'expected' => $k['norm']]]];
            }
        }
        // A diatomic element written as a single atom: Cl instead of Cl2.
        if (count($f['atoms']) === 1 && $f['charge'] === 0) {
            $el = array_key_first($f['atoms']);
            if (in_array($el, parser::DIATOMIC, true) && $f['atoms'][$el] === 1) {
                $out[] = ['code' => 'diatomic_hint', 'a' => ['input' => $raw, 'expected' => $el . '2']];
            }
        }
        $q = self::ionic_charge($raw);
        if ($q !== null && $q !== 0) {
            $out[] = ['code' => 'charge_not_neutral', 'a' => ['input' => $raw, 'charge' => $q]];
        }
        return $out;
    }

    /**
     * Net charge of a simple ionic formula from the usual ion charges, or null when it cannot be told.
     *
     * @param string $raw e.g. "CaCl", "Na2SO4", "Al(OH)2"
     * @return int|null
     */
    public static function ionic_charge(string $raw): ?int {
        $s = str_replace(' ', '', parser::tidy($raw));
        if (strpos($s, '^') !== false) {
            return null;
        }
        $cat = null;
        if (preg_match('/^\(NH4\)(\d+)(.*)$/', $s, $m) || preg_match('/^NH4()(.*)$/', $s, $m)) {
            [$cat, $nc, $rest] = ['NH4', $m[1] === '' ? 1 : (int)$m[1], $m[2]];
        } else if (preg_match('/^([A-Z][a-z]?)(\d*)(.+)$/', $s, $m) && isset(self::CATIONS[$m[1]])) {
            [$cat, $nc, $rest] = [$m[1], $m[2] === '' ? 1 : (int)$m[2], $m[3]];
        }
        if ($cat === null) {
            return null;
        }
        $an = null;
        if (preg_match('/^\(([A-Za-z0-9]+)\)(\d+)$/', $rest, $m) && isset(self::POLYATOMIC[$m[1]])) {
            [$an, $na] = [self::POLYATOMIC[$m[1]], (int)$m[2]];
        } else if (isset(self::POLYATOMIC[$rest])) {
            [$an, $na] = [self::POLYATOMIC[$rest], 1];
        } else if (preg_match('/^([A-Z][a-z]?)(\d*)$/', $rest, $m) && isset(self::ANIONS[$m[1]])) {
            [$an, $na] = [self::ANIONS[$m[1]], $m[2] === '' ? 1 : (int)$m[2]];
        }
        return $an === null ? null : self::CATIONS[$cat] * $nc + $an * $na;
    }

    /**
     * Lower case without spaces, for spotting case slips.
     *
     * @param string $s
     * @return string
     */
    protected static function squash(string $s): string {
        return strtolower(str_replace(' ', '', parser::tidy($s)));
    }

    /**
     * Greatest common divisor of whole numbers.
     *
     * @param int[] $n
     * @return int
     */
    public static function gcd_all(array $n): int {
        $g = 0;
        foreach ($n as $x) {
            $a = abs($x);
            while ($a) {
                [$g, $a] = [$a, $g % $a];
            }
        }
        return $g;
    }
}
