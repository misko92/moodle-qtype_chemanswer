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

use qtype_chemanswer\local\composition;
use qtype_chemanswer\local\configuration;
use qtype_chemanswer\local\conjugate;
use qtype_chemanswer\local\dissociation;
use qtype_chemanswer\local\grader;
use qtype_chemanswer\local\namer;
use qtype_chemanswer\local\net_ionic;
use qtype_chemanswer\local\parser;

/**
 * A Chemistry answer question: reactant coefficient boxes and one box for the whole product side.
 *
 * Response fields: r0, r1, ... (coefficients typed for the reactants, in the key's order, blank = 1)
 * and products (the whole product side as typed, e.g. "CaSO4 + 2 H2O", products in any order).
 * When only the coefficients are typed there is no products field, but p0, p1, ... (product coefficients, blank = 1).
 * Naming questions have one field: answer.
 *
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_chemanswer_question extends question_graded_automatically {
    /** @var int Value of $balance: the whole equation is shown and only the coefficients are typed. */
    const COEFFICIENTS_ONLY = 2;

    /** @var int Value of $balance: the name is given and its formula is typed. */
    const TYPE_FORMULA = 3;

    /** @var int Value of $balance: the formula is given and its name is typed. */
    const TYPE_NAME = 4;

    /** @var int Value of $balance: an empirical formula is found from data. */
    const EMPIRICAL = 5;

    /** @var int Value of $balance: a molecular formula is found from data. */
    const MOLECULAR = 6;

    /** @var int Value of $balance: the full electron configuration of an element is typed. */
    const CONFIGURATION = 7;

    /** @var int Value of $balance: the electron configuration of an element is typed with a noble gas. */
    const NOBLE_GAS = 8;

    /** @var int Value of $balance: the last sublevel of the electron configuration of an element is typed. */
    const LAST_SUBLEVEL = 9;

    /** @var int Value of $balance: the electron configuration is given and its element is typed. */
    const ELEMENT = 10;

    /** @var int Value of $balance: the ions of a dissolving compound are typed. */
    const DISSOCIATION = 11;

    /** @var int Value of $balance: a whole net ionic equation is typed. */
    const NET_IONIC = 12;

    /** @var int Value of $balance: the conjugate acid or base of a substance is typed. */
    const CONJUGATE = 13;

    /** @var string The full key, e.g. "H2SO4 + Ca(OH)2 → CaSO4 + 2 H2O" or "Ag + HCl → NR". */
    public $keyequation;

    /**
     * @var int 1 = products and coefficients, 0 = products only, 2 = coefficients only,
     * 3 = formula from name, 4 = name from formula, 5 = empirical formula, 6 = molecular formula,
     * 7 = electron configuration, 8 = noble gas notation, 9 = last sublevel, 10 = element, 11 = dissociation,
     * 12 = net ionic equation, 13 = conjugate acid or base.
     */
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

    /** @var int Which version (line of the key) this attempt uses, from 0. */
    protected $versionindex = 0;

    /**
     * The versions: one per non-empty line of the key, "equation" or "equation | note".
     *
     * An equation may be followed by " or " and another accepted equation with the same reactants.
     * Lines starting with # are comments.
     *
     * @param string $keytext the stored key text
     * @return array of ['equation' => string, 'note' => string]
     */
    public static function split_versions(string $keytext): array {
        $out = [];
        foreach (preg_split('/\R/u', $keytext) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            [$eq, $note] = array_map('trim', explode('|', $line, 2) + [1 => '']);
            $out[] = ['equation' => $eq, 'note' => $note];
        }
        return $out;
    }

    /**
     * The versions of this question.
     *
     * @return array of ['equation' => string, 'note' => string]
     */
    public function get_versions(): array {
        return self::split_versions((string)$this->keyequation) ?: [['equation' => '', 'note' => '']];
    }

    /**
     * The version this attempt uses.
     *
     * @return array ['equation' => string, 'note' => string]
     */
    public function get_version(): array {
        $v = $this->get_versions();
        return $v[min($this->versionindex, count($v) - 1)];
    }

    #[\Override]
    public function get_num_variants() {
        return count($this->get_versions());
    }

    #[\Override]
    public function start_attempt(question_attempt_step $step, $variant) {
        $step->set_qt_var('_version', (int)$variant);
        $this->set_version((int)$variant);
    }

    #[\Override]
    public function apply_attempt_state(question_attempt_step $step) {
        $this->set_version((int)($step->get_qt_var('_version') ?? 1));
    }

    /**
     * Chooses the version.
     *
     * @param int $variant from 1
     */
    protected function set_version(int $variant): void {
        $this->versionindex = max(0, min($variant, $this->get_num_variants()) - 1);
        $this->parsedkey = null;
    }

    #[\Override]
    public function validate_can_regrade_with_other_version(question_definition $otherversion): ?string {
        $error = parent::validate_can_regrade_with_other_version($otherversion);
        if ($error) {
            return $error;
        }
        if ($otherversion->get_num_variants() != $this->get_num_variants()) {
            return get_string('regradeissuenumversions', 'qtype_chemanswer');
        }
        return null;
    }

    /**
     * The key, parsed.
     *
     * @return array ['left' => terms, 'right' => terms, 'nr' => bool]
     */
    public function get_key(): array {
        if ($this->parsedkey === null) {
            $parts = explode('→', parser::tidy(grader::alternatives($this->get_version()['equation'])[0]));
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
        return $this->balance && !$this->is_single_box() && !$this->get_key()['nr'];
    }

    /**
     * Is this a naming question (a name to a formula, or a formula to a name)?
     *
     * @return bool
     */
    public function is_naming(): bool {
        return in_array((int)$this->balance, [self::TYPE_FORMULA, self::TYPE_NAME], true);
    }

    /**
     * Is an empirical or molecular formula found from data?
     *
     * @return bool
     */
    public function is_composition(): bool {
        return in_array((int)$this->balance, [self::EMPIRICAL, self::MOLECULAR], true);
    }

    /**
     * Is this about the electron configuration of an element?
     *
     * @return bool
     */
    public function is_configuration(): bool {
        return in_array((int)$this->balance, [self::CONFIGURATION, self::NOBLE_GAS, self::LAST_SUBLEVEL, self::ELEMENT], true);
    }

    /**
     * The element of this attempt's version, for electron configurations.
     *
     * @return configuration
     */
    public function get_configuration(): configuration {
        return new configuration($this->get_version()['equation'], (int)$this->balance - self::CONFIGURATION);
    }

    /**
     * Are the ions of a dissolving compound typed?
     *
     * @return bool
     */
    public function is_dissociation(): bool {
        return (int)$this->balance === self::DISSOCIATION;
    }

    /**
     * The compound and the ions of this attempt's version, for dissociation equations.
     *
     * @return dissociation
     */
    public function get_dissociation(): dissociation {
        return new dissociation($this->get_version()['equation'], (float)$this->speciesweight, (float)$this->notlowestcredit);
    }

    /**
     * Is a net ionic equation typed?
     *
     * @return bool
     */
    public function is_net_ionic(): bool {
        return (int)$this->balance === self::NET_IONIC;
    }

    /**
     * The equation of this attempt's version, for net ionic equations.
     *
     * @return net_ionic
     */
    public function get_net_ionic(): net_ionic {
        return new net_ionic($this->get_version()['equation'], (float)$this->speciesweight, (float)$this->notlowestcredit);
    }

    /**
     * Is a conjugate acid or base typed?
     *
     * @return bool
     */
    public function is_conjugate(): bool {
        return (int)$this->balance === self::CONJUGATE;
    }

    /**
     * The pair of this attempt's version, for conjugate acids and bases.
     *
     * @return conjugate
     */
    public function get_conjugate(): conjugate {
        return new conjugate($this->get_version()['equation']);
    }

    /**
     * Is there just one box, for a formula, a name, ions or an electron configuration?
     *
     * @return bool
     */
    public function is_single_box(): bool {
        return $this->is_naming() || $this->is_composition() || $this->is_configuration() || $this->is_dissociation()
            || $this->is_net_ionic() || $this->is_conjugate();
    }

    /**
     * The data and the answer of this attempt's version, for empirical and molecular formulas.
     *
     * @return composition
     */
    public function get_composition(): composition {
        return new composition($this->get_version()['equation'], (int)$this->balance === self::MOLECULAR);
    }

    /**
     * The compound of this attempt's version, for naming questions.
     *
     * @return namer
     */
    public function get_compound(): namer {
        return new namer($this->get_version()['equation']);
    }

    /**
     * What is shown in front of the box and what is typed in it.
     *
     * @return string[] [given, right answer]; given is empty when the data are in the question text
     */
    public function get_given_and_answer(): array {
        if ($this->is_composition()) {
            return ['', $this->get_composition()->formulas[0]];
        }
        if ($this->is_conjugate()) {
            return [$this->get_conjugate()->given(), $this->get_conjugate()->answer()];
        }
        if ($this->is_net_ionic()) {
            return ['', $this->get_net_ionic()->answer()];
        }
        if ($this->is_dissociation()) {
            $dissociation = $this->get_dissociation();
            return [$dissociation->compound . ' →', $dissociation->answer()];
        }
        if ($this->is_configuration()) {
            $configuration = $this->get_configuration();
            $given = (int)$this->balance === self::ELEMENT ? $configuration->text() : $configuration->symbol;
            return [$given, $configuration->answer()];
        }
        $compound = $this->get_compound();
        $pair = [$compound->names[0], $compound->formulas[0]];
        return (int)$this->balance === self::TYPE_FORMULA ? $pair : array_reverse($pair);
    }

    /**
     * Is the whole equation shown, with a coefficient box in front of every substance?
     *
     * @return bool
     */
    public function is_coefficients_only(): bool {
        return (int)$this->balance === self::COEFFICIENTS_ONLY && !$this->get_key()['nr'];
    }

    /**
     * The product formulas of the key.
     *
     * @return string[]
     */
    public function get_products(): array {
        return array_map(fn($t) => $t['formula']['norm'], $this->get_key()['right']);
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
        return new grader($this->get_version()['equation'], [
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
        if ($this->is_single_box()) {
            $typed = (string)($response['answer'] ?? '');
            if ($this->is_composition()) {
                return $this->get_composition()->grade($typed);
            }
            if ($this->is_configuration()) {
                return $this->get_configuration()->grade($typed);
            }
            if ($this->is_dissociation()) {
                return $this->get_dissociation()->grade($typed);
            }
            if ($this->is_conjugate()) {
                return $this->get_conjugate()->grade($typed);
            }
            if ($this->is_net_ionic()) {
                return $this->get_net_ionic()->grade($typed);
            }
            $compound = $this->get_compound();
            return (int)$this->balance === self::TYPE_FORMULA ? $compound->grade_formula($typed) : $compound->grade_name($typed);
        }
        $reactants = [];
        if ($this->has_reactant_boxes()) {
            foreach (array_keys($this->get_reactants()) as $i) {
                $reactants[] = (string)($response['r' . $i] ?? '');
            }
        }
        if ($this->is_coefficients_only()) {
            $products = array_map(fn($i) => (string)($response['p' . $i] ?? ''), array_keys($this->get_products()));
            return $this->get_grader()->grade_given_equation($reactants, $products);
        }
        return $this->get_grader()->grade(['reactants' => $reactants, 'products' => (string)($response['products'] ?? '')]);
    }

    #[\Override]
    public function get_expected_data() {
        if ($this->is_single_box()) {
            return ['answer' => PARAM_RAW_TRIMMED];
        }
        $data = [];
        if ($this->is_coefficients_only()) {
            foreach (array_keys($this->get_products()) as $i) {
                $data['p' . $i] = PARAM_RAW_TRIMMED;
            }
        } else {
            $data['products'] = PARAM_RAW_TRIMMED;
        }
        if ($this->has_reactant_boxes()) {
            foreach (array_keys($this->get_reactants()) as $i) {
                $data['r' . $i] = PARAM_RAW_TRIMMED;
            }
        }
        return $data;
    }

    #[\Override]
    public function is_complete_response(array $response) {
        if ($this->is_gradable_response($response) && $this->writing_slip($response) !== '') {
            return false; // So that the student is told before the end.
        }
        return $this->is_gradable_response($response);
    }

    /**
     * Something the student should still fix before the end: a charge without a caret or a sign, or an equation without an arrow.
     *
     * @param array $response
     * @return string the name of the language string that says so, or ''
     */
    protected function writing_slip(array $response): string {
        if (!$this->is_single_box()) {
            return '';
        }
        $codes = array_column($this->grade_details($response)['codes'], 'code');
        if (in_array('ions_caret', $codes, true)) {
            return 'pleasetypecaret';
        }
        if (in_array('ions_sign', $codes, true)) {
            return 'pleasetypesign';
        }
        return in_array('net_arrow', $codes, true) ? 'pleasetypearrow' : '';
    }

    #[\Override]
    public function is_gradable_response(array $response) {
        if ($this->is_single_box()) {
            return trim((string)($response['answer'] ?? '')) !== '';
        }
        if ($this->is_coefficients_only()) {
            // Blank means 1, so one typed coefficient is enough; with none, the question was not answered.
            foreach (array_keys($this->get_expected_data()) as $field) {
                if (trim((string)($response[$field] ?? '')) !== '') {
                    return true;
                }
            }
            return false;
        }
        return isset($response['products']) && trim((string)$response['products']) !== '';
    }

    #[\Override]
    public function get_validation_error(array $response) {
        if ($this->is_complete_response($response)) {
            return '';
        }
        if ($this->is_gradable_response($response) && $this->writing_slip($response) !== '') {
            return get_string($this->writing_slip($response), 'qtype_chemanswer');
        }
        if ($this->is_single_box()) {
            return get_string('pleasetypeanswer', 'qtype_chemanswer');
        }
        return get_string($this->is_coefficients_only() ? 'pleasetypecoefficients' : 'pleasetypeproducts', 'qtype_chemanswer');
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
        if ($this->is_single_box()) {
            return ['answer' => $this->get_given_and_answer()[1]];
        }
        $key = $this->get_key();
        $out = [];
        if ($this->has_reactant_boxes()) {
            foreach ($key['left'] as $i => $t) {
                $out['r' . $i] = (string)($t['coef'] ?? 1);
            }
        }
        if ($this->is_coefficients_only()) {
            foreach ($key['right'] as $i => $t) {
                $out['p' . $i] = (string)($t['coef'] ?? 1);
            }
            return $out;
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
        if ($this->is_single_box()) {
            $given = $this->get_given_and_answer()[0];
            $given .= $given === '' ? '' : ($this->is_dissociation() ? ' ' : ': ');
            return $given . trim((string)($response['answer'] ?? ''));
        }
        $left = [];
        foreach ($this->get_reactants() as $i => $f) {
            $c = $this->has_reactant_boxes() ? trim((string)($response['r' . $i] ?? '')) : '';
            $left[] = ($c !== '' ? $c . ' ' : '') . $f;
        }
        if ($this->is_coefficients_only()) {
            $right = [];
            foreach ($this->get_products() as $i => $f) {
                $c = trim((string)($response['p' . $i] ?? ''));
                $right[] = ($c !== '' ? $c . ' ' : '') . $f;
            }
            return implode(' + ', $left) . ' → ' . implode(' + ', $right);
        }
        return implode(' + ', $left) . ' → ' . trim((string)($response['products'] ?? ''));
    }

    #[\Override]
    public function summarise_response(array $response) {
        if (!$this->is_gradable_response($response)) {
            return null;
        }
        return $this->equation_text($response);
    }

    #[\Override]
    public function get_question_summary() {
        return $this->html_to_text($this->fill_placeholders((string)$this->questiontext), $this->questiontextformat);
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
        if (!$this->is_gradable_response($response)) {
            return [$this->id => question_classified_response::no_response()];
        }
        $fraction = $this->grade_details($response)['fraction'];
        $class = $fraction >= 0.999999 ? 'right' : ($fraction > 0 ? 'partial' : 'wrong');
        return [$this->id => new question_classified_response($class, $this->summarise_response($response), $fraction)];
    }

    /**
     * Fills in {reactants}, {products}, {equation} and {note} for this attempt's version.
     *
     * Naming questions have {name}, {formula} and {note}. Empirical and molecular formula questions have {percents},
     * {empirical}, {molarmass}, {formula} and {note}. Electron configurations have {element}, {symbol}, {configuration} and {note}.
     * Dissociation equations have {compound}, {ions} and {note}.
     * Net ionic equations have {given}, {equation} and {note}; conjugates have {given}, {conjugate} and {note}.
     *
     * @param string $text
     * @return string
     */
    public function fill_placeholders(string $text): string {
        if (strpos($text, '{') === false) {
            return $text;
        }
        if ($this->is_composition()) {
            $data = $this->get_composition();
            $percents = implode(', ', array_map(fn($el, $p) => "$p% $el", array_keys($data->percents), $data->percents));
            return str_replace(
                ['{percents}', '{empirical}', '{molarmass}', '{formula}', '{note}'],
                [s($percents), s($data->empirical), s($data->molarmass), s($data->formulas[0]), $this->get_version()['note']],
                $text
            );
        }
        if ($this->is_conjugate()) {
            $pair = $this->get_conjugate();
            $values = [s($pair->given()), s($pair->answer()), $this->get_version()['note']];
            return str_replace(['{given}', '{conjugate}', '{note}'], $values, $text);
        }
        if ($this->is_net_ionic()) {
            $equation = $this->get_net_ionic();
            $values = [$equation->given, s($equation->answer()), $this->get_version()['note']];
            return str_replace(['{given}', '{equation}', '{note}'], $values, $text);
        }
        if ($this->is_dissociation()) {
            $dissociation = $this->get_dissociation();
            $values = [s($dissociation->compound), s($dissociation->answer()), $this->get_version()['note']];
            return str_replace(['{compound}', '{ions}', '{note}'], $values, $text);
        }
        if ($this->is_configuration()) {
            $configuration = $this->get_configuration();
            return str_replace(
                ['{element}', '{symbol}', '{configuration}', '{note}'],
                [s($configuration->name(current_language())), s($configuration->symbol),
                    preg_replace('/([spdf])(\d+)/', '$1^$2', s($configuration->text())), $this->get_version()['note']],
                $text
            );
        }
        if ($this->is_naming()) {
            $compound = $this->get_compound();
            $values = [s($compound->names[0]), s($compound->formulas[0]), $this->get_version()['note']];
            return str_replace(['{name}', '{formula}', '{note}'], $values, $text);
        }
        $key = $this->get_key();
        $reactants = implode(' + ', $this->get_reactants());
        $products = $key['nr'] ? 'NR' : implode(' + ', array_map(fn($t) => (($t['coef'] ?? 1) > 1 ? $t['coef'] . ' ' : '')
            . $t['formula']['norm'], $key['right']));
        $equation = implode(' + ', array_map(fn($t) => (($t['coef'] ?? 1) > 1 ? $t['coef'] . ' ' : '')
            . $t['formula']['norm'], $key['left'])) . ' → ' . $products;
        return str_replace(
            ['{reactants}', '{products}', '{equation}', '{note}'],
            [s($reactants), s($products), s($equation), $this->get_version()['note']],
            $text
        );
    }

    #[\Override]
    public function format_questiontext($qa) {
        $text = $this->format_text(
            $this->fill_placeholders((string)$this->questiontext),
            $this->questiontextformat,
            $qa,
            'question',
            'questiontext',
            $this->id
        );
        return html_writer::nonempty_tag('div', $text, ['class' => 'clearfix']);
    }

    #[\Override]
    public function format_generalfeedback($qa) {
        $text = $this->format_text(
            $this->fill_placeholders((string)$this->generalfeedback),
            $this->generalfeedbackformat,
            $qa,
            'question',
            'generalfeedback',
            $this->id
        );
        return html_writer::nonempty_tag('div', $text, ['class' => 'clearfix']);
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
