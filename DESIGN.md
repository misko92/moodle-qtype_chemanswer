# qtype_chemanswer — design (first pass, 2026-12-17)

A question type that grades **typed chemistry by its chemistry**, not by matching text. Equation mode comes first; formula mode (Nomenclature, Moles) comes next. Net ionic, nuclear and half-reactions come later.

## What students see (equation mode)

```
[  ] H2SO4  +  [  ] Ca(OH)2  →  [  ] [__________]  +  [  ] [__________]
```

- The reactants are printed. Each has a small coefficient box. Students type nothing for the reactants except the coefficients.
- Each product spot has a coefficient box and a formula box. **Students can fill the spots in any order.** No state labels, no "salt"/"water" hints.
- The number of product spots comes from the key. A setting can add one extra spot, so the number of spots doesn't give the answer away.
- Students type plain text (H2O, Ca(OH)2, Mn^2+). The review page shows it through filter_chemformula, like everywhere else.
- **"No reaction" questions:** typing NR (any case) in the first spot is the answer.
- **"Products only" questions** (predict the products, no balancing): no coefficient boxes.

## Grading (classes/local/grader.php)

- **Matching:** products are matched to the key by canonical formula, in any order. A formula typed twice counts once, and the duplicate is flagged.
- **Products mark:** matched ÷ max(number of key products, number of products typed). Extra products lower it.
- **Coefficients mark:** only given once every product is right. It is the full share when the coefficients equal the key. If the equation balances but isn't in lowest terms, it gets `notlowestcredit` × the share (default 0.5). Not balanced gets 0, with the off-balance elements shown.
- **Mark:** `speciesweight` × products + (1 − `speciesweight`) × coefficients. The default split is 0.5 / 0.5.
- **Blank coefficients:** a blank counts as 1 by default (`blankisone`). This can be switched off for teachers who want the 1 typed.
- **Feedback codes** (each code becomes a language string; the values go in `{$a}`):
  - Answer problems: `wrong_species`, `missing_species`, `extra_species`, `duplicate`, `not_balanced` (elements with left/right counts, and the charge), `not_lowest_terms`.
  - Writing hints:
    - `case_error`: co, CO vs Co, h2o.
    - `missing_parentheses`: CaNO32 for Ca(NO3)2.
    - `diatomic_hint`: Br, or 2 Cl, for a diatomic element.
    - `charge_not_neutral`: CaCl, Al(OH)2. Only fires when every ion has one fixed charge; never for Fe, Cu and the like.
    - `written_differently`: same atoms but an odd formula, e.g. OH2.
  - No reaction: `should_be_nr`, `not_nr`.
  - Unreadable input: `invalid_<why>`.
- **Allotropes:** P and S are normal single-atom elements, and no hint ever asks for P4 or S8. The diatomic hint covers only H, N, O, F, Cl, Br, I.
- **Key checks for the edit form** (`key_problems()`): `key_not_balanced`, `key_not_lowest`, `key_duplicate`.

## Question data (one table, `qtype_chemanswer_options`)

| field | meaning |
|---|---|
| questionid | |
| keyequation | e.g. `H2SO4 + Ca(OH)2 → CaSO4 + 2 H2O`, or `Ag + HCl → NR` |
| mode | `equation` now; `formula`, `netionic`, `nuclear` later |
| balance | 1 = grade the coefficients, 0 = products only |
| speciesweight, notlowestcredit | partial-credit settings (defaults 0.5 / 0.5) |
| blankisone | 1 = an empty coefficient means 1 |
| extraspots | number of extra empty product spots (default 0) |
| hints | 1 = show the specific writing hints after an attempt (0 = only right/wrong) |

The general feedback and the combined feedback stay as standard Moodle fields, with multilang spans as now. The hint wording lives in lang files (lang/en, lang/es, lang/es_mx), so every question gets the Spanish feedback without anyone translating each question.

## Moodle wrapper (next step)

- **version.php, lib.php, questiontype.php:** save/load options, import/export of Moodle XML (`<keyequation>` and so on), and `get_random_guess_score` = 0.
- **question.php:**
  - `qtype_chemanswer_question extends question_graded_automatically`.
  - Response fields: `r0..rn` (reactant coefficients) and `c0..cn` / `p0..pn` (product coefficient / formula).
  - `grade_response()` calls the grader. `is_same_response`, `summarise_response` and `get_correct_response` are filled in, so review, regrade and the quiz statistics work.
- **renderer.php:** the equation row with inputs. The reactants and the key go through format_text so filter_chemformula shows them. After grading, each spot is ticked or crossed, and the hint lines appear in the language the student is using.
- **edit_chemanswer_form.php:** a key box (live check with `key_problems()`), mode, balance on/off, weights, extra spots.
- **Other files:**
  - backup/moodle2 (backup + restore steps for the options table);
  - classes/privacy/provider.php (null provider);
  - db/install.xml + upgrade.php;
  - tests: PHPUnit (the standalone tests ported), a question generator, and a Behat walkthrough.
- **Mobile app:** not in the first version.
- **CI:** like the other own plugins (5.2, 5.3, main). Public repo misko92/moodle-qtype_chemanswer when the user says so.

## Converting existing questions

A Moodle question can't change type in a new version, so converted questions are **new questions in the same folders**. The old cloze/short-answer version is hidden (status Draft, or a "replaced" subfolder), and old attempts keep their old question. Quizzes draw at random from the folders, so nothing needs re-pointing.

- **90 neutralizations** (Acids and Bases, Core — neutralization):
  - Key = the solution's final equation with the state labels removed, e.g. `H2SO4 + Ca(OH)2 → CaSO4 + 2 H2O`.
  - The "insoluble (solubility rules), so it is a solid" sentence is removed from the solution.
  - Balance on.
- **About 207 predicting-products questions** (Single replacement, Metal + acid, Halogen, Double replacement, Decomposition, Synthesis):
  - Products only. The key is built from the current accepted answers; "NR" questions stay NR.
  - The extra "order does not matter" answer lists (Na+Cl2 / Cl2+Na) are no longer needed.
- **The conversion script:**
  - Reads each cloze question.
  - Builds the key and checks it with `key_problems()`.
  - Checks that every answer the old question accepted is also accepted by the new one.
  - Copies the name, tags, general feedback, the lecture-review link and the idnumber; the old question gets `-old` added to its idnumber.
  - Then the usual flow: look-only on alpha, `--run`, before/after page, prod script.

## Decisions (user, 2026-12-17)
- A blank coefficient counts as 1 (default; no "must type 1" needed for new questions).
- Partial credit as proposed: 50% species / 50% coefficients; balanced-but-not-lowest gets half of the coefficient half.
- Input: layout A, chosen by the user. Each reactant has a coefficient box, and ONE box holds the whole product side ("CaSO4 + 2 H2O", products in any order). A whole-equation box (layout B) may come later for AP.

## As built (v0.1.0, 2026-12-17)
- Data model: one row per question in `qtype_chemanswer_options`:
  - `keyequation`: the whole balanced key, or `… → NR`. The reactants come from its left side.
  - `balance`, `speciesweight`, `notlowestcredit`, `showhints`.
  - The standard combined-feedback columns.
  - All columns are in `extra_question_fields()`, so core's extrafields backup/restore covers them.
- Response fields: `r0..rN` (reactant coefficients, only in balance mode with a reaction) and `products`.
- No `extraspots` or `blankisone` columns: one product box makes spots unnecessary, and a blank always means 1 (user decision).
