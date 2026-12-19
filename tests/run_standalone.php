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
 * Plain-PHP tests for the parser and grader (no Moodle needed): php tests/run_standalone.php
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalGlobalState
require_once(__DIR__ . '/../classes/local/parse_exception.php');
require_once(__DIR__ . '/../classes/local/parser.php');
require_once(__DIR__ . '/../classes/local/grader.php');
require_once(__DIR__ . '/../classes/local/namer.php');
require_once(__DIR__ . '/../classes/local/composition.php');
require_once(__DIR__ . '/../classes/local/configuration.php');
require_once(__DIR__ . '/../classes/local/dissociation.php');
require_once(__DIR__ . '/../classes/local/ion_reader.php');
require_once(__DIR__ . '/../classes/local/net_ionic.php');
require_once(__DIR__ . '/../classes/local/conjugate.php');

use qtype_chemanswer\local\parser;
use qtype_chemanswer\local\grader;
use qtype_chemanswer\local\namer;
use qtype_chemanswer\local\composition;
use qtype_chemanswer\local\configuration;
use qtype_chemanswer\local\conjugate;
use qtype_chemanswer\local\dissociation;
use qtype_chemanswer\local\net_ionic;
use qtype_chemanswer\local\parse_exception;

$pass = 0;
$fail = 0;
$check = function (string $name, $got, $want) use (&$pass, &$fail) {
    if ($got === $want) {
        $pass++;
        echo "PASS $name\n";
    } else {
        $fail++;
        echo "FAIL $name\n   got:  " . json_encode($got) . "\n   want: " . json_encode($want) . "\n";
    }
};
$err = function (callable $f) {
    try {
        $f();
        return 'no error';
    } catch (parse_exception $e) {
        return $e->errorcode;
    }
};
$codes = fn($r) => array_column($r['codes'], 'code');

// Formulas.
$check('Ca(OH)2 atoms', parser::formula('Ca(OH)2')['atoms'], ['Ca' => 1, 'O' => 2, 'H' => 2]);
$check('Al2(SO4)3 atoms', parser::formula('Al2(SO4)3')['atoms'], ['Al' => 2, 'S' => 3, 'O' => 12]);
$check('(NH4)3PO4 atoms', parser::formula('(NH4)3PO4')['atoms'], ['N' => 3, 'H' => 12, 'P' => 1, 'O' => 4]);
$check('Mn^2+ charge', parser::formula('Mn^2+')['charge'], 2);
$check('SO4^2- charge', parser::formula('SO4^2-')['charge'], -2);
$check('Na^+ charge', parser::formula('Na^+')['charge'], 1);
$check('Cl^- charge', parser::formula('Cl^-')['charge'], -1);
$check('old style ^+2 charge', parser::formula('Ca^+2')['charge'], 2);
$check('norm of ^+2 is ^2+', parser::formula('Ca^+2')['norm'], 'Ca^2+');
$check('Co is cobalt', parser::formula('Co')['atoms'], ['Co' => 1]);
$check('CO is carbon monoxide', parser::formula('CO')['atoms'], ['C' => 1, 'O' => 1]);
$check('co does not parse (case)', $err(fn() => parser::formula('co')), 'case');
$check('h2o does not parse (case)', $err(fn() => parser::formula('h2o')), 'case');
$check('Xx unknown element', $err(fn() => parser::formula('Xx2')), 'element');
$check('unclosed bracket', $err(fn() => parser::formula('Ca(OH2')), 'brackets');
$check('unicode subscripts', parser::formula('H₂SO₄')['norm'], 'H2SO4');
$check('hydrate', parser::formula('CuSO4·5H2O')['atoms'], ['Cu' => 1, 'S' => 1, 'O' => 9, 'H' => 10]);
$check('spaces inside ignored', parser::formula('Ca (OH) 2')['norm'], 'Ca(OH)2');

// Terms and sides.
$check('2 H2O coef', parser::term('2 H2O')['coef'], 2);
$check('2H2O coef', parser::term('2H2O')['coef'], 2);
$check('H2O no coef', parser::term('H2O')['coef'], null);
$check('1 H2O same formula as H2O', parser::term('1 H2O')['formula']['norm'], parser::term('H2O')['formula']['norm']);
$check('side split', parser::split_side('CaSO4 + 2 H2O'), ['CaSO4', '2 H2O']);
$check('side split, no spaces', parser::split_side('Na+Cl2'), ['Na', 'Cl2']);
$check('side split keeps charges', parser::split_side('Na^+ + Cl^-'), ['Na^+', 'Cl^-']);
$check('side split keeps 2+', parser::split_side('Ca^2+ + 2 Cl^-'), ['Ca^2+', '2 Cl^-']);
$eq = parser::equation('H2SO4 + Ca(OH)2 -> CaSO4 + 2 H2O');
$check('equation with ->', count($eq['left']) . '/' . count($eq['right']), '2/2');
$check('equation with →', count(parser::equation('2 H2 + O2 → 2 H2O')['right']), 1);
$check('no arrow', $err(fn() => parser::equation('H2 + O2')), 'arrow');

