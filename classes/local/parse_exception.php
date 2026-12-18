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
 * Something typed that is not a formula. $code says why: empty, syntax, element, case, brackets, charge, coefficient, arrow.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class parse_exception extends \Exception {
    /** @var string Why it could not be read. */
    public string $errorcode;
    /** @var string What was typed. */
    public string $input;
    /** @var string|null The part at fault, e.g. an unknown symbol. */
    public ?string $detail;

    /**
     * Constructor.
     *
     * @param string $code
     * @param string $input
     * @param string|null $detail
     */
    public function __construct(string $code, string $input, ?string $detail = null) {
        $this->errorcode = $code;
        $this->input = $input;
        $this->detail = $detail;
        parent::__construct("$code: $input" . ($detail !== null ? " ($detail)" : ''));
    }
}
