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
 * Checks the formula of a conjugate acid or base, and says what is wrong with it. The answer is right or wrong.
 *
 * No Moodle dependencies.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class conjugate {
    /** @var int Longest answer that is read. */
    const MAX_LENGTH = 40;

    /** @var array The given substance: formula of the parser. */
    protected array $given;

    /** @var array Its conjugate: formula of the parser. */
    protected array $answer;

    /**
     * Constructor.
     *
     * @param string $line "HF → F^-" (conjugate base) or "NH3 → NH4^+" (conjugate acid)
     */
    public function __construct(string $line) {
        $key = parser::equation($line);
        if (count($key['left']) !== 1 || count($key['right']) !== 1) {
            throw new parse_exception('conjugate', $line);
        }
        $this->given = $key['left'][0]['formula'];
        $this->answer = $key['right'][0]['formula'];
        if (abs($this->protons($this->answer)) !== 1 || !$this->same_rest($this->answer)) {
            throw new parse_exception('conjugate', $line);
        }
    }

    /**
     * Problems with the line itself, for the edit form.
     *
     * @return array of codes
     */
    public function problems(): array {
        $charge = $this->answer['charge'] - $this->given['charge'];
        return $charge === $this->protons($this->answer) ? [] : [['code' => 'key_conjugate_charge']];
    }

    /**
     * Is the conjugate acid asked for?
     *
     * @return bool false for the conjugate base
     */
    public function is_acid(): bool {
        return $this->protons($this->answer) > 0;
    }

    /**
     * The given substance, as it is typed.
     *
     * @return string "H2PO4^-"
     */
    public function given(): string {
        return $this->given['norm'];
    }

    /**
     * The right answer, as it is typed.
     *
     * @return string "HPO4^2-"
     */
    public function answer(): string {
        return $this->answer['norm'];
    }

    /**
     * Checks a typed formula.
     *
     * @param string $typed
     * @return array ['fraction' => 0 or 1, 'codes' => [['code' => ..., 'a' => [...]], ...], 'spots' => []]
     */
    public function grade(string $typed): array {
        $text = str_replace([' ', '_'], '', parser::tidy(parser::superscripts(mb_substr($typed, 0, self::MAX_LENGTH))));
        $code = $this->check($text);
        if ($code === '') {
            return ['fraction' => 1.0, 'codes' => [], 'spots' => []];
        }
        // With the capital letters of the key it may be right.
        $bare = explode('^', $this->answer['norm'])[0];
        $cased = str_ireplace($bare, $bare, $text);
        if ($cased !== $text && $this->check($cased) === '') {
            $code = 'case_error';
        }
        $a = ['input' => trim($typed), 'given' => $this->given['norm']];
        if ($code === 'conjugate_unreadable' && ($ion = parser::unsigned($typed)) !== '') {
            $code = 'ions_sign';
            $a['input'] = $ion;
        }
        return ['fraction' => 0.0, 'codes' => [['code' => $code, 'a' => $a]], 'spots' => []];
    }

    /**
     * Why a typed formula is wrong.
     *
     * @param string $text without spaces
     * @return string a code, '' if it is right
     */
    protected function check(string $text): string {
        $terms = array_filter(ion_reader::readings($text), fn($r) => count($r) === 1 && $r[0]['coef'] === 1);
        if (!$terms) {
            return 'conjugate_unreadable';
        }
        // Some text, like "SO42-", can be read in more than one way. The reading with the right atoms comes first.
        usort($terms, fn($x, $y) => ($y[0]['formula']['atoms'] == $this->answer['atoms'])
            <=> ($x[0]['formula']['atoms'] == $this->answer['atoms']));
        ['formula' => $f, 'caret' => $caret] = $terms[0][0];
        $charge = $f['charge'] - $this->answer['charge'];
        if ($f['atoms'] == $this->answer['atoms']) {
            if ($charge === 0) {
                return $caret ? '' : 'ions_caret';
            }
            return $f['charge'] === 0 ? 'ions_no_charge' : 'conjugate_charge';
        }
        if (!$this->same_rest($f)) {
            return 'conjugate_other';
        }
        $moved = $this->protons($f);
        if ($moved === 0) {
            return $f['charge'] === $this->given['charge'] ? 'conjugate_same' : 'conjugate_hydrogen';
        }
        if ($moved > 0 !== $this->is_acid()) {
            return $this->is_acid() ? 'conjugate_gains' : 'conjugate_loses';
        }
        return 'conjugate_one';
    }

    /**
     * How many more H atoms than the given substance has a formula?
     *
     * @param array $f
     * @return int
     */
    protected function protons(array $f): int {
        return ($f['atoms']['H'] ?? 0) - ($this->given['atoms']['H'] ?? 0);
    }

    /**
     * Are all the atoms except H the same as in the given substance?
     *
     * @param array $f
     * @return bool
     */
    protected function same_rest(array $f): bool {
        return array_diff_key($f['atoms'], ['H' => 0]) == array_diff_key($this->given['atoms'], ['H' => 0]);
    }
}
