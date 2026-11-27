# Deployment

The live system runs at All-Inkl under https://ranglisten.ddhf.de/. What a host has to offer is
short: PHP, MySQL and something that fires every minute — a crontab entry, or a control panel that
can fetch a URL. Nothing about outgoing mail, since the application never posts a message itself,
and nothing about long-running processes, since the queue worker is started by that same timer.

## Requirements

- **PHP 8.5** with the extensions the dependency tree asks for. `php artisan deploy:check` reads that
  list out of `composer.lock` and says which are missing, rather than repeating it here where it
  would go stale. The three worth checking on a host you do not control are **`intl`**, which
  `filament/support` requires and which is not always switched on; and **`zip`** and
  **`xmlreader`**, which OpenSpout needs to read the xlsx files an import arrives as.
- **MySQL 8.0.3 or newer, or MariaDB.**
- **No Node.js.** The site uses no Vite bundle and Filament ships its assets built.

`pdo_sqlite` belongs to the test suite rather than the server — the tests run against an in-memory
SQLite database, which is why `deploy:check` reads only the production half of the lock file.

## Moving the data

A database prepared locally can be transferred. Every table here is `utf8mb4_unicode_ci`, and with
the umlauts, the ß and the Polish and Greek names in this data that is the one thing that must not be
got wrong: create the live database with the same character set and pass
`--default-character-set=utf8mb4` at both ends.

**1. Let the live system build its own schema.**

```shell
php artisan migrate
```

The tables then match the code exactly and the `migrations` table records what has run. Do not copy
the schema.

**2. Dump the content, and only the content.**

```shell
mysqldump -u user ddhf_standings --default-character-set=utf8mb4 \
  --no-create-info --complete-insert \
  --result-file=inhalt.sql \
  disciplines divisions standings scoring_matrices seasons rulesets \
  federations groups federation_group group_aliases group_locations fencers \
  events event_group tournaments results fencer_season
```

That order is not alphabetical and should not be sorted: no row can be inserted before the row it
points at.

