# Foundation website: architecture and build plan

Dec 29, 2026 · Weburea Agency

Build the Ehijie Ebhodaghe Love Support Foundation site in vanilla PHP, with no framework, organised the way Laravel projects are: routes, requests, controllers, models and views. It has its own admin panel, a MySQL database and cPanel hosting. Phase one launches everything except online giving, and Paystack slots in later without a rebuild.

⚠️ Some facts must be confirmed by the foundation before launch, above all its registration status. They are listed in `docs/private/CLIENT-NOTES.md`, and the photo guide is in `docs/private/MEDIA.md`.

## Scope

| Item | Written scope, 9 December 2026 | This plan |
| --- | --- | --- |
| Home, About, Services / Programs, Events, Gallery, Contact, Terms, Privacy, 404 | Phase one | Phase one |
| Admin for events, gallery, services; contact form; share buttons; basic SEO | Phase one | Phase one |
| Recent work timeline on Home | Not listed | Phase one, added later |
| Newsletter | Optional extra | Phase one, added later |
| Get involved form | Optional extra (volunteer, partner) | Phase one, one combined form |
| News and blog | Phase two | Phase one, added later |
| Event registration, testimonials, partner logos | Optional extra | Designed for, switched off |
| Sitemap and structured data | Sitemap in phase two | Phase one, because it is a small job |
| Keyword work, Search Console, analytics | Phase two | Phase two |
| Paystack donation page and receipts | Phase two | Phase two |

News in phase one and receipts in phase two are readings of the verbal brief. Either can move without changing the structure. The versioned API, payment groundwork, cookie consent and full SEO tagging are also later additions to the written scope.

## What the foundation does

It supports widows, orphans, vulnerable children and low-income families, and trains young Africans in digital skills. The founder and chairman is Ehijie Jeffrey Ebhodaghe. The slogan is “Think Big, Act Positive”.

- **Vision:** “A world where love restores dignity, opportunity transforms lives and every generation has the power to thrive.”
- **Mission:** “To demonstrate the power of love through humanitarian service, community development, education, digital innovation, youth empowerment and sustainable economic opportunities.”
- **Values:** love and compassion, dignity, hope, empowerment, education, innovation, inclusion, integrity, accountability, partnership.
- **Faith:** inspired by Christian values and Job 29:13, while serving people of every faith and background.

### Two services, six programs

| Service (pillar) | Program | Status to show |
| --- | --- | --- |
| Humanitarian Love and Social Support | The Widows’ Heart | Active |
| Humanitarian Love and Social Support | Christmas Love and Hope Community Outreach | Active, yearly |
| Humanitarian Love and Social Support | Orphans and Vulnerable Children’s Development | Planned |
| Humanitarian Love and Social Support | Women and Widows’ Economic Empowerment | Planned |
| Humanitarian Love and Social Support | Rural Community Development | Planned |
| Digital Innovation and Youth Empowerment | Jeffwise African Youth Digital Initiative (JAYDI) | Confirm what has run so far |

The profile says proposed programs must not be presented as completed. The status label on each program page handles that honestly.

### Recent work timeline, first entries

| Date | Entry | Evidence in Drive |
| --- | --- | --- |
| 18 December 2026 | Opoji Community Christmas Outreach, The Widows’ Heart | Flyers, about 65 photos, most of the videos |
| 20 December 2025 | Christmas Outreach, The Widows’ Heart | Flyer and 15 camera photos dated that day |
| December 2024 | Christmas Outreach, The Widows’ Heart | One photo showing the 2024 banner |

The December 2026 outreach has passed, so there is no upcoming event to show yet. The Events section must look good in that state at launch.

## Design concept: woven together

The page is a calm cream canvas and African cloth is the thread running through it. Pattern appears in deliberate places at full strength, never as faint wallpaper behind text. That restraint is what makes it look expensive and globally credible.

### What to take from the reference site