// Neutralization, balanced: products in any order.
$g = new grader('H2SO4 + Ca(OH)2 → CaSO4 + 2 H2O');
$check('key is fine', $g->key_problems(), []);
$r = $g->grade(['reactants' => ['1', '1'], 'products' => ['1 CaSO4', '2 H2O']]);
$check('right, salt first', $r['fraction'], 1.0);
$r = $g->grade(['reactants' => ['1', '1'], 'products' => ['2 H2O', 'CaSO4']]);
$check('right, water first, blank 1', $r['fraction'], 1.0);
$r = $g->grade(['reactants' => ['', ''], 'products' => 'CaSO4 + 2 H2O']);
$check('right, typed as one side', $r['fraction'], 1.0);
$r = $g->grade(['reactants' => ['1', '1'], 'products' => ['H2O', 'H2O']]);
$check('water twice: not full marks', $r['fraction'] < 1, true);
$check('water twice: duplicate code', in_array('duplicate', $codes($r)), true);
$r = $g->grade(['reactants' => ['2', '2'], 'products' => ['2 CaSO4', '4 H2O']]);
$check('not lowest terms: partial', $r['fraction'], 0.75);
$check('not lowest terms: code', $codes($r), ['not_lowest_terms']);
$r = $g->grade(['reactants' => ['1', '1'], 'products' => ['CaSO4', 'H2O']]);
$check('not balanced: species credit only', $r['fraction'], 0.5);
$check('not balanced: code', $codes($r), ['not_balanced']);
$check('not balanced: H and O counts', $r['codes'][0]['a']['off'], ['H' => [4, 2], 'O' => [6, 5]]);
$r = $g->grade(['reactants' => ['1', '1'], 'products' => ['CaS', '2 H2O']]);
$check('wrong salt: half species, no coefficient mark', $r['fraction'], 0.25);
$check('wrong salt: codes', $codes($r), ['wrong_species', 'missing_species']);
$r = $g->grade(['reactants' => ['1', '1'], 'products' => ['CaSO4']]);
$check('missing water', $codes($r), ['missing_species']);
$check('missing water: fraction', $r['fraction'], 0.25);
$r = $g->grade(['reactants' => ['1', '1'], 'products' => ['CaSO4', '2 H2O', 'O2']]);
$check('extra product', in_array('extra_species', $codes($r)), true);

// Feedback hints.
$g2 = new grader('2 HCl + Ca(OH)2 → CaCl2 + 2 H2O');
$r = $g2->grade(['reactants' => ['2', '1'], 'products' => ['CaCl', '2 H2O']]);
$check('CaCl: charges do not add to zero', $codes($r), ['charge_not_neutral', 'missing_species']);
$check('CaCl: net charge +1', $r['codes'][0]['a']['charge'], 1);
$g3 = new grader('HCl + KOH → KCl + H2O');
$r = $g3->grade(['reactants' => ['1', '1'], 'products' => ['KCl', 'h2o']]);
$check('h2o: case hint', in_array('case_error', $codes($r)), true);
$g4 = new grader('2 Co + 3 Cl2 → 2 CoCl3');
$r = $g4->grade(['reactants' => ['2', '3'], 'products' => ['2 COCl3']]);
$check('COCl3 vs CoCl3: case hint', in_array('case_error', $codes($r)), true);
$g5 = new grader('2 HNO3 + Ca(OH)2 → Ca(NO3)2 + 2 H2O', ['balance' => false]);
$r = $g5->grade(['products' => ['CaNO32', 'H2O']]);
$check('CaNO32: missing parentheses', in_array('missing_parentheses', $codes($r)), true);
$g6 = new grader('Cl2 + 2 NaBr → 2 NaCl + Br2', ['balance' => false]);
$r = $g6->grade(['products' => ['NaCl', 'Br']]);
$check('Br alone: diatomic hint', in_array('diatomic_hint', $codes($r)), true);
$check('products only: half right', $r['fraction'], 0.5);
$r = $g6->grade(['products' => ['Br2', 'NaCl']]);
$check('products only, any order', $r['fraction'], 1.0);
$r = $g6->grade(['products' => ['OH2', 'NaCl']]);
$check('same atoms written oddly is still wrong', $r['fraction'], 0.5);

// P and S are single atoms (no P4/S8 in gen chem); diatomics stay diatomic.
$g7 = new grader('Li3P → 3 Li + P');
$check('Li3P key fine', $g7->key_problems(), []);
$r = $g7->grade(['reactants' => ['1'], 'products' => ['P', '3 Li']]);
$check('Li3P → 3 Li + P any order', $r['fraction'], 1.0);
$r = $g7->grade(['reactants' => ['1'], 'products' => ['3 Li', 'P']]);
$check('P has no diatomic hint', in_array('diatomic_hint', $codes($r)), false);
$g8 = new grader('2 NaCl → 2 Na + Cl2');
$r = $g8->grade(['reactants' => ['2'], 'products' => ['2 Na', '2 Cl']]);
$check('2 Cl instead of Cl2: diatomic hint', in_array('diatomic_hint', $codes($r)), true);

// No reaction.
$g9 = new grader('Ag + HCl → NR', ['balance' => false]);
$check('NR right', $g9->grade(['products' => ['NR']])['fraction'], 1.0);
$check('nr lower case right', $g9->grade(['products' => ['nr']])['fraction'], 1.0);
$check('products when NR', $codes($g9->grade(['products' => ['AgCl', 'H2']])), ['should_be_nr']);
$g10 = new grader('Zn + 2 HCl → ZnCl2 + H2', ['balance' => false]);
$check('NR when there is a reaction', $codes($g10->grade(['products' => ['NR']])), ['not_nr']);

// Key checks for the edit form.
$check('unbalanced key', array_column((new grader('H2 + O2 → H2O'))->key_problems(), 'code'), ['key_not_balanced']);
$check('key not lowest', array_column((new grader('2 H2 + 2 Cl2 → 4 HCl'))->key_problems(), 'code'), ['key_not_lowest']);

// Charge balance (net ionic).
$g11 = new grader('Ag^+ + Cl^- → AgCl');
$check('net ionic key fine', $g11->key_problems(), []);
$b = grader::balance(parser::side('Fe^3+ + Cu'), parser::side('Fe^2+ + Cu^2+'));
$check('atoms balance but charge does not', [$b['ok'], $b['charge']], [false, [3, 4]]);

// Ion charges.
$check('Na2SO4 neutral', grader::ionic_charge('Na2SO4'), 0);
$check('Al(OH)2 is +1', grader::ionic_charge('Al(OH)2'), 1);
$check('(NH4)2SO4 neutral', grader::ionic_charge('(NH4)2SO4'), 0);
$check('FeCl2 cannot be told', grader::ionic_charge('FeCl2'), null);
$check('Mg3N2 neutral', grader::ionic_charge('Mg3N2'), 0);

