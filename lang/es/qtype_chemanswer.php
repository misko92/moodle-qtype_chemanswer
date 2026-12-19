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

$string['allquizzes'] = 'Todos los cuestionarios';
$string['balance'] = 'Qué escriben los estudiantes';
$string['balance_help'] = 'Balancear la ecuación: los estudiantes escriben un coeficiente para cada reactivo y los coeficientes en la casilla de productos, y se califican los coeficientes. Solo productos: no hay casillas para los reactivos y solo se califican los productos (para preguntas de "predice los productos"). Solo coeficientes: se muestra la ecuación completa y los estudiantes escriben un coeficiente delante de cada sustancia. Del nombre a la fórmula y de la fórmula al nombre: preguntas de nomenclatura. Las dos usan las mismas líneas, por ejemplo "BaBr2 = barium bromide".';
$string['balanceno'] = 'Solo productos (sin balancear)';
$string['balanceonly'] = 'Solo coeficientes (se muestran los productos)';
$string['balanceyes'] = 'Balancear la ecuación';
$string['chargeleftright'] = 'carga: {$a->left} a la izquierda, {$a->right} a la derecha';
$string['coefficientfor'] = 'Coeficiente de {$a}';
$string['configuration'] = 'Configuración electrónica';
$string['configurationfor'] = 'Configuración electrónica: {$a}';
$string['conjugate'] = 'Ácido o base conjugados';
$string['conjugateacid'] = 'Ácido conjugado';
$string['conjugatebase'] = 'Base conjugada';
$string['correctanswer'] = 'Correcto';
$string['correctansweris'] = 'La respuesta correcta es: {$a}';
$string['countleftright'] = '{$a->element}: {$a->left} a la izquierda, {$a->right} a la derecha';
$string['dissociation'] = 'Iones de un compuesto que se disuelve';
$string['element'] = 'Elemento a partir de su configuración electrónica';
$string['elementlabel'] = 'Elemento';
$string['empirical'] = 'Fórmula empírica a partir de datos';
$string['empiricalformula'] = 'Fórmula empírica';
$string['formulafor'] = 'Fórmula de {$a}';
$string['hint_blank'] = 'Escribe los productos.';
$string['hint_case_error'] = '{$a->input}: revisa las mayúsculas. Cada símbolo de elemento empieza con mayúscula (Co es cobalto, CO es monóxido de carbono).';
$string['hint_charge_not_neutral'] = '{$a->input}: las cargas de los iones no suman cero. Revisa los subíndices.';
$string['hint_coefficient_missing'] = 'Escribe un coeficiente para cada sustancia, incluso 1.';
$string['hint_config_brackets'] = 'El gas noble va entre corchetes: [ ].';
$string['hint_config_fills_first'] = 'El número de electrones es correcto, pero {$a->level} se llena antes que {$a->later}.';
$string['hint_config_inside_noble_gas'] = '[{$a->gas}] ya incluye algunos de los subniveles que escribiste. Escribe solo los que se llenan después.';
$string['hint_config_last_block'] = '{$a->symbol} no está en el bloque {$a->block} de la tabla periódica.';
$string['hint_config_last_count'] = '{$a->level} es correcto. Revisa cuántos electrones tiene.';
$string['hint_config_last_level_d'] = 'Revisa el número de adelante. En el bloque d es uno menos que el de la fila.';
$string['hint_config_last_level_f'] = 'Revisa el número de adelante. En el bloque f es dos menos que el de la fila.';
$string['hint_config_last_level_p'] = 'Revisa el número de adelante. En el bloque p es igual al de la fila.';
$string['hint_config_last_level_s'] = 'Revisa el número de adelante. En el bloque s es igual al de la fila.';
$string['hint_config_no_noble_gas'] = 'Empieza con un gas noble entre corchetes. Reemplaza a todos los subniveles que ya llenó.';
$string['hint_config_no_number'] = '¿Cuántos electrones hay en {$a->level}? Falta el número.';
$string['hint_config_no_sublevel'] = 'No existe el subnivel {$a->level}.';
$string['hint_config_not_element'] = '{$a->input} no es el símbolo ni el nombre de un elemento.';
$string['hint_config_not_full'] = 'Escribe la configuración completa, empezando con 1s, sin gas noble.';
$string['hint_config_number_only'] = '{$a->input} electrones es correcto. Ahora escribe el elemento con ese número atómico.';
$string['hint_config_only_last'] = 'Escribe solo el último subnivel, no toda la configuración.';
$string['hint_config_order'] = 'Los electrones son correctos, pero los subniveles están en desorden. Escríbelos en el orden en que se llenan.';
$string['hint_config_other_element'] = '{$a->other} tiene {$a->electrons} electrones. Suma los superíndices de la configuración y compara.';
$string['hint_config_spelling'] = 'Revisa la ortografía de {$a->input} o escribe el símbolo.';
$string['hint_config_too_many'] = 'En {$a->level} caben solo {$a->max} electrones.';
$string['hint_config_total'] = 'Son {$a->count} electrones, pero {$a->symbol} tiene {$a->electrons}.';
$string['hint_config_total_noble_gas'] = 'Con los de [{$a->gas}], son {$a->count} electrones, pero {$a->symbol} tiene {$a->electrons}.';
$string['hint_config_twice'] = '{$a->level} está escrito dos veces.';
$string['hint_config_unreadable'] = 'No se pudo leer {$a->input}. Escribe cada subnivel con un número, una letra (s, p, d o f) y el número de electrones.';
$string['hint_config_wrong'] = '{$a->input} no es la configuración de {$a->symbol}.';
$string['hint_config_wrong_noble_gas'] = '[{$a->gas}] no es el comienzo correcto. Usa el último gas noble que está antes de {$a->symbol} en la tabla periódica.';
$string['hint_conjugate_charge'] = '{$a->input}: los átomos son correctos, pero la carga no. Al mover un H^+, la carga cambia en 1.';
$string['hint_conjugate_gains'] = 'Un ácido conjugado se forma cuando una base gana H^+. {$a->input} ha perdido H.';
$string['hint_conjugate_hydrogen'] = '{$a->input}: al mover H^+ cambia el número de H y también la carga.';
$string['hint_conjugate_loses'] = 'Una base conjugada se forma cuando un ácido pierde H^+. {$a->input} ha ganado H.';
$string['hint_conjugate_one'] = '{$a->input}: solo se mueve un H^+.';
$string['hint_conjugate_other'] = '{$a->input}: solo el H y la carga deben ser distintos de {$a->given}.';
$string['hint_conjugate_same'] = '{$a->input} es la sustancia de la pregunta.';
$string['hint_conjugate_unreadable'] = 'No se pudo leer {$a->input}. Escribe una sola fórmula.';
$string['hint_data_charge'] = '{$a->input}: un compuesto no tiene carga. Escribe solo la fórmula.';
$string['hint_data_extra'] = '{$a->input}: el compuesto no contiene {$a->elements}.';
$string['hint_data_is_empirical'] = '{$a->input} es la fórmula empírica, con una masa molar de {$a->mass} g/mol. El compuesto tiene una masa molar de {$a->molarmass} g/mol.';
$string['hint_data_missing'] = '{$a->input}: falta un elemento de la pregunta ({$a->elements}).';
$string['hint_data_not_smallest'] = '{$a->input}: la proporción es correcta, pero una fórmula empírica usa los números enteros más pequeños.';
$string['hint_data_rounded'] = 'La proporción de moles {$a->elements} es {$a->ratio}. No la redondees: multiplica todos los números hasta que sean enteros.';
$string['hint_data_subscript'] = '{$a->input}: revisa el subíndice de {$a->element}. Los demás son correctos.';
$string['hint_data_wrong'] = '{$a->input} no corresponde a los datos. Convierte cada cantidad a moles y divide todas entre la más pequeña.';
$string['hint_data_wrong_molecular'] = '{$a->input}: multiplica todos los subíndices de la fórmula empírica por el mismo número entero.';
$string['hint_data_wrong_multiple'] = '{$a->input}: la proporción es correcta, pero su masa molar es {$a->mass} g/mol, no {$a->molarmass} g/mol.';
$string['hint_diatomic_hint'] = '{$a->input}: este elemento es diatómico. Escríbelo como {$a->expected}.';
$string['hint_duplicate'] = '{$a->input} está escrito más de una vez.';
$string['hint_extra_species'] = 'Hay más productos de los que debería haber.';
$string['hint_formula_charges'] = 'Los iones son {$a->cation} y {$a->anion}. En {$a->input} sus cargas suman {$a->sum}, pero deben sumar 0.';
$string['hint_formula_coefficient'] = '{$a->input}: escribe solo la fórmula, sin número delante.';
$string['hint_formula_prefixes'] = '{$a->input}: revisa los subíndices. Los prefijos del nombre indican cuántos átomos hay de cada elemento.';
$string['hint_formula_simplest'] = '{$a->input}: las cargas suman 0, pero estos no son los subíndices más pequeños.';
$string['hint_formula_wrong'] = '{$a->input} no corresponde al nombre {$a->name}. Revisa cada parte del nombre.';
$string['hint_formula_wrong_ion'] = '{$a->input}: {$a->ion} no es {$a->name}.';
$string['hint_hydrate_missing'] = 'Un hidrato también necesita su agua, por ejemplo CaCl2.2H2O.';
$string['hint_hydrate_water'] = 'Revisa el número de moléculas de agua. Lo indica el prefijo delante de "hydrate".';
$string['hint_invalid'] = '{$a->input} no se pudo leer como fórmula.';
$string['hint_invalid_brackets'] = '{$a->input}: los paréntesis no coinciden.';
$string['hint_invalid_case'] = '{$a->input}: revisa las mayúsculas. Cada símbolo de elemento empieza con mayúscula.';
$string['hint_invalid_charge'] = '{$a->input}: escribe las cargas así: <code>SO4^2-</code> o <code>Na^+</code>.';
$string['hint_invalid_coefficient'] = '{$a->input} no es un coeficiente entero.';
$string['hint_invalid_element'] = '{$a->input}: no hay ningún elemento con ese símbolo.';
$string['hint_invalid_empty'] = 'Hay un producto vacío entre dos signos +.';
$string['hint_invalid_syntax'] = '{$a->input} no se pudo leer como fórmula.';
$string['hint_ion_charge_missing'] = '{$a->input}: la fórmula es correcta, pero un ion necesita su carga, por ejemplo Ca^2+.';
$string['hint_ion_charge_wrong'] = '{$a->input}: la fórmula es correcta, pero la carga no.';
$string['hint_ions_caret'] = 'Escribe un ^ (acento circunflejo) delante de cada carga.';
$string['hint_ions_charge'] = '{$a->input}: el ion es correcto, pero su carga no.';
$string['hint_ions_coefficient'] = 'Los iones son correctos. Revisa cuántos {$a->ion} salen de un {$a->compound}.';
$string['hint_ions_missing'] = 'Falta un ion.';
$string['hint_ions_multiple'] = 'Empieza con un solo {$a->compound}: divide todos los coeficientes entre el mismo número.';
$string['hint_ions_no_charge'] = '{$a->input}: un ion necesita su carga.';
$string['hint_ions_not_separated'] = '{$a->input} sigue siendo el compuesto completo. Escribe los iones en los que se separa.';
$string['hint_ions_other'] = '{$a->input} no es uno de los iones de {$a->compound}.';
$string['hint_ions_plus'] = 'Pon un + entre los dos iones. Es aparte de la carga.';
$string['hint_ions_polyatomic'] = '{$a->input}: revisa la fórmula del ion poliatómico.';
$string['hint_ions_sign'] = '{$a->input}: una carga necesita su signo, + o -, por ejemplo Sr^2+.';
$string['hint_ions_split'] = '{$a->input}: un ion poliatómico se mantiene junto en el agua.';
$string['hint_ions_subscript'] = '{$a->input}: los iones se separan. Escribe cuántos hay delante del ion, no como subíndice.';
$string['hint_ions_twice'] = 'Escribe cada tipo de ion una sola vez, con un coeficiente delante.';
$string['hint_ions_unreadable'] = 'No se pudo leer {$a->input}. Escribe cada ion con su carga y un + entre los iones.';
$string['hint_missing_parentheses'] = '{$a->input}: un ion poliatómico con subíndice necesita paréntesis.';
$string['hint_missing_species'] = 'Falta al menos un producto o hay uno incorrecto.';
$string['hint_name_acid_ending'] = 'Revisa la terminación de "{$a->input}". Los iones que terminan en -ate dan ácidos en -ic, y los que terminan en -ite dan ácidos en -ous.';
$string['hint_name_acid_hydro'] = 'El ácido de un ion que termina en -ide empieza con hydro-.';
$string['hint_name_acid_no_hydro'] = 'El prefijo hydro- es solo para ácidos de iones que terminan en -ide.';
$string['hint_name_acid_word'] = 'Nómbralo como ácido. El nombre termina con la palabra "acid".';
$string['hint_name_first_word'] = 'Revisa la primera parte del nombre: "{$a->input}" no es correcto.';
$string['hint_name_hydrate_missing'] = 'El nombre también necesita el agua. Termínalo con un prefijo y "hydrate".';
$string['hint_name_hydrate_prefix'] = 'Revisa el prefijo de "{$a->input}". Indica cuántas moléculas de agua hay.';
$string['hint_name_ide'] = '{$a->input}: la segunda parte del nombre termina en -ide.';
$string['hint_name_is_formula'] = 'Esa es la fórmula. Escribe su nombre con palabras.';
$string['hint_name_last_word'] = 'Revisa la segunda parte del nombre: "{$a->input}" no es correcto.';
$string['hint_name_mono_first'] = '{$a->input}: el primer elemento no lleva prefijo cuando hay un solo átomo.';
$string['hint_name_needs_roman'] = 'El metal {$a->metal} puede tener más de una carga, así que su nombre necesita un número romano.';
$string['hint_name_no_prefix'] = '{$a->input}: los prefijos como di- y tri- son solo para compuestos de dos no metales.';
$string['hint_name_no_roman'] = 'El metal {$a->metal} tiene una sola carga en los compuestos, así que no lleva número romano.';
$string['hint_name_prefix'] = '{$a->input}: revisa el prefijo. Indica cuántos átomos de ese elemento hay.';
$string['hint_name_roman_brackets'] = 'Pon el número romano entre paréntesis justo después del metal, sin espacio antes, como iron(III).';
$string['hint_name_space'] = 'Deja un espacio entre las dos partes del nombre.';
$string['hint_name_spelling'] = 'Revisa la ortografía de "{$a->input}".';
$string['hint_name_wrong'] = '"{$a->input}" no es el nombre de {$a->formula}.';
$string['hint_name_wrong_roman'] = 'Revisa el número romano. Es la carga del ion metálico, así que calcúlala a partir de la carga del ion negativo.';
$string['hint_net_arrow'] = 'Escribe la ecuación completa, con -> entre los reactivos y los productos.';
$string['hint_net_atoms'] = 'Las sustancias son correctas, pero {$a->element} no está balanceado: {$a->left} a la izquierda, {$a->right} a la derecha.';
$string['hint_net_carbonic'] = '{$a->input} se descompone en agua y un gas. Escribe esos productos.';
$string['hint_net_charge'] = 'Los átomos están balanceados, pero la carga no: {$a->left} a la izquierda, {$a->right} a la derecha.';
$string['hint_net_diatomic'] = '{$a->input}: este elemento existe como molécula de dos átomos.';
$string['hint_net_dissolved'] = '{$a->input} está en el agua como iones separados. Escribe solo el ion que reacciona.';
$string['hint_net_formula'] = '{$a->input}: revisa esta fórmula.';
$string['hint_net_lowest'] = 'Está balanceada, pero no con los números enteros más pequeños.';
$string['hint_net_missing_left'] = 'Falta un reactivo.';
$string['hint_net_missing_right'] = 'Falta un producto.';
$string['hint_net_neutral'] = '{$a->input}: esta sustancia no tiene carga aquí.';
$string['hint_net_other'] = '{$a->input} no va en este lado de la ecuación iónica neta.';
$string['hint_net_protons'] = '{$a->input}: revisa cuántos H^+ se transfieren. Compara los moles del ácido y de la base.';
$string['hint_net_reversed'] = 'La ecuación está al revés.';
$string['hint_net_spectator'] = '{$a->input} está en los dos lados. Es un ion espectador, así que no lo escribas.';
$string['hint_net_together'] = '{$a->input}: estos iones se unen en la reacción. Escribe el producto como una sola fórmula.';
$string['hint_net_twice'] = 'Escribe cada sustancia una sola vez en su lado, con un coeficiente delante.';
$string['hint_net_two_arrows'] = 'Usa una sola flecha.';
$string['hint_net_unreadable'] = 'No se pudo leer {$a->input}. Revisa las fórmulas y pon un + entre ellas.';
$string['hint_net_weak'] = '{$a->input}: revisa qué reactivo queda entero. Los sólidos, los ácidos débiles y las bases débiles no se separan en iones.';
$string['hint_not_balanced'] = 'La ecuación no está balanceada ({$a->counts}).';
$string['hint_not_lowest_terms'] = 'La ecuación está balanceada, pero todos los coeficientes se pueden dividir entre {$a->factor}. Usa los números enteros más pequeños.';
$string['hint_not_nr'] = 'Esta reacción sí ocurre. Escribe sus productos.';
$string['hint_should_be_nr'] = 'Revisa si esta reacción ocurre.';
$string['hint_written_differently'] = '{$a->input} tiene los átomos correctos, pero la fórmula no está escrita de la forma habitual.';
$string['hint_wrong_species'] = '{$a->input} no es uno de los productos.';
$string['hintcolumn'] = 'Pista que ven';
$string['howoften'] = 'Frecuencia';
$string['instructionsbalance'] = 'Escribe un coeficiente en cada casilla (déjala vacía para 1) y luego escribe todos los productos con sus coeficientes, separados por signos +, en cualquier orden.';
$string['instructionscoefficients'] = 'Escribe un coeficiente en cada casilla (déjala vacía para 1).';
$string['instructionsconfiguration'] = 'Escribe los superíndices como números normales, por ejemplo 4f14. Los espacios no importan.';
$string['instructionsconjugate'] = 'Si tiene carga, escribe un ^ antes de ella.';
$string['instructionsdata'] = 'Escribe la fórmula sin subíndices. Los elementos pueden ir en cualquier orden. Las mayúsculas importan.';
$string['instructionsdissociation'] = 'Pon un + entre los iones. Escribe un ^ antes de cada carga. No hace falta poner (aq).';
$string['instructionselement'] = 'Escribe el símbolo o el nombre.';
$string['instructionsformula'] = 'Escribe la fórmula sin subíndices, con paréntesis donde se necesiten. Las mayúsculas importan.';
$string['instructionshydrate'] = 'Para el punto de un hidrato, escribe un punto o un espacio, por ejemplo CaCl2.2H2O.';
$string['instructionsion'] = 'Escribe la carga después de un ^, por ejemplo Ca^2+ o Cl^-.';
$string['instructionsname'] = 'Escribe el nombre completo en inglés. Las mayúsculas no importan.';
$string['instructionsnetionic'] = 'Escribe -> para la flecha y un ^ antes de cada carga. Los estados como (aq) son opcionales.';
$string['instructionsnoblegas'] = 'Pon el gas noble entre corchetes. Escribe los superíndices como números normales, por ejemplo 4f14. Los espacios no importan.';
$string['instructionsproducts'] = 'Escribe todos los productos separados por signos +, en cualquier orden. Si no hay reacción, escribe NR.';
$string['ionsof'] = 'Iones de {$a}';
$string['key_all_ones'] = 'Todos los coeficientes son 1, así que dejar todas las casillas vacías ya sería correcto. No uses esta ecuación en una pregunta de solo coeficientes.';
$string['key_coefficients_one'] = 'Una pregunta de solo coeficientes necesita una reacción real con una sola respuesta (sin NR y sin "or").';
$string['key_configuration'] = 'Esta línea necesita el símbolo de un elemento, por ejemplo "Al". Una excepción se puede escribir completa: "Cr = [Ar] 4s1 3d5".';
$string['key_configuration_electrons'] = 'La configuración no tiene el número correcto de electrones para este elemento.';
$string['key_conjugate'] = 'Esta línea necesita dos fórmulas con un H más o menos, por ejemplo "HF → F^-" o "NH3 → NH4^+".';
$string['key_conjugate_charge'] = 'La carga debe cambiar en 1 junto con el H.';
$string['key_data'] = 'Esta línea necesita una fórmula, = y los datos, por ejemplo "C4H8O2 = empirical C2H4O, 88 g/mol" o "C2F3Cl3 = 12.8% C, 30.4% F, 56.8% Cl". Una fórmula molecular también necesita la masa molar.';
$string['key_data_empirical'] = 'La fórmula empírica no corresponde a la respuesta.';
$string['key_data_formulas'] = 'Las fórmulas aceptadas no tienen los mismos átomos.';
$string['key_data_mass'] = 'La masa molar no corresponde a la respuesta.';
$string['key_data_not_smallest'] = 'La respuesta no es una fórmula empírica: sus subíndices se pueden dividir.';
$string['key_data_percents'] = 'Los porcentajes no corresponden a la respuesta.';
$string['key_dissociation'] = 'Esta línea necesita un compuesto, una flecha y sus iones, por ejemplo "CaCl2 → Ca^2+ + 2 Cl^-".';
$string['key_dissociation_balance'] = 'La ecuación no está balanceada para una unidad del compuesto.';
$string['key_dissociation_charge'] = 'Cada ion necesita su carga.';
$string['key_duplicate'] = 'La misma sustancia aparece más de una vez.';
$string['key_formula_charges'] = 'Las cargas de los iones no suman cero.';
$string['key_line'] = 'Línea {$a->line} ({$a->equation}): {$a->problems}';
$string['key_net_balance'] = 'Los átomos o las cargas no están balanceados.';
$string['key_net_ionic'] = 'Esta línea necesita una ecuación, = y lo que se mezcla, por ejemplo "Ag^+ + Cl^- → AgCl = nitrato de plata y cloruro de sodio".';
$string['key_net_spectator'] = 'El mismo ion está en los dos lados.';
$string['key_not_balanced'] = 'La respuesta no está balanceada.';
$string['key_not_lowest'] = 'La respuesta no tiene los coeficientes enteros más pequeños.';
$string['key_other_reactants'] = 'La otra ecuación aceptada tiene reactivos diferentes.';
$string['key_pair'] = 'Una pregunta de nomenclatura necesita líneas como "BaBr2 = barium bromide".';
$string['key_repeated'] = 'Igual que la línea {$a}.';
$string['key_unreadable'] = 'No se pudo leer la respuesta: {$a}';
$string['keyequation'] = 'Respuestas (una por línea)';
$string['keyequation_help'] = 'Una ecuación balanceada por línea, por ejemplo "H2SO4 + Ca(OH)2 -> CaSO4 + 2 H2O". Cada estudiante recibe una línea al azar, como las versiones aleatorias de una pregunta Formulas. Si no hay reacción, escribe los reactivos, una flecha y NR, por ejemplo "Ag + HCl -> NR". Escribe la química como texto simple (H2O, SO4^2-). Si hay dos respuestas correctas, une las dos ecuaciones con "or", por ejemplo "Fe + CuCl2 -> FeCl2 + Cu or 2 Fe + 3 CuCl2 -> 2 FeCl3 + 3 Cu". La primera se muestra como la respuesta correcta.

