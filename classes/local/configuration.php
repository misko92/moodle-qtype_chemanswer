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
 * Checks an electron configuration, and says what is wrong with it.
 *
 * The right answer is worked out from the atomic number: every element follows the filling order.
 * Exceptions such as chromium can be written in the key instead.
 * No Moodle dependencies.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class configuration {
    /** @var int The full configuration is typed. */
    const FULL = 0;

    /** @var int The noble gas notation is typed. */
    const NOBLE_GAS = 1;

    /** @var int Only the last sublevel is typed. */
    const LAST = 2;

    /** @var int The configuration is given and the element is typed. */
    const ELEMENT = 3;

    /** @var array Other accepted spellings of the names. */
    const SPELLINGS = ['aluminium' => 'Al', 'sulphur' => 'S', 'caesium' => 'Cs', 'cripton' => 'Kr', 'tungsteno' => 'W'];

    /** @var array The elements by atomic number: symbol => [English name, Spanish name]. */
    const ELEMENTS = [
        'H' => ['hydrogen', 'hidrógeno'], 'He' => ['helium', 'helio'], 'Li' => ['lithium', 'litio'],
        'Be' => ['beryllium', 'berilio'], 'B' => ['boron', 'boro'], 'C' => ['carbon', 'carbono'],
        'N' => ['nitrogen', 'nitrógeno'], 'O' => ['oxygen', 'oxígeno'], 'F' => ['fluorine', 'flúor'],
        'Ne' => ['neon', 'neón'], 'Na' => ['sodium', 'sodio'], 'Mg' => ['magnesium', 'magnesio'],
        'Al' => ['aluminum', 'aluminio'], 'Si' => ['silicon', 'silicio'], 'P' => ['phosphorus', 'fósforo'],
        'S' => ['sulfur', 'azufre'], 'Cl' => ['chlorine', 'cloro'], 'Ar' => ['argon', 'argón'],
        'K' => ['potassium', 'potasio'], 'Ca' => ['calcium', 'calcio'], 'Sc' => ['scandium', 'escandio'],
        'Ti' => ['titanium', 'titanio'], 'V' => ['vanadium', 'vanadio'], 'Cr' => ['chromium', 'cromo'],
        'Mn' => ['manganese', 'manganeso'], 'Fe' => ['iron', 'hierro'], 'Co' => ['cobalt', 'cobalto'],
        'Ni' => ['nickel', 'níquel'], 'Cu' => ['copper', 'cobre'], 'Zn' => ['zinc', 'zinc'],
        'Ga' => ['gallium', 'galio'], 'Ge' => ['germanium', 'germanio'], 'As' => ['arsenic', 'arsénico'],
        'Se' => ['selenium', 'selenio'], 'Br' => ['bromine', 'bromo'], 'Kr' => ['krypton', 'kriptón'],
        'Rb' => ['rubidium', 'rubidio'], 'Sr' => ['strontium', 'estroncio'], 'Y' => ['yttrium', 'itrio'],
        'Zr' => ['zirconium', 'circonio'], 'Nb' => ['niobium', 'niobio'], 'Mo' => ['molybdenum', 'molibdeno'],
        'Tc' => ['technetium', 'tecnecio'], 'Ru' => ['ruthenium', 'rutenio'], 'Rh' => ['rhodium', 'rodio'],
        'Pd' => ['palladium', 'paladio'], 'Ag' => ['silver', 'plata'], 'Cd' => ['cadmium', 'cadmio'],
        'In' => ['indium', 'indio'], 'Sn' => ['tin', 'estaño'], 'Sb' => ['antimony', 'antimonio'],
        'Te' => ['tellurium', 'telurio'], 'I' => ['iodine', 'yodo'], 'Xe' => ['xenon', 'xenón'],
        'Cs' => ['cesium', 'cesio'], 'Ba' => ['barium', 'bario'], 'La' => ['lanthanum', 'lantano'],
        'Ce' => ['cerium', 'cerio'], 'Pr' => ['praseodymium', 'praseodimio'], 'Nd' => ['neodymium', 'neodimio'],
        'Pm' => ['promethium', 'prometio'], 'Sm' => ['samarium', 'samario'], 'Eu' => ['europium', 'europio'],
        'Gd' => ['gadolinium', 'gadolinio'], 'Tb' => ['terbium', 'terbio'], 'Dy' => ['dysprosium', 'disprosio'],
        'Ho' => ['holmium', 'holmio'], 'Er' => ['erbium', 'erbio'], 'Tm' => ['thulium', 'tulio'],
        'Yb' => ['ytterbium', 'iterbio'], 'Lu' => ['lutetium', 'lutecio'], 'Hf' => ['hafnium', 'hafnio'],
        'Ta' => ['tantalum', 'tantalio'], 'W' => ['tungsten', 'wolframio'], 'Re' => ['rhenium', 'renio'],
        'Os' => ['osmium', 'osmio'], 'Ir' => ['iridium', 'iridio'], 'Pt' => ['platinum', 'platino'],
        'Au' => ['gold', 'oro'], 'Hg' => ['mercury', 'mercurio'], 'Tl' => ['thallium', 'talio'],
        'Pb' => ['lead', 'plomo'], 'Bi' => ['bismuth', 'bismuto'], 'Po' => ['polonium', 'polonio'],
        'At' => ['astatine', 'astato'], 'Rn' => ['radon', 'radón'], 'Fr' => ['francium', 'francio'],
        'Ra' => ['radium', 'radio'], 'Ac' => ['actinium', 'actinio'], 'Th' => ['thorium', 'torio'],
        'Pa' => ['protactinium', 'protactinio'], 'U' => ['uranium', 'uranio'], 'Np' => ['neptunium', 'neptunio'],
        'Pu' => ['plutonium', 'plutonio'], 'Am' => ['americium', 'americio'], 'Cm' => ['curium', 'curio'],
        'Bk' => ['berkelium', 'berkelio'], 'Cf' => ['californium', 'californio'], 'Es' => ['einsteinium', 'einstenio'],
        'Fm' => ['fermium', 'fermio'], 'Md' => ['mendelevium', 'mendelevio'], 'No' => ['nobelium', 'nobelio'],
        'Lr' => ['lawrencium', 'lawrencio'], 'Rf' => ['rutherfordium', 'rutherfordio'], 'Db' => ['dubnium', 'dubnio'],
        'Sg' => ['seaborgium', 'seaborgio'], 'Bh' => ['bohrium', 'bohrio'], 'Hs' => ['hassium', 'hasio'],
        'Mt' => ['meitnerium', 'meitnerio'], 'Ds' => ['darmstadtium', 'darmstatio'], 'Rg' => ['roentgenium', 'roentgenio'],
        'Cn' => ['copernicium', 'copernicio'], 'Nh' => ['nihonium', 'nihonio'], 'Fl' => ['flerovium', 'flerovio'],
        'Mc' => ['moscovium', 'moscovio'], 'Lv' => ['livermorium', 'livermorio'], 'Ts' => ['tennessine', 'teneso'],
        'Og' => ['oganesson', 'oganesón'],
    ];

    /** @var string[] The sublevels in the order they fill. */
    const ORDER = ['1s', '2s', '2p', '3s', '3p', '4s', '3d', '4p', '5s', '4d', '5p', '6s', '4f', '5d', '6p', '7s', '5f', '6d',
        '7p'];

    /** @var array How many electrons each kind of sublevel holds. */
    const HOLDS = ['s' => 2, 'p' => 6, 'd' => 10, 'f' => 14];

    /** @var string[] The noble gases. */
    const NOBLE_GASES = ['He', 'Ne', 'Ar', 'Kr', 'Xe', 'Rn'];

    /** @var string The element. */
    public string $symbol;

    /** @var array[] Accepted configurations, sublevel => electrons. The first one is shown as the right answer. */
    protected array $accepted = [];

    /**
     * Constructor.
     *
     * @param string $line "Al", or "Cr = [Ar] 4s1 3d5 or [Ar] 4s2 3d4" to accept exactly these
     * @param int $form what is typed: one of the constants
     */
    public function __construct(string $line, /** @var int what is typed */ protected int $form) {
        $parts = array_map('trim', explode('=', $line, 2));
        $this->symbol = $parts[0];
        if (!isset(self::ELEMENTS[$this->symbol])) {
            throw new parse_exception('configuration', $line);
        }
        foreach (isset($parts[1]) ? grader::alternatives($parts[1]) : [] as $config) {
            $read = self::read($config);
            if (!$read || !$read['levels'] || in_array(null, $read['levels'], true) || $read['twice']) {
                throw new parse_exception('configuration', $config);
            }
            $this->accepted[] = self::expand($read);
        }
        $this->accepted = $this->accepted ?: [self::fill($this->electrons())];
    }

    /**
     * Problems with the line itself, for the edit form.
     *
     * @return array of codes
     */
    public function problems(): array {
        foreach ($this->accepted as $levels) {
            if (array_sum($levels) !== $this->electrons()) {
                return [['code' => 'key_configuration_electrons']];
            }
        }
        return [];
    }

    /**
     * The number of electrons of the atom.
     *
     * @return int
     */
    public function electrons(): int {
        return self::number($this->symbol);
    }

    /**
     * The name of the element.
     *
     * @param string $lang a language code; Spanish for es and es_*, English for any other
     * @return string
     */
    public function name(string $lang = 'en'): string {
        return self::ELEMENTS[$this->symbol][preg_match('/^es(_|$)/', $lang) ? 1 : 0];
    }

    /**
     * The noble gas before the element.
     *
     * @return string symbol, or '' for hydrogen and helium
     */
    public function noble_gas(): string {
        $before = array_filter(self::NOBLE_GASES, fn($g) => self::number($g) < $this->electrons());
        return $before ? end($before) : '';
    }

    /**
     * The right answer, as it is typed.
     *
     * @return string "1s2 2s2 2p1", "[He] 2s2 2p1", "2p1" or "B"
     */
    public function answer(): string {
        return $this->form === self::ELEMENT ? $this->symbol : $this->text();
    }

    /**
     * The configuration, in the notation of this question.
     *
     * @return string "1s2 2s2 2p1", "[He] 2s2 2p1" or "2p1"
     */
    public function text(): string {
        $levels = $this->accepted[0];
        if ($this->form === self::LAST) {
            $levels = array_slice($levels, -1, null, true);
        }
        $gas = $this->form === self::NOBLE_GAS ? $this->noble_gas() : '';
        if ($gas !== '') {
            $levels = array_diff_key($levels, self::fill(self::number($gas)));
        }
        $out = $gas === '' ? [] : ["[$gas]"];
        foreach ($levels as $level => $n) {
            $out[] = $level . $n;
        }
        return implode(' ', $out);
    }

    /**
     * Checks a typed configuration.
     *
     * @param string $typed
     * @return array ['fraction' => 0|1, 'codes' => [['code' => ..., 'a' => [...]], ...], 'spots' => []]
     */
    public function grade(string $typed): array {
        $a = ['input' => trim($typed), 'symbol' => $this->symbol];
        if ($this->form === self::ELEMENT) {
            return $this->grade_element($a);
        }
        $read = self::read($typed);
        if (!$read || !$read['levels'] && $read['gas'] === '') {
            return self::wrong('config_unreadable', $a);
        }
        foreach ($read['levels'] as $level => $n) {
            if (!in_array($level, self::ORDER, true)) {
                return self::wrong('config_no_sublevel', $a + ['level' => $level]);
            }
            if ($n === null) {
                return self::wrong('config_no_number', $a + ['level' => $level]);
            }
            if ($n > self::HOLDS[$level[1]]) {
                return self::wrong('config_too_many', $a + ['level' => $level, 'max' => self::HOLDS[$level[1]]]);
            }
        }
        if ($read['twice']) {
            return self::wrong('config_twice', $a + ['level' => $read['twice']]);
        }
        if ($this->form === self::LAST) {
            return $this->grade_last($read, $a);
        }

        $all = self::expand($read);
        $right = in_array(true, array_map(fn($levels) => $levels == $all, $this->accepted), true);
        $gas = $this->form === self::NOBLE_GAS ? $this->noble_gas() : '';
        if ($read['gas'] !== $gas) {
            if ($gas === '') {
                return self::wrong('config_not_full', $a);
            }
            if ($read['gas'] === '') {
                return self::wrong('config_no_noble_gas', $a);
            }
            return self::wrong('config_wrong_noble_gas', $a + ['gas' => $read['gas']]);
        }
        if ($gas !== '' && !$read['brackets']) {
            return self::wrong('config_brackets', $a);
        }
        if (array_intersect_key($read['levels'], $gas === '' ? [] : self::fill(self::number($gas)))) {
            return self::wrong('config_inside_noble_gas', $a + ['gas' => $gas]);
        }
        if ($right) {
            return self::in_order(array_keys($read['levels'])) ? ['fraction' => 1.0, 'codes' => [], 'spots' => []]
                : self::wrong('config_order', $a);
        }
        if (array_sum($all) !== $this->electrons()) {
            $code = $gas === '' ? 'config_total' : 'config_total_noble_gas';
            return self::wrong($code, $a + ['count' => array_sum($all), 'electrons' => $this->electrons(), 'gas' => $gas]);
        }
        // The right number of electrons in the wrong places: which sublevel was left too early?
        foreach (self::ORDER as $i => $level) {
            $later = array_filter(array_slice(self::ORDER, $i + 1), fn($l) => isset($all[$l]));
            if (($all[$level] ?? 0) < ($this->accepted[0][$level] ?? 0) && $later) {
                return self::wrong('config_fills_first', $a + ['level' => $level, 'later' => reset($later)]);
            }
        }
        return self::wrong('config_wrong', $a);
    }

    /**
     * Checks an answer that should be just the last sublevel.
     *
     * @param array $read see read()
     * @param array $a values for the hints
     * @return array see grade()
     */
    protected function grade_last(array $read, array $a): array {
        $levels = $read['levels'];
        if ($read['gas'] !== '' || count($levels) !== 1) {
            return self::wrong('config_only_last', $a);
        }
        $level = (string)array_key_first($levels);
        $right = (string)array_key_last($this->accepted[0]);
        if ($level === $right) {
            return $levels[$level] === $this->accepted[0][$right] ? ['fraction' => 1.0, 'codes' => [], 'spots' => []]
                : self::wrong('config_last_count', $a + ['level' => $level]);
        }
        if ($level[1] !== $right[1]) {
            return self::wrong('config_last_block', $a + ['block' => $level[1]]);
        }
        return self::wrong('config_last_level_' . $level[1], $a + ['level' => $level]);
    }

    /**
     * Checks the symbol or the name of the element, in English or Spanish. Capital letters and accents do not matter.
     *
     * @param array $a values for the hints
     * @return array see grade()
     */
    protected function grade_element(array $a): array {
        $plain = fn($s) => strtr(mb_strtolower($s), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
        $typed = $plain($a['input']);
        $found = self::SPELLINGS[$typed] ?? '';
        foreach (self::ELEMENTS as $symbol => $names) {
            if (in_array($typed, array_map($plain, [$symbol, ...$names]), true)) {
                $found = $symbol;
            }
        }
        if ($found === $this->symbol) {
            return ['fraction' => 1.0, 'codes' => [], 'spots' => []];
        }
        if ($found !== '') {
            return self::wrong('config_other_element', $a + ['other' => $found, 'electrons' => self::number($found)]);
        }
        if ($typed === (string)$this->electrons()) {
            return self::wrong('config_number_only', $a);
        }
        foreach (self::ELEMENTS[$this->symbol] as $name) {
            if (strlen($typed) > 3 && levenshtein($typed, $plain($name)) <= 2) {
                return self::wrong('config_spelling', $a);
            }
        }
        return self::wrong('config_not_element', $a);
    }

    /**
     * Reads a typed configuration. Spaces, commas, ^ and capital letters do not matter.
     *
     * @param string $typed
     * @return array|null ['gas' => symbol, 'brackets' => bool, 'levels' => [sublevel => electrons or null], 'twice' => sublevel]
     */
    protected static function read(string $typed): ?array {
        $digits = array_combine(preg_split('//u', '⁰¹²³⁴⁵⁶⁷⁸⁹', -1, PREG_SPLIT_NO_EMPTY), range(0, 9));
        $s = strtolower(preg_replace('/[\s,;^_+.\x{00A0}-]+|<[^>]*>/u', '', strtr($typed, $digits)) ?? '');
        $out = ['gas' => '', 'brackets' => false, 'levels' => [], 'twice' => ''];
        if (preg_match('/^([\[({]?)(he|ne|ar|kr|xe|rn)([\])}]?)(?![a-z])/', $s, $m)) {
            $out['gas'] = ucfirst($m[2]);
            $out['brackets'] = $m[1] === '[' && $m[3] === ']';
            $s = substr($s, strlen($m[0]));
        }
        // A number of electrons ends where the next sublevel starts, so 4s23d10 is 4s2 3d10.
        while ($s !== '') {
            if (!preg_match('/^([1-9][spdf])(\d*?)(?=[1-9][spdf]|$)/', $s, $m)) {
                return null;
            }
            if (array_key_exists($m[1], $out['levels'])) {
                $out['twice'] = $m[1];
            }
            $out['levels'][$m[1]] = $m[2] === '' ? null : (int)$m[2];
            $s = substr($s, strlen($m[0]));
        }
        return $out;
    }

    /**
     * All the sublevels of a typed configuration, with those of the noble gas.
     *
     * @param array $read see read()
     * @return array sublevel => electrons, in filling order
     */
    protected static function expand(array $read): array {
        $levels = array_filter($read['levels']) + ($read['gas'] === '' ? [] : self::fill(self::number($read['gas'])));
        uksort($levels, fn($x, $y) => array_search((string)$x, self::ORDER) <=> array_search((string)$y, self::ORDER));
        return $levels;
    }

    /**
     * The configuration of an atom, when every sublevel fills in order.
     *
     * @param int $electrons
     * @return array sublevel => electrons
     */
    protected static function fill(int $electrons): array {
        $levels = [];
        foreach (self::ORDER as $level) {
            if ($electrons <= 0) {
                break;
            }
            $levels[$level] = min($electrons, self::HOLDS[$level[1]]);
            $electrons -= $levels[$level];
        }
        return $levels;
    }

    /**
     * Are the sublevels in an accepted order? Both the filling order (4s 3d) and the order of the shells (3d 4s) are fine.
     *
     * @param string[] $levels
     * @return bool
     */
    protected static function in_order(array $levels): bool {
        $fills = array_flip(self::ORDER);
        $shell = fn($l) => $l[0] . strpos('spdf', $l[1]);
        foreach ($levels as $i => $first) {
            foreach (array_slice($levels, $i + 1) as $next) {
                if ($fills[$first] > $fills[$next] && $shell($first) > $shell($next)) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * The atomic number of an element.
     *
     * @param string $symbol
     * @return int
     */
    protected static function number(string $symbol): int {
        return array_search($symbol, array_keys(self::ELEMENTS), true) + 1;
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