// Naming, both ways: pair, f(ormula) or n(ame), typed, wanted codes (none = right).
$naming = [
    ['BaBr2 = barium bromide', 'f', 'Ba Br2', []], ['BaBr2 = barium bromide', 'f', 'BaBr₂', []],
    ['BaBr2 = barium bromide', 'f', 'babr2', ['case_error']], ['CoS = cobalt(II) sulfide', 'f', 'CO S', ['case_error']],
    ['BaBr2 = barium bromide', 'f', 'BaBr', ['formula_charges']], ['BaBr2 = barium bromide', 'f', 'Ba2Br4', ['formula_simplest']],
    ['BaBr2 = barium bromide', 'f', '2BaBr2', ['formula_coefficient']],
    ['BaBr2 = barium bromide', 'f', 'BaCl2', ['formula_wrong_ion']],
    ['Ba(OH)2 = barium hydroxide', 'f', 'BaOH2', ['missing_parentheses']],
    ['FeCl3 = iron(III) chloride', 'f', 'FeCl2', ['formula_charges']],
    ['Na2O2 = sodium peroxide', 'f', 'NaO', ['formula_wrong_ion']],
    ['K2O2 = potassium peroxide', 'f', 'KO2', ['formula_charges']],
    ['K2SO4 = potassium sulfate', 'f', 'K2SO3', ['formula_wrong_ion']],
    ['Al(ClO2)3 = aluminum chlorite', 'f', 'AlClO23', ['missing_parentheses']],
    ['Cr2(SO4)3 = chromium(III) sulfate', 'f', 'CrSO4', ['formula_charges']],
    ['Al(C2H3O2)3 or Al(CH3COO)3 = aluminum acetate', 'f', 'Al(CH3COO)3', []],
    ['Al(C2H3O2)3 or Al(CH3COO)3 = aluminum acetate', 'f', 'AlCH3COO', ['formula_charges']],
    ['Ca(HCO3)2 = calcium hydrogen carbonate or calcium bicarbonate', 'n', 'calcium bicarbonate', []],
    ['Ca(HCO3)2 = calcium hydrogen carbonate or calcium bicarbonate', 'n', 'calcium bicarbonat', ['name_spelling']],
    ['CaHPO4 = calcium hydrogen phosphate', 'n', 'calcium dihydrogen phosphate', ['name_last_word']],
    ['KClO = potassium hypochlorite', 'n', 'potassium chlorite', ['name_last_word']],
    ['SO4^2- = sulfate', 'f', 'SO4^2-', []],
    ['SO4^2- = sulfate', 'f', 'SO₄²⁻', []], ['NH4^+ = ammonium', 'f', 'NH₄⁺', []], ['NH4^+ = ammonium', 'f', 'NH4^+1', []],
    ['SO4^2- = sulfate', 'f', 'SO4^2', ['ions_sign']],
    ['SO4^2- = sulfate', 'f', 'SO42-', ['ions_caret']],
    ['SO4^2- = sulfate', 'f', 'SO4 2-', ['ions_caret']],
    ['SO4^2- = sulfate', 'f', 'SO4^-2', []],
    ['SO4^2- = sulfate', 'f', 'SO4-2', ['ions_caret']],
    ['SO4^2- = sulfate', 'f', 'SO₄²⁻', []],
    ['SO4^2- = sulfate', 'f', 'SO4', ['ion_charge_missing']],
    ['SO4^2- = sulfate', 'f', 'SO4^-', ['ion_charge_wrong']],
    ['SO4^2- = sulfate', 'f', 'SO3^2-', ['formula_wrong']],
    ['SO4^2- = sulfate', 'f', 'so4^2-', ['case_error']],
    ['NH4^+ = ammonium', 'f', 'NH4+', ['ions_caret']],
    ['NH4^+ = ammonium', 'f', 'NH4^+1', []],
    ['NH4^+ = ammonium', 'f', 'NH4 +', ['ions_caret']],
    ['NH4^+ = ammonium', 'f', 'NH4^1+', []],
    ['C2H3O2^- or CH3COO^- = acetate', 'f', 'CH3COO-', ['ions_caret']],
    ['SO4^2- = sulfate', 'n', 'Sulfate ion', []],
    ['SO4^2- = sulfate', 'n', 'sulfite', ['name_wrong']],
    ['SO4^2- = sulfate', 'n', 'sulfat', ['name_spelling']],
    ['CuSO4·5H2O = copper(II) sulfate pentahydrate', 'f', 'CuSO4.5H2O', []],
    ['CuSO4·5H2O = copper(II) sulfate pentahydrate', 'f', 'CuSO4 5H2O', []],
    ['CuSO4·5H2O = copper(II) sulfate pentahydrate', 'f', 'CuSO4 * 5 H2O', []],
    ['CuSO4·5H2O = copper(II) sulfate pentahydrate', 'f', 'CuSO4•5H2O', []],
    ['CuSO4·5H2O = copper(II) sulfate pentahydrate', 'f', 'CuSO4', ['hydrate_missing']],
    ['CuSO4·5H2O = copper(II) sulfate pentahydrate', 'f', 'CuSO4.4H2O', ['hydrate_water']],
    ['CuSO4·5H2O = copper(II) sulfate pentahydrate', 'f', 'Cu2SO4.5H2O', ['formula_charges']],
    ['NaClO4·H2O = sodium perchlorate monohydrate', 'f', 'NaClO4 H2O', []],
    ['CuSO4·5H2O = copper(II) sulfate pentahydrate', 'n', 'copper(II) sulfate', ['name_hydrate_missing']],
    ['CuSO4·5H2O = copper(II) sulfate pentahydrate', 'n', 'copper(II) sulfate hexahydrate', ['name_hydrate_prefix']],
    ['CuSO4·5H2O = copper(II) sulfate pentahydrate', 'n', 'copper sulfate pentahydrate', ['name_needs_roman']],
    ['Na3PO4·12H2O = sodium phosphate dodecahydrate', 'n', 'sodium phosphate decahydrate', ['name_hydrate_prefix']],
    ['H2SO4 = sulfuric acid', 'f', 'HSO4', ['formula_charges']],
    ['H2SO4 = sulfuric acid', 'f', 'H2SO3', ['formula_wrong']],
    ['H2SO4 = sulfuric acid', 'n', 'sulfurous acid', ['name_acid_ending']],
    ['H2SO4 = sulfuric acid', 'n', 'hydrosulfuric acid', ['name_acid_no_hydro']],
    ['H2SO4 = sulfuric acid', 'n', 'hydrogen sulfate', ['name_acid_word']],
    ['HCl = hydrochloric acid', 'n', 'chloric acid', ['name_acid_hydro']],
    ['HBrO3 = bromic acid', 'n', 'chromic acid', ['name_first_word']],
    ['HC2H3O2 or CH3COOH = acetic acid', 'f', 'CH3COOH', []],
    ['N2O4 = dinitrogen tetroxide', 'f', 'NO2', ['formula_prefixes']],
    ['N2O4 = dinitrogen tetroxide', 'n', 'nitrogen tetroxide', ['name_prefix']],
    ['N2O4 = dinitrogen tetroxide', 'n', 'dinitrogen tetraoxygen', ['name_ide']],
    ['CO = carbon monoxide', 'f', 'Co', ['case_error']],
    ['CO2 = carbon dioxide', 'n', 'monocarbon dioxide', ['name_mono_first']],
    ['BF3 = boron trifluoride', 'n', 'boron triflouride', ['name_spelling']],
    ['BaBr2 = barium bromide', 'n', ' Barium  Bromide', []], ['FeCl3 = iron(III) chloride', 'n', 'Iron (iii) chloride', []],
    ['Na2SO4 = sodium sulfate', 'n', 'sodium sulphate', []], ['BaBr2 = barium bromide', 'n', 'barium bromine', ['name_ide']],
    ['BaBr2 = barium bromide', 'n', 'bariumbromide', ['name_space']],
    ['BaBr2 = barium bromide', 'n', 'barium dibromide', ['name_no_prefix']],
    ['BaBr2 = barium bromide', 'n', 'barium(II) bromide', ['name_no_roman']],
    ['BaBr2 = barium bromide', 'n', 'bairum bromide', ['name_spelling']],
    ['BaBr2 = barium bromide', 'n', 'calcium chloride', ['name_first_word', 'name_last_word']],
    ['FeCl3 = iron(III) chloride', 'n', 'iron chloride', ['name_needs_roman']],
    ['FeCl3 = iron(III) chloride', 'n', 'iron(3) chloride', ['name_needs_roman']],
    ['FeCl3 = iron(III) chloride', 'n', 'iron(II) chloride', ['name_wrong_roman']],
    ['FeCl3 = iron(III) chloride', 'n', 'iron III chloride', ['name_roman_brackets']],
    ['Na2SO4 = sodium sulfate', 'n', 'sodium sulfite', ['name_last_word']],
    ['P2O5 = diphosphorus pentoxide', 'n', 'diphosphorus tetroxide', ['name_prefix']],
];
foreach ($naming as [$pair, $way, $typed, $want]) {
    $r = $way === 'f' ? (new namer($pair))->grade_formula($typed) : (new namer($pair))->grade_name($typed);
    $check("$pair: $typed", [$r['fraction'], $codes($r)], [$want ? 0.0 : 1.0, $want]);
}
$wrong = new namer('BaBr = barium bromide');
$check('naming key with a wrong formula', array_column($wrong->problems(), 'code'), ['key_formula_charges']);
$check('naming key with peroxide', (new namer('Na2O2 = sodium peroxide'))->problems(), []);
$check('naming key without =', $err(fn() => new namer('BaBr2')), 'pair');

