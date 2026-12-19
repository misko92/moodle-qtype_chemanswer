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

use qformat_xml;
use question_bank;
use test_question_maker;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

/**
 * Unit tests for the Chemistry answer question type class: saving, loading, XML export and import.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_chemanswer::class)]
final class question_type_test extends \advanced_testcase {
    public function test_name_and_guess_score(): void {
        $qtype = question_bank::get_qtype('chemanswer');
        $this->assertEquals('chemanswer', $qtype->name());
        $this->assertEquals(0, $qtype->get_random_guess_score(new \stdClass()));
    }

    public function test_save_load_and_xml_round_trip(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category([]);
        $saved = $generator->create_question('chemanswer', 'neutralization', ['category' => $category->id]);
        $data = question_bank::load_question_data($saved->id);
        $this->assertEquals('H2SO4 + Ca(OH)2 → CaSO4 + 2 H2O', $data->options->keyequation);
        $this->assertEquals(1, $data->options->balance);

        $format = new qformat_xml();
        $xml = $format->writequestion($data);
        $this->assertStringContainsString('<keyequation>H2SO4 + Ca(OH)2 → CaSO4 + 2 H2O</keyequation>', $xml);

        $parsed = (new \core\xml_parser())->parse($xml);
        $imported = $format->try_importing_using_qtypes($parsed['question'], null, null, 'chemanswer');
        $this->assertEquals('chemanswer', $imported->qtype);
        $this->assertEquals('H2SO4 + Ca(OH)2 → CaSO4 + 2 H2O', $imported->keyequation);
        $this->assertEquals(1, $imported->balance);
        $this->assertEqualsWithDelta(0.5, $imported->speciesweight, 1e-9);
        $this->assertEquals($data->options->correctfeedback, $imported->correctfeedback['text']);
        $this->assertCount(1, $imported->hint);
    }

    public function test_question_saves_and_grades(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category([]);
        $saved = $generator->create_question('chemanswer', 'singlereplacement', ['category' => $category->id]);
        $q = question_bank::load_question($saved->id);
        $this->assertEqualsWithDelta(1.0, $q->grade_response(['products' => 'Cu + ZnSO4'])[0], 1e-6);
        // The coefficients-only setting is kept.
        $saved = $generator->create_question('chemanswer', 'coefficients', ['category' => $category->id]);
        $q = question_bank::load_question($saved->id);
        $this->assertTrue($q->is_coefficients_only());
        $this->assertEqualsWithDelta(1.0, $q->grade_response($q->get_correct_response())[0], 1e-6);
    }
}