`federation_group` is the one that is easy to lose: it holds which federations a club belongs to.
Nothing fails without it, and the standings even look right, because each result carries its own
federation. But the clubs lose their memberships in the panel and the API, and the next import
writes no federation onto anything - so its results score for nobody, and that is the first anybody
notices. A table added by a later migration belongs in this list as well, unless it is named in
[What must not travel](#what-must-not-travel).

`--result-file` rather than `> inhalt.sql`, and that is not a matter of taste: PowerShell writes a
redirection in UTF-16 with a byte order mark in front of it, and MySQL then stops on the very first
statement with *ASCII '\0' appeared in the statement*. Letting mysqldump write the file itself means
no shell touches the bytes.

**3. Import it, then create the accounts by hand.**

```shell
mysql -u <user> -p <database> --default-character-set=utf8mb4
```

```
source /path/to/inhalt.sql
```

Read in by the client rather than piped through `< inhalt.sql`, because `-p` without a password
attached asks for one, and an ask with stdin redirected reads the first line of the SQL file as the
password. If the password has a quote in it, put it in `~/.my.cnf` (mode 600, the value unquoted)
and leave `-u` and `-p` off entirely.

```shell
php artisan make:filament-user
```

The API key is created afterwards in the admin interface. Do not carry one over — see
[Keys are not readable](api.md#keys-are-not-readable).

### The other way round: the live data into a local copy

The same dump, taken on the server and fetched with `scp` into `storage/exchange/` - it is personal
data, so delete it on the server afterwards. Locally, take a dump of what is there first, then:

```shell
php artisan migrate:fresh
mysql -u <user> <database> --default-character-set=utf8mb4 -e "source storage/exchange/inhalt.sql"
php artisan make:filament-user
```

`migrate:fresh` builds the schema the local code expects and empties every table, the local
accounts included, which is why one is created again at the end. `--complete-insert` is what lets a
local copy that is a migration ahead read a dump from a server that is not: the new columns take
their defaults. The other direction does not work - a column the server has and the local code does
not stops the import - so bring the code up to date first.

## What must not travel

**`storage/exchange/` above all.** 

The tables left out of the dump above are left out on purpose:

| Table                               | Why it stays where it is                                     |
|-------------------------------------|--------------------------------------------------------------|
| `users`                             | accounts with passwords of their own installation            |
| `api_keys`                          | hashed against that installation's `APP_KEY` — dead weight anywhere else |
| `sessions`, `cache`, `cache_locks`  | local state, meaningless elsewhere                           |
| `exports`, `imports`, `job_batches` | they point at files that do not exist there                  |
| `failed_import_rows`                | working material                                             |
| `result_imports`, `result_import_sheets`, `result_import_rows` | the panel's import history; it points at uploaded files that stay where they were uploaded |

The results themselves are not encrypted, so `APP_KEY` does not matter for the data. It matters for
sessions and cookies, and for `api_keys`. Every installation generates its own.

## One thing on a timer

Everything this application does on its own hangs off one timer, and nothing else. `php artisan
schedule:list` shows what it drives. Two things, at the moment:

- **Finished exports are deleted** after four weeks, with their files and their notifications.
- **The queue is worked**, a minute at a time — imports, exports, and the password reset mail.

That second one is worth a word, because it is not how a queue is usually run. There is normally a
worker process that is started once and left alone; shared hosting has nowhere to keep one. So
instead of a worker that lives forever, the timer starts one that drains what is there and exits:
`queue:work --stop-when-empty --max-time=…`, guarded by `withoutOverlapping(10)` so an export that
takes longer than a minute does not collect a second worker on top of it. The ten minutes there are
deliberate: that lock otherwise holds for a day, and a worker the host kills rather than lets finish
never releases it — which would stop the queue until tomorrow without a word being said.

The application never notices any of this — same connection, same `jobs` table, same code doing the
dispatching. **On a development machine the timer does nothing at all**, because nothing there runs
`schedule:run`: `composer dev` keeps a real `queue:listen` open instead, which reloads on a code
change and is what you want while writing a job. Local and server differ in who drains the queue,
not in anything that is deployed.

### On a host with a crontab

One line, and it is the whole of it:

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

Leave `CRON_WORKER_SECONDS` alone; the default of 55 gives the worker the minute it has.

### On a host without one

All-Inkl has no crontab. Its control panel offers one kind of timer: **fetch a URL every minute**. So
the scheduler is reachable over HTTP, at `/cron`, and the differences between a crontab entry and a
web request are the whole of `App\Http\Controllers\CronController`.

```
https://ranglisten.ddhf.de/cron
```

with the panel's *HTTP Benutzer* and *HTTP Passwort* fields filled from `CRON_USER` and
`CRON_PASSWORD`. Three things about it are load-bearing:

- **Blank credentials close the route rather than open it.** With either setting empty it answers
  404 to everybody — including whoever also sends nothing, which is the mistake this guards against.
  That is why the route can sit registered on a development machine that never calls it.
- **A refusal is a 404, not a 401.** An address that answers *wrong password* has confirmed it is the
  right address.
- **Silence when the run went well.** The panel mails whatever comes back, once a minute, so a
  success that returns output is 1440 mails a day and a filter rule to hide them — which is how
  monitoring turns into noise nobody reads. `/cron` answers 204 with an empty body when the run
  succeeded and the error with a 500 when it did not, so the mail arrives exactly when there is
  something to know. Put an address in the panel's *E-Mail-Adresse* field and that is the whole
  alerting setup.

Two settings have to be right, and the second one cost an afternoon:

- **`CRON_WORKER_SECONDS`.** A crontab entry gives the worker the minute; a web request gets cut off
  by the server long before that. Twenty seconds is a safe start. Too high and every run is killed
  mid-job — which the ten-minute lock then covers, but killed work is still killed work.
- **`CRON_PHP_BINARY`.** `schedule:run` does not run `queue:work` itself; it starts it as its own
  process, and has to know where PHP is. Symfony's finder takes the running interpreter only when
  the SAPI is `cli` — in a web request it is not, so it guesses: `PHP_BINDIR`, then the PATH. On a
  host that keeps several versions side by side that guess is a PHP this application cannot run on.
  The subprocess then dies, the scheduler throws its output away, and `schedule:run` reports success
  over a queue nothing touched. `php artisan deploy:check` prints the path that belongs here.

The second one is worth recognising by its symptom, because it looks like nothing at all: `/cron`
answers 204, `deploy:check` is green, and a job sits in `jobs` for ever. `php artisan schedule:run`
from a shell empties the queue immediately — and that difference between the shell and the URL *is*
the diagnosis. `/cron` now checks the binary before it starts and answers 500 rather than pretending,
so the same fault today arrives as a mail.

Whichever of the two it is: without it nothing runs, and nothing says so out loud — but
`deploy:check` notices, because work lying in the queue unclaimed is exactly what a timer that never
fires looks like from the outside.

## Indexing and the machine-readable copy

Whether search engines may list the site is one switch. `SITE_INDEXABLE=false` in the environment
sends `X-Robots-Tag: noindex, follow` with every response, and the site's pages then also carry
`<meta name="robots" content="noindex,follow">` in their head — two places to forget rather than
one. The person search keeps the meta whichever way the switch is set: it answers to a name, and
that is findable on the site, not through a search engine.

A header, and **not** a `Disallow: /` in `robots.txt`. Those are not two ways of saying the same
thing. `Disallow` tells a crawler not to fetch the page — so it never reads the noindex either, and
an address it learned about from somewhere else can still be listed, without a description, which
is worse than either outcome on purpose. Letting it in and telling it to keep nothing is the
instruction that works, which is why `robots.txt` stays open and a test says so.

The sitemap hangs off the same switch. `/sitemap.xml` lists every page in both languages — the
front page, the two lists, every released standing and every tournament in one — with each address
naming its German and English version; the search and filtered addresses are not in it. While the
switch is off it answers 404, because a sitemap of pages that ask to be left out is a contradiction
a search engine reports as an error. `robots.txt` is a route rather than a file for the same reason:
its `Sitemap:` line needs an absolute address, which comes from `APP_URL`, and is only there while
the site wants to be found. Nothing in `public/` may be called `robots.txt` again — the web server
would hand that out and the route would never be asked.

The same switch carries the site's machine-readable copy, meant for crawlers that feed language
models. `/llms.txt` says in a few lines what the site is and where the data lies;
`/data/standings.json` and `/data/tournaments.json` list what the two list pages list, and each
standing and tournament has its own document at `/data/standings/{id}.json` and
`/data/tournaments/{id}.json`, linked from its page with
`<link rel="alternate" type="application/json">`. It is **what the page shows and nothing else**:
only released seasons, anonymised entries without club or tournaments, hidden clubs left out, no
`public_id` as a field — and the tournament list is built by `TournamentResults` for both, so the
two cannot drift apart. One document per page, language-neutral, linked from both languages; a
placement comes as its stored value with the German and the English word.

What there deliberately is not: a download of everything, or anything per person. Either would put
together in one request what the site keeps apart — every appearance of one fencer across every
year — which is the same reason there is no page per fencer and the search stays out of the index.
This is not the authenticated [API](api.md) either, which hands out fencers, clubs and federations in
their own right.

Changing the switch is one line in the environment and `php artisan optimize`. Nothing is deployed
for it.

## Mail

*Forgot my password* is the only thing this application sends, and it is what lets anybody but the
maintainer be given an account at all. It goes out **through the federation's Google Workspace**, 
over Gmail's SMTP.

That detour is the whole point. A message a web server posts itself arrives without SPF and DKIM
that line up with the sending domain and lands in spam — reliably so at GMX, Web.de, T-Online and
Outlook, which is most of the federation. Handed to Google, **Google is the sender**: SPF passes
because ddhf.de already authorises it, and Google signs with the domain's own DKIM key. **There is
nothing to add to the DNS**, and nothing about outgoing mail the host has to allow.

In Google, once:

1. The mailbox `<name>@ddhf.de` exists.
2. Two-step verification is on for it — without that there are no app passwords.
3. Create an app password (Account → Security → App passwords). Sixteen characters, and it goes
   into `MAIL_PASSWORD` on the server, nowhere else.

Then the block in `.env.example`, uncommented. Two things there are easy to get wrong:

- **`MAIL_SCHEME` stays empty.** Laravel reads the scheme off the port — 465 means implicit TLS,
  anything else means STARTTLS, which is what 587 wants. `tls` is not a valid value.
- **`MAIL_FROM_ADDRESS` must be the mailbox that authenticates**, or an alias verified in Gmail
  under *send mail as*. Otherwise Gmail rewrites the sender and the address people see is not the
  one configured.

Check it before trusting it:

```shell
php artisan mail:test <name>@example.com
```

It names the transport it is about to use — if that says `log`, it refuses rather than reporting
success — sends straight past the queue so a rejection is visible, and names the three usual causes
when one comes back. In the message that arrives, look at the headers: `spf=pass`, `dkim=pass` and
`dmarc=pass` for ddhf.de is the actual proof that the detour did its job.

## Checklist after a deployment

- **`php artisan deploy:check`** first — it asks most of this list for you and exits non-zero if
  anything is wrong, so it can also be left in a cron entry. The one it matters most for is
  `APP_DEBUG`: left on, Laravel's error page hands out the whole `.env` to anybody who can provoke
  an exception.
- **Check that the timer is actually there and firing.** It fails quietly, and it carries the
  password reset as well, so without it the message is never sent and the page still says it is on
  its way. Requesting a reset and watching the mail arrive is the whole chain in one go; `select
  count(*) from jobs` on a quiet system should be nought a minute later. Where the timer is a URL,
  `curl -u USER:PASSWORD -i https://…/cron` should give back `204` and nothing else — and the same
  address without credentials should give back `404`.
- **`php artisan mail:test`**, then walk through a real reset at `/verwaltung/password-reset/request`.
  The first says mail leaves the machine; only the second says the whole path works.
- **Anybody with an account can open the whole panel**, data browser included — there are no roles,
  and `User::canAccessPanel()` says so in as many words. Accounts are made by hand; that is the only
  gate.
- **Check whether the site is to be found.** `curl -sI https://…/ | grep -i x-robots-tag` says which
  way the switch is set. Once it is on, submit `https://…/sitemap.xml` in the Search Console — after
  checking that the header is gone *and* the page's head no longer says `noindex`; the search is not
  in the sitemap, so its noindex is no objection. A switch that will not come on is usually a second
  `SITE_INDEXABLE` earlier in `.env` (the first one wins), the same name set by the server (which
  beats `.env`), or OPcache still serving the old `bootstrap/cache/config.php` —
  `php artisan config:show site` tells the three apart from the last.
- **API keys** are created on the live system and handed out; the one in `test.http` is local. Copy
  it off the screen while it is there — it is shown once and cannot be looked up afterwards, only
  replaced.