// Empirical and molecular formulas: line, molecular?, typed, wanted codes (none = right).
$freon = 'C2F3Cl3 = 12.82% C, 30.42% F, 56.76% Cl';
$chlorate = 'AlCl3O9 or Al(ClO3)3 = 9.73% Al, 38.35% Cl, 51.92% O';
$double = 'C4H8O2 = empirical C2H4O, 88 g/mol';
$both = 'C2H4Cl2 = 24.274% C, 4.074% H, 71.651% Cl, 98.96 g/mol';
$data = [
    [$freon, false, 'C2F3Cl3', []], [$freon, false, 'Cl3 F3 C2', []], [$freon, false, 'CF2Cl2', ['data_rounded']],
    [$freon, false, 'CF1Cl1', ['data_rounded']], [$freon, false, 'C4F6Cl6', ['data_not_smallest']],
    [$freon, false, 'C2F3', ['data_missing']], [$freon, false, 'C2F3Cl3O', ['data_extra']],
    [$freon, false, 'C2F3Cl4', ['data_subscript']], [$freon, false, 'c2f3cl3', ['case_error']],
    [$freon, false, '2CF3Cl3', ['formula_coefficient']], [$freon, false, 'C9F3Cl8', ['data_wrong']],
    [$chlorate, false, 'Al(ClO3)3', []], [$chlorate, false, 'AlCl3O9', []], [$chlorate, false, 'AlClO3', ['data_wrong']],
    [$double, true, 'C4H8O2', []], [$double, true, 'CH3COOC2H5', []], [$double, true, 'C2H4O', ['data_is_empirical']],
    [$double, true, 'C6H12O3', ['data_wrong_multiple']], [$double, true, 'C4H8O', ['data_subscript']],
    [$double, true, 'C4H6O3', ['data_wrong_molecular']], [$double, true, 'C4H8O2^-', ['data_charge']],
    [$both, true, 'C2H4Cl2', []], [$both, true, 'CH2Cl', ['data_is_empirical']],
];
foreach ($data as [$line, $molecular, $typed, $want]) {
    $r = (new composition($line, $molecular))->grade($typed);
    $check("$line: $typed", [$r['fraction'], $codes($r)], [$want ? 0.0 : 1.0, $want]);
}
$problems = fn($line, $molecular) => array_column((new composition($line, $molecular))->problems(), 'code');
$good = [$problems($freon, false), $problems($chlorate, false), $problems($double, true), $problems($both, true)];
$check('data: good lines', $good, [[], [], [], []]);
$check('data: wrong percentages', $problems('CH4 = 60% C, 40% H', false), ['key_data_percents']);
$check('data: wrong molar mass', $problems('C4H8O2 = empirical C2H4O, 132 g/mol', true), ['key_data_mass']);
$check('data: wrong empirical formula', $problems('C4H8O2 = empirical CH2O, 88 g/mol', true), ['key_data_empirical']);
$check('data: not smallest', $problems('C2H2 = 92.3% C, 7.7% H', false), ['key_data_not_smallest']);
$check('data: no molar mass', $err(fn() => new composition('C2H2 = empirical CH', true)), 'data');
$check('data: not readable', $err(fn() => new composition('CH4 = methane', false)), 'data');

