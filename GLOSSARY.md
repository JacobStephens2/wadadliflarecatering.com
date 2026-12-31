# Glossary

**Buffet package** — an event menu tier with a displayed per-person price range
and a fixed list of included selections. The current tiers are Essentials,
Premium, and Luxury.

**Event entrée menu** — the ordered chicken, fish, pork and beef or beef and
veal suggestions for Weddings, Corporate and Private Events, with one name
per dish and a selection per event.

**Experience menu** — the BBQ and Caribbean experience price list behind one
seam: the shared serving portions, the two protein selections with one record
per shared dish, and the shared cold sides, gallon drinks, other items, and
catering supplies.

**Lead intake** — unified Contact and Quote submission handling behind one
seam: anti-spam guard rendering, request parsing, validation, locked
self-purging rate limits, 10-minute MySQL deduplication, combined spam
flagging, persistence, and notification assembly wired to external Turnstile
and Mail transport ports.

**Mail transport** — single-purpose outbound email delivery adapter using
PHPMailer SMTP when available and falling back to RFC-quoted `mail()` with
injected SMTP configuration and no spam rules or form templates.

**Pan menu** — an ordered selection of dishes with displayed names and
prices for their offered pan sizes; the current selections are Starches and
Hot Sides.

**Quote lead inspection** - the CLI report that counts stored quote requests
and lists their details newest first.

**Reviews** — the site's review list and Google rating summary behind one
seam: curated archive, harvest store, and live cache merged newest-first
into display-ready records, plus the hourly refresh that fetches, caches,
captures, and reports the unseen-review gap, wired to an external Google
Places port.

**Vegetable menu** — the ordered vegetable sides, per-person grilled platter
and vegetarian entrées shared by event suggestions and the Vegetables pricing
page, with one record per dish and prices for the sizes offered.
