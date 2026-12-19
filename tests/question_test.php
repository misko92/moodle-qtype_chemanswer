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

namespace qtype_chemanswer;

use question_state;
use test_question_maker;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');

/**
 * Unit tests for the Chemistry answer question definition class.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_chemanswer_question::class)]
final class question_test extends \advanced_testcase {
    /**
     * Responses to the neutralization H2SO4 + Ca(OH)2 → CaSO4 + 2 H2O and their marks.
     *
     * @return array
     */
    public static function neutralization_provider(): array {
        return [
            'right, any order, blanks are 1' => [['r0' => '', 'r1' => '', 'products' => '2 H2O + CaSO4'], 1.0],
            'right, 1 typed, no spaces' => [['r0' => '1', 'r1' => '1', 'products' => 'CaSO4+2H2O'], 1.0],
            'products right, not balanced' => [['r0' => '', 'r1' => '', 'products' => 'CaSO4 + H2O'], 0.5],
            'balanced, not lowest terms' => [['r0' => '2', 'r1' => '2', 'products' => '2 CaSO4 + 4 H2O'], 0.75],
            'one product missing' => [['r0' => '', 'r1' => '', 'products' => 'CaSO4'], 0.25],
            'water typed twice' => [['r0' => '', 'r1' => '', 'products' => 'H2O + H2O'], 0.25],
            'nothing right' => [['r0' => '', 'r1' => '', 'products' => 'CaO + SO3'], 0.0],
        ];
    }

    /**
     * Grading of the neutralization.
     *
     * @param array $response
     * @param float $fraction
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('neutralization_provider')]
    public function test_grade_neutralization(array $response, float $fraction): void {
        $q = test_question_maker::make_question('chemanswer', 'neutralization');
        [$got, $state] = $q->grade_response($response);
        $this->assertEqualsWithDelta($fraction, $got, 1e-6);
        $this->assertEquals(question_state::graded_state_for_fraction($fraction), $state);
    }

    public function test_feedback_codes(): void {
        $q = test_question_maker::make_question('chemanswer', 'neutralization');
        $codes = array_column($q->grade_details(['products' => 'CaSO4 + H2O'])['codes'], 'code');
        $this->assertContains('not_balanced', $codes);
        $codes = array_column($q->grade_details(['r0' => '2', 'r1' => '2', 'products' => '2 CaSO4 + 4 H2O'])['codes'], 'code');
        $this->assertContains('not_lowest_terms', $codes);
    }

    public function test_products_only(): void {
        $q = test_question_maker::make_question('chemanswer', 'singlereplacement');
        $this->assertFalse($q->has_reactant_boxes());
        $this->assertEquals(['products' => PARAM_RAW_TRIMMED], $q->get_expected_data());
        $this->assertEqualsWithDelta(1.0, $q->grade_response(['products' => 'Cu + ZnSO4'])[0], 1e-6);
        $this->assertEqualsWithDelta(1.0, $q->grade_response(['products' => '2 ZnSO4 + Cu'])[0], 1e-6);
        $this->assertEqualsWithDelta(0.5, $q->grade_response(['products' => 'ZnSO4'])[0], 1e-6);
        $this->assertEqualsWithDelta(0.0, $q->grade_response(['products' => 'NR'])[0], 1e-6);
    }

    public function test_coefficients_only(): void {
        $q = test_question_maker::make_question('chemanswer', 'coefficients');
        $this->assertTrue($q->is_coefficients_only());
        $this->assertEqualsCanonicalizing(['r0', 'r1', 'p0', 'p1'], array_keys($q->get_expected_data()));
        $right = $q->get_correct_response();
        $this->assertEquals(['r0' => '2', 'r1' => '7', 'p0' => '4', 'p1' => '6'], $right);
        $this->assertEqualsWithDelta(1.0, $q->grade_response($right)[0], 1e-6);
        $double = ['r0' => '4', 'r1' => '14', 'p0' => '8', 'p1' => '12'];
        $this->assertEqualsWithDelta(0.5, $q->grade_response($double)[0], 1e-6);
        $this->assertEqualsWithDelta(0.0, $q->grade_response(['r0' => '2', 'r1' => '7', 'p0' => '4'])[0], 1e-6);
        $this->assertEquals('invalid_coefficient', $q->grade_details(['r0' => '2', 'p1' => 'x'])['codes'][0]['code']);
        $this->assertFalse($q->is_complete_response(['r0' => '', 'r1' => ' ', 'p0' => '', 'p1' => '']));
        $this->assertNotEmpty($q->get_validation_error([]));
        $this->assertTrue($q->is_complete_response(['p1' => '6']));
        $this->assertEquals('2 C2H6 + 7 O2 → 4 CO2 + 6 H2O', $q->get_right_answer_summary());

        // Blank and a typed 1 are the same.
        $q->start_attempt(new \question_attempt_step(), 2);
        $this->assertEqualsWithDelta(1.0, $q->grade_response(['r0' => '', 'r1' => '3', 'p0' => '2'])[0], 1e-6);
        $this->assertEqualsWithDelta(1.0, $q->grade_response(['r0' => '1', 'r1' => '3', 'p0' => '2'])[0], 1e-6);
        $this->assertEquals('N2 + 3 H2 → 2 NH3', $q->get_right_answer_summary());
    }

    public function test_naming_both_ways(): void {
        $q = test_question_maker::make_question('chemanswer', 'toformula');
        $q->generalfeedback = '{name} is {formula} {note}';
        $this->assertEquals(['answer'], array_keys($q->get_expected_data()));
        $this->assertEquals(['answer' => 'BaBr2'], $q->get_correct_response());
        $this->assertEquals('barium bromide: BaBr2', $q->get_right_answer_summary());
        $this->assertEqualsWithDelta(1.0, $q->grade_response(['answer' => 'BaBr2'])[0], 1e-6);
        $this->assertEquals('formula_charges', $q->grade_details(['answer' => 'BaBr'])['codes'][0]['code']);
        $this->assertFalse($q->is_complete_response(['answer' => ' ']));
        $this->assertNotEmpty($q->get_validation_error([]));
        $q->start_attempt(new \question_attempt_step(), 2);
        $this->assertEquals(['answer' => 'FeCl3'], $q->get_correct_response());

        $q = test_question_maker::make_question('chemanswer', 'toname');
        $this->assertEquals(['answer' => 'iron(III) chloride'], $q->get_correct_response());
        $this->assertEquals('FeCl3: iron(III) chloride', $q->get_right_answer_summary());
        $this->assertEqualsWithDelta(1.0, $q->grade_response(['answer' => 'Iron (III) chloride'])[0], 1e-6);
        $this->assertEquals('name_needs_roman', $q->grade_details(['answer' => 'iron chloride'])['codes'][0]['code']);
    }

    public function test_molecular_formula(): void {
        $q = test_question_maker::make_question('chemanswer', 'molecular');
        $this->assertEquals(
            'The empirical formula is C2H4O and the molar mass is 88 g/mol.',
            $q->fill_placeholders($q->questiontext)
        );
        $this->assertEquals('C4H8O2 times 2', $q->fill_placeholders('{formula} {note}'));
        $this->assertEquals(['answer'], array_keys($q->get_expected_data()));
        $this->assertEquals(['answer' => 'C4H8O2'], $q->get_correct_response());
        $this->assertEquals('C4H8O2', $q->get_right_answer_summary());
        $this->assertEqualsWithDelta(1.0, $q->grade_response(['answer' => 'O2H8C4'])[0], 1e-6);
        $this->assertEquals('data_is_empirical', $q->grade_details(['answer' => 'C2H4O'])['codes'][0]['code']);
        $q->start_attempt(new \question_attempt_step(), 2);
        $this->assertEquals('24.27% C, 4.07% H, 71.65% Cl', $q->fill_placeholders('{percents}'));
        $this->assertEquals(['answer' => 'C2H4Cl2'], $q->get_correct_response());
    }

    public function test_electron_configuration(): void {
        $q = test_question_maker::make_question('chemanswer', 'configuration');
        $this->assertEquals('Write the configuration of aluminum (Al).', $q->fill_placeholders($q->questiontext));
        $this->assertEquals('1s^2 2s^2 2p^6 3s^2 3p^1: 13 electrons', $q->fill_placeholders('{configuration}: {note}'));
        $this->assertEquals(['answer'], array_keys($q->get_expected_data()));
        $this->assertEquals(['answer' => '1s2 2s2 2p6 3s2 3p1'], $q->get_correct_response());
        $this->assertEquals('Al: 1s2 2s2 2p6 3s2 3p1', $q->get_right_answer_summary());
        $this->assertEqualsWithDelta(1.0, $q->grade_response(['answer' => '1s22s22p63s23p1'])[0], 1e-6);
        $this->assertEquals('config_total', $q->grade_details(['answer' => '1s2 2s2 2p6 3s2'])['codes'][0]['code']);
        $q->balance = \qtype_chemanswer_question::NOBLE_GAS;
        $q->start_attempt(new \question_attempt_step(), 2);
        $this->assertEquals(['answer' => '[Ar] 4s2 3d10'], $q->get_correct_response());
        $this->assertEqualsWithDelta(1.0, $q->grade_response(['answer' => '[Ar] 3d10 4s2'])[0], 1e-6);
        $q->balance = \qtype_chemanswer_question::LAST_SUBLEVEL;
        $this->assertEquals(['answer' => '3d10'], $q->get_correct_response());
        $q->balance = \qtype_chemanswer_question::ELEMENT;
        $this->assertEquals(['answer' => 'Zn'], $q->get_correct_response());
        $this->assertEquals('1s2 2s2 2p6 3s2 3p6 4s2 3d10: Zn', $q->get_right_answer_summary());
        $this->assertEqualsWithDelta(1.0, $q->grade_response(['answer' => 'zinc'])[0], 1e-6);
    }

    public function test_dissociation(): void {
        $q = test_question_maker::make_question('chemanswer', 'dissociation');
        $this->assertEquals('Write the ions of CaCl2.', $q->fill_placeholders($q->questiontext));
        $this->assertEquals('Ca^2+ + 2 Cl^-: twice', $q->fill_placeholders('{ions}: {note}'));
        $this->assertEquals(['answer'], array_keys($q->get_expected_data()));
        $this->assertEquals(['answer' => 'Ca^2+ + 2 Cl^-'], $q->get_correct_response());
        $this->assertEquals('CaCl2 → Ca^2+ + 2 Cl^-', $q->get_right_answer_summary());
        $this->assertEqualsWithDelta(1.0, $q->grade_response(['answer' => 'Ca^2+ + 2Cl^-'])[0], 1e-6);
        $this->assertTrue($q->is_complete_response(['answer' => 'Ca^2+ + 2Cl^-']));
        $this->assertFalse($q->is_complete_response(['answer' => 'Ca2+ + 2Cl-']));
        $this->assertTrue($q->is_gradable_response(['answer' => 'Ca2+ + 2Cl-']));
        $this->assertStringContainsString('caret', $q->get_validation_error(['answer' => 'Ca2+ + 2Cl-']));
        $this->assertFalse($q->is_gradable_response(['answer' => ' ']));
        $this->assertEqualsWithDelta(0.5, $q->grade_response(['answer' => 'Ca^2+ + Cl^-'])[0], 1e-6);
    }

    public function test_conjugate(): void {
        $q = test_question_maker::make_question('chemanswer', 'conjugate');
        $this->assertEquals('Write the conjugate base of H2PO4^-.', $q->fill_placeholders($q->questiontext));
        $this->assertEquals('HPO4^2-: one H+ less', $q->fill_placeholders('{conjugate}: {note}'));
        $this->assertEquals(['answer' => 'HPO4^2-'], $q->get_correct_response());
        $this->assertEqualsWithDelta(1.0, $q->grade_response($q->get_correct_response())[0], 1e-6);
        $this->assertEquals('H2PO4^-: HPO4^2-', $q->get_right_answer_summary());
        $this->assertFalse($q->is_complete_response(['answer' => 'HPO42-']));
    }

    public function test_net_ionic_equation(): void {
        $q = test_question_maker::make_question('chemanswer', 'netionic');
        $this->assertEquals('Solutions of AgNO3 and NaCl are mixed.', $q->fill_placeholders($q->questiontext));
        $this->assertEquals('Ag^+ + Cl^- → AgCl: AgCl is a solid', $q->fill_placeholders('{equation}: {note}'));
        $this->assertEquals(['answer' => 'Ag^+ + Cl^- → AgCl'], $q->get_correct_response());
        $this->assertEqualsWithDelta(1.0, $q->grade_response($q->get_correct_response())[0], 1e-6);
        $this->assertTrue($q->is_complete_response(['answer' => 'Ag^+ + Cl^- -> AgCl']));
        $this->assertFalse($q->is_complete_response(['answer' => 'Ag^+ + Cl^-']));
        $this->assertTrue($q->is_gradable_response(['answer' => 'Ag^+ + Cl^-']));
        $this->assertStringContainsString('->', $q->get_validation_error(['answer' => 'Ag^+ + Cl^-']));
    }

    public function test_no_reaction(): void {
        $q = test_question_maker::make_question('chemanswer', 'noreaction');
        $this->assertEqualsWithDelta(1.0, $q->grade_response(['products' => 'nr'])[0], 1e-6);
        $this->assertEqualsWithDelta(0.0, $q->grade_response(['products' => 'AgCl + H2'])[0], 1e-6);
        $this->assertEquals(['products' => 'NR'], $q->get_correct_response());
    }

    public function test_correct_response_and_summary(): void {
        $q = test_question_maker::make_question('chemanswer', 'neutralization');
        $right = $q->get_correct_response();
        $this->assertEquals(['r0' => '1', 'r1' => '1', 'products' => 'CaSO4 + 2 H2O'], $right);
        $this->assertEqualsWithDelta(1.0, $q->grade_response($right)[0], 1e-6);
        $this->assertEquals('1 H2SO4 + 1 Ca(OH)2 → CaSO4 + 2 H2O', $q->summarise_response($right));
        $this->assertEquals('H2SO4 + Ca(OH)2 → CaSO4', $q->summarise_response(['products' => 'CaSO4']));
        $this->assertNull($q->summarise_response(['r0' => '2']));
        $this->assertEquals('H2SO4 + Ca(OH)2 → CaSO4 + 2 H2O', $q->get_right_answer_summary());
    }

    public function test_completeness_and_same_response(): void {
        $q = test_question_maker::make_question('chemanswer', 'neutralization');
        $this->assertFalse($q->is_complete_response(['r0' => '1', 'products' => ' ']));
        $this->assertTrue($q->is_complete_response(['products' => 'CaSO4']));
        $this->assertNotEmpty($q->get_validation_error([]));
        $this->assertTrue($q->is_same_response(['products' => 'CaSO4'], ['products' => 'CaSO4', 'r0' => '']));
        $this->assertFalse($q->is_same_response(['products' => 'CaSO4'], ['products' => 'CaSO4', 'r0' => '2']));
    }

    public function test_classify_response(): void {
        $q = test_question_maker::make_question('chemanswer', 'neutralization');
        $c = $q->classify_response(['products' => 'CaSO4 + H2O']);
        $this->assertEquals('partial', $c[$q->id]->responseclassid);
        $this->assertEqualsWithDelta(0.5, $c[$q->id]->fraction, 1e-6);
    }

    public function test_versions(): void {
        $q = test_question_maker::make_question('chemanswer', 'versions');
        $this->assertEquals(3, $q->get_num_variants());
        $q->start_attempt(new \question_attempt_step(), 2);
        $this->assertEquals(['H2SO4', 'KOH'], $q->get_reactants());
        $this->assertEqualsWithDelta(1.0, $q->grade_response(['r0' => '', 'r1' => '2', 'products' => '2 H2O + K2SO4'])[0], 1e-6);
        $this->assertEqualsWithDelta(0.25, $q->grade_response(['products' => 'NaCl + H2O'])[0], 1e-6); // H2O is right.
        $this->assertEquals(
            'Predict the products of H2SO4 + KOH and balance the equation.',
            $q->fill_placeholders($q->questiontext)
        );
        $this->assertEquals('Balanced: H2SO4 + 2 KOH → K2SO4 + 2 H2O (two H+)', $q->fill_placeholders($q->generalfeedback));

        // A reloaded attempt keeps its version.
        $q2 = test_question_maker::make_question('chemanswer', 'versions');
        $q2->apply_attempt_state(new \question_attempt_step(['_version' => 3]));
        $this->assertEquals(['HNO3', 'Ca(OH)2'], $q2->get_reactants());
        $this->assertEquals(['r0' => '2', 'r1' => '1', 'products' => 'Ca(NO3)2 + 2 H2O'], $q2->get_correct_response());
    }

    /**
     * Two accepted equations: either one gets full marks, the first is shown as the right answer.
     */
    public function test_accepted_alternative(): void {
        $key = 'Fe + CuCl2 → FeCl2 + Cu or 2 Fe + 3 CuCl2 → 2 FeCl3 + 3 Cu';
        $g = new local\grader($key, ['balance' => true]);
        $this->assertSame([], $g->key_problems());
        $this->assertEquals(1.0, $g->grade(['reactants' => ['', ''], 'products' => 'Cu + FeCl2'])['fraction']);
        $this->assertEquals(1.0, $g->grade(['reactants' => ['2', '3'], 'products' => '2 FeCl3 + 3 Cu'])['fraction']);
        $this->assertEquals(0.5, $g->grade(['reactants' => ['', ''], 'products' => 'FeCl3 + Cu'])['fraction']);
        $this->assertEquals(0.25, $g->grade(['reactants' => ['', ''], 'products' => 'FeCl4 + Cu'])['fraction']);
        $bad = new local\grader('Fe + CuCl2 → FeCl2 + Cu or Zn + CuCl2 → ZnCl2 + Cu', ['balance' => true]);
        $this->assertSame('key_other_reactants', $bad->key_problems()[0]['code']);
        $nr = new local\grader('Ag + HCl → NR', ['balance' => false]);
        $this->assertEquals(1.0, $nr->grade(['products' => 'N/R'])['fraction']);
    }
}
