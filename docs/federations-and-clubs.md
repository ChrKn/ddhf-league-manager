# Federations and clubs

A club can belong to more than one federation, and the two it belongs to are not the same sort of
thing. `federations` therefore holds a **kind** — see `App\Federations\FederationKind`:

| Kind            | What it is                                                   | On record         |
|-----------------|--------------------------------------------------------------|-------------------|
| **Dachverband** | a country's governing body                                   | DDHF, ÖFHF, FEDER |
| **Verbund**     | a school or network clubs join alongside one, across borders | INDES             |

INDES Kulmbach is in the DDHF and in INDES; INDES Salzburg is in the ÖFHF and in INDES. One column
could hold one of the two, and there was no honest way to pick.

## Membership does not travel

Every club states its own, all of them, and nothing is inherited through a network. Both clubs above
are in INDES and only one of them is ours — passing membership down through INDES would put Salzburg
in a German standing. The other side of the same point: INDES Halle is called that and is not a
member. Nothing here ever reads a name.

## Being in the DDHF is what decides a standing

No flag, nowhere to set it wrongly. A result records the federation it was fenced for — ours where
the club is a member, the club's national federation otherwise, and never a Verbund, because
belonging to INDES says nothing about who ranks you. See `Group::scoringFederation()`.

That record is a snapshot taken at the import. Entering a membership today changes nothing that has
already been scored; it applies to what is imported afterwards. This is the same rule that keeps a
club changing federation from rewriting last year's standing.

The snapshot is taken from the memberships a club holds *now*. Importing an old tournament for a club
that has since joined or left therefore writes the wrong federation, and nothing catches it — check
by hand when importing old results. Storing joining and leaving dates would fix the cause, and was
deliberately decided against: membership history is the federation's to publish and none of a
tournament system's business.

## The Kulanzregelung

**One exception, and it is written down rather than worked out.** The federation's Kulanzregelung
lets the last tournament somebody took part in before their club joined count, on application. It is
granted case by case and never automatically, because the thing that decides it — whether an
application was made and approved — appears in no date, no club and no result.

So `results.counted_on_request` holds the grounds, and a standing counts the result when it is
filled. Not by writing the federation onto the result: that column says who the club belonged to on
the day, back-filling it would state a membership that never existed, and the next person checking a
standing against the members list would find a discrepancy with nothing to explain it. An exception
should look like a mistake. It is a free text field and not a switch, so a granted exception can
never stand there without saying who granted it. Set it in the panel on the result, or filter for
the ones that carry it.
