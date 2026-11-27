# Importing results

An import **brings in what is new**. It creates one tournament per result list — a file, or a sheet
of a workbook — and writes the results underneath it. It never changes a result that is already
there: correcting one is a different job, and the way to it is to take the import back and apply it
again.

**This is the only way results enter the system**, and it has a review step. The live system was 
stocked from a partial dump instead, see [Moving the data](deployment.md#moving-the-data). 

## From the panel

`/verwaltung/ergebnisimport` → *Ergebnisse hochladen*.

1. **Upload.** One import belongs to **one event**, chosen here, and holds all the files of it —
   the longsword, the sabre and the rapier of the same weekend. That is not only convenience:
   somebody who fenced several of them appears in several files, and only within a single import is
   that person created once instead of once per appearance. A file may hold one tournament or one
   per sheet; organisers send both, and the template's own *Beispiel* sheet is skipped. Each file is
   read on upload, to the end: a sheet that is not the template is refused while the dialogue is
   still open, together with **everything else wrong with every file**, so a file goes back to its
   sender once rather than once per mistake.
2. **Map** (`/zuordnen`). Per tournament: which standing and year, **which tournament system**, **how
   many took part**, and whether the field is known to be recorded only in part. The system is
   chosen from the list under *Turniersysteme*, because the template only names it in prose on its
   title line. The field size is proposed from the file's *Turniergröße* column and corrected here
   where the file is wrong — the 2026 Dresdner Fechtschul listed 28 placements under a stated size
   of 25. A file that turns out to be wrong is exchanged with *Datei ersetzen*, and one that comes
   later is added with *Datei hinzufügen*; what was settled for a tournament that is in the new file
   again stays. The tournament is **not** created here.
3. **Match** (*Abgleichen*). Every line is compared against the database and stored as a row,
   **carrying what the matcher believes**: the fencer it found, the club, and what to do with them —
   *Vorschlag verwenden* where somebody was found, *Neu anlegen* where nobody was. The one row it
   forms no belief about is one whose placement is not a placement (`Verletzung/Aufgabe` and the
   like); that cannot be written under any answer, so it is left blank and holds the import up.
4. **Review.** Read down a filled column and correct what is wrong, in the table itself — the
   fencer, the club and the action are all editable in place. What the belief is worth stays next
   to it as a confidence and a score, *Nur unsichere Vorschläge* filters to the ones worth a second
   look, and how many there are is named again in the confirmation before the write.
   **Anonymisieren** is a column of its own: a starter the organisers had already anonymised —
   *Anonymer Fechter* in the file — is ticked in advance and becomes a new record with no name and
   no club, marked as anonymised from the start, exactly as if it had gone through the panel's
   action. Ticking it makes the row a new record; picking a fencer or *überspringen* clears it. A
   row named *Anonymer Fechter* that is not ticked is refused at the write — that placeholder stored
   as somebody's name is what this column replaced, and it read as anonymous everywhere while being
   marked as such nowhere.
5. **Apply.** One tournament per result list, then the results. Its field size and system are the
   ones settled at step 2 — those two are exactly what would otherwise be copied across by hand, and
   the field size is what every point in the standing is computed against. *Probelauf* does the
   whole thing and rolls it back.

**The template is accepted as a spreadsheet or as text.** A csv may be separated by semicolons,
commas or tabs, and may be UTF-8 or the cp1252 that Excel writes on a German machine. None of that
is asked of the sender: each delimiter is tried and the one whose header comes out as the template
wins, and the encoding is decided by whether the bytes are valid UTF-8. Reading a name as the wrong
encoding loses its umlauts silently, which is the one thing a list of people may not do. The
extension is not trusted either — a workbook saved as `.csv` and a csv named `.xlsx` both go
through, because the file itself can be made to say which it is.

The tournament is created at step 5 and not at step 2 on purpose: a review somebody abandons then
leaves nothing behind, rather than an empty tournament that later reads as a real one whose results
nobody entered.

**Three guards against importing the same thing twice**, which matters more here than it used to,
because a second run would no longer produce a duplicate result — it would produce a second
tournament with a full field, and nothing downstream would look wrong:

- a tournament of that standing already exists at that event;
- two files of one import are headed for the same standing — and since the import is one event,
  that is the same thing;
- a row whose fencer already has a result in that tournament is set aside and counted separately in
  the report, rather than skipped quietly.

What a sheet says about a person is a suggestion, never an instruction: what it says about somebody
already on record is shown in the review step, never written silently, and an empty cell never means
"delete what is there".

## Taking one back

`Import zurücknehmen`, on the review page of an import that has been applied. There is a dry run
beside it that says what would go.

It removes **the results this import wrote** — named by the `result_id` each row kept, not searched
for — and a tournament that is left with none, since it only ever existed for this import. A
tournament that still holds a result somebody entered by hand stays.

Fencers and clubs stay. A later import may be using them by now, and one without results bothers
nobody; the summary names those that are left over so somebody can decide. **Anonymous starters
are the exception** and go with their last result: no later import can be using one, since the
matcher never suggests an anonymised record, and there is nobody left in it to keep. Remembered club
spellings stay too — that a spelling means that club is still true afterwards.

It refuses when **a result has been edited since the import was applied**. Somebody has corrected
something by hand, and taking the import back would throw that away without asking.

Afterwards the import is back in review with its rows intact, so the mistake can be corrected and
the import applied again. That is the point of it: a mis-import is a thing to redo, not a thing to
repair by hand.

## From the console

The same matching and the same writing, for when the panel cannot be reached. The review step is a
csv instead of a table, and the tournament has to exist beforehand.

```shell
php artisan import:results-prepare storage/exchange/2026/*.xlsx \
    --tournament="Dateiname=T7H565C5" --out=storage/exchange/import-review.csv
php artisan import:results-apply storage/exchange/import-review.csv --dry-run
```

Only `aktion`, `anonymisieren` and the two id columns are meant to be edited; `hinweis` is the
matcher talking back. `aktion` takes `use`, `create` or `skip`; `anonymisieren` is `1` for a row the
organisers had already anonymised, and goes with `create` only. The former `create_inactive` is
refused with a note saying so, and a file from before `anonymisieren` existed is still read, as if
the column were empty. `--remember-aliases` records corrected club spellings so the next import
resolves them on its own.

## Club spellings

A spelling names one club. The lookup folds a name before it compares — lower case, no punctuation,
no `e. V.` — so `ESK Augsburg` and `ESK-Augsburg e. V.` are one key, and the same key belonging to
two clubs would resolve to whichever row was read last. Several clubs already carry a handful of
spellings that fold together; that is harmless, because each set sits on one club. What is refused
is the other case: a spelling another club already holds, or one that is another club's *name* —
a name wins over an alias, so such a row would be stored and then never read. The importer leaves
the recorded decision standing, writes the results under the club the review screen picked, and says
in the summary that the spelling was not remembered. The panel refuses the entry outright.
