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
 * Strings for the Chemistry answer question type.
 *
 * @package    qtype_chemanswer
 * @category   string
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allquizzes'] = 'All quizzes';
$string['balance'] = 'What students type';
$string['balance_help'] = 'Balance the equation: students type a coefficient for each reactant and the coefficients in the product box, and the coefficients are graded. Products only: no reactant boxes, and only the products are graded (for "predict the products" questions). Coefficients only: the whole equation is shown, and students type a coefficient in front of every substance. Name to formula and formula to name: naming questions. Both use the same key lines, for example "BaBr2 = barium bromide".';
$string['balanceno'] = 'Products only (no balancing)';
$string['balanceonly'] = 'Coefficients only (the products are shown)';
$string['balanceyes'] = 'Balance the equation';
$string['chargeleftright'] = 'charge: {$a->left} on the left, {$a->right} on the right';
$string['coefficientfor'] = 'Coefficient for {$a}';
$string['configuration'] = 'Electron configuration';
$string['configurationfor'] = 'Electron configuration: {$a}';
$string['conjugate'] = 'Conjugate acid or base';
$string['conjugateacid'] = 'Conjugate acid';
$string['conjugatebase'] = 'Conjugate base';
$string['correctanswer'] = 'Correct';
$string['correctansweris'] = 'The correct answer is: {$a}';
$string['countleftright'] = '{$a->element}: {$a->left} on the left, {$a->right} on the right';
$string['dissociation'] = 'Ions of a dissolving compound';
$string['element'] = 'Element from its electron configuration';
$string['elementlabel'] = 'Element';
$string['empirical'] = 'Empirical formula from data';
$string['empiricalformula'] = 'Empirical formula';
$string['formulafor'] = 'Formula for {$a}';
$string['hint_blank'] = 'Type the products.';
$string['hint_case_error'] = '{$a->input}: check the capital letters. Each element symbol starts with a capital letter (Co is cobalt, CO is carbon monoxide).';
$string['hint_charge_not_neutral'] = '{$a->input}: the charges of the ions do not add up to zero. Check the subscripts.';
$string['hint_coefficient_missing'] = 'Type a coefficient for every substance, including 1.';
$string['hint_config_brackets'] = 'The noble gas goes in square brackets: [ ].';
$string['hint_config_fills_first'] = 'The number of electrons is right, but {$a->level} fills before {$a->later}.';
$string['hint_config_inside_noble_gas'] = '[{$a->gas}] already includes some of the sublevels you wrote. Write only the ones that fill after it.';
$string['hint_config_last_block'] = '{$a->symbol} is not in the {$a->block}-block of the periodic table.';
$string['hint_config_last_count'] = '{$a->level} is right. Check how many electrons are in it.';
$string['hint_config_last_level_d'] = 'Check the number in front. In the d-block it is one less than the row.';
$string['hint_config_last_level_f'] = 'Check the number in front. In the f-block it is two less than the row.';
$string['hint_config_last_level_p'] = 'Check the number in front. In the p-block it is the same as the row.';
$string['hint_config_last_level_s'] = 'Check the number in front. In the s-block it is the same as the row.';
$string['hint_config_no_noble_gas'] = 'Start with a noble gas in square brackets. It takes the place of all the sublevels it already filled.';
$string['hint_config_no_number'] = 'How many electrons are in {$a->level}? The number is missing.';
$string['hint_config_no_sublevel'] = 'There is no {$a->level} sublevel.';
$string['hint_config_not_element'] = '{$a->input} is not the symbol or the name of an element.';
$string['hint_config_not_full'] = 'Write the full configuration, starting with 1s, without a noble gas.';
$string['hint_config_number_only'] = '{$a->input} electrons is right. Now type the element with that atomic number.';
$string['hint_config_only_last'] = 'Type only the last sublevel, not the whole configuration.';
$string['hint_config_order'] = 'The electrons are right, but the sublevels are out of order. Write them in the order they fill.';
$string['hint_config_other_element'] = '{$a->other} has {$a->electrons} electrons. Add up the superscripts in the configuration and compare.';
$string['hint_config_spelling'] = 'Check the spelling of {$a->input}, or type the symbol.';
$string['hint_config_too_many'] = '{$a->level} can hold only {$a->max} electrons.';
$string['hint_config_total'] = 'That is {$a->count} electrons, but {$a->symbol} has {$a->electrons}.';
$string['hint_config_total_noble_gas'] = 'With the ones in [{$a->gas}], that is {$a->count} electrons, but {$a->symbol} has {$a->electrons}.';
$string['hint_config_twice'] = '{$a->level} is written twice.';
$string['hint_config_unreadable'] = '{$a->input} could not be read. Write each sublevel as a number, a letter (s, p, d or f) and the number of electrons.';
$string['hint_config_wrong'] = '{$a->input} is not the configuration of {$a->symbol}.';
$string['hint_config_wrong_noble_gas'] = '[{$a->gas}] is not the right start. Use the last noble gas that comes before {$a->symbol} in the periodic table.';
$string['hint_conjugate_charge'] = '{$a->input}: the atoms are right, but the charge is not. Moving one H^+ changes the charge by 1.';
$string['hint_conjugate_gains'] = 'A conjugate acid forms when a base gains H^+. {$a->input} has lost H.';
$string['hint_conjugate_hydrogen'] = '{$a->input}: moving H^+ changes the number of H as well as the charge.';
$string['hint_conjugate_loses'] = 'A conjugate base forms when an acid loses H^+. {$a->input} has gained H.';
$string['hint_conjugate_one'] = '{$a->input}: only one H^+ moves.';
$string['hint_conjugate_other'] = '{$a->input}: only the H and the charge should be different from {$a->given}.';
$string['hint_conjugate_same'] = '{$a->input} is the substance in the question.';
$string['hint_conjugate_unreadable'] = '{$a->input} could not be read. Type one formula.';
$string['hint_data_charge'] = '{$a->input}: a compound has no charge. Type only the formula.';
$string['hint_data_extra'] = '{$a->input}: the compound does not contain {$a->elements}.';
$string['hint_data_is_empirical'] = '{$a->input} is the empirical formula, with a molar mass of {$a->mass} g/mol. The compound has a molar mass of {$a->molarmass} g/mol.';
$string['hint_data_missing'] = '{$a->input}: an element from the question is missing ({$a->elements}).';
$string['hint_data_not_smallest'] = '{$a->input}: the ratio is right, but an empirical formula uses the smallest whole numbers.';
$string['hint_data_rounded'] = 'The mole ratio {$a->elements} is {$a->ratio}. Do not round it: multiply every number until all of them are whole.';
$string['hint_data_subscript'] = '{$a->input}: check the subscript of {$a->element}. The others are right.';
$string['hint_data_wrong'] = '{$a->input} does not fit the data. Turn each amount into moles, then divide every one by the smallest.';
$string['hint_data_wrong_molecular'] = '{$a->input}: multiply every subscript of the empirical formula by the same whole number.';
$string['hint_data_wrong_multiple'] = '{$a->input}: the ratio is right, but its molar mass is {$a->mass} g/mol, not {$a->molarmass} g/mol.';
$string['hint_diatomic_hint'] = '{$a->input}: this element is diatomic. Write it as {$a->expected}.';
$string['hint_duplicate'] = '{$a->input} is typed more than once.';
$string['hint_extra_species'] = 'There are more products than there should be.';
$string['hint_formula_charges'] = 'The ions are {$a->cation} and {$a->anion}. In {$a->input} their charges add up to {$a->sum}, but they must add up to 0.';
$string['hint_formula_coefficient'] = '{$a->input}: type only the formula, with no number in front.';
$string['hint_formula_prefixes'] = '{$a->input}: check the subscripts. The prefixes in the name tell how many atoms of each element there are.';
$string['hint_formula_simplest'] = '{$a->input}: the charges add up to 0, but these are not the smallest subscripts.';
$string['hint_formula_wrong'] = '{$a->input} does not match the name {$a->name}. Check each part of the name.';
$string['hint_formula_wrong_ion'] = '{$a->input}: {$a->ion} is not {$a->name}.';
$string['hint_hydrate_missing'] = 'A hydrate needs its water too, for example CaCl2.2H2O.';
$string['hint_hydrate_water'] = 'Check the number of water molecules. The prefix in front of "hydrate" gives it.';
$string['hint_invalid'] = '{$a->input} could not be read as a formula.';
$string['hint_invalid_brackets'] = '{$a->input}: the parentheses do not match.';
$string['hint_invalid_case'] = '{$a->input}: check the capital letters. Each element symbol starts with a capital letter.';
$string['hint_invalid_charge'] = '{$a->input}: write charges like <code>SO4^2-</code> or <code>Na^+</code>.';
$string['hint_invalid_coefficient'] = '{$a->input} is not a whole-number coefficient.';
$string['hint_invalid_element'] = '{$a->input}: there is no element with that symbol.';
$string['hint_invalid_empty'] = 'There is an empty product between two + signs.';
$string['hint_invalid_syntax'] = '{$a->input} could not be read as a formula.';
$string['hint_ion_charge_missing'] = '{$a->input}: the formula is right, but an ion needs its charge, for example Ca^2+.';
$string['hint_ion_charge_wrong'] = '{$a->input}: the formula is right, but the charge is not.';
$string['hint_ions_caret'] = 'Type a ^ (caret) in front of every charge.';
$string['hint_ions_charge'] = '{$a->input}: the ion is right, but its charge is not.';
$string['hint_ions_coefficient'] = 'The ions are right. Check how many {$a->ion} come from one {$a->compound}.';
$string['hint_ions_missing'] = 'An ion is missing.';
$string['hint_ions_multiple'] = 'Start from just one {$a->compound}: divide every coefficient by the same number.';
$string['hint_ions_no_charge'] = '{$a->input}: an ion needs its charge.';
$string['hint_ions_not_separated'] = '{$a->input} is still the whole compound. Write the ions it separates into.';
$string['hint_ions_other'] = '{$a->input} is not one of the ions in {$a->compound}.';
$string['hint_ions_plus'] = 'Put a + between the two ions. It is separate from the charge.';
$string['hint_ions_polyatomic'] = '{$a->input}: check the formula of the polyatomic ion.';
$string['hint_ions_sign'] = '{$a->input}: a charge needs its sign, + or -, for example Sr^2+.';
$string['hint_ions_split'] = '{$a->input}: a polyatomic ion stays together in water.';
$string['hint_ions_subscript'] = '{$a->input}: the ions come apart. Write how many there are in front of the ion, not as a subscript.';
$string['hint_ions_twice'] = 'Write each kind of ion once, with a coefficient in front.';
$string['hint_ions_unreadable'] = '{$a->input} could not be read. Write each ion with its charge, and a + between the ions.';
$string['hint_missing_parentheses'] = '{$a->input}: a polyatomic ion with a subscript needs parentheses.';
$string['hint_missing_species'] = 'At least one product is missing or wrong.';
$string['hint_name_acid_ending'] = 'Check the ending of "{$a->input}". Ions that end in -ate give -ic acids, and ions that end in -ite give -ous acids.';
$string['hint_name_acid_hydro'] = 'An acid of an ion that ends in -ide starts with hydro-.';
$string['hint_name_acid_no_hydro'] = 'The prefix hydro- is only for acids of ions that end in -ide.';
$string['hint_name_acid_word'] = 'Name it as an acid. The name ends with the word "acid".';
$string['hint_name_first_word'] = 'Check the first part of the name: "{$a->input}" is not right.';
$string['hint_name_hydrate_missing'] = 'The name needs the water too. End it with a prefix and "hydrate".';
$string['hint_name_hydrate_prefix'] = 'Check the prefix of "{$a->input}". It tells how many water molecules there are.';
$string['hint_name_ide'] = '{$a->input}: the second part of the name ends in -ide.';
$string['hint_name_is_formula'] = 'That is the formula. Type its name in words.';
$string['hint_name_last_word'] = 'Check the second part of the name: "{$a->input}" is not right.';
$string['hint_name_mono_first'] = '{$a->input}: the first element gets no prefix when there is only one atom of it.';
$string['hint_name_needs_roman'] = 'The metal {$a->metal} can have more than one charge, so its name needs a Roman numeral.';
$string['hint_name_no_prefix'] = '{$a->input}: prefixes like di- and tri- are only for compounds of two nonmetals.';
$string['hint_name_no_roman'] = 'The metal {$a->metal} has only one charge in compounds, so it gets no Roman numeral.';
$string['hint_name_prefix'] = '{$a->input}: check the prefix. It tells how many atoms of that element there are.';
$string['hint_name_roman_brackets'] = 'Put the Roman numeral in parentheses right after the metal, with no space before it, like iron(III).';
$string['hint_name_space'] = 'Write a space between the two parts of the name.';
$string['hint_name_spelling'] = 'Check the spelling of "{$a->input}".';
$string['hint_name_wrong'] = '"{$a->input}" does not name {$a->formula}.';
$string['hint_name_wrong_roman'] = 'Check the Roman numeral. It is the charge of the metal ion, so work it out from the charge of the negative ion.';
$string['hint_net_arrow'] = 'Type the whole equation, with -> between the reactants and the products.';
$string['hint_net_atoms'] = 'The substances are right, but {$a->element} is not balanced: {$a->left} on the left, {$a->right} on the right.';
$string['hint_net_carbonic'] = '{$a->input} breaks down into water and a gas. Write those instead.';
$string['hint_net_charge'] = 'The atoms balance, but the charge does not: {$a->left} on the left, {$a->right} on the right.';
$string['hint_net_diatomic'] = '{$a->input}: this element comes as a molecule of two atoms.';
$string['hint_net_dissolved'] = '{$a->input} is in water as separate ions. Write only the ion that reacts.';
$string['hint_net_formula'] = '{$a->input}: check this formula.';
$string['hint_net_lowest'] = 'It is balanced, but not with the lowest whole numbers.';
$string['hint_net_missing_left'] = 'A reactant is missing.';
$string['hint_net_missing_right'] = 'A product is missing.';
$string['hint_net_neutral'] = '{$a->input}: this substance has no charge here.';
$string['hint_net_other'] = '{$a->input} does not belong on this side of the net ionic equation.';
$string['hint_net_protons'] = '{$a->input}: check how many H^+ moved. Compare the moles of the acid and the base.';
$string['hint_net_reversed'] = 'The equation is the wrong way around.';
$string['hint_net_spectator'] = '{$a->input} is on both sides. It is a spectator ion, so leave it out.';
$string['hint_net_together'] = '{$a->input}: these ions join in the reaction. Write the product as one formula.';
$string['hint_net_twice'] = 'Write each substance once on its side, with a coefficient in front.';
$string['hint_net_two_arrows'] = 'Use only one arrow.';
$string['hint_net_unreadable'] = '{$a->input} could not be read. Check the formulas, and put a + between them.';
$string['hint_net_weak'] = '{$a->input}: check which reactant stays whole. Solids, weak acids and weak bases are not split into ions.';
$string['hint_not_balanced'] = 'The equation is not balanced ({$a->counts}).';
$string['hint_not_lowest_terms'] = 'The equation is balanced, but the coefficients can all be divided by {$a->factor}. Use the lowest whole numbers.';
$string['hint_not_nr'] = 'This reaction does happen. Type its products.';
$string['hint_should_be_nr'] = 'Check whether this reaction happens at all.';
$string['hint_written_differently'] = '{$a->input} has the right atoms, but the formula is not written the usual way.';
$string['hint_wrong_species'] = '{$a->input} is not one of the products.';
$string['hintcolumn'] = 'Hint they see';
$string['howoften'] = 'How often';
$string['instructionsbalance'] = 'Type a coefficient in each box (leave it blank for 1), then type all the products with their coefficients, separated by + signs, in any order.';
$string['instructionscoefficients'] = 'Type a coefficient in each box (leave it blank for 1).';
$string['instructionsconfiguration'] = 'Type superscripts as plain numbers, for example 4f14. Spaces do not matter.';
$string['instructionsconjugate'] = 'If it has a charge, type a ^ before it.';
$string['instructionsdata'] = 'Type the formula without subscripts. The elements can be in any order. Capital letters matter.';
$string['instructionsdissociation'] = 'Put a + between the ions. Type a ^ before each charge. You do not need (aq).';
$string['instructionselement'] = 'Type the symbol or the name.';
$string['instructionsformula'] = 'Type the formula without subscripts, with parentheses where they are needed. Capital letters matter.';
$string['instructionshydrate'] = 'For the dot in a hydrate, type a period or a space, for example CaCl2.2H2O.';
$string['instructionsion'] = 'Type the charge after a ^, for example Ca^2+ or Cl^-.';
$string['instructionsname'] = 'Type the whole name. Capital letters do not matter.';
$string['instructionsnetionic'] = 'Type -> for the arrow and a ^ before each charge. States such as (aq) are optional.';
$string['instructionsnoblegas'] = 'Put the noble gas in square brackets. Type superscripts as plain numbers, for example 4f14. Spaces do not matter.';
$string['instructionsproducts'] = 'Type all the products separated by + signs, in any order. If there is no reaction, type NR.';
$string['ionsof'] = 'Ions of {$a}';
$string['key_all_ones'] = 'Every coefficient is 1, so leaving all the boxes blank would already be right. Leave this equation out of a coefficients-only question.';
$string['key_coefficients_one'] = 'A coefficients-only question needs a real reaction with one answer (no NR and no "or").';
$string['key_configuration'] = 'This line needs the symbol of an element, for example "Al". An exception can be written out: "Cr = [Ar] 4s1 3d5".';
$string['key_configuration_electrons'] = 'The configuration does not have the right number of electrons for this element.';
$string['key_conjugate'] = 'This line needs two formulas with one H more or less, for example "HF → F^-" or "NH3 → NH4^+".';
$string['key_conjugate_charge'] = 'The charge must change by 1 together with the H.';
$string['key_data'] = 'This line needs a formula, =, and the data, for example "C4H8O2 = empirical C2H4O, 88 g/mol" or "C2F3Cl3 = 12.8% C, 30.4% F, 56.8% Cl". A molecular formula also needs a molar mass.';
$string['key_data_empirical'] = 'The empirical formula does not fit the answer.';
$string['key_data_formulas'] = 'The accepted formulas do not have the same atoms.';
$string['key_data_mass'] = 'The molar mass does not fit the answer.';
$string['key_data_not_smallest'] = 'The answer is not an empirical formula: its subscripts can be divided.';
$string['key_data_percents'] = 'The percentages do not fit the answer.';
$string['key_dissociation'] = 'This line needs one compound, an arrow and its ions, for example "CaCl2 → Ca^2+ + 2 Cl^-".';
$string['key_dissociation_balance'] = 'The equation is not balanced for one unit of the compound.';
$string['key_dissociation_charge'] = 'Every ion needs its charge.';
$string['key_duplicate'] = 'The same substance appears more than once.';
$string['key_formula_charges'] = 'The charges of the ions do not add up to zero.';
$string['key_line'] = 'Line {$a->line} ({$a->equation}): {$a->problems}';
$string['key_net_balance'] = 'The atoms or the charges are not balanced.';
$string['key_net_ionic'] = 'This line needs an equation, =, and what is mixed, for example "Ag^+ + Cl^- → AgCl = silver nitrate and sodium chloride".';
$string['key_net_spectator'] = 'The same ion is on both sides.';
$string['key_not_balanced'] = 'The key is not balanced.';
$string['key_not_lowest'] = 'The key is not in lowest whole-number coefficients.';
$string['key_other_reactants'] = 'The other accepted equation has different reactants.';
$string['key_pair'] = 'A naming question needs lines like "BaBr2 = barium bromide".';
$string['key_repeated'] = 'Same as line {$a}.';
$string['key_unreadable'] = 'The key could not be read: {$a}';
$string['keyequation'] = 'Answers (one per line)';
$string['keyequation_help'] = 'One balanced equation per line, for example "H2SO4 + Ca(OH)2 -> CaSO4 + 2 H2O". Each student gets one line at random, like the random versions of a Formulas question. For no reaction, type the reactants, an arrow and NR, for example "Ag + HCl -> NR". Type chemistry as plain text (H2O, SO4^2-). If two answers are right, join both equations with "or", for example "Fe + CuCl2 -> FeCl2 + Cu or 2 Fe + 3 CuCl2 -> 2 FeCl3 + 3 Cu". The first one is shown as the right answer.

