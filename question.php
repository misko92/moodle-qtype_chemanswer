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

/**
 * Chemistry answer question definition class.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_chemanswer\local\grader;
use qtype_chemanswer\local\parser;

/**
 * A Chemistry answer question: reactant coefficient boxes and one box for the whole product side.
 *
 * Response fields: r0, r1, ... (coefficients typed for the reactants, in the key's order, blank = 1)
 * and products (the whole product side as typed, e.g. "CaSO4 + 2 H2O", products in any order).
 *
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_chemanswer_question extends question_graded_automatically {
    /** @var string The full key, e.g. "H2SO4 + Ca(OH)2 → CaSO4 + 2 H2O" or "Ag + HCl → NR". */
    public $keyequation;

    /** @var int 1 = coefficients are graded, 0 = products only. */
    public $balance = 1;

    /** @var float Share of the mark for the right products. */
    public $speciesweight = 0.5;

    /** @var float Share of the coefficient mark for a balanced equation not in lowest terms. */
    public $notlowestcredit = 0.5;

    /** @var int 1 = show the specific writing hints after an attempt. */
    public $showhints = 1;

    /** @var string Feedback for any correct response. */
    public $correctfeedback;
    /** @var int */
    public $correctfeedbackformat;
    /** @var string Feedback for any partially correct response. */
    public $partiallycorrectfeedback;
    /** @var int */
    public $partiallycorrectfeedbackformat;
    /** @var string Feedback for any incorrect response. */
    public $incorrectfeedback;
    /** @var int */
    public $incorrectfeedbackformat;
    /** @var int Not used. */
    public $shownumcorrect = 0;

    /** @var array|null The key, parsed: ['left' => terms, 'right' => terms, 'nr' => bool]. */
    protected $parsedkey = null;

    /**
     * The key, parsed.
     *
     * @return array ['left' => terms, 'right' => terms, 'nr' => bool]
     */
    public function get_key(): array {
        if ($this->parsedkey === null) {
            $parts = explode('→', parser::tidy($this->keyequation));
            $nr = grader::is_nr($parts[1] ?? '');
            $right = $nr ? [] : parser::side($parts[1] ?? '');
            $this->parsedkey = ['left' => parser::side($parts[0]), 'right' => $right, 'nr' => $nr];
        }
        return $this->parsedkey;
    }

    /**
     * Are there reactant coefficient boxes? Only when the coefficients are graded and there is a reaction.
     *
     * @return bool
     */
    public function has_reactant_boxes(): bool {
        return $this->balance && !$this->get_key()['nr'];
    }

    /**
     * The reactant formulas, as shown to students.
     *
     * @return string[]
     */
    public function get_reactants(): array {
        return array_map(fn($t) => $t['formula']['norm'], $this->get_key()['left']);
    }

    /**
     * The grader for this question.
     *
     * @return grader
     */
    protected function get_grader(): grader {
        return new grader($this->keyequation, [
            'balance' => (bool)$this->balance,
            'speciesweight' => (float)$this->speciesweight,
            'notlowestcredit' => (float)$this->notlowestcredit,
        ]);
    }

    /**
     * Full grading result, with the feedback codes.
     *
     * @param array $response
     * @return array ['fraction' => 0..1, 'codes' => [...], 'spots' => [...]]
     */
    public function grade_details(array $response): array {
        $reactants = [];
        if ($this->has_reactant_boxes()) {
            foreach (array_keys($this->get_reactants()) as $i) {
                $reactants[] = (string)($response['r' . $i] ?? '');
            }
        }
        return $this->get_grader()->grade(['reactants' => $reactants, 'products' => (string)($response['products'] ?? '')]);
    }

    #[\Override]
    public function get_expected_data() {
        $data = ['products' => PARAM_RAW_TRIMMED];
        if ($this->has_reactant_boxes()) {
            foreach (array_keys($this->get_reactants()) as $i) {
                $data['r' . $i] = PARAM_RAW_TRIMMED;
            }
        }
        return $data;
    }

    #[\Override]
    public function is_complete_response(array $response) {
        return isset($response['products']) && trim((string)$response['products']) !== '';
    }

    #[\Override]
    public function is_gradable_response(array $response) {
        return $this->is_complete_response($response);
    }

    #[\Override]
    public function get_validation_error(array $response) {
        return $this->is_complete_response($response) ? '' : get_string('pleasetypeproducts', 'qtype_chemanswer');
    }

    #[\Override]
    public function is_same_response(array $prevresponse, array $newresponse) {
        foreach (array_keys($this->get_expected_data()) as $key) {
            if (!question_utils::arrays_same_at_key_missing_is_blank($prevresponse, $newresponse, $key)) {
                return false;
            }
        }
        return true;
    }

    #[\Override]
    public function grade_response(array $response) {
        $fraction = $this->grade_details($response)['fraction'];
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }

    #[\Override]
    public function get_correct_response() {
        $key = $this->get_key();
        $out = [];
        if ($this->has_reactant_boxes()) {
            foreach ($key['left'] as $i => $t) {
                $out['r' . $i] = (string)($t['coef'] ?? 1);
            }
        }
        $out['products'] = $this->key_products_text();
        return $out;
    }

    /**
     * The product side of the key as students would type it.
     *
     * @return string e.g. "CaSO4 + 2 H2O", "Na + Cl2" (products only) or "NR"
     */
    public function key_products_text(): string {
        $key = $this->get_key();
        if ($key['nr']) {
            return 'NR';
        }
        return implode(' + ', array_map(fn($t) => ($this->balance && ($t['coef'] ?? 1) > 1 ? $t['coef'] . ' ' : '')
            . $t['formula']['norm'], $key['right']));
    }

    /**
     * The whole equation for a response, as plain text.
     *
     * @param array $response
     * @return string
     */
    public function equation_text(array $response): string {
        $left = [];
        foreach ($this->get_reactants() as $i => $f) {
            $c = $this->has_reactant_boxes() ? trim((string)($response['r' . $i] ?? '')) : '';
            $left[] = ($c !== '' ? $c . ' ' : '') . $f;
        }
        return implode(' + ', $left) . ' → ' . trim((string)($response['products'] ?? ''));
    }

    #[\Override]
    public function summarise_response(array $response) {
        if (!$this->is_complete_response($response)) {
            return null;
        }
        return $this->equation_text($response);
    }

    #[\Override]
    public function get_right_answer_summary() {
        $right = $this->get_correct_response();
        foreach ($right as $k => $v) {
            if ($k !== 'products' && $v === '1') {
                $right[$k] = ''; // Show "H2SO4", not "1 H2SO4".
            }
        }
        return $this->equation_text($right);
    }

    #[\Override]
    public function classify_response(array $response) {
        if (!$this->is_complete_response($response)) {
            return [$this->id => question_classified_response::no_response()];
        }
        $fraction = $this->grade_details($response)['fraction'];
        $class = $fraction >= 0.999999 ? 'right' : ($fraction > 0 ? 'partial' : 'wrong');
        return [$this->id => new question_classified_response($class, $this->summarise_response($response), $fraction)];
    }

    #[\Override]
    public function check_file_access($qa, $options, $component, $filearea, $args, $forcedownload) {
        if ($component == 'question' && in_array($filearea, ['correctfeedback', 'partiallycorrectfeedback', 'incorrectfeedback'])) {
            return $this->check_combined_feedback_file_access($qa, $options, $filearea, $args);
        } else if ($component == 'question' && $filearea == 'hint') {
            return $this->check_hint_file_access($qa, $options, $args);
        }
        return parent::check_file_access($qa, $options, $component, $filearea, $args, $forcedownload);
    }
}
