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
 * Test helpers for the Chemistry answer question type.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Test helper: a neutralization (balanced), a single replacement (products only) and a no-reaction question.
 *
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_chemanswer_test_helper extends question_test_helper {
    /** @var array name => [question text, key, balance] */
    const EXAMPLES = [
        'neutralization' => ['Predict the products and balance the neutralization reaction.',
            'H2SO4 + Ca(OH)2 → CaSO4 + 2 H2O', 1],
        'singlereplacement' => ['Predict the products. You do not have to balance the equation.',
            'Zn + CuSO4 → ZnSO4 + Cu', 0],
        'coefficients' => ['Balance the equation.', "2 C2H6 + 7 O2 → 4 CO2 + 6 H2O\nN2 + 3 H2 → 2 NH3", 2],
        'toformula' => ['Write the formula.', "BaBr2 = barium bromide | Ba^2+ and Br^-\nFeCl3 = iron(III) chloride", 3],
        'toname' => ['Write the name.', 'FeCl3 = iron(III) chloride', 4],
        'molecular' => ['The empirical formula is {empirical} and the molar mass is {molarmass} g/mol.',
            "C4H8O2 = empirical C2H4O, 88 g/mol | times 2\nC2H4Cl2 = 24.27% C, 4.07% H, 71.65% Cl, 98.96 g/mol", 6],
        'configuration' => ['Write the configuration of {element} ({symbol}).', "Al | 13 electrons\nZn", 7],
        'dissociation' => ['Write the ions of {compound}.', "CaCl2 → Ca^2+ + 2 Cl^- | twice\nNaCl → Na^+ + Cl^-", 11],
        'netionic' => ['Solutions of {given} are mixed.',
            "Ag^+ + Cl^- → AgCl = AgNO3 and NaCl | AgCl is a solid\nH^+ + OH^- → H2O = HCl and NaOH", 12],
        'conjugate' => ['Write the conjugate base of {given}.', "H2PO4^- → HPO4^2- | one H+ less\nHF → F^-", 13],
        'noreaction' => ['Predict the products. If there is no reaction, type NR.', 'Ag + HCl → NR', 0],
        'versions' => ['Predict the products of {reactants} and balance the equation.',
            "HCl + NaOH → NaCl + H2O | one H+ and one OH-\n# a comment line\nH2SO4 + 2 KOH → K2SO4 + 2 H2O | two H+\n"
            . "2 HNO3 + Ca(OH)2 → Ca(NO3)2 + 2 H2O | two OH-", 1],
    ];

    #[\Override]
    public function get_test_questions() {
        return array_keys(self::EXAMPLES);
    }

    /**
     * Makes a question object.
     *
     * @param string $which a name from EXAMPLES
     * @return qtype_chemanswer_question
     */
    protected function make(string $which): qtype_chemanswer_question {
        question_bank::load_question_definition_classes('chemanswer');
        [$text, $key, $balance] = self::EXAMPLES[$which];
        $q = new qtype_chemanswer_question();
        test_question_maker::initialise_a_question($q);
        $q->name = 'Chemistry answer ' . $which;
        $q->questiontext = $text;
        $q->generalfeedback = 'Balanced: {equation} ({note})';
        $q->keyequation = $key;
        $q->balance = $balance;
        $q->speciesweight = 0.5;
        $q->notlowestcredit = 0.5;
        $q->showhints = 1;
        test_question_maker::set_standard_combined_feedback_fields($q);
        $q->qtype = question_bank::get_qtype('chemanswer');
        return $q;
    }

    /**
     * The neutralization question object.
     *
     * @return qtype_chemanswer_question
     */
    public function make_chemanswer_question_neutralization() {
        return $this->make('neutralization');
    }

    /**
     * The single replacement question object.
     *
     * @return qtype_chemanswer_question
     */
    public function make_chemanswer_question_singlereplacement() {
        return $this->make('singlereplacement');
    }

    /**
     * The no-reaction question object.
     *
     * @return qtype_chemanswer_question
     */
    public function make_chemanswer_question_noreaction() {
        return $this->make('noreaction');
    }

    /**
     * A question where only the coefficients are typed.
     *
     * @return qtype_chemanswer_question
     */
    public function make_chemanswer_question_coefficients() {
        return $this->make('coefficients');
    }

    /**
     * A question where the formula is typed for a name.
     *
     * @return qtype_chemanswer_question
     */
    public function make_chemanswer_question_toformula() {
        return $this->make('toformula');
    }

    /**
     * A question where the name is typed for a formula.
     *
     * @return qtype_chemanswer_question
     */
    public function make_chemanswer_question_toname() {
        return $this->make('toname');
    }

    /**
     * A molecular formula found from data.
     *
     * @return qtype_chemanswer_question
     */
    public function make_chemanswer_question_molecular() {
        return $this->make('molecular');
    }

    /**
     * An electron configuration.
     *
     * @return qtype_chemanswer_question
     */
    public function make_chemanswer_question_configuration() {
        return $this->make('configuration');
    }

    /**
     * The ions of a dissolving compound.
     *
     * @return qtype_chemanswer_question
     */
    public function make_chemanswer_question_dissociation() {
        return $this->make('dissociation');
    }

    /**
     * A net ionic equation.
     *
     * @return qtype_chemanswer_question
     */
    public function make_chemanswer_question_netionic() {
        return $this->make('netionic');
    }

    /**
     * A conjugate base.
     *
     * @return qtype_chemanswer_question
     */
    public function make_chemanswer_question_conjugate() {
        return $this->make('conjugate');
    }

    /**
     * The question with three versions.
     *
     * @return qtype_chemanswer_question
     */
    public function make_chemanswer_question_versions() {
        return $this->make('versions');
    }

    /**
     * Form data for the question with three versions.
     *
     * @return stdClass
     */
    public function get_chemanswer_question_form_data_versions() {
        return $this->form('versions');
    }

    /**
     * Form data for saving a question.
     *
     * @param string $which a name from EXAMPLES
     * @return stdClass
     */
    protected function form(string $which): stdClass {
        [$text, $key, $balance] = self::EXAMPLES[$which];
        $form = new stdClass();
        $form->name = 'Chemistry answer ' . $which;
        $form->questiontext = ['text' => $text, 'format' => FORMAT_HTML];
        $form->defaultmark = 1.0;
        $form->generalfeedback = ['text' => 'Balanced: {equation} ({note})', 'format' => FORMAT_HTML];
        $form->keyequation = $key;
        $form->balance = $balance;
        $form->speciesweight = '0.5';
        $form->notlowestcredit = '0.5';
        $form->showhints = 1;
        test_question_maker::set_standard_combined_feedback_form_data($form);
        $form->penalty = '0.3333333';
        $form->hint = [['text' => 'Count the atoms of each element on both sides.', 'format' => FORMAT_HTML]];
        $form->status = \core_question\local\bank\question_version_status::QUESTION_STATUS_READY;
        return $form;
    }

    /**
     * Form data for the neutralization question.
     *
     * @return stdClass
     */
    public function get_chemanswer_question_form_data_neutralization() {
        return $this->form('neutralization');
    }

    /**
     * Form data for the single replacement question.
     *
     * @return stdClass
     */
    public function get_chemanswer_question_form_data_singlereplacement() {
        return $this->form('singlereplacement');
    }

    /**
     * Form data for the no-reaction question.
     *
     * @return stdClass
     */
    public function get_chemanswer_question_form_data_noreaction() {
        return $this->form('noreaction');
    }

    /**
     * Form data for the coefficients-only question.
     *
     * @return stdClass
     */
    public function get_chemanswer_question_form_data_coefficients() {
        return $this->form('coefficients');
    }

    /**
     * Form data: a question where the formula is typed for a name.
     *
     * @return stdClass
     */
    public function get_chemanswer_question_form_data_toformula() {
        return $this->form('toformula');
    }

    /**
     * Form data: a question where the name is typed for a formula.
     *
     * @return stdClass
     */
    public function get_chemanswer_question_form_data_toname() {
        return $this->form('toname');
    }

    /**
     * Form data: a molecular formula found from data.
     *
     * @return stdClass
     */
    public function get_chemanswer_question_form_data_molecular() {
        return $this->form('molecular');
    }

    /**
     * Form data: an electron configuration.
     *
     * @return stdClass
     */
    public function get_chemanswer_question_form_data_configuration() {
        return $this->form('configuration');
    }

    /**
     * Form data: the ions of a dissolving compound.
     *
     * @return stdClass
     */
    public function get_chemanswer_question_form_data_dissociation() {
        return $this->form('dissociation');
    }

    /**
     * Form data: a net ionic equation.
     *
     * @return stdClass
     */
    public function get_chemanswer_question_form_data_netionic() {
        return $this->form('netionic');
    }
}
