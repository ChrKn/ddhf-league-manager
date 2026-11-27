# Maintaining the data

## Deleting

A record may be deleted **while nothing points at it**, and not afterwards. That clears away an
event created by accident or a duplicate ruleset — which is what a delete is legitimately for — and
makes a hole impossible, a hole being by definition something that was pointed at. Where a record
should stop being used rather than cease to exist, the *Aktiv* switch already says so.

Two different failures used to hide behind that one button, and only one of them looked like a
failure.

The load-bearing references are `RESTRICT`, so the database refused them itself: a fencer with
results, a tournament with results, a season with tournaments. But it refused as a raw SQL error,
which tells whoever clicked nothing they can act on.

The dangerous ones are the references that are `SET NULL`, because those **succeeded**:

| Deleting a | quietly sets | with the effect that |
|------------|--------------|----------------------|
| federation | `results.federation_id` → null | **every standing empties** — a standing scores nobody whose result does not name our own federation |
| club       | `results.group_id` → null      | the club comes off every historical result |
| ruleset    | `tournaments.ruleset_id` → null | results drop out of a ruleset-mode standing |

No error, no warning, and nobody notices until the tables move. `App\Filament\Support\Dependents`
holds what protects what, in one file rather than a line per resource, so the list can be read
against the database's own foreign keys in one sitting — which is the only way to notice one going
unguarded.

Bulk deletion is gone from the tables of record altogether. A bulk delete that half succeeds is
neither a correction nor a clean failure, and nobody can tell afterwards which half went.

What stays freely deletable is working material: API keys, a club's aliases and locations, and
result imports.

## One person, entered twice

A name that arrives spelled differently from one year to the next becomes two records, because the
matcher will not join what it cannot be sure of — which is the right answer for a matcher to give.
Somebody who *is* sure says so:

```shell
php artisan fencers:merge <bleibt> <wird aufgelöst> [...]   # --dry-run first
```

Records are named by their public id, never by their name: two records worth merging are two records
whose names differ, so the name is the wrong handle, and the id is what the data browser puts in
front of whoever noticed.

Results, import rows and ranking choices move to the surviving record; a field the survivor has
nothing in is filled from the others where they agree and left empty where they do not — knowing
that two records are one person is no reason to think the command can pick between two birth dates.
It refuses when the merge would give one person two placements in one tournament, and when either
record has been anonymised, since what identified them is gone and there is nothing left to check
"same person" against.

The merged record is deleted and its id stops resolving. Take a dump first.

## Looking at a Best Three standing

Best Three adds a fencer's three best tournaments and drops the rest, so the page has to show which
three: the counting results come first, the others are greyed out below a rule. The federation has
never fenced more than two tournaments in one season, so that case is nowhere in the live data and
cannot be looked at there.

```shell
php artisan standings:preview-best-three          # three fencers, five tournaments, prints the URLs
php artisan standings:preview-best-three --remove # and away again
```

Everything it creates is written down as it goes, and `--remove` deletes exactly those ids and
nothing else — a demonstration standing must not end up in the real data. While it stands it
appears in the standings list like any other. Run it locally, not on the live system.
