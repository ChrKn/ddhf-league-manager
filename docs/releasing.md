# Releasing

The version is written down in one place: the topmost release heading in `CHANGELOG.md`. The footer
reads it from there and links the file as a page at `/changelog` — English in both languages. Nothing
else carries a number, so there is nothing else to bump.

Count per release, not per commit: anything breaking raises the first number, otherwise any new
feature the second, otherwise the third — and the numbers to the right go back to 0. Breaking here
means somebody who relied on something has to change: a field in the API or under `/data`, a public
address, the import template, or a deployment that needs more than `migrate`.

The changelog is for the people who use the system — readers of the site, maintainers of the data,
API clients. Changes that only touch development or the repository (the README, the licence file,
the local dev setup) do not go in it.

1. Note changes under `## Unreleased` as they are made.
2. On `develop`, rename that heading to `## x.y.z - <date>` and commit it.
3. `git switch master`, `git merge --no-ff develop -m "Release x.y.z"`, `git tag vx.y.z`.

Tags go on `master` only, always with a `v`. `php artisan deploy:check` holds the version in the
changelog against the nearest tag and fails when they differ — the sign of a release tagged without
renaming *Unreleased*. On a server without a repository it says so and moves on.