Opcional: agrega " | " y una nota después de la ecuación; {note} en el texto de la pregunta o en la retroalimentación general la muestra. También puedes usar {reactants}, {products} y {equation}, que muestran la versión elegida. Las líneas que empiezan con # se ignoran.';
$string['keyheader'] = 'Respuesta';
$string['lastsublevel'] = 'Último subnivel de una configuración electrónica';
$string['markcolumn'] = 'Puntuación (sobre 1)';
$string['molecular'] = 'Fórmula molecular a partir de datos';
$string['molecularformula'] = 'Fórmula molecular';
$string['namefor'] = 'Nombre de {$a}';
$string['netionic'] = 'Ecuación iónica neta';
$string['netionicequation'] = 'Ecuación iónica neta';
$string['noblegas'] = 'Configuración electrónica con gas noble';
$string['notlowestcredit'] = 'Crédito si está balanceada pero no con los números más pequeños';
$string['notlowestcredit_help'] = 'Parte de la nota de los coeficientes para una ecuación bien balanceada cuyos coeficientes se podrían dividir todos entre el mismo número.';
$string['pleasetypeanswer'] = 'Escribe una respuesta.';
$string['pleasetypearrow'] = 'Escribe la ecuación completa, con -> para la flecha.';
$string['pleasetypecaret'] = 'Escribe un ^ (acento circunflejo) delante de cada carga, por ejemplo Sr^2+.';
$string['pleasetypecoefficients'] = 'Escribe al menos un coeficiente.';
$string['pleasetypeproducts'] = 'Escribe los productos.';
$string['pleasetypesign'] = 'Escribe + o - en cada carga, por ejemplo Sr^2+.';
$string['pluginname'] = 'Respuesta química';
$string['pluginname_help'] = 'Los estudiantes escriben química y se califica como química: productos en cualquier orden, balanceo revisado, crédito parcial y pistas sobre errores comunes al escribir.';
$string['pluginnameadding'] = 'Agregando una pregunta de Respuesta química';
$string['pluginnameediting'] = 'Editando una pregunta de Respuesta química';
$string['pluginnamesummary'] = 'Los estudiantes completan una ecuación química: coeficientes para los reactivos dados y todo el lado de los productos escrito en una casilla, en cualquier orden. Se califica por la química, con crédito parcial y pistas.';
$string['previewsinclude'] = 'Incluir las vistas previas de profesores';
$string['previewsleaveout'] = 'No incluir las vistas previas de profesores';
$string['privacy:metadata'] = 'El tipo de pregunta Respuesta química no guarda datos personales.';
$string['productsbox'] = 'Productos';
$string['regradeissuenumversions'] = 'La nueva versión tiene un número diferente de ecuaciones, así que no se pueden recalificar los intentos con ella.';
$string['showhints'] = 'Mostrar pistas de escritura';
$string['showhints_help'] = 'Después de un intento, muestra pistas específicas como "no está balanceada", "revisa las mayúsculas" o "este elemento es diatómico".';
$string['speciesweight'] = 'Parte de la nota por los productos correctos';
$string['speciesweight_help'] = 'El resto de la nota es por los coeficientes. Los coeficientes solo dan crédito cuando todos los productos son correctos.';
$string['studentstyped'] = 'Los estudiantes escribieron';
$string['symbols'] = 'Símbolos';
$string['timesof'] = '{$a->times} de {$a->answered}';
$string['typeformula'] = 'Del nombre a la fórmula (los estudiantes escriben la fórmula)';
$string['typename'] = 'De la fórmula al nombre (los estudiantes escriben el nombre)';
$string['typesymbol'] = 'Escribir {$a}';
$string['wronganswers'] = 'Respuestas químicas incorrectas comunes';
$string['wronganswers_desc'] = 'Lo que los estudiantes escribieron en preguntas de respuesta química y que era incorrecto o solo en parte correcto, lo más común primero. Solo cuentan los intentos terminados.';
$string['wronganswersmore'] = 'Solo se muestran las {$a} respuestas más comunes.';
$string['wronganswersnone'] = 'Todavía no hay respuestas incorrectas.';
$string['yields'] = 'produce';
$string['youtyped'] = 'Escribiste:';
