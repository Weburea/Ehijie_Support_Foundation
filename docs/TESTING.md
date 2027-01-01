# Testing the website

Two kinds of test protect the site. Run both before every release.

| | What it does | Time |
| --- | --- | --- |
| **PHPUnit** (`tests/Unit`, `tests/Feature`) | 203 automated checks of the code: routes, forms, sign-in, roles, uploads, API, payments, SEO, cookies, security, backups. Runs on its own test database, which is rebuilt each time. | 15 seconds |
| **Browser check** (`tests/browser`) | Opens the site in Chrome and uses it like a visitor and an admin: every page, link, image and form, then real work in the admin. | 3 to 4 minutes |

## 1. PHPUnit

```bash
php vendor/bin/phpunit
```

It uses the database `ehijie_foundation_test` (created on the first run) and the
`array` mail driver, so no email leaves the computer.

## 2. Browser check

The browser check **adds and deletes content**, so it always runs against a
throw-away copy of the database, never the real one. It needs Node 22+ and
Google Chrome. Set `CHROME_PATH` if Chrome is not in the usual Windows place.

Run these from the project folder in Git Bash.

```bash
# 1. A throw-away copy with the starting content, the photos and an owner account
export DB_DATABASE=ehijie_foundation_e2e APP_ENV=local APP_DEBUG=false MAIL_DRIVER=log APP_URL=http://127.0.0.1:8770
php -d variables_order=EGPCS cli.php db:create
php -d variables_order=EGPCS cli.php migrate:fresh --seed
php -d variables_order=EGPCS cli.php media:import
php -d variables_order=EGPCS cli.php user:create --email=sitecheck.owner@example.org --name="Site Check" --role=owner
#    Note the temporary password it prints.

# 2. Serve the copy the way the live host does (compression and cache rules included)
php -d variables_order=EGPCS -S 127.0.0.1:8770 -t public tests/browser/server.php

# 3. In a second window: run the check
SITE_URL=http://127.0.0.1:8770 \
ADMIN_EMAIL=sitecheck.owner@example.org ADMIN_PASSWORD='the password from step 1' \
MAIL_LOG=storage/logs/mail-$(date +%Y-%m-%d).log \
node tests/browser/site-check.mjs
```

`MAIL_DRIVER=log` writes every email to `storage/logs/mail-<date>.log`. The check reads
the admin sign-in code and the newsletter confirmation link from there, exactly as
a person would from their inbox.

The report is written to `storage/logs/site-check/report.md`, with screenshots
beside it. The command ends with an error if any check fails.

**Afterwards**, stop the server and delete the copy:

```bash
mysql -u root -e "DROP DATABASE ehijie_foundation_e2e"
```

Photos the copy imported or uploaded stay in `public/uploads` until removed; they
are never committed (the folder is ignored by git).

**Running it again within 10 minutes?** The contact and Get involved forms accept 5
sends per visitor every 10 minutes, so a second run soon after the first is refused
with 429 (the check says so). Wait, or empty `storage/cache/throttle` on the test server.

### What the browser check covers

**Public site**
- Every page reachable from the home page opens without an error or a script error.
- Every link and button on those pages leads to a page that exists.
- Every image loads; every in-page link (such as `#form` or `#newsletter`) finds its section.
- Every form posts to a real address and is refused without its form token.
- Every page fits a 360px phone screen without sideways scrolling.

**Forms, as a visitor**
- Contact: an empty form is stopped by the browser and, if that is skipped, by the server; a real message is thanked and confirmed by email.
- Get involved: a volunteer, a partner and a give offer are each accepted.
- Newsletter: sign-up, the confirmation email, and its link; without the tick, the visitor lands back on the sign-up with the message, not at the top of the page.
- Home: Recent work moves on to the next outreach by itself, and choosing a year opens that outreach.
- Cookie banner: Reject all hides it and is remembered on the next page.

**Admin**
- Sign-in with the password and the emailed 6-digit code.
- Every admin page and every admin link and button.
- Inbox: the four entries arrive; one is marked done (status buttons, no drop-down) with a note; the spreadsheet holds both; a reply written in the dashboard is emailed to the visitor.
- Subscribers: the confirmed sign-up is listed and exported.
- Newsletters: a draft is previewed, sent as a test to the admin, then sent to the confirmed subscriber with an unsubscribe link.
- Events: a new upcoming event appears on the Events page, the home page (with its countdown), its own page and the API; editing the venue changes the site; deleting needs the tick and removes it.
- News: a story with a photo uploaded from the computer, inside the story form, appears in the news list, on its own page, on the home page, and News joins the menu.
- Gallery: a new album takes two uploaded photos and shows on the website.
- Pages: the home heading is changed, checked on the home page, then put back.
- Settings, Users (a new editor with a temporary password) and the Media library upload.

## Latest results: 1 January 2027

- PHPUnit: **203 tests pass.**
- Browser check: **36 of 36 checks pass**:
  - 29 public pages
  - 69 links, 55 images, 200 in-page links
  - 85 admin pages and 159 admin links
  - every form and admin task listed above
- Lighthouse (mobile), on a copy served like the live host: performance 92 to 98 on the
  ten main pages, accessibility and best practices 100 everywhere. SEO shows 69 on any copy
  that is not in production, because those tell search engines not to index them; in
  production mode the home page scores 100.
- `composer audit` and `npm audit`: no known vulnerabilities.

Added in this round, each with its own tests: replying from the inbox, newsletters
to subscribers, a two-step unsubscribe (plus one-click from mail apps), photos uploaded
straight from any content form, status buttons instead of drop-downs, the optional
Search and sharing panel, the Recent work timeline, and the News menu link.

### 31 December 2026

The browser check found two real problems, both fixed and covered by new tests:

1. **The Home page could not be saved once photos were chosen** for "Who we are" or the Widows' Heart slideshow ("The who images is not valid"). The photo choices are now sent as a list.
2. **Every admin page logged a security-policy error** because the text editor (Trix) tried to add inline styles. Its styles were already in `resources/css/admin.css`, so Trix no longer adds them (see `vite.config.js`).

Also improved during this round: the four programs without their own photo each had
the same woven-cloth picture. Each now has its own cover (pattern, colour and an icon
for its subject) until a real photo is chosen in Programs → Photo.

## Still to check by hand before launch

- On real phones: an Android phone in Chrome and an iPhone in Safari.
- Real email: a sign-in code, a contact confirmation, a newsletter confirmation, an inbox reply and a test newsletter, received in Gmail and Outlook, including spam folders. Check that Gmail shows its own Unsubscribe link on the newsletter.
- Lighthouse on the live address (Chrome DevTools → Lighthouse → Mobile); the target is 90 or more in all four categories.
- Google's Rich Results Test and a WhatsApp link preview, once the site has a public address.
- `php cli.php launch:check` on the live server.
