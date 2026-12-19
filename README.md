# Chemistry answer question type (qtype_chemanswer)

A Moodle question type where students type chemistry, and it is graded as chemistry rather than as text.

## What students see

```
[ ] H2SO4 + [ ] Ca(OH)2 → [ CaSO4 + 2 H2O        ]
```

- Each reactant has a coefficient box. A blank box counts as 1.
- One box holds the whole product side, products in any order, separated by `+`.
- Chemistry is typed as plain text (H2O, Ca(OH)2, SO4^2-). filter_chemformula shows the reactants, the answer and the hints with proper subscripts.
- **Products only** questions (predict the products, no balancing) have no reactant boxes. For no-reaction questions the answer is `NR`.

- **Coefficients only** questions show the whole equation with a coefficient box in front of every substance. Blank still counts as 1.
- **Naming** questions go both ways: *name to formula* shows `barium bromide` and students type `BaBr2`; *formula to name* shows `BaBr2` and students type the name. The answer is right or wrong. The charge of an ion needs a caret: `SO4^2-`.

Under the box for a formula or an equation:

- **Buttons** type the symbols that are hard to find on a tablet: `^`, `+`, `-`, `→`, brackets or the dot of a hydrate, depending on the question.
- **"You typed"** shows the text with subscripts and superscripts. It doesn't correct anything (`Ca2+` shows a low 2, because the caret is missing) and never says whether the answer is right.

## Report

*Course > Reports > Common wrong chemistry answers* lists what students typed that was wrong or only partly right, the most common first, with the mark and the hint. It counts finished quiz attempts and shows no names. Needs `mod/quiz:viewreports`.

## Grading

- Products are matched to the key in any order. A product typed twice counts once and is flagged.
- **Balance mode:**
  - The products and the coefficients share the mark (50/50 by default).
  - Coefficients count only once every product is right.
  - A balanced equation that isn't in lowest terms gets part of the coefficient share (50% by default).
- **Hints after an attempt** (English, Spanish, Mexican Spanish):
  - not balanced, with atom counts;
  - not in lowest terms;
  - capital-letter slips (Co / CO);
  - missing parentheses;
  - diatomic elements written as single atoms;
  - ionic formulas whose charges don't add to zero;
  - a product typed twice, a missing product or an extra product.
- **Coefficients only:** full marks for the balanced equation in lowest terms, part of the mark (50% by default) when it is balanced but not in lowest terms, otherwise 0. The edit form refuses equations whose coefficients are all 1, because leaving every box blank would already be right.
- **Naming:** hints say what is wrong: charges that don't add to zero, subscripts that aren't the smallest, capital letters, missing parentheses; a missing, wrong or unneeded Roman numeral, `bromine` instead of `bromide`, prefixes in ionic names, or a spelling slip. Names are in English; capital letters and extra spaces are ignored.
- P and S are ordinary single-atom elements. Only H, N, O, F, Cl, Br and I are treated as diatomic.

## The key

One field holds the whole balanced equation, for example `H2SO4 + Ca(OH)2 -> CaSO4 + 2 H2O`. For no reaction, use `Ag + HCl -> NR`. The reactants students see come from its left side. The edit form refuses a key that isn't balanced, isn't in lowest terms, or has a substance in it twice.

If two answers are right (Fe can form Fe^2+ or Fe^3+), join the equations with `or`: `Fe + CuCl2 -> FeCl2 + Cu or 2 Fe + 3 CuCl2 -> 2 FeCl3 + 3 Cu`. Either one gets full marks, and the first is shown as the right answer.

Naming questions use pairs: `BaBr2 = barium bromide`. The same lines work in both directions, so one list makes two questions. Other accepted formulas or names are joined with `or`: `HC2H3O2 or CH3COOH = acetic acid`. In the question text and general feedback, use `{name}`, `{formula}` and `{note}`.

Naming also works for polyatomic ions (`SO4^2- = sulfate`; the charge is typed after a caret, as `^2-` or `^-2`), hydrates (`CuSO4·5H2O = copper(II) sulfate pentahydrate`; a period or a space works for the dot), acids and molecular compounds. Each has its own hints.

**Empirical and molecular formulas** are found from data. Each line has the answer and its numbers: `C2F3Cl3 = 12.82% C, 30.42% F, 56.76% Cl`, or `C4H8O2 = empirical C2H4O, 88 g/mol`. In the question text, use `{percents}`, `{empirical}` and `{molarmass}`. The elements may come in any order. Hints cover rounding a ratio like 1 : 1.5, subscripts that aren't the smallest, giving the empirical formula instead of the molecular one, and a wrong molar mass. The edit form checks that the numbers fit the answer.

**Electron configurations** need only the symbol of the element on each line: `Al`. Students type the full configuration, the noble gas notation, or just the last sublevel. In the question text, use `{element}` and `{symbol}`. It also works the other way: show `{configuration}` and students type the element, as a symbol or as a name in English or Spanish. Spaces, commas and `^` don't matter, and both 4s 3d and 3d 4s are accepted. Hints say, for example, that the electrons don't add up, that 3p holds only 6, or that 4s fills before 3d. Every element follows the filling order; to teach an exception, write it out: `Cr = [Ar] 4s1 3d5`.

**Dissociation equations** show a compound, and students type its ions: `CaCl2 → Ca^2+ + 2 Cl^-`. The ions can be in any order, and each charge is typed after a caret: `Ca^2+` or `Ca^+2` (`Ca²⁺` works too). A charge without a caret is pointed out when the page is saved. The state `(aq)` is optional. The right ions and the right coefficients each earn a share of the mark. Hints cover wrong or missing charges, a subscript that should be a coefficient, and polyatomic ions that were split up. In the question text, use `{compound}`.

**Net ionic equations** are typed whole: each line has the equation and what is mixed, `Ag^+ + Cl^- → AgCl = silver nitrate and sodium chloride`. In the question text, use `{given}`. Add other accepted equations after ` or `, for example with H3O^+. Hints cover spectator ions that were left in, dissolved compounds that were not split up, weak acids that were, and whether the atoms or the charges don't balance.

**Conjugate acids and bases** have one pair on each line, the given substance first: `H2PO4^- → HPO4^2-` asks for the conjugate base, `NH3 → NH4^+` for the conjugate acid. In the question text, use `{given}`. The answer is right or wrong, and hints cover the wrong direction, two H^+ instead of one, and a wrong charge.

## Requirements

Moodle 5.2 or 5.3. filter_chemformula is recommended.

## Licence

GNU GPL v3 or later.