Optional: add " | " and a note after the equation; {note} in the question text or general feedback shows it. You can also use {reactants}, {products} and {equation}, which show the chosen version. Lines starting with # are ignored.';
$string['keyheader'] = 'Answer';
$string['lastsublevel'] = 'Last sublevel of an electron configuration';
$string['markcolumn'] = 'Mark (out of 1)';
$string['molecular'] = 'Molecular formula from data';
$string['molecularformula'] = 'Molecular formula';
$string['namefor'] = 'Name of {$a}';
$string['netionic'] = 'Net ionic equation';
$string['netionicequation'] = 'Net ionic equation';
$string['noblegas'] = 'Electron configuration with a noble gas';
$string['notlowestcredit'] = 'Credit when balanced but not in lowest terms';
$string['notlowestcredit_help'] = 'Share of the coefficient mark for a correctly balanced equation whose coefficients could all be divided by the same number.';
$string['pleasetypeanswer'] = 'Please type an answer.';
$string['pleasetypearrow'] = 'Type the whole equation, with -> for the arrow.';
$string['pleasetypecaret'] = 'Type a ^ (caret) in front of every charge, for example Sr^2+.';
$string['pleasetypecoefficients'] = 'Please type at least one coefficient.';
$string['pleasetypeproducts'] = 'Please type the products.';
$string['pleasetypesign'] = 'Type + or - with every charge, for example Sr^2+.';
$string['pluginname'] = 'Chemistry answer';
$string['pluginname_help'] = 'Students type chemistry, and it is graded as chemistry: products in any order, balancing checked, partial credit, and hints about common writing mistakes.';
$string['pluginnameadding'] = 'Adding a Chemistry answer question';
$string['pluginnameediting'] = 'Editing a Chemistry answer question';
$string['pluginnamesummary'] = 'Students complete a chemical equation: coefficients for the given reactants and the whole product side typed in one box, products in any order. Graded by the chemistry, with partial credit and hints.';
$string['previewsinclude'] = 'Include teacher previews';
$string['previewsleaveout'] = 'Leave out teacher previews';
$string['privacy:metadata'] = 'The Chemistry answer question type does not store any personal data.';
$string['productsbox'] = 'Products';
$string['regradeissuenumversions'] = 'The new version has a different number of equations, so attempts cannot be regraded with it.';
$string['showhints'] = 'Show writing hints';
$string['showhints_help'] = 'After an attempt, show specific hints such as "not balanced", "check the capital letters" or "this element is diatomic".';
$string['speciesweight'] = 'Share of the mark for the right products';
$string['speciesweight_help'] = 'The rest of the mark is for the coefficients. Coefficients only earn credit once every product is right.';
$string['studentstyped'] = 'Students typed';
$string['symbols'] = 'Symbols';
$string['timesof'] = '{$a->times} of {$a->answered}';
$string['typeformula'] = 'Name to formula (students type the formula)';
$string['typename'] = 'Formula to name (students type the name)';
$string['typesymbol'] = 'Type {$a}';
$string['wronganswers'] = 'Common wrong chemistry answers';
$string['wronganswers_desc'] = 'What students typed in Chemistry answer questions that was wrong or only partly right, the most common first. Only finished quiz attempts count.';
$string['wronganswersmore'] = 'Only the {$a} most common answers are shown.';
$string['wronganswersnone'] = 'There are no wrong answers yet.';
$string['yields'] = 'yields';
$string['youtyped'] = 'You typed:';
