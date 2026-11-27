# API

The REST API under `/api/…` is read-only. Requests are authenticated with an ordinary bearer token —
`Authorization: Bearer <key>` — and a refusal answers with `WWW-Authenticate`, so a client that has
never seen this API can read what it was meant to send.

This is separate from the public, unauthenticated data under `/data/…`, which holds only what the
site shows — see [Deployment](deployment.md#indexing-and-the-machine-readable-copy).

## Keys are not readable

Keys are managed in the admin panel. An API key is stored as an HMAC-SHA256 digest of itself, keyed
with `APP_KEY`, alongside its first eight characters. Nothing in the table can be turned back into a
working key, which is what makes a dump of it harmless — and it is why the row is worthless on any
other installation, since the secret it was hashed with stayed behind.

As a consequence the following applies:

- **A key is shown exactly once**, on the page you land on after creating it, with a copy button. It
  is never displayed again, and nobody — including whoever runs the server — can look it up.
- **A lost key is replaced, not recovered.** *Neuen Schlüssel erzeugen* on the key's page issues a new
  one and invalidates the old one the moment it is confirmed.
- **`APP_KEY` must not change** on a running installation. It never should anyway, because sessions
  and cookies depend on it; the difference here is that changing it invalidates every API key at once,
  silently, and the only cure is issuing them all again.

Sixty-four characters drawn from an alphabet of thirty-two is three hundred and twenty bits, so the
digest needs neither a salt nor a slow hash: there is nothing to guess. Showing the first eight
leaves two hundred and eighty.