The [Builders Festival site](https://nitda.techrevolutionafrica.org/) gets its character from five choices: very wide bold headings, one dark base colour, thin African pattern strips between sections, pill buttons with arrows, and a header that stays in view.

| Reference site | This site |
| --- | --- |
| Syncopate headings, all capitals, up to 72px | Archivo Expanded in sentence case, warmer and easier to read |
| Plus Jakarta Sans body text | Same font |
| One repeated green pattern strip | Four patterns, each with its own job |
| Dark green base throughout | Cream base, with forest and ink for key sections |
| Same fade-up on nearly every block | Varied motion tied to the content |
| Countdown and attendee counter | Event countdown and verified impact figures |

### Colour

Red comes from the profile PDF, orange and amber from the logo ring. The two greens are the requested additions.

| Role | Name | Hex | Use |
| --- | --- | --- | --- |
| Primary | Love red | #B3261E | Main buttons, key headings, links |
| Accent | Ember orange | #F87437 | Shapes, pattern, buttons with dark text |
| Highlight | Amber | #F7A12E | Buttons on dark sections, dates, small marks |
| Support | Forest | #0F4A33 | Full-width impact and closing sections |
| Fresh | Leaf | #A9D86E | Accents on forest or ink only |
| Text | Ink | #1A1412 | Body text, footer background |
| Canvas | Cream | #FBF5EA | Page background |

Never set orange text on cream (2.6:1) or white text on orange (2.8:1); both are too faint. Use ink on orange (6.6:1). Love red on cream (6.0:1), cream on forest (9.5:1) and ink on amber (8.8:1) are safe for body text.

### Pattern system

Draw four original tileable SVG patterns in the brand colours. The sample images are stock previews, so use them for direction and do not copy them.

| Pattern | Inspired by | Where it goes |
| --- | --- | --- |
| Block grid | The sample with hand-cut squares of lines, spirals and triangles | Hero edge panel, 404 page |
| Strip weave | The red, gold and green diamond strips | Thin band between major sections and above the footer |
| Medallion | The dark cloth with repeating circles | Impact numbers section, at low contrast on forest |
| Diagonal cloths | The overlapping rolls of fabric | Get involved banner, news fallback image |

The strip pattern resembles kente, which is Ghanaian. Lead with the block grid and medallion, and ask the foundation which local cloth or motif they identify with.

### Type

- **Headings:** Archivo at expanded width, 700 weight, tight line height, sentence case.
- **Body:** Plus Jakarta Sans, 17 to 18px, line height 1.6, lines no longer than 68 characters.
- **Scale:** hero 40px on mobile to 80px on desktop; section headings 30px to 52px. Use CSS `clamp()`.
- Host both fonts on the site as WOFF2 files.

### Layout, buttons and motion

- 12-column grid, 1280px content width, 96 to 140px between sections on desktop and 64 to 80px on mobile.
- Alternate section shapes: full-width photo, split, numbered list, horizontal timeline. No two neighbouring sections share a layout, and avoid rows of identical icon cards.
- Two button styles only: solid pill and text with an arrow. Minimum height 48px, labels that say what happens, such as “Register for this event”.
- Motion: headings rise line by line, photos reveal from behind a pattern strip, numbers count once, the timeline moves with scroll. Each lasts 0.4 to 0.8 seconds.
- Turn all of it off for visitors who set reduced motion, and keep every page readable without JavaScript.
- Write short, factual copy in the foundation’s own voice. Use real names, places and numbers.

### Responsive rules

| Screen width | Layout |
| --- | --- |
| 360 to 639px | One column, full-screen menu, timeline becomes a vertical list |
| 640 to 1023px | Two columns, full-screen menu, swipeable timeline |
| 1024 to 1439px | Full 12-column grid, full menu |
| 1440px and wider | Same grid, content capped at 1280px, patterns extend to the edges |

- Write styles for the phone first, then add to them for larger screens.
- Tap targets are at least 44px, and nothing depends on hover alone.
- Every image has `srcset` sizes, plus width and height so the page does not jump.
- Admin tables turn into stacked cards on phones, because staff will post from the field.
- Test on real Android Chrome and iPhone Safari, not only in a resized desktop window.

## Pages

### Home, in order

1. **Header:** logo, six links, one Get involved button. It shrinks on scroll and becomes a full-screen menu on mobile.
2. **Hero:** “Love in action. Hope for humanity.” with photo `DSC6120`, two buttons (See our work, Get involved) and a block grid pattern on one edge.
3. **Who we are:** two sentences from the short About text, linking to About.
4. **Two pillars:** one tall panel each for humanitarian support and youth digital skills. Hover or tap opens its programs.
5. **The Widows’ Heart:** full-width feature with a photo, a short story and the Job 29:13 reference.
6. **Recent work:** horizontal timeline, 2024 to 2026, each entry opening its album.
7. **Impact numbers:** verified figures on forest green. Hidden until the foundation supplies them.
8. **Events:** the next event large with a countdown. With none scheduled, it shows the latest outreach and “Tell me about the next one”, which feeds the newsletter.
9. **Gallery strip:** six photos and one video.
10. **Latest news:** one lead story and two smaller ones.
11. **Get involved:** pattern banner with volunteer, partner and give routes, then newsletter sign-up.
12. **Footer:** contacts, links, social icons, policies, slogan.

### Other pages

| Page | URL | What it contains |
| --- | --- | --- |
| About | /about | Story, vision, mission, values, faith statement, trustees, timeline, roadmap |
| Services | /services, /services/{slug} | The two pillars, who each helps, their programs |
| Programs | /programs, /programs/{slug} | Six programs: aim, activities, status, photos, related events |
| Events | /events, /events/{slug} | Upcoming and past tabs, venue map, share buttons, add to calendar |
| Gallery | /gallery, /gallery/{slug} | One album per outreach, photo viewer, video that loads on click |
| News | /news, /news/{slug} | Categories, share links, related posts |
| Get involved | /get-involved | One form that adapts to volunteer, partner or give |
| Contact | /contact | Form, phone, WhatsApp, email, map, social links |
| Legal | /privacy, /terms, /cookies | Editable text, reviewed by the foundation |
| Errors | 404, 419, 429, 500, 503 | Branded, with useful links |

The About page can state that programs align with the UN goals, Agenda 2063 and Nigeria’s digital economy policy. Do not use those bodies’ logos, because the profile says there is no formal partnership.

## Forms that help the foundation

Every form saves to the database first, then emails the team and sends the visitor a confirmation. A failed email never loses a message.

| Form | What it asks | What the foundation gains |
| --- | --- | --- |
| Contact | Subject, message | One inbox instead of scattered chats |
| Newsletter | Email, optional name, confirmed by email | An audience it owns |
| Get involved: volunteer | Skills, location, availability | A searchable list, including digital skills trainers |
| Get involved: partner | Organisation, type of support, message | Sponsorship leads with a follow-up status |
| Get involved: give | Email, cause, money or items such as food and school materials | Item donations now, and people to email when Paystack goes live |
| Event registration (switched off) | Name, contact, number of guests | Attendance planning and CSV export |

Collect only these details, ask for consent beside the button, and let the admin delete a person’s record. These forms hold personal data, so the privacy page needs review against Nigeria’s data protection law.

## Admin panel

The admin is built by hand at a private path such as `/manage`, in the foundation’s colours, with plain labels. Build one reusable list screen and one reusable form screen first. Every menu below then uses them, which keeps the work fast and consistent.

| Menu | What the team can do |
| --- | --- |
| Dashboard | See new messages, registrations, next event, quick add buttons |
| Content | Add, edit, schedule and preview services, programs, events, news |
| Timeline and impact | Add recent activities, change numbers, reorder |
| Gallery | Create albums, upload many photos at once, add video links, write alt text |
| Inbox | Read, reply by email from the dashboard, mark, note and export every form submission |
| Subscribers | Search, export, remove |
| Newsletters | Write, preview, test and send to confirmed subscribers; each email has its own unsubscribe link |
| Pages | Edit hero, About, Privacy and Terms through fixed fields |
| Settings | Contacts, social links, notification emails, default SEO |
| Users | Invite staff and set a role |

Use three roles: Owner (everything), Editor (content and gallery), Support (inbox and registrations). Pages use fixed fields instead of a free page builder, so staff cannot break the design.

## Technical structure

| Part | Choice | Why |
| --- | --- | --- |
| Language | Vanilla PHP, 8.2 minimum (local XAMPP runs 8.2.4), no framework | Full control and simple cPanel hosting |
| Structure | Small custom core: router, request, controller, model, view | Familiar Laravel-style flow that is easy to navigate |
| Views | Plain PHP templates with layouts and partials | Server-rendered HTML, good for SEO |
| Styling | Tailwind CSS 4 | Fast to build, small final file |
| Interface JavaScript | Alpine.js, CSP build | Menus, tabs, filters, photo viewer, form steps, cookie choices |
| Motion JavaScript | GSAP with ScrollTrigger | Precise scroll animation, loaded only where used |
| Build tool | Node.js with Vite, on your computer only | Bundles and shrinks CSS and JavaScript |
| Database | MySQL 8 or the host’s MariaDB, through PDO | Standard on cPanel; prepared statements stop SQL injection |
| Images | PHP’s GD extension, WebP in several sizes | Phone photos would otherwise slow every page |
| Text editor in admin | Trix | Simple for non-technical staff |

Node.js runs only while building. The live server runs PHP and serves the finished files, so ordinary cPanel hosting is enough.

Composer is used only for class loading and a few single-purpose libraries. These handle jobs that are risky to write by hand:

- **PHPMailer:** sends email through SMTP.
- **phpdotenv:** reads passwords and settings from `.env`.
- **HTML Purifier:** cleans text from the admin editor.
- **TwoFactorAuth:** login codes for admins.
- **PHPUnit:** automated tests, on your computer only.

### How a page request flows

1. `public/.htaccess` sends every address to `public/index.php`.
2. `index.php` loads the app and passes a `Request` to the `Router`.
3. The router finds the match in `routes/web.php` or `routes/admin.php`.
4. Middleware runs its checks, such as login, role, form token and rate limit.
5. The controller method runs. Form pages validate through a request class first.
6. The controller asks a model for data, and the model queries MySQL.
7. The controller returns a view, and the `Response` sends the finished HTML.

### Route and controller style

```php
// routes/web.php
$router->get('/', [HomeController::class, 'index']);
$router->get('/events', [EventController::class, 'index']);
$router->get('/events/{slug}', [EventController::class, 'show']);
$router->post('/contact', [ContactController::class, 'store'], ['csrf', 'throttle']);

// app/Controllers/EventController.php
public function show(Request $request, string $slug): Response
{
    $event = Event::findPublishedBySlug($slug) ?? throw new NotFoundException();

    return $this->view('pages/events/show', ['event' => $event]);
}
```

### JavaScript structure

| File in `resources/js` | Job | Loaded |
| --- | --- | --- |
| app.js | Starts Alpine and registers the components | Every page |
| components/ | menu, tabs, lightbox, countdown, multi-step form, share, cookie consent | With app.js |
| motion/ | headings, photo reveals, counters, timeline | Only pages that use them |
| admin.js | sorting, upload progress, editor | Admin only |

Every page still works if JavaScript fails: links open, forms submit and text is visible. Keep the first load of JavaScript under 100KB compressed.

### Folders

```
public/                 the only folder visitors can reach
  index.php  .htaccess
  assets/               built CSS, JS, fonts, patterns
  uploads/              resized images only, PHP execution blocked
app/
  Controllers/          Home, About, Service, Program, Event, Gallery, Post, Page,
                        Contact, Newsletter, GetInvolved, Sitemap
  Controllers/Admin/    Auth, Dashboard, ApiToken, one per admin menu
  Controllers/Api/V1/   Event, Program, Post, Album, Milestone, Donation, Donor
  Controllers/Webhooks/ PaystackWebhook (phase two)
  Requests/             ContactRequest, NewsletterRequest, GetInvolvedRequest, EventRequest
  Resources/V1/         turns database rows into API output, field by field
  Middleware/           Auth, Role, Csrf, Throttle, ApiToken, SecurityHeaders
  Models/               Service, Program, Event, Post, Milestone, Album, Submission,
                        User, ApiToken, Donor, Donation, PaymentEvent
  Services/             Seo, Mailer, ImageUploader, Settings, Consent
  Services/Payments/    PaymentGateway (interface), FakeGateway, DonationService,
                        PaystackGateway (phase two)
  helpers.php           e(), url(), asset(), old(), csrf_field()
core/                   App, Router, Request, Response, Controller, Model, Database,
                        View, Validator, Session, ErrorHandler, Migrator
config/                 app.php  database.php  mail.php  seo.php  features.php  payments.php
routes/                 web.php  admin.php  api.php  webhooks.php
database/               migrations/  seeds/
resources/
  views/                layouts/  partials/  pages/  admin/  emails/  errors/
  css/  js/  svg/patterns/
storage/                logs/  cache/  original uploads
tests/
docs/                   PLAN.md  openapi.yaml
cli.php                 migrate, seed, mail:send, backup
.env.example  composer.json  package.json  vite.config.js  CLAUDE.md
```

Controllers stay thin: read the request, ask a model, return a view. Validation lives in Requests, SQL only in Models, and shared logic in Services. Views only print data, always through `e()` so visitor input cannot run as code.

### Database

| Table | Key fields |
| --- | --- |
| services | title, slug, summary, body, icon, sort\_order, is\_published |
| programs | service\_id, title, slug, summary, body, location, status, started\_at, ended\_at, is\_featured |
| events | program\_id, title, slug, body, venue, address, starts\_at, ends\_at, capacity, registration\_open, status |
| event\_registrations | event\_id, name, email, phone, guests, consented\_at |
| posts, categories | title, slug, excerpt, body, author\_id, category\_id, published\_at |
| milestones | title, description, happened\_on, location, program\_id, is\_featured |
| albums, videos | title, slug, event\_id, video\_url, sort\_order |
| impact\_stats | label, value, suffix, source\_note, sort\_order |
| team\_members, testimonials, partners | name, role or quote, consent, sort\_order |
| submissions | type, name, email, phone, payload (JSON), status, notes, consented\_at |
| subscribers | email, name, confirmed\_at, unsubscribed\_at, token |
| pages, settings, redirects | editable page fields, site settings, old and new URLs |
| users, login\_attempts, media | email, password\_hash, role, two\_factor\_secret; failed logins; file path, sizes, alt text |

Volunteer, partner, giving interest and contact entries share `submissions`, separated by `type`.

An `email_queue` table holds outgoing messages with a status and attempt count, so a failed email is retried.

## Ready for payments

Phase one builds everything around the payment except the payment itself. Adding Paystack then means one new gateway class, a webhook, keys and the donation pages.

| Built in phase one, switched off | Added in phase two |
| --- | --- |
| `donors`, `donations`, `payment_events` and `api_tokens` tables | `receipts` and `subscriptions` tables |
| `PaymentGateway` interface and a `FakeGateway` for tests | `PaystackGateway` |
| `DonationService` with the status rules below | Donate, thank-you and receipt pages |
| Donations and Donors admin screens, visible to the Owner only | Refund and reconciliation tools |
| `FEATURE_DONATIONS=false` in `.env` | Set to `true` after live testing |

| Table | Key fields |
| --- | --- |
| donors | name, email, phone, country, show\_publicly (default no), consented\_at |
| donations | donor\_id, program\_id, reference (unique), amount, currency, frequency, status, gateway, paid\_at |
| payment\_events | gateway, event\_key (unique), type, payload, processed\_at |
| api\_tokens | name, token\_hash, abilities, expires\_at, last\_used\_at, revoked\_at |

```php
interface PaymentGateway
{
    public function initialize(Donation $donation): PaymentRedirect;
    public function verify(string $reference): PaymentResult;
    public function parseWebhook(string $rawBody, array $headers): PaymentEvent;
}
```

### Payment rules

1. Create the donation as `pending` with its own unique reference before sending the donor to Paystack.
2. Store money as whole numbers in the smallest unit, such as kobo, never as decimals.
3. Mark it `paid` only after the server verifies it with Paystack and the amount, currency and reference match. The donor returning to the site proves nothing.
4. Read `data.status` from the verify reply. The top-level `status` only says that the API call worked.
5. Save each webhook event once, reply `200` quickly, then process it. Paystack can send the same event again.
6. Check the `Paystack-Signature` header (HMAC SHA512 over the timestamp and raw body) and refuse events older than 300 seconds. Many older tutorials show only the previous `x-paystack-signature` header.
7. Never store card numbers. Keep keys in `.env`, with separate test and live keys.

Sources: [Paystack webhooks](https://paystack.com/docs/payments/webhooks/), [verify payments](https://paystack.com/docs/payments/verify-payments/), [transaction API](https://paystack.com/docs/api/transaction/).

## API, version 1

The API lets approved apps and partners read the foundation’s content, and lets the foundation export its own records. All addresses start with `/api/v1`. A breaking change becomes `/api/v2` while version 1 keeps working.

| Endpoint | Returns | Access |
| --- | --- | --- |
| GET /health | Status and version, for testing | Public |
| GET /programs, /programs/{slug} | Published programs | Public |
| GET /events, /events/{slug} | Upcoming and past events | Public |
| GET /posts, /posts/{slug} | Published news | Public |
| GET /albums, /milestones | Gallery and recent work | Public |
| GET /supporters | Names of donors who agreed to be shown | Public, phase two |
| GET /donations | Amount, date, cause, status, reference | Token with `donations:read` |
| GET /donors | Donor records | Token with `donors:read` |

The donations and donors endpoints are built and tested with sample data in phase one. They stay off until payments go live.

### API rules

- **Authentication:** `Authorization: Bearer <token>`. The Owner creates tokens in the admin, sees each one once, and can revoke it. Only a hash is stored.
- **Permissions:** each token has named abilities and an expiry date. A content token can never read donors.
- **Input:** check every parameter against an allowed type and range, and use prepared statements.
- **Output:** `Resources/V1` lists each field to send, so a new private column can never leak by accident.
- **Limits:** 60 requests a minute for each public address and 120 for each token, then `429`.
- **Pages:** `?page=1&per_page=20`, up to 100 items.
- **Other sites:** browser access from other domains is refused unless the domain is on a list in settings.
- **Records:** log each use of donor data with the token, time and endpoint.
- **Testing:** describe every endpoint in `docs/openapi.yaml`, which imports into Postman. PHPUnit tests cover success, missing token, wrong ability and bad input.

```json
{
  "data": [{ "slug": "widows-heart", "title": "The Widows' Heart" }],
  "meta": { "page": 1, "per_page": 20, "total": 6 }
}
```

```json
{ "error": { "code": "forbidden", "message": "This token cannot read donors." } }
```

Full donor details stay private to the foundation. A donor appears in the public supporters list only after ticking a box that is off by default.

## SEO, sharing and regional targeting

One `Seo` service builds the whole `<head>` for every page. The admin has a title, description and share image for each item, with sensible defaults when left empty.

| Group | Tags |
| --- | --- |
| Basics | title (about 60 characters), description (about 155), canonical, robots, viewport, theme colour |
| Open Graph (Facebook, WhatsApp, LinkedIn) | og:title, og:description, og:image at 1200 × 630 with alt text, og:url, og:type, og:site\_name, og:locale |
| X (Twitter) Card | summary\_large\_image, title, description, image, site handle |
| Icons | favicon, Apple touch icon, web manifest |
| Regional | `lang="en-NG"`, geo.region `NG`, geo.placename once the address is confirmed |
| Meta Pixel and Google Analytics | ID fields in settings, loaded only after consent |

### Structured data (Schema.org JSON-LD)

| Page | Type |
| --- | --- |
| All pages | NGO with name, logo, slogan, area served and social links; WebSite |
| Inner pages | BreadcrumbList |
| Event | Event with name, startDate, endDate, location name and address, status, image, organizer |
| News | NewsArticle with headline, dates, author, image |
| Gallery videos | VideoObject |

Do not add a registration number, ratings or impact figures to structured data until they are verified.

### Reaching Nigeria and the world

- Google [ignores geo meta tags](https://developers.google.com/search/docs/specialty/international/managing-multi-regional-sites). They are included for other tools, but they do not improve Google ranking.
- What does help in Nigeria: a real local address and phone number, a Google Business Profile, links from Nigerian sites, and pages that name the communities served.
- A `.org.ng` or `.ng` domain signals Nigeria strongly. A `.org` domain suits a global audience better and is the recommendation here.
- `hreflang` tags are only needed when a second language or country version exists.
- Google’s event listings do not currently [cover Nigeria](https://developers.google.com/search/docs/appearance/structured-data/event), so Event data helps understanding more than special display there.
- Also add `sitemap.xml`, `robots.txt`, one H1 per page, readable addresses and permanent redirects when an address changes.

## Cookies and consent

| Group | Examples | Default |
| --- | --- | --- |
| Necessary | Login session, form token, saved cookie choice | Always on |
| Analytics | Google Analytics | Off until accepted |
| Marketing | Meta Pixel, embedded YouTube | Off until accepted |

- The banner offers Accept all, Reject all and Choose, with equal weight.
- No analytics or marketing script loads before the visitor accepts it.
- A Cookie settings link in the footer lets people change their mind.
- Record the choice, its date and the policy version, and ask again after 12 months or when the policy changes.
- Add a `/cookies` policy page beside Privacy and Terms, and have all three checked against Nigerian and overseas privacy law.

## Speed, access and security

- **Speed targets on a mid-range phone:** largest content under 2.5 seconds, layout shift under 0.1, first page under 1.5MB. Video never autoloads.
- **Access:** keyboard use, visible focus, alt text required in the admin, tested at 360px wide and up.
- **Spam:** hidden honeypot field, minimum fill time, rate limits, Cloudflare Turnstile.
- **Protection:** HTTPS only, two-factor login for admins, upload type and size checks, cleaned rich text, `APP_DEBUG=false`, daily backups stored off the server.
- **Browser headers:** Content-Security-Policy, HSTS, X-Content-Type-Options, Referrer-Policy and Permissions-Policy on every page.

A framework normally supplies some protection automatically, so the custom core must include these from step 1:

- PDO prepared statements for every query, with no values joined into SQL.
- A form token (CSRF) on every POST from the public site and admin. The API uses bearer tokens, and webhooks use signatures instead.
- `password_hash()` for passwords, a new session ID at login, and secure, HTTP-only cookies.
- Login lockout after repeated failures, and a role check on every admin route.
- Uploads checked by real file type, renamed, and re-encoded through GD.
- Friendly error pages for visitors, with details written only to `storage/logs`.

## cPanel hosting

Before buying, confirm the plan has PHP 8.3 or newer, the `pdo_mysql`, `gd` (with WebP), `mbstring`, `fileinfo` and `curl` extensions, cron jobs and a changeable document root. SSH is helpful but not essential.

1. Put the project outside `public_html` and point the domain at its `public` folder. If the host fixes the main domain’s root, link `public_html` to that folder.
2. Build the CSS and JavaScript on your computer, because shared hosting often lacks Node.
3. Run `composer install --no-dev`, or upload the `vendor` folder if there is no SSH.
4. Create the database and `.env`, then run `php cli.php migrate`. Without SSH, import the SQL through phpMyAdmin.
5. Add two cron jobs: `php cli.php mail:send` every five minutes and `php cli.php backup` every night.
6. Send mail from the foundation’s domain through SMTP, with SPF, DKIM and DMARC records.
7. Turn on SSL, then test every form, a backup and a restore.

### Where images live

Keep images on the hosting account, not on Cloudinary. The site has under 100 photos, and the upload tool already makes small WebP copies in several sizes. Put the domain behind Cloudflare’s free plan so visitors abroad load images from a nearby server. Upload videos to YouTube.

All uploads go through one `ImageUploader` service, so moving to Cloudinary later would change that service, not every page.

## Build order for Claude Code

Give Claude Code one step at a time and start the next only when the check passes. This plan is `docs/PLAN.md`, and `CLAUDE.md` tells Claude Code to follow it.

1. **Core.** Folders, Composer, `.env`, Vite, router, request, response, controller, view, database, validator, session, security rules, error handling, tests. *Check: a test page loads through the router, an unknown address shows the 404 page, and a POST without a token is refused.*
2. **Design system.** Colour and type tokens, four patterns, buttons, cards, header, footer and Alpine components, on a private `/styleguide` page. *Check: you approve the look at 360, 768 and 1440px.*
3. **Database.** Migrations, models, and seeds with the foundation’s real content, including the switched-off payment tables. *Check: a fresh migrate and seed runs cleanly.*
4. **Admin foundation.** Login, two-factor codes, lockout, three roles, reusable list and form screens, image uploads. *Check: an Editor cannot open an Owner page.*
5. **Admin menus.** All menus from the admin table, plus SEO fields. *Check: a non-technical person adds an event unaided on a phone.*
6. **Home page.** All 12 sections from database content, without motion. *Check: it looks finished standing still.*
7. **Inner pages.** About, Services, Programs, Events, Gallery, News, legal, cookie and error pages. *Check: empty states look deliberate.*
8. **Forms and email.** Contact, newsletter and get involved forms, inbox, confirmations, spam protection. Event registration is built but switched off. *Check: every form is tested for success, bad input and repeat sends.*
9. **API version 1.** Endpoints, tokens, abilities, limits, OpenAPI file. *Check: a content token gets `403` from the donors endpoint.*
10. **Payment groundwork.** Gateway interface, fake gateway, donation service, Owner screens, feature switch. *Check: a fake payment sent twice records one paid donation, and nothing shows publicly while the switch is off.*
11. **SEO, sharing and cookies.** Head service, structured data, sitemap, consent banner. *Check: Google’s Rich Results Test passes, a WhatsApp preview looks right, and no tracker loads before consent.*
12. **Motion, speed, access.** Scroll reveals, counters, timeline. *Check: Lighthouse mobile 90 or above in all four categories, and motion off with reduced motion.*
13. **Security review and launch.** Test each protection listed above, then staging, client review, live deployment and a short admin guide. *Check: live forms arrive and a backup restores.*

### First prompt to paste

```
Read docs/PLAN.md fully. Do step 1 of "Build order for Claude Code" only.

This is vanilla PHP. Do not install Laravel, Symfony, Slim, Livewire, Blade
or any other framework or template engine. Follow the Laravel-style structure
in the plan: routes -> middleware -> request -> controller -> model -> view.
Use the folder layout and names exactly as written. Use only the Composer
libraries the plan names, and ask me before adding any other.

CLAUDE.md already holds these rules, so follow it in every session.
Write PHPUnit tests for the router, validator and CSRF check. When finished,
run the tests, show me the result, and stop before step 2.
```

## Images to generate in ChatGPT or Gemini

Generate patterns and textures only. Photos of people, events and beneficiaries must be the foundation’s real ones, because donors will treat them as evidence.

**Block grid**

```
Seamless tileable textile pattern inspired by West African hand-printed cloth.
Irregular grid of squares, each holding one bold hand-cut motif: concentric
lines, spirals, triangles or crosses. Flat colours only: red #B3261E,
orange #F87437, amber #F7A12E, forest green #0F4A33, cream #FBF5EA,
near-black #1A1412. Crisp edges, no gradients, no shadows, no text. Square.
```

**Medallion**

```
Seamless tileable wax-print textile pattern, large concentric circular
medallions made of fine dots and rays, joined by curved bands. Tone-on-tone
forest green #0F4A33 with sparse amber #F7A12E and leaf green #A9D86E.
Flat colour, crisp edges, no text. Square.
```

**Diagonal cloths**

```
Top-down view of five folded African wax-print cloths overlapping diagonally,
each a different small geometric print, in deep red, burnt orange, marigold,
forest green and cream. Soft daylight, visible cotton weave, no people, no
text, empty space on the left third. Wide 16:9, high resolution.
```

## Dummy details to replace later

The domain, hosting and official email do not exist yet. Build with the values below. Store them in the `settings` table, never typed into a page, so each is changed once in the admin.

| Setting | Dummy value for now |
| --- | --- |
| site\_url | http://localhost:8000 |
| contact\_email | info@example.org |
| notification\_email | team@example.org |
| phone | +234 000 000 0000 |
| whatsapp | +234 000 000 0000 |
| address | \[Office address to be confirmed\], Nigeria |
| youtube | Confirmed on 31 December 2026: https://www.youtube.com/@EhijieEbhodagheLoveFoundation (no longer a dummy) |
| facebook, instagram, linkedin, tiktok, x | Empty, and the icon stays hidden |
| registration\_number | Empty, and the line stays hidden |
| impact figures | None, and the section stays hidden |

Each dummy setting has an `is_placeholder` flag. The admin dashboard lists the ones still to replace. `php cli.php launch:check` fails while any remain, so a dummy phone number cannot go live by mistake.

## Still to come

- [ ] Domain name and hosting, then the official email
- [ ] Phone and WhatsApp numbers, and the office address
- [ ] Facebook, Instagram, LinkedIn and other social links
- [ ] Verified impact figures, such as households reached each year
- [ ] Photo consent, especially for widows and children, before the site goes public
- [ ] Logo source file, if one exists
- [ ] Trustee photos and short bios, and the year the foundation started
- [ ] Next event, if one is planned
- [ ] Names of the people who will use the admin