// Electron configurations: line, what is typed (0 = full, 1 = noble gas, 2 = last sublevel), typed, wanted codes (none = right).
$data = [
    ['Al', 0, '1s2 2s2 2p6 3s2 3p1', []], ['Al', 0, '1s22s22p63s23p1', []], ['Al', 0, '1S^2, 2s^2,2p^6  3s^2 3p^1', []],
    ['Al', 0, '1s² 2s² 2p⁶ 3s² 3p¹', []], ['Al', 0, '1s2 2s2 2p6 3s2 3p2', ['config_total']],
    ['Al', 0, '1s2 2s2 2p6 3s3', ['config_too_many']], ['Al', 0, '1s2 2s2 2p6 3s1 3p2', ['config_fills_first']],
    ['Al', 0, '1s2 2s2 3s2 2p6 3p1', ['config_order']], ['Al', 0, '[Ne] 3s2 3p1', ['config_not_full']],
    ['Al', 0, '1s2 2s2 2p6 3s2 3p', ['config_no_number']], ['Al', 0, '1s2 2s2 2p6 2d3', ['config_no_sublevel']],
    ['Al', 0, 'aluminum', ['config_unreadable']], ['Al', 0, '13', ['config_unreadable']],
    ['Al', 0, '1s2 2s2 2p6 2p1 3s2', ['config_twice']], ['H', 0, '1s1', []], ['He', 1, '1s2', []],
    ['As', 0, '1s22s22p63s23p64s23d104p3', []], ['As', 0, '1s2 2s2 2p6 3s2 3p6 3d10 4s2 4p3', []],
    ['As', 0, '1s2 2s2 2p6 3s2 3p6 4s2 4p3 3d10', ['config_order']], ['Zr', 0, '1s2 2s2 2p6 3s2 3p6 3d10 4s2 4p6 5s2 4d2', []],
    ['Zr', 0, '1s2 2s2 2p6 3s2 3p6 3d10 4s2 4p6 4d2 5s2', []], ['Zn', 1, '[Ar] 4s2 3d10', []], ['Zn', 1, '[ar]3d104s2', []],
    ['Zn', 1, '(Ar) 4s2 3d10', ['config_brackets']], ['Zn', 1, 'Ar 4s2 3d10', ['config_brackets']],
    ['Zn', 1, '[Kr] 4s2 3d10', ['config_wrong_noble_gas']], ['Zn', 1, '[Ne] 3s2 3p6 4s2 3d10', ['config_wrong_noble_gas']],
    ['Zn', 1, '1s2 2s2 2p6 3s2 3p6 4s2 3d10', ['config_no_noble_gas']], ['Zn', 1, '[Ar] 3p6 4s2 3d10', ['config_inside_noble_gas']],
    ['Zn', 1, '[Ar] 4s2 3d9', ['config_total_noble_gas']], ['Ca', 1, '[Ar] 3d2', ['config_fills_first']],
    ['Ar', 1, '[Ar]', ['config_wrong_noble_gas']], ['Ar', 1, '[Ne] 3s2 3p6', []], ['Cr', 1, '[Ar] 4s2 3d4', []],
    ['Cr = [Ar] 4s1 3d5', 1, '[Ar] 3d5 4s1', []], ['Cr = [Ar] 4s1 3d5', 1, '[Ar] 4s2 3d4', ['config_wrong']],
    ['Cr = [Ar] 4s1 3d5 or [Ar] 4s2 3d4', 0, '1s2 2s2 2p6 3s2 3p6 4s2 3d4', []],
    ['Ge', 2, '4p2', []], ['Ge', 2, '4p^2', []], ['Ge', 2, '4p4', ['config_last_count']], ['Ge', 2, '3p2', ['config_last_level_p']],
    ['Fe', 2, '3d6', []], ['Fe', 2, '4d6', ['config_last_level_d']], ['Fe', 2, '4s2', ['config_last_block']],
    ['Al', 3, 'Al', []], ['Al', 3, 'aluminum', []], ['Al', 3, 'Aluminio', []], ['Al', 3, 'aluminium', []],
    ['N', 3, 'nitrogeno', []], ['N', 3, 'Nitrógeno', []], ['Al', 3, 'Na', ['config_other_element']],
    ['Al', 3, '13', ['config_number_only']], ['Al', 3, 'alumnum', ['config_spelling']], ['Al', 3, 'xyz', ['config_not_element']],
    ['Fe', 2, '4s2 3d6', ['config_only_last']], ['Fe', 2, '[Ar] 3d6', ['config_only_last']],
];
foreach ($data as [$line, $form, $typed, $want]) {
    $r = (new configuration($line, $form))->grade($typed);
    $check("$line, $form: $typed", [$r['fraction'], $codes($r)], [$want ? 0.0 : 1.0, $want]);
}
$config = fn($line, $form) => (new configuration($line, $form))->answer();
$got = [$config('Rb', 0), $config('Rb', 1), $config('Rb', 2), $config('U', 1), $config('Cr = [Ar] 4s1 3d5', 1)];
$check('configuration: answers', $got, [
    '1s2 2s2 2p6 3s2 3p6 4s2 3d10 4p6 5s1', '[Kr] 5s1', '5s1', '[Rn] 7s2 5f4', '[Ar] 4s1 3d5']);
