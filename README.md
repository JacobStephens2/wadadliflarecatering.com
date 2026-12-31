This is the website for Wadadli Flare Catering, accessible at https://wadadliflarecatering.com/.

See [DEPLOYMENT.md](DEPLOYMENT.md) for the server-side setup git cannot track:
`private/.env` permissions (a security requirement, not a preference), the
directories the review refresh needs to write, and the systemd units that keep
Google reviews current.

Fast Lead intake and Mail transport regression checks (PHP 8.3 with mbstring,
Node.js; no MySQL, Composer, credentials or network access required):

```bash
php tests/lead_intake.php
php tests/email.php
node tests/submit-button.cjs
```

Database credential checks (PHP 8.3 with PDO MySQL; no server, Composer,
credentials or network):

```bash
php tests/database.php
```

`open_database()` refuses a missing or empty user or password, whether those
values come from the environment or from a config array, before it connects.
The refusal names neither value. A non-empty user and password are still
passed to the server, and an empty host or database name still uses the
current default.

Fast Quote lead inspection checks require PHP 8.3 with PDO MySQL and a
loopback built-in server that the test starts and stops.

```bash
php tests/check_quotes.php
```

Both `check_quotes.php` scripts answer 404 with no body over HTTP and
never reach the database; from the CLI they still run, which without
credentials means reaching `open_database()` and reporting its refusal.

End-to-end form regression checks (PHP 8.3 with PDO MySQL and mbstring, plus
MySQL/MariaDB server binary at `/usr/sbin/mysqld`):

```bash
php tests/forms.php
```

`tests/forms.php` initializes a disposable MySQL/MariaDB instance with the
`master` schema, preserves an existing lead through the migration, and runs
both form POST pipelines against an isolated temporary rate-limit directory. It
stops its server and removes its temporary data on exit. SMTP and Turnstile are
replaced only at their external boundaries; no production credentials are loaded
and no emails are delivered. To run one scenario, pass `legitimate`,
`migration`, `flagged`, `rejections`, `validation`, `duplicates`, `nul-date`,
`replayed-token`, `db-outage`, or `quote-inspection`.

```bash
php tests/forms.php quote-inspection
```

The `quote-inspection` scenario runs both CLI entry points from a separate
working directory against the disposable database over its local socket. It
checks the exact empty and two-lead reports, including order and `N/A` values.

Menu regression checks for Pan menus, Buffet packages, the Event entrée menu,
the Experience menu, and the Vegetable menu require PHP 8.3 with DOM support.
They run without Composer, a database, credentials, or network access.

```bash
php tests/menu.php
```

Checks both rendered Pan menus and their three page callers for complete card
order, pan sizes, prices, heading levels, escaping and related links. Checks
the Buffet package renderer and the Weddings, Corporate Events, and Private
Events pages for tier order, prices, inclusions, pricing notes, and placement.
Checks every Event entrée menu selection directly and on those three pages
for heading and dish order, card layout, escaping and placement before
Vegetarian Options. Valid selections return HTML silently. Unsupported
selections throw before output.
Checks the Experience menu directly and both experience pages for serving
portions, both protein selections with one shared price table, add-on order
and prices, placement around Hot Sides and the BBQ-only sauce section,
escaping, and an unsupported protein selection. Checks both Vegetable menu
fragments and all four pages for dish order, card grouping, pan prices,
ingredient notes, escaping, and links to the vegetarian section and pricing.
Checks the platter price on Vegetables and in the wedding promotion. The
vegetable and pick-up pages keep their own serving copy.
Page checks run in isolated PHP subprocesses with `ENV_LOADED` defined before
the site bootstrap, an empty environment, remote file access disabled, and
mail and network functions disabled.

Reviews regression checks (PHP 8.3 with DOM support; no Composer, database,
credentials or network access required):

```bash
php tests/reviews.php
```

Checks the Reviews module through its interface with a fake Google Places
fetch and a temporary directory: curated/captured/live precedence and
ordering, source filtering, display-ready record shape and date labels, the
rating summary, and the whole refresh cycle (atomic cache write, harvest
capture, edited-wording replacement, failure handling, and the
unseen-review gap), plus the refresh script's output lines and exit codes.
Page checks render the home page and the reviews page in isolated PHP
subprocesses the same way as the menu checks, with the module's test
override pointed at the same temporary directory.
