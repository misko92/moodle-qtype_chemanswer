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
 * Checks one typed formula against a name, or one typed name against a formula, and says what is wrong with it.
 *
 * The answer is right or wrong. Feedback is returned as codes with values, like in grader.
 * No Moodle dependencies.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class namer {
    /** @var array Element names that become a monatomic anion, and the name of that ion. */
    const IDES = ['hydrogen' => 'hydride', 'carbon' => 'carbide', 'nitrogen' => 'nitride', 'oxygen' => 'oxide',
        'fluorine' => 'fluoride', 'phosphorus' => 'phosphide', 'sulfur' => 'sulfide', 'chlorine' => 'chloride',
        'selenium' => 'selenide', 'bromine' => 'bromide', 'iodine' => 'iodide'];

    /** @var string[] Other words that are chemistry already, so they are a wrong answer and not a spelling slip. */
    const WORDS = ['lithium', 'sodium', 'potassium', 'rubidium', 'cesium', 'francium', 'beryllium', 'magnesium', 'calcium',
        'strontium', 'barium', 'radium', 'aluminum', 'zinc', 'silver', 'cadmium', 'gallium', 'iron', 'cobalt', 'nickel', 'copper',
        'chromium', 'manganese', 'tin', 'lead', 'mercury', 'gold', 'ammonium', 'ammonia', 'boron', 'silicon', 'arsenic', 'xenon',
        'sulfate', 'sulfite', 'nitrate', 'nitrite', 'phosphate', 'phosphite', 'carbonate', 'chlorate', 'chlorite', 'perchlorate',
        'hypochlorite', 'bromate', 'bromite', 'iodate', 'iodite', 'periodate', 'chromate', 'dichromate', 'permanganate',
        'hydroxide', 'peroxide', 'cyanide', 'cyanate', 'thiocyanate', 'acetate', 'oxalate', 'borate', 'silicate', 'arsenate',
        'phthalate', 'selenate', 'selenite', 'hydrogen', 'dihydrogen', 'bicarbonate', 'bisulfate', 'bisulfite'];

    /** @var array Charges of polyatomic ions that grader::POLYATOMIC does not have. */
    const MORE_IONS = ['BrO3' => -1, 'BrO2' => -1, 'BrO' => -1, 'IO4' => -1, 'IO3' => -1, 'IO2' => -1, 'IO' => -1, 'HSO3' => -1,
        'SCN' => -1, 'OCN' => -1, 'CNO' => -1, 'NCO' => -1, 'SiO3' => -2, 'C8H4O4' => -2, 'S2O3' => -2, 'SeO4' => -2, 'HPO3' => -2,
        'AsO4' => -3, 'BO3' => -3];

    /** @var string[] Stems of acid names. */
    const ACIDS = ['sulfur', 'nitr', 'phosphor', 'carbon', 'chlor', 'brom', 'iod', 'acet', 'oxal', 'chrom', 'permangan',
        'perchlor', 'perbrom', 'period', 'hypochlor', 'hypobrom', 'hypoiod', 'hydrochlor', 'hydrobrom', 'hydroiod', 'hydrofluor',
        'hydrosulfur', 'hydrocyan', 'cyan', 'fluor', 'formic', 'bor'];

    /** @var string[] Elements that come first in the formula of a molecular compound. */
    const NONMETALS = ['H', 'B', 'C', 'N', 'O', 'F', 'Si', 'P', 'S', 'Cl', 'Ge', 'As', 'Se', 'Br', 'Te', 'I', 'Kr', 'Xe'];

    /** @var array Other ways to write the same ion. */
    const SAME_ION = ['CH3COO' => 'C2H3O2', 'CNO' => 'OCN', 'NCO' => 'OCN'];

    /** @var array Other accepted spellings. */
    const SPELLINGS = ['aluminium' => 'aluminum', 'caesium' => 'cesium', 'sulphur' => 'sulfur', 'sulphide' => 'sulfide',
        'sulphate' => 'sulfate', 'sulphite' => 'sulfite'];

    /** @var array Roman numerals used for charges. */
    const ROMAN = ['i' => 1, 'ii' => 2, 'iii' => 3, 'iv' => 4, 'v' => 5, 'vi' => 6, 'vii' => 7, 'viii' => 8];

    /** @var string[] Accepted formulas, the first one is shown as the right answer. */
    public array $formulas;

    /** @var string[] Accepted names, the first one is shown as the right answer. */
    public array $names;

    /**
     * Constructor.
     *
     * @param string $pair "BaBr2 = barium bromide"; other accepted formulas or names are joined with " or "
     */
    public function __construct(string $pair) {
        $parts = explode('=', $pair);
        if (count($parts) !== 2 || trim($parts[0]) === '' || trim($parts[1]) === '') {
            throw new parse_exception('pair', $pair);
        }
        $this->formulas = array_map(fn($f) => parser::formula($f)['norm'], grader::alternatives($parts[0]));
        $this->names = grader::alternatives(trim($parts[1]));
    }

    /**
     * Problems with the pair itself, for the edit form.
     *
     * @return array of codes
     */
    public function problems(): array {
        $ions = $this->ions_in(explode('·', $this->formulas[0])[0]);
        return $ions && $ions['sum'] !== 0 ? [['code' => 'key_formula_charges']] : [];
    }

    /**
     * Is this an ion, with a charge in its formula?
     *
     * @return bool
     */
    public function is_ion(): bool {
        return str_contains($this->formulas[0], '^');
    }

    /**
     * Is this a hydrate?
     *
     * @return bool
     */
    public function is_hydrate(): bool {
        return str_contains($this->formulas[0], '·');
    }

    /**
     * Is this named as an acid?
     *
     * @return bool
     */
    public function is_acid(): bool {
        return (bool)preg_match('/ acid$/i', $this->names[0]);
    }

    /**
     * Is this a compound of two nonmetals, named with prefixes?
     *
     * @return bool
     */
    public function is_molecular(): bool {
        return !$this->is_ion() && !$this->is_hydrate() && !$this->is_acid() && !str_starts_with($this->formulas[0], 'NH4')
            && preg_match('/^[A-Z][a-z]?/', $this->formulas[0], $m) && in_array($m[0], self::NONMETALS, true);
    }

    /**
     * Checks an ion's formula. The charge may be typed as ^2-, 2-, ^-2 or -2.
     *
     * @param string $input
     * @return array see grade_formula()
     */
    protected function grade_ion(string $input): array {
        $clean = str_replace(['_', ' '], '', parser::tidy(parser::superscripts($input)));
        $wrongcase = false;
        $code = null;
        foreach ($this->formulas as $key) {
            [$base, $charge] = explode('^', $key) + [1 => ''];
            $sign = substr($charge, -1);
            $n = (int)substr($charge, 0, -1) ?: 1;
            $ways = ["$base^$n$sign", "$base^$sign$n"];
            if ($n === 1) {
                $ways[] = "$base^$sign";
            }
            if (in_array($clean, $ways, true)) {
                return ['fraction' => 1.0, 'codes' => [], 'spots' => []];
            }
            if (in_array($clean, str_replace('^', '', $ways), true)) {
                return self::wrong('ions_caret', []);
            }
            if (preg_match('/^' . preg_quote($base, '/') . '\^\(?\d+\)?$/', $clean)) {
                return self::wrong('ions_sign', ['input' => $clean]);
            }
            $wrongcase = $wrongcase || in_array(strtolower($clean), array_map('strtolower', $ways), true);
            if ($clean === $base) {
                $code = 'ion_charge_missing';
            } else if (preg_match('/^' . preg_quote($base, '/') . '\^?(\d*[+-]|[+-]\d+|\d+)$/', $clean)) {
                $code ??= 'ion_charge_wrong';
            }
        }
        return self::wrong($wrongcase ? 'case_error' : ($code ?? 'formula_wrong'), ['input' => $input, 'name' => $this->names[0]]);
    }

    /**
     * Checks a hydrate's formula. The dot may be typed as a period, a star or a space.
     *
     * @param string $input
     * @return array see grade_formula()
     */
    protected function grade_hydrate(string $input): array {
        $clean = preg_replace('/\s*[.*·]\s*/u', '·', parser::tidy($input));
        if (!str_contains($clean, '·')) {
            $clean = preg_replace('/\s+(\d*)\s*(H2O)$/i', '·$1$2', $clean);
        }
        $clean = str_replace([' ', '_'], '', $clean);
        [$salt, $water] = explode('·', $clean, 2) + [1 => ''];
        foreach ($this->formulas as $key) {
            [$keysalt, $keywater] = explode('·', $key, 2);
            if ($salt === $keysalt && preg_replace('/^1(?=H)/', '', $water) === $keywater) {
                return ['fraction' => 1.0, 'codes' => [], 'spots' => []];
            }
        }
        if ($water === '') {
            return self::wrong('hydrate_missing', ['input' => $input]);
        }
        $saltname = preg_replace('/ \w*hydrate$/i', '', $this->names[0]);
        $salts = array_map(fn($key) => explode('·', $key)[0], $this->formulas);
        $result = (new self(implode(' or ', $salts) . " = $saltname"))->grade_formula($salt);
        $keywater = explode('·', $this->formulas[0])[1];
        if (preg_replace('/^1(?=H)/', '', $water) !== $keywater) {
            $code = strtolower($water) === strtolower($keywater) ? 'case_error' : 'hydrate_water';
            $result['codes'][] = ['code' => $code, 'a' => ['input' => $input]];
        }
        return ['fraction' => 0.0] + $result;
    }

    /**
     * Checks a formula typed for the name.
     *
     * @param string $typed
     * @return array ['fraction' => 0|1, 'codes' => [['code' => ..., 'a' => [...]], ...], 'spots' => []]
     */
    public function grade_formula(string $typed): array {
        $input = trim($typed);
        if ($this->is_ion()) {
            return $this->grade_ion($input);
        }
        if ($this->is_hydrate()) {
            return $this->grade_hydrate($input);
        }
        $clean = str_replace(['_', ' '], '', parser::tidy($input));
        $flat = fn($s) => strtolower(str_replace(' ', '', parser::tidy($s)));
        try {
            $f = parser::formula($clean);
        } catch (parse_exception $e) {
            if (preg_match('/^\d/', $clean)) {
                return self::wrong('formula_coefficient', ['input' => $input]);
            }
            foreach ($this->formulas as $key) {
                if ($flat($clean) === $flat($key)) {
                    return self::wrong('case_error', ['input' => $input]);
                }
            }
            return self::wrong('invalid_' . $e->errorcode, ['input' => $input]);
        }
        if (in_array($f['norm'], $this->formulas, true)) {
            return ['fraction' => 1.0, 'codes' => [], 'spots' => []];
        }
        foreach ($this->formulas as $key) {
            $k = parser::formula($key);
            if ($flat($clean) === $flat($key)) {
                return self::wrong('case_error', ['input' => $input]);
            }
            if ($f['norm'] === preg_replace('/[()\[\]]/', '', $key)) {
                return self::wrong('missing_parentheses', ['input' => $input]);
            }
            if ($f['atoms'] == $k['atoms'] && $f['charge'] === $k['charge']) {
                return self::wrong('written_differently', ['input' => $input]);
            }
        }
        $elements = array_keys($f['atoms']);
        $wanted = array_keys(parser::formula($this->formulas[0])['atoms']);
        if ($this->is_molecular() && !array_diff($elements, $wanted) && !array_diff($wanted, $elements)) {
            return self::wrong('formula_prefixes', ['input' => $input]);
        }
        $right = $this->ions_in($this->formulas[0]);
        $got = $this->ions_in($f['norm']);
        $same = fn($ion) => self::SAME_ION[$ion] ?? $ion;
        if ($right && $got && $right['cation'] === $got['cation'] && $same($right['anion']) !== $same($got['anion'])) {
            if ($this->is_acid()) {
                return self::wrong('formula_wrong', ['input' => $input, 'name' => $this->names[0]]);
            }
            $a = ['input' => $input, 'ion' => $got['anion'], 'name' => explode(' ', $this->names[0], 2)[1] ?? $this->names[0]];
            return self::wrong('formula_wrong_ion', $a);
        }
        if ($right && $got && $right['cation'] === $got['cation']) {
            if ($got['sum'] !== 0) {
                return self::wrong('formula_charges', [
                    'input' => $input,
                    'cation' => self::ion($got['cation'], $got['cationcharge']),
                    'anion' => self::ion($got['anion'], $got['anioncharge']), 'sum' => sprintf('%+d', $got['sum']),
                ]);
            }
            return self::wrong('formula_simplest', ['input' => $input]);
        }
        return self::wrong('formula_wrong', ['input' => $input, 'name' => $this->names[0]]);
    }

    /**
     * Checks a name typed for the formula.
     *
     * @param string $typed
     * @return array see grade_formula()
     */
    public function grade_name(string $typed): array {
        $input = trim($typed);
        $name = self::tidy_name($input);
        if ($this->is_ion()) {
            $name = preg_replace('/ ion$/', '', $name);
        }
        $keys = array_map([self::class, 'tidy_name'], $this->names);
        if (in_array($name, $keys, true)) {
            return ['fraction' => 1.0, 'codes' => [], 'spots' => []];
        }
        usort($keys, fn($x, $y) => levenshtein($name, $x) <=> levenshtein($name, $y));
        $key = $keys[0]; // The accepted name closest to what was typed.
        $a = ['input' => $input, 'formula' => $this->formulas[0]];
        $flat = strtolower(str_replace([' ', '_'], '', parser::tidy($input)));
        $formulas = array_map(fn($f) => str_replace('·', '.', strtolower($f)), $this->formulas);
        if (in_array(str_replace(['·', '*'], '.', $flat), $formulas, true)) {
            return self::wrong('name_is_formula', $a);
        }

        if (str_replace(' ', '', $name) === str_replace(' ', '', $key)) {
            return self::wrong('name_space', $a);
        }

        if ($this->is_acid() && !preg_match('/ acid$/', $name)) {
            return self::wrong('name_acid_word', $a);
        }
        if ($this->is_hydrate() && !str_contains($name, 'hydrate')) {
            return self::wrong('name_hydrate_missing', $a);
        }

        // Roman numerals.
        $bare = fn($s) => trim(preg_replace('/\s*\(([ivx]+|\d+)\)/', '', $s));
        $numeral = fn($s) => preg_match('/\(([ivx]+)\)/', $s, $m) ? $m[1] : '';
        if ($numeral($key) !== '' && preg_replace('/[()\s]/', '', $name) === preg_replace('/[()\s]/', '', $key)) {
            return self::wrong('name_roman_brackets', $a);
        }
        $codes = [];
        if ($numeral($name) !== $numeral($key)) {
            $code = $numeral($key) === '' ? 'name_no_roman' : ($numeral($name) === '' ? 'name_needs_roman' : 'name_wrong_roman');
            $codes[] = ['code' => $code, 'a' => $a + ['metal' => explode(' ', $bare($key))[0]]];
        }

        // The words, one by one.
        $typedwords = explode(' ', $bare($name));
        $keywords = explode(' ', $bare($key));
        if (count($typedwords) === count($keywords)) {
            foreach ($keywords as $i => $want) {
                if ($typedwords[$i] !== $want && count($keywords) === 1) {
                    $code = $this->compare_words($typedwords[$i], $want, true);
                    $codes[] = $code['code'] === 'name_spelling' ? $code : ['code' => 'name_wrong', 'a' => $a];
                } else if ($typedwords[$i] !== $want) {
                    $codes[] = $this->compare_words($typedwords[$i], $want, $i === 0);
                }
            }
        } else {
            $codes[] = ['code' => 'name_wrong', 'a' => $a];
        }
        return ['fraction' => 0.0, 'codes' => $codes ?: [['code' => 'name_wrong', 'a' => $a]], 'spots' => []];
    }

    /**
     * What is wrong with one word of a name.
     *
     * @param string $got
     * @param string $want
     * @param bool $first is it the first word of the name?
     * @return array a code with its values
     */
    protected function compare_words(string $got, string $want, bool $first): array {
        $a = ['input' => $got];
        [$gotroot, $wantroot] = [self::without_prefix($got), self::without_prefix($want)];
        if ((self::IDES[$gotroot] ?? '') === $wantroot) {
            return ['code' => 'name_ide', 'a' => $a];
        }
        if ($gotroot === $wantroot) {
            if ($wantroot === 'hydrate') {
                return ['code' => 'name_hydrate_prefix', 'a' => $a];
            }
            if ($this->is_molecular()) {
                return ['code' => $first && $wantroot === $want ? 'name_mono_first' : 'name_prefix', 'a' => $a];
            }
            return ['code' => $wantroot === $want ? 'name_no_prefix' : 'name_prefix', 'a' => $a];
        }
        if ($first && $this->is_acid()) {
            $stem = fn($w) => preg_replace('/(ic|ous)$/', '', $w);
            if ($stem($got) === $stem($want)) {
                return ['code' => 'name_acid_ending', 'a' => $a];
            }
            if (preg_replace('/^hydro/', '', $got) === preg_replace('/^hydro/', '', $want)) {
                return ['code' => str_starts_with($want, 'hydro') ? 'name_acid_hydro' : 'name_acid_no_hydro', 'a' => $a];
            }
            if (in_array($stem($got), self::ACIDS, true)) {
                return ['code' => 'name_first_word', 'a' => $a];
            }
        }
        $known = in_array($gotroot, self::WORDS, true) || isset(self::IDES[$gotroot]) || in_array($gotroot, self::IDES, true);
        if (!$known && levenshtein($got, $want) <= (strlen($want) >= 6 ? 2 : 1)) {
            return ['code' => 'name_spelling', 'a' => $a];
        }
        return ['code' => $first ? 'name_first_word' : 'name_last_word', 'a' => $a];
    }

    /**
     * A word without its counting prefix: "pentoxide" and "dioxide" give "oxide". Ion names like dichromate stay whole.
     *
     * @param string $word
     * @return string
     */
    protected static function without_prefix(string $word): string {
        if (in_array($word, self::WORDS, true)) {
            return $word;
        }
        $word = preg_replace('/^(mon|tetr|pent|hex|hept|oct|non|dec)(?=oxide$)/', '', $word);
        return preg_replace('/^(mono|di|tri|tetra|penta|hexa|hepta|octa|nona|deca|undeca|dodeca)(?=[a-z]{3})/', '', $word);
    }

    /**
     * A name in one standard form: lower case, single spaces, "iron(iii) chloride".
     *
     * @param string $name
     * @return string
     */
    public static function tidy_name(string $name): string {
        $name = strtolower(str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($name), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $name = preg_replace(['/\s*\(\s*/', '/\s*\)\s*/', '/\s+/'], ['(', ') ', ' '], $name);
        $name = trim($name, " \t\n\r.,;");
        return implode(' ', array_map(fn($w) => preg_replace_callback(
            '/^[a-z]+/',
            fn($m) => self::SPELLINGS[$m[0]] ?? $m[0],
            $w
        ), explode(' ', $name)));
    }

    /**
     * The charge that the Roman numeral in a name gives.
     *
     * @param string $name
     * @return int|null
     */
    public static function roman(string $name): ?int {
        return preg_match('/\(([ivx]+)\)/i', $name, $m) ? (self::ROMAN[strtolower($m[1])] ?? null) : null;
    }

    /**
     * The two ions of a formula for this compound's name.
     *
     * Peroxide (O2) is an ion of two atoms. So is mercury(I) (Hg2), where the simple rule would mislead.
     *
     * @param string $formula
     * @return array|null see ions()
     */
    protected function ions_in(string $formula): ?array {
        if (preg_match('/mercury\(I\)/i', $this->names[0])) {
            return null;
        }
        $peroxide = stripos($this->names[0], 'peroxide') !== false ? ['O2' => -2] : [];
        return self::ions($formula, self::roman($this->names[0]), $peroxide + ($this->is_acid() ? ['H' => 1] : []));
    }

    /**
     * The two ions of a simple ionic formula.
     *
     * @param string $formula e.g. "Fe2(SO4)3"
     * @param int|null $cationcharge charge of the metal, when the name gives it
     * @param array $extra more ions: formula => charge
     * @return array|null ['cation', 'cationcharge', 'anion', 'anioncharge', 'sum'], or null when it cannot be told
     */
    public static function ions(string $formula, ?int $cationcharge = null, array $extra = []): ?array {
        if (preg_match('/^\(NH4\)(\d*)(.+)$/', $formula, $m) || preg_match('/^NH4()(.+)$/', $formula, $m)) {
            [$cation, $n, $rest] = ['NH4', (int)($m[1] ?: 1), $m[2]];
        } else if (preg_match('/^([A-Z][a-z]?)(\d*)(.+)$/', $formula, $m)) {
            [$cation, $n, $rest] = [$m[1], (int)($m[2] ?: 1), $m[3]];
        } else {
            return null;
        }
        $cationcharge ??= ($extra + grader::CATIONS)[$cation] ?? null;
        $polyatomic = $extra + self::MORE_IONS + grader::POLYATOMIC;
        $anions = $polyatomic + grader::ANIONS;
        if (isset($polyatomic[$rest])) {
            [$anion, $k] = [$rest, 1];
        } else if (preg_match('/^\(([A-Za-z0-9]+)\)(\d*)$/', $rest, $m) || preg_match('/^([A-Z][a-z]?)(\d*)$/', $rest, $m)) {
            [$anion, $k] = [$m[1], (int)($m[2] ?: 1)];
        } else {
            return null;
        }
        if ($cationcharge === null || !isset($anions[$anion])) {
            return null;
        }
        return ['cation' => $cation, 'cationcharge' => $cationcharge, 'anion' => $anion, 'anioncharge' => $anions[$anion],
            'sum' => $n * $cationcharge + $k * $anions[$anion]];
    }

    /**
     * An ion as plain text: Ba^2+, Cl^-.
     *
     * @param string $formula
     * @param int $charge
     * @return string
     */
    protected static function ion(string $formula, int $charge): string {
        return $formula . '^' . (abs($charge) > 1 ? abs($charge) : '') . ($charge > 0 ? '+' : '-');
    }

    /**
     * The result for a wrong answer with one hint.
     *
     * @param string $code
     * @param array $a
     * @return array see grade_formula()
     */
    protected static function wrong(string $code, array $a): array {
        return ['fraction' => 0.0, 'codes' => [['code' => $code, 'a' => $a]], 'spots' => []];
    }
}