$wrong = [];
foreach (array_keys(configuration::ELEMENTS) as $z => $symbol) {
    foreach ([0, 1, 2, 3] as $form) {
        $c = new configuration($symbol, $form);
        if ($c->electrons() !== $z + 1 || $c->problems() || $c->grade(str_replace(' ', '', $c->answer()))['fraction'] !== 1.0) {
            $wrong[] = "$symbol $form";
        }
    }
}
$check('configuration: every element accepts its own answer', $wrong, []);
$c = new configuration('P', 0);
$check('configuration: names', [$c->name(), $c->name('es_mx')], ['phosphorus', 'fósforo']);
$c = new configuration('Cr = [Ar] 4s1 3d4', 1);
$check('configuration: wrong key', $c->problems(), [['code' => 'key_configuration_electrons']]);
$check('configuration: not an element', $err(fn() => new configuration('Xx', 0)), 'configuration');

// Dissociation: compound, typed, fraction, wanted codes.
$keys = [
    'CaCl2' => 'CaCl2 → Ca^2+ + 2 Cl^-', 'NaCl' => 'NaCl → Na^+ + Cl^-', 'Na2S' => 'Na2S → 2 Na^+ + S^2-',
    'Al2(SO4)3' => 'Al2(SO4)3 → 2 Al^3+ + 3 SO4^2-', '(NH4)3PO4' => '(NH4)3PO4 → 3 NH4^+ + PO4^3-',
    'KNO3' => 'KNO3 → K^+ + NO3^-', 'Mg(C2H3O2)2' => 'Mg(C2H3O2)2 → Mg^2+ + 2 C2H3O2^-',
];
$right = [
    'CaCl2' => ['Ca^2+ + 2 Cl^-', 'Ca^2+ + 2Cl^-', 'Ca^2++2Cl^-', 'Ca^+2 + 2Cl^-1', 'Ca²⁺ + 2 Cl⁻', 'Ca^2+, 2Cl^-',
        '2Cl^- + Ca^2+', 'Ca^2+(aq) + 2 Cl^-(aq)', 'Ca^2+ (aq) + 2 Cl^- (aq)', '1 Ca ^2+ + 2 Cl ^1-', 'Ca^(2+) + 2Cl^(-)',
        'CaCl2 -> Ca^2+ + 2Cl^-', '1Ca^2+ and 2Cl^-', 'CaCl2(s) → Ca^2+(aq) + 2Cl^-(aq)'],
    'NaCl' => ['Na^+ + Cl^-', 'Na^++Cl^-', 'Na^+1 + Cl^-1', 'Cl^- + Na^+', 'Na^1+ + Cl^1-', 'Na⁺ + Cl⁻'],
    'Na2S' => ['2Na^+ + S^2-', '2 Na^+ + S^2-', '2Na^+1+S^-2', '2Na^++S^2-'],
    'Al2(SO4)3' => ['2Al^3+ + 3SO4^2-', '2Al^+3 + 3SO4^-2', '2Al³⁺ + 3SO₄²⁻', '2Al^3+ + 3(SO4)^2-', '3 SO4 ^2- + 2 Al ^3+'],
    '(NH4)3PO4' => ['3NH4^+ + PO4^3-', '3NH4^+1 + PO4^-3'],
    'KNO3' => ['K^+ + NO3^-', 'NO3^- + K^+'],
    'Mg(C2H3O2)2' => ['Mg^2+ + 2C2H3O2^-', 'Mg^2+ + 2 CH3COO^-'],
];
foreach ($right as $compound => $answers) {
    foreach ($answers as $typed) {
        $r = (new dissociation($keys[$compound]))->grade($typed);
        $check("$compound: $typed", [$r['fraction'], $codes($r)], [1.0, []]);
    }
}
$wrong = [
    ['CaCl2', 'Ca2+ + 2Cl-', 0.0, ['ions_caret']], ['CaCl2', 'Ca+2 + 2Cl-1', 0.0, ['ions_caret']],
    ['CaCl2', 'Ca2++2Cl-', 0.0, ['ions_caret']], ['CaCl2', 'Ca^2+ + 2Cl-', 0.25, ['ions_caret']],
    ['CaCl2', 'Ca^2 + 2Cl^1', 0.0, ['ions_sign']], ['CaCl2', 'Ca^2 + 2Cl^-', 0.0, ['ions_sign']],
    ['CaCl2', 'Ca^2 + + 2Cl^-', 1.0, []],
    ['Al2(SO4)3', '2Al3+ + 3SO42-', 0.0, ['ions_caret']], ['KNO3', 'K+ + NO3-', 0.0, ['ions_caret']],
    ['CaCl2', 'Ca^2+ + Cl^-', 0.5, ['ions_coefficient']], ['CaCl2', '2Ca^2+ + 4Cl^-', 0.75, ['ions_multiple']],
    ['CaCl2', 'Ca^2+ + Cl^2-', 0.25, ['ions_charge']], ['CaCl2', 'Ca^2+ + Cl2^-', 0.25, ['ions_subscript']],
    ['CaCl2', 'Ca^2+ + Cl2', 0.25, ['ions_subscript']], ['CaCl2', 'Ca^2+ + Cl^- + Cl^-', 0.5, ['ions_twice']],
    ['CaCl2', 'Ca + 2Cl', 0.0, ['ions_no_charge', 'ions_no_charge']], ['CaCl2', 'Ca^+ + 2Cl^-', 0.25, ['ions_charge']],
    ['CaCl2', 'Ca^2+', 0.25, ['ions_missing']], ['CaCl2', 'CaCl2', 0.0, ['ions_not_separated']],
    ['CaCl2', 'ca^2+ + 2cl^-', 0.0, ['case_error']], ['CaCl2', 'Ca^2+ 2Cl^-', 0.0, ['ions_plus']],
    ['CaCl2', 'calcium and chloride', 0.0, ['ions_unreadable']], ['CaCl2', '+', 0.0, ['ions_unreadable']],
    ['CaCl2', 'Na^+ + 2Cl^-', 0.25, ['ions_other']], ['NaCl', 'Na^+Cl^-', 0.0, ['ions_plus']],
    ['NaCl', 'Na^2+ + Cl^-', 0.25, ['ions_charge']], ['Na2S', 'Na2^+ + S^2-', 0.25, ['ions_subscript']],
    ['KNO3', 'K^+ + N^3- + 3O^2-', 0.1666667, ['ions_split', 'ions_split']],
    ['KNO3', 'K^+ + NO2^-', 0.25, ['ions_polyatomic']], ['Al2(SO4)3', '2Al^3+ + (SO4)3^2-', 0.25, ['ions_subscript']],
    ['Al2(SO4)3', '3Al^3+ + 2SO4^2-', 0.5, ['ions_coefficient']],
];
foreach ($wrong as [$compound, $typed, $fraction, $want]) {
    $r = (new dissociation($keys[$compound]))->grade($typed);
    $check("$compound: $typed", [$r['fraction'], $codes($r)], [$fraction, $want]);
}
$start = microtime(true);
(new dissociation($keys['CaCl2']))->grade(str_repeat('Ca2+2+(2)3-+', 20));
(new dissociation($keys['CaCl2']))->grade(str_repeat('H2+', 60));
$check('dissociation: nonsense is read quickly', microtime(true) - $start < 1, true);
$check('dissociation: good keys', array_filter($keys, fn($k) => (new dissociation($k))->problems()), []);
$check('dissociation: answer', (new dissociation($keys['Na2S']))->answer(), '2 Na^+ + S^2-');
$d = new dissociation('CaCl2 → Ca^2+ + Cl^-');
$check('dissociation: key not balanced', $d->problems(), [['code' => 'key_dissociation_balance']]);

