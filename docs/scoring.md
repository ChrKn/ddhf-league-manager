# How a tournament is scored

Points are never stored. Every page, the API and the data browser work them out from three things:
the placement, the size of the field, and the season's points table (`seasons.scoring_matrix_id`).
Whether a tournament counts **at all** is decided in one place, `App\Standings\SeasonScoring`, and
everything that shows a standing, a step through it or a tournament's points asks there.

## The threshold belongs to the season, not to the table

The official DDHF table is one table; its columns for 5, 9 and 17 entrants carry the remark "gilt
nur für nicht offen Langschwert". So `seasons.min_participants` holds the smallest field a season
scores, and the matrix stays the table. Empty means the season has no rule of its own and the matrix
alone decides, which is how every season stood before 1.8.0. A tournament is scored when

```
(N ≥ min_participants  OR  min_participants is empty  OR  the tournament is scored on decision)
AND  the matrix has a column for N that awards something
```

The second half is the matrix's own floor - most tables end in a band of zeros below 5 - and nothing
lifts it.

## Scored on decision

The federation can decide to score a tournament that fell short of the season's threshold - 22
fenced, 25 had registered, three cancelled after registration closed. That is a record on the
tournament, not a correction made on the side: `tournaments.scored_on_decision` holds the grounds
(like `results.counted_on_request`, a text rather than a switch, so a decision always says why),
`decided_on` the day, which the panel requires once there are grounds, and `announcement_id`
optionally the announcement that made it public. The decision lifts the season's threshold and
nothing else. The points are still the season's matrix, at the field that fenced (22, never the 25
registered), and there is no matrix of its own on a tournament. A decision cannot turn a field below
the matrix's floor into points either. The site shows the decision on the tournament, with its date
and grounds, and marks the tournament in the standing.

The rule the federation decides by (how many cancellations, who may decide, that it applies to every
tournament meeting it) is the federation's and not in the code.

## N is who fenced

`tournaments.participant_count` counts everybody who fenced at least one bout. Somebody who
cancelled before their first bout is not in it, whatever the registration list says. Three kinds of
somebody on a start list are told apart:

| Who                          | Result                                               | In N |
|------------------------------|------------------------------------------------------|------|
| fenced to the end            | yes                                                  | yes  |
| fenced and gave up (injured) | yes, at the place they went out on, marked "Aufgabe" | yes  |
| registered, never fenced     | none - no name, no reason                            | no   |

`results.withdrew` is only the "Aufgabe" on the list; it changes neither points nor N.
`tournaments.registered_count` is how many had registered when registration closed. It is evidence
for a decision and shown as "25 gemeldet · 22 angetreten"; **no point is ever read at it**, because a
number a longer registration list could raise would be worth raising. The ones who did not fence are
only ever the difference between the two. Their reason is not recorded anywhere: it is usually
illness, which is health data.

The import recognises rows for no-shows that organisers sometimes send along ("nicht angetreten",
"n.a.", "DNS", "abgemeldet" …, see `App\Import\NoShow`). They are planned as skipped, left out of the
rows the field size is checked against, and their number is mentioned as a proposal for "Gemeldet",
which the import never writes. "Aufgabe" or "Verletzung" is not a no-show; that row is left to the
reviewer, who enters the place they went out on.

## Choosing a category

A weapon can be fenced in two categories in the same year — *Damen+* and *offen* — and a fencer may
belong in one of them only. The structure for it is built and switched off: `fencer_season` records
the choice, and `seasons.division_choice_required` decides whether a season asks for one. It is off
everywhere, which keeps the years up to 2024 exactly as published, because until then the federation
ranked the same person in both lists at once. `php artisan standings:division-choices` lists the
results this affects.

Column five of the DDHF template, `RL-Gender`, is the organiser saying which field somebody entered.
The import does not read it. It is not a property of the person, and it is emphatically not
`fencers.gender`; it is a declaration per tournament, while `fencer_season` holds one per season.