// Net ionic equations: key, typed, fraction, wanted codes.
$silver = 'Ag^+ + Cl^- → AgCl = silver nitrate and sodium chloride';
$lead = 'Pb^2+ + 2 I^- → PbI2 = lead(II) nitrate and potassium iodide';
$strong = 'H^+ + OH^- → H2O or H3O^+ + OH^- → 2 H2O = HCl and NaOH';
$weak = 'HC2H3O2 + OH^- → C2H3O2^- + H2O = acetic acid and NaOH';
$copper = 'Cu + 2 Ag^+ → Cu^2+ + 2 Ag = copper in silver nitrate';
$sodium = '2 Na + 2 H2O → 2 Na^+ + 2 OH^- + H2 = sodium in water';
$gas = 'CO3^2- + 2 H^+ → H2O + CO2 = sodium carbonate and nitric acid';
$phosphate = '2 H3O^+ + PO4^3- → H2PO4^- + 2 H2O or 2 H^+ + PO4^3- → H2PO4^- = twice as much acid as phosphate';
$data = [
    [$phosphate, 'PO4^3- + 2H^+ -> H2PO4^-', 1.0, []], [$phosphate, 'PO4^3- + 2H3O^+ -> H2PO4^- + 2H2O', 1.0, []],
    [$phosphate, 'PO4^3- + H3O^+ -> HPO4^2- + H2O', 0.375, ['net_protons']],
    [$phosphate, 'PO4^3- + 2HNO3 -> H2PO4^- + 2H2O', 0.375, ['net_dissolved']],
    [$phosphate, 'PO4^3- + 3H^+ -> H3PO4', 0.3333333, ['net_protons']],
    [$silver, 'Ag^+ + Cl^- -> AgCl', 1.0, []], [$silver, 'Cl^-+Ag^+->AgCl', 1.0, []], [$silver, 'Ag^++Cl^-->AgCl', 1.0, []],
    [$silver, 'Ag^+ + Cl^---->AgCl', 1.0, []], [$silver, 'Ag^+(aq) + Cl^-(aq) → AgCl(s)', 1.0, []],
    [$silver, 'Ag⁺ + Cl⁻ → AgCl', 1.0, []], [$silver, 'Ag^+1 + Cl^-1 = AgCl', 1.0, []], [$silver, 'Ag^+ + Cl^- => AgCl', 1.0, []],
    [$silver, '2Ag^+ + 2Cl^- -> 2AgCl', 0.75, ['net_lowest']], [$silver, 'Ag+ + Cl- -> AgCl', 0.1666667, ['ions_caret']],
    [$silver, 'Ag^+ + NO3^- + Na^+ + Cl^- -> AgCl + Na^+ + NO3^-', 0.2142857, ['net_spectator', 'net_spectator']],
    [$silver, 'AgNO3 + NaCl -> AgCl + NaNO3', 0.125, ['net_dissolved', 'net_dissolved', 'net_other']],
    [$silver, 'Ag^+ + Cl^- -> Ag^+ + Cl^-', 0.25, ['net_together', 'net_together']],
    [$silver, 'Ag^+ + Cl^-', 0.0, ['net_arrow']], [$silver, 'AgCl -> Ag^+ + Cl^-', 0.0, ['net_reversed']],
    [$silver, 'Ag^2+ + Cl^- -> AgCl', 0.3333333, ['ions_charge']], [$silver, 'ag^+ + cl^- -> agcl', 0.0, ['case_error']],
    [$silver, 'Ag^+ -> AgCl', 0.3333333, ['net_missing_left']], [$silver, 'silver -> x', 0.0, ['net_unreadable']],
    [$lead, 'Pb^2+ + 2I^- -> PbI2', 1.0, []], [$lead, 'Pb^2+ + I^- -> PbI2', 0.5, ['net_atoms']],
    [$lead, 'Pb^2+ + I2^- -> PbI2', 0.3333333, ['net_formula']], [$lead, 'Pb^2+ + 2I^- -> PbI', 0.3333333, ['net_formula']],
    [$lead, 'Pb^2+ + I^- + I^- -> PbI2', 0.5, ['net_twice']],
    [$strong, 'H^+ + OH^- -> H2O', 1.0, []], [$strong, 'H3O^+ + OH^- -> 2H2O', 1.0, []], [$strong, 'OH^- + H^+ -> HOH', 1.0, []],
    [$strong, 'H3O^+ + OH^- -> H2O', 0.5, ['net_atoms']], [$strong, 'HCl + OH^- -> H2O', 0.3333333, ['net_dissolved']],
    [$weak, 'HC2H3O2 + OH^- -> C2H3O2^- + H2O', 1.0, []], [$weak, 'CH3COOH + OH^- -> CH3COO^- + H2O', 1.0, []],
    [$weak, 'H^+ + OH^- -> H2O', 0.25, ['net_weak', 'net_missing_right']],
    [$copper, 'Cu + 2Ag^+ -> Cu^2+ + 2Ag', 1.0, []], [$copper, 'Cu + Ag^+ -> Cu^2+ + Ag', 0.5, ['net_charge']],
    [$copper, 'Cu + 2Ag^+ -> Cu + 2Ag', 0.375, ['ions_no_charge']],
    [$copper, 'Cu + Ag^1 --> Cu^2 + Ag', 0.0, ['ions_sign']], [$copper, 'Cu + 2Ag^+ -> Cu^2 + 2Ag', 0.0, ['ions_sign']],
    [$copper, 'Cu + 2Ag^+ -> 2Ag + Cu^2', 0.0, ['ions_sign']], [$copper, 'Cu + 2 Ag^1 + -> 2Ag + Cu^2 +', 1.0, []],
    [$sodium, '2Na + 2H2O -> 2Na^+ + 2OH^- + H2', 1.0, []], [$sodium, '2Na + 2H2O -> 2Na^+ + 2OH^- + H', 0.4, ['net_diatomic']],
    [$gas, '2H^+ + CO3^2- -> CO2 + H2O', 1.0, []], [$gas, '2H^+ + CO3^2- -> H2CO3', 0.25, ['net_carbonic', 'net_missing_right']],
];
foreach ($data as [$line, $typed, $fraction, $want]) {
    $r = (new net_ionic($line))->grade($typed);
    $check("net ionic: $typed", [$r['fraction'], $codes($r)], [$fraction, $want]);
}
$check('net ionic: good keys', array_merge(...array_map(
    fn($k) => (new net_ionic($k))->problems(),
    [$silver, $lead, $strong, $weak, $copper, $sodium, $gas]
)), []);
$check('net ionic: answer', (new net_ionic($lead))->answer(), 'Pb^2+ + 2 I^- → PbI2');
$check('net ionic: wrong keys', array_column(
    (new net_ionic('Ag^+ + 2 Cl^- + Na^+ → AgCl + Na^+ = silver'))->problems(),
    'code'
), ['key_net_balance', 'key_net_spectator']);
$check('net ionic: nothing given', $err(fn() => new net_ionic('Ag^+ + Cl^- → AgCl')), 'net_ionic');
$start = microtime(true);
(new net_ionic($silver))->grade(str_repeat('H2+', 30) . 'H->' . str_repeat('H2+', 20) . 'H');
$check('net ionic: nonsense is read quickly', microtime(true) - $start < 2, true);

// Conjugate acids and bases: key, typed, wanted codes (none = right).
$data = [
    ['H2PO4^- → HPO4^2-', 'HPO4^2-', []], ['H2PO4^- → HPO4^2-', 'HPO4^-2', []], ['H2PO4^- → HPO4^2-', 'HPO₄²⁻', []],
    ['H2PO4^- → HPO4^2-', ' H PO4 ^ 2- ', []], ['H2PO4^- → HPO4^2-', 'HPO42-', ['ions_caret']],
    ['H2PO4^- → HPO4^2-', 'H3PO4', ['conjugate_loses']], ['H2PO4^- → HPO4^2-', 'PO4^3-', ['conjugate_one']],
    ['H2PO4^- → HPO4^2-', 'HPO4^-', ['conjugate_charge']], ['H2PO4^- → HPO4^2-', 'HPO4', ['ions_no_charge']],
    ['H2PO4^- → HPO4^2-', 'H2PO4^-', ['conjugate_same']], ['H2PO4^- → HPO4^2-', 'H2PO4^2-', ['conjugate_hydrogen']],
    ['H2PO4^- → HPO4^2-', 'HPO4^2', ['ions_sign']], ['H2PO4^- → HPO4^2-', 'hpo4^2-', ['case_error']],
    ['H2PO4^- → HPO4^2-', 'HPO3^2-', ['conjugate_other']], ['H2PO4^- → HPO4^2-', 'what', ['conjugate_unreadable']],
    ['HC2H3O2 → C2H3O2^-', 'CH3COO^-', []], ['HF → F^-', 'F^-', []], ['HF → F^-', 'F-', ['ions_caret']],
    ['HF → F^-', 'H2F^+', ['conjugate_loses']], ['F^- → HF', 'HF', []], ['F^- → HF', 'HF^-', ['conjugate_charge']],
    ['H2O → OH^-', 'OH^-', []], ['H2O → OH^-', 'H3O^+', ['conjugate_loses']], ['H2O → H3O^+', 'OH^-', ['conjugate_gains']],
    ['NH3 → NH4^+', 'NH4^+', []], ['NH3 → NH4^+', 'NH2^-', ['conjugate_gains']], ['OH^- → H2O', 'HOH', []],
    ['CO3^2- → HCO3^-', 'H2CO3', ['conjugate_one']], ['HF → F^-', 'HF + F^-', ['conjugate_unreadable']],
];
foreach ($data as [$line, $typed, $want]) {
    $r = (new conjugate($line))->grade($typed);
    $check("conjugate $line: $typed", [$r['fraction'], $codes($r)], [$want ? 0.0 : 1.0, $want]);
}
$check('conjugate: acid', (new conjugate('NH3 → NH4^+'))->is_acid(), true);
$check('conjugate: base', (new conjugate('HF → F^-'))->is_acid(), false);
$check('conjugate: charge of the key', array_column((new conjugate('HF → F'))->problems(), 'code'), ['key_conjugate_charge']);
$check('conjugate: two protons in the key', $err(fn() => new conjugate('H2S → S^2-')), 'conjugate');

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
