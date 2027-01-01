// Full browser check of the website and the admin, the way people use them.
//
//   1. Public pages: every page reachable from the home page is opened; every link,
//      anchor, image and form address on it is checked; pages are checked at 360px.
//   2. Forms as a visitor: contact (wrong and right), volunteer, partner, give,
//      newsletter sign-up and its confirmation link, cookie choices.
//   3. Admin: sign-in with the emailed code; every admin page and link; then real
//      work: an event added, edited and deleted; a news story; an album with photo
//      uploads; inbox follow-up and spreadsheet; subscribers; a page edit; settings;
//      a new user; a media upload; the API.
//
// Run it against a COPY of the database, never the live one: it adds and deletes
// content. See docs/TESTING.md. Needs Node 22+ and Google Chrome.
//
// Settings (environment variables):
//   SITE_URL        http://127.0.0.1:8770        the site to test
//   ADMIN_PATH      manage
//   ADMIN_EMAIL / ADMIN_PASSWORD                 an Owner account on that copy
//   MAIL_LOG        storage/logs/mail-<today>.log  where the server writes email (MAIL_DRIVER=log)
//   OUT_DIR         storage/logs/site-check      report and screenshots
import { existsSync, mkdirSync, readFileSync, readdirSync, statSync, writeFileSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { launch, sleep } from './cdp.mjs';

const BASE = (process.env.SITE_URL || 'http://127.0.0.1:8770').replace(/\/$/, '');
const ADMIN = `${BASE}/${process.env.ADMIN_PATH || 'manage'}`;
const ADMIN_EMAIL = process.env.ADMIN_EMAIL || '';
const ADMIN_PASSWORD = process.env.ADMIN_PASSWORD || '';
const today = new Date().toISOString().slice(0, 10);
const MAIL_LOG = process.env.MAIL_LOG || `storage/logs/mail-${today}.log`;
const OUT = resolve(process.env.OUT_DIR || 'storage/logs/site-check');
const PHOTOS_DIR = resolve('database/media/photos');
const STAMP = Date.now().toString(36);

mkdirSync(OUT, { recursive: true });

// Results ----------------------------------------------------------------

const results = [];
let shotCount = 0;

function record(area, check, ok, detail = '') {
    results.push({ area, check, ok, detail });
    console.log(`${ok ? 'PASS' : 'FAIL'}  ${area.padEnd(10)} ${check}${detail ? `  (${detail})` : ''}`);
}

async function step(area, check, fn) {
    try {
        const detail = await fn();
        record(area, check, true, typeof detail === 'string' ? detail : '');
    } catch (error) {
        record(area, check, false, String(error.message || error).slice(0, 300));
    }
}

const expect = (condition, message) => {
    if (!condition) {
        throw new Error(message);
    }
};

async function shot(page, name, full = false) {
    shotCount++;
    const file = join(OUT, `${String(shotCount).padStart(2, '0')}-${name}.jpg`);
    await page.shot(file, full);

    return file;
}

// Page helpers ------------------------------------------------------------

/** Fill fields by CSS selector. "__first" picks the first real option of a select. */
async function fill(page, fields) {
    await page.run(`(() => {
        const fields = ${JSON.stringify(fields)};
        for (const [selector, value] of Object.entries(fields)) {
            const el = document.querySelector(selector);
            if (!el) throw new Error('Missing field ' + selector);
            if (el.type === 'checkbox' || el.type === 'radio') {
                el.checked = value === true || value === el.value;
            } else if (el.tagName === 'SELECT' && value === '__first') {
                el.value = [...el.options].find((o) => o.value !== '')?.value || '';
            } else {
                el.value = value;
            }
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        }
    })()`);
}

const text = (page) => page.run('document.body.innerText');
// Everything in the page, including sections the browser has not drawn yet (render-later).
const allText = (page) => page.run('document.body.textContent');

/** Photos to upload, from database/media/photos and its folders. */
function photoFiles(dir = PHOTOS_DIR) {
    return readdirSync(dir).flatMap((name) => {
        const path = join(dir, name);
        return statSync(path).isDirectory() ? photoFiles(path) : /\.(jpe?g|png|webp)$/i.test(name) ? [path] : [];
    });
}
const status = (page) => page.run('performance.getEntriesByType("navigation")[0]?.responseStatus || 0');

/** Status of each address, fetched from inside the page (so admin pages use the session). */
async function statuses(page, urls) {
    return page.run(`Promise.all(${JSON.stringify(urls)}.map(async (url) => {
        try {
            const r = await fetch(url, { redirect: 'manual', credentials: 'same-origin' });
            return [url, r.type === 'opaqueredirect' ? 302 : r.status];
        } catch (e) { return [url, 0]; }
    }))`);
}

/** Everything on the current page that points somewhere. */
async function collect(page) {
    return page.run(`(() => ({
        links: [...document.querySelectorAll('a[href]')].map((a) => a.href).filter((h) => /^https?:/.test(h)),
        forms: [...document.querySelectorAll('form')].map((f) => ({ action: f.action, method: (f.getAttribute('method') || 'get').toLowerCase() })),
        images: [...document.querySelectorAll('img')].map((i) => i.currentSrc || i.getAttribute('src') || '').filter((s) => /^https?:/.test(s)),
        ids: [...document.querySelectorAll('[id]')].map((e) => e.id),
    }))()`);
}

/** The newest email to an address in the mail log, as text. */
function lastMailTo(email) {
    if (!existsSync(MAIL_LOG)) {
        return '';
    }
    const blocks = readFileSync(MAIL_LOG, 'utf8').split('-'.repeat(60)).filter((b) => b.includes(`To: ${email}`));

    return blocks.at(-1) || '';
}

/** Stop with a clear reason when a form was refused for being sent too often. */
async function notRateLimited(page) {
    if ((await status(page)) === 429) {
        throw new Error('Refused with 429: the limit of 5 sends per 10 minutes was reached by repeated runs. Wait 10 minutes, or empty storage/cache/throttle on the test server.');
    }
}

/** Wait the anti-spam minimum (3 seconds) after a form page opens. */
const humanPause = () => sleep(3300);

// 1. Public pages ---------------------------------------------------------

async function publicPages(page) {
    const area = 'Public';
    const queue = ['/'];
    const seen = new Set();
    const linkTargets = new Map(); // url -> first page it was seen on
    const fragments = []; // [page path, link]
    const images = new Map();
    const postForms = new Map();
    const crawled = [];

    while (queue.length > 0 && crawled.length < 90) {
        const path = queue.shift();
        if (seen.has(path)) {
            continue;
        }
        seen.add(path);
        page.errors.length = 0;
        await page.goto(BASE + path, 700);
        const code = await status(page);
        crawled.push({ path, code, errors: [...page.errors] });

        const found = await collect(page);
        for (const link of found.links) {
            const url = new URL(link);
            if (url.origin !== BASE.replace(/(https?:\/\/[^/]+).*/, '$1') || !url.href.startsWith(BASE)) {
                continue; // Other websites are listed in the report, not fetched.
            }
            if (url.href.startsWith(ADMIN)) {
                continue;
            }
            const clean = url.href.replace(/#.*$/, '');
            if (!linkTargets.has(clean)) {
                linkTargets.set(clean, path);
            }
            if (url.hash && url.hash.length > 1) {
                fragments.push([path, url.href]);
            }
            const local = clean.slice(BASE.length) || '/';
            const isPage = !/\.(ics|xml|txt|webp|jpg|png|mp4|pdf|csv)(\?|$)/.test(local) && !local.startsWith('/api/');
            if (isPage && !seen.has(local) && !queue.includes(local)) {
                queue.push(local);
            }
        }
        found.images.forEach((src) => images.set(src, path));
        found.forms.filter((f) => f.method === 'post').forEach((f) => postForms.set(f.action, path));
    }

    const badPages = crawled.filter((p) => p.code !== 200 && !p.path.startsWith('/newsletter/'));
    record(area, `${crawled.length} pages opened`, badPages.length === 0, badPages.map((p) => `${p.path} gave ${p.code}`).join('; '));

    const withErrors = crawled.filter((p) => p.errors.length > 0);
    record(area, 'No script errors on any page', withErrors.length === 0, withErrors.map((p) => `${p.path}: ${p.errors[0]}`).join('; ').slice(0, 300));

    await page.goto(BASE + '/', 300);
    const linkStatus = await statuses(page, [...linkTargets.keys()]);
    const brokenLinks = linkStatus.filter(([, code]) => ![200, 301, 302, 303].includes(code));
    record(area, `${linkStatus.length} links and buttons lead somewhere`, brokenLinks.length === 0, brokenLinks.map(([u, c]) => `${u.slice(BASE.length)} → ${c} (on ${linkTargets.get(u)})`).join('; '));

    const imageStatus = await statuses(page, [...images.keys()]);
    const brokenImages = imageStatus.filter(([, code]) => code !== 200);
    record(area, `${imageStatus.length} images load`, brokenImages.length === 0, brokenImages.map(([u, c]) => `${u.slice(BASE.length)} → ${c}`).join('; '));

    // Anchors such as #form or #newsletter must exist on the page they point to.
    const missing = [];
    const idsByPage = new Map();
    for (const [, link] of fragments) {
        const url = new URL(link);
        const target = url.href.replace(/#.*$/, '');
        if (!idsByPage.has(target)) {
            const html = await page.run(`fetch(${JSON.stringify(target)}).then((r) => r.text())`);
            idsByPage.set(target, html);
        }
        const id = decodeURIComponent(url.hash.slice(1));
        if (!idsByPage.get(target).includes(`id="${id}"`)) {
            missing.push(`${url.pathname}${url.hash}`);
        }
    }
    record(area, `${fragments.length} in-page links find their section`, missing.length === 0, [...new Set(missing)].join('; '));

    // Each form posts to a real address: without a form token it is refused with 419, never 404.
    const formStatus = await page.run(`Promise.all(${JSON.stringify([...postForms.keys()])}.map(async (url) => [url, (await fetch(url, { method: 'POST', redirect: 'manual' })).status]))`);
    const badForms = formStatus.filter(([, code]) => code !== 419);
    record(area, `${formStatus.length} form addresses exist and need the form token`, badForms.length === 0, badForms.map(([u, c]) => `${u.slice(BASE.length)} → ${c}`).join('; '));

    // Phones: nothing wider than a 360px screen.
    await page.size(360, 740, true);
    const wide = [];
    for (const { path } of crawled.filter((p) => p.code === 200).slice(0, 60)) {
        await page.goto(BASE + path, 400);
        const overflow = await page.run('document.documentElement.scrollWidth - innerWidth');
        if (overflow > 1) {
            wide.push(`${path} (+${overflow}px)`);
        }
    }
    record(area, 'Every page fits a 360px phone', wide.length === 0, wide.join('; '));
    await page.goto(BASE + '/', 600);
    await shot(page, 'home-phone', true);
    await page.size(1440, 900, false);

    return crawled;
}

// 2. Forms as a visitor ----------------------------------------------------

async function visitorForms(page) {
    const area = 'Forms';
    const who = `Test Visitor ${STAMP}`;

    await step(area, 'Contact: sending it empty is stopped, by the browser and by the server', async () => {
        await page.goto(`${BASE}/contact`);
        await page.run('document.querySelector("main form button[type=submit]").click()');
        await sleep(800);
        expect((await page.run('location.pathname')).endsWith('/contact'), 'The empty form was sent');
        expect((await page.run('document.querySelectorAll("main form :invalid").length')) >= 3, 'The browser did not flag the empty fields');
        // An old browser skips that check: the server must still refuse. (Sent sooner than
        // 3 seconds after opening, the form is treated as a bot and quietly "thanked".)
        await page.run('document.querySelector("main form").noValidate = true');
        await humanPause();
        await page.clickAndWait('main form button[type="submit"]');
        expect(/Please check/i.test(await text(page)), 'No error summary from the server');
        expect((await page.run('document.querySelectorAll("[aria-invalid=true]").length')) >= 3, 'Fields not marked as wrong');
        return 'browser hints, then server errors with noValidate';
    });

    await step(area, 'Contact: a real message is accepted', async () => {
        await page.goto(`${BASE}/contact`);
        await fill(page, {
            '#f-name': `${who} Contact`,
            '#f-email': `contact.${STAMP}@example.org`,
            '#f-phone': '+234 803 000 0000',
            '#f-subject': 'general',
            '#f-message': 'Hello, I would like to know when the next outreach is. This is a test message.',
            'input[name="consent"]': true,
        });
        await humanPause();
        await page.clickAndWait('main form button[type="submit"]');
        await notRateLimited(page);
        const body = await text(page);
        expect(/thank you/i.test(body), 'No thank-you message');
        await shot(page, 'contact-sent');
        expect(lastMailTo(`contact.${STAMP}@example.org`).includes('Subject:'), 'No confirmation email to the visitor');
        return 'thank-you shown, confirmation email written';
    });

    const offers = {
        volunteer: { '#f-location': 'Benin City', 'input[name="skills[]"][value="outreach"]': true, 'input[name="skills[]"][value="teaching"]': true, 'select[name="availability"]': '__first' },
        partner: { '#f-organisation': `Test Partners ${STAMP}`, 'select[name="organisation_type"]': '__first', 'input[name="support[]"][value="supplies"]': true },
        give: { 'input[name="gifts[]"][value="food"]': true, 'input[name="gifts[]"][value="school"]': true, 'textarea[name="items"]': 'Ten bags of rice and school bags.' },
    };
    for (const [type, extra] of Object.entries(offers)) {
        await step(area, `Get involved: ${type} offer is accepted`, async () => {
            await page.goto(`${BASE}/get-involved?as=${type}`);
            const causeIsSelect = await page.run('document.querySelector("select[name=cause]") !== null');
            const cause = type === 'give' ? (causeIsSelect ? { 'select[name="cause"]': '__first' } : { 'input[name="cause"]': true }) : {};
            await fill(page, {
                [`input[name="type"][value="${type}"]`]: true,
                '#f-name': `${who} ${type}`,
                '#f-email': `${type}.${STAMP}@example.org`,
                'textarea[name="message"]': `Test ${type} offer.`,
                'input[name="consent"]': true,
                ...extra,
                ...cause,
            });
            await humanPause();
            await page.clickAndWait('form[action$="/get-involved"] button[type="submit"]');
            await notRateLimited(page);
            const body = await text(page);
            expect(/thank you for offering to help/i.test(body), `No thank-you message: ${body.slice(0, 200)}`);
        });
    }
    await shot(page, 'get-involved-sent');

    await step(area, 'Newsletter: sign-up, then the confirmation link from the email', async () => {
        const email = `news.${STAMP}@example.org`;
        await page.goto(`${BASE}/events`);
        await fill(page, { 'form[action$="/newsletter"] input[name="email"]': email, 'form[action$="/newsletter"] input[name="consent"]': true });
        await humanPause();
        await page.clickAndWait('form[action$="/newsletter"] button[type="submit"]');
        expect(/check your email|confirm/i.test(await text(page)), 'No "check your email" message');
        const mail = lastMailTo(email);
        const link = mail.match(/https?:\/\/\S+\/newsletter\/confirm\/[a-f0-9]{64}/)?.[0];
        expect(link, 'No confirmation link in the email');
        await page.goto(link);
        expect(/confirmed|thank you/i.test(await text(page)), 'Confirmation page did not confirm');
        await shot(page, 'newsletter-confirmed');
        return 'confirmed through the emailed link';
    });

    await step(area, 'Newsletter: a missing tick returns to the sign-up with the message, not the top of the page', async () => {
        await page.goto(`${BASE}/`);
        await fill(page, { 'form[action$="/newsletter"] input[name="email"]': `notick.${STAMP}@example.org` });
        await humanPause();
        await page.clickAndWait('form[action$="/newsletter"] button[type="submit"]');
        await notRateLimited(page);
        expect((await page.run('location.hash')) === '#newsletter', 'Not back at #newsletter');
        expect((await text(page)).includes('Please tick the box'), 'Tick message not shown');
    });

    await step(area, 'Home: Recent work changes outreach by itself, and a year opens its outreach', async () => {
        await page.size(1440, 900);
        await page.goto(`${BASE}/`);
        await page.run('document.querySelector("[aria-labelledby=timeline-heading]").scrollIntoView({ block: "center" })');
        const shown = () => page.run('document.querySelector("[data-slide][data-active]")?.id');
        const first = await shown();
        expect(first, 'No outreach on show');
        await sleep(8000);
        const next = await shown();
        expect(next && next !== first, 'It did not move on by itself');
        await page.run('document.querySelector("[data-year]").click()');
        await sleep(700);
        expect((await shown()) === 'outreach-1', 'Choosing the first year did not open it');
        expect(await page.run('getComputedStyle(document.querySelector("#outreach-1")).visibility === "visible"'), 'The chosen outreach is not visible');
    });

    await step(area, 'Cookie banner: Reject all hides it and is remembered', async () => {
        await page.send('Network.clearBrowserCookies');
        await page.goto(`${BASE}/`);
        expect(await page.run('!!document.getElementById("cookie-banner-title")'), 'Banner not shown to a new visitor');
        await page.clickAndWait('form[action$="/cookies/consent"] input[value="none"] ~ button');
        expect(!(await page.run('!!document.getElementById("cookie-banner-title")')), 'Banner still shown');
        await page.goto(`${BASE}/about`);
        expect(!(await page.run('!!document.getElementById("cookie-banner-title")')), 'Banner came back on the next page');
    });
}

// 3. Admin ---------------------------------------------------------------

async function signIn(page) {
    await page.goto(`${ADMIN}/login`);
    await fill(page, { '#f-email': ADMIN_EMAIL, '#f-password': ADMIN_PASSWORD });
    await page.clickAndWait('form button[type="submit"]');
    const code = lastMailTo(ADMIN_EMAIL).match(/\b(\d{6})\b/)?.[1];
    expect(code, 'No sign-in code in the mail log');
    await fill(page, { '#f-code': code });
    await page.clickAndWait('form[action$="/two-factor"] button[type="submit"]');
    expect(new URL(await page.run('location.href')).pathname.endsWith('/' + (process.env.ADMIN_PATH || 'manage')), 'Not on the dashboard after the code');
}

async function adminPages(page) {
    const area = 'Admin';
    const queue = [ADMIN];
    const seen = new Set();
    const linkTargets = new Map();
    const crawled = [];

    while (queue.length > 0 && crawled.length < 160) {
        const url = queue.shift();
        if (seen.has(url)) {
            continue;
        }
        seen.add(url);
        page.errors.length = 0;
        await page.goto(url, 400);
        crawled.push({ url, code: await status(page), errors: [...page.errors] });
        const found = await collect(page);
        for (const link of found.links) {
            const clean = link.replace(/#.*$/, '');
            if (!clean.startsWith(BASE)) {
                continue;
            }
            if (!linkTargets.has(clean)) {
                linkTargets.set(clean, url);
            }
            const isPage = clean.startsWith(ADMIN) && !/\/(export|logout)(\?|$)/.test(clean) && !/\/email-preview\//.test(clean);
            if (isPage && !seen.has(clean) && !queue.includes(clean)) {
                queue.push(clean);
            }
        }
    }

    const bad = crawled.filter((p) => p.code !== 200);
    record(area, `${crawled.length} admin pages opened`, bad.length === 0, bad.map((p) => `${p.url.slice(ADMIN.length)} gave ${p.code}`).join('; '));
    const withErrors = crawled.filter((p) => p.errors.length > 0);
    record(area, 'No script errors in the admin', withErrors.length === 0, withErrors.map((p) => `${p.url.slice(ADMIN.length)}: ${p.errors[0]}`).join('; ').slice(0, 300));

    await page.goto(ADMIN, 300);
    const linkStatus = await statuses(page, [...linkTargets.keys()]);
    const broken = linkStatus.filter(([, code]) => ![200, 301, 302, 303].includes(code));
    record(area, `${linkStatus.length} admin links and buttons lead somewhere`, broken.length === 0, broken.map(([u, c]) => `${u.slice(BASE.length)} → ${c}`).join('; '));
}

async function adminWork(page, firstPhoto) {
    const area = 'Admin';

    await step(area, 'Inbox: the contact message and the three offers arrived', async () => {
        await page.goto(`${ADMIN}/inbox?q=${encodeURIComponent(STAMP)}`);
        const body = await text(page);
        for (const kind of ['Contact', 'volunteer', 'partner', 'give']) {
            expect(body.includes(`Test Visitor ${STAMP} ${kind}`), `Missing: ${kind}`);
        }
        await shot(page, 'admin-inbox');
    });

    await step(area, 'Inbox: open, mark done with a note, download the spreadsheet', async () => {
        await page.goto(`${ADMIN}/inbox?q=${encodeURIComponent(`${STAMP} Contact`)}`);
        await page.clickAndWait('.adm-table a.adm-btn');
        expect((await text(page)).includes('next outreach'), 'Message text not shown');
        expect(await page.run('document.querySelector("select[name=status]") === null'), 'Status is still a drop-down');
        await fill(page, { 'input[name="status"][value="done"]': true, 'textarea[name="notes"]': 'Replied by email (test).' });
        await page.clickAndWait('form:has(input[name="status"]) button[type="submit"]');
        expect((await text(page)).includes('Saved.'), 'Not saved');
        const csv = await page.run(`fetch(${JSON.stringify(`${ADMIN}/inbox/export`)}).then((r) => r.text())`);
        expect(csv.includes(`Test Visitor ${STAMP} Contact`) && csv.includes('Replied by email'), 'Spreadsheet missing the entry or the note');
    });

    await step(area, 'Inbox: a reply is written in the dashboard and emailed to the visitor', async () => {
        await page.goto(`${ADMIN}/inbox?q=${encodeURIComponent(`${STAMP} Contact`)}`);
        await page.clickAndWait('.adm-table a.adm-btn');
        const reply = `Thank you for writing (reply ${STAMP}).`;
        await fill(page, { 'textarea[name="reply"]': reply });
        await page.clickAndWait('form[action$="/reply"] button[type="submit"]');
        const body = await text(page);
        expect(body.includes('Reply sent to') && body.includes('Your replies'), 'Reply not confirmed on the page');
        expect(lastMailTo(`contact.${STAMP}@example.org`).includes(reply), 'Reply email not in the mail log');
        await shot(page, 'admin-inbox-reply');
    });

    await step(area, 'Subscribers: the confirmed sign-up is listed and exported', async () => {
        await page.goto(`${ADMIN}/subscribers?tab=confirmed`);
        expect((await text(page)).includes(`news.${STAMP}@example.org`), 'Not in the confirmed list');
        const csv = await page.run(`fetch(${JSON.stringify(`${ADMIN}/subscribers/export`)}).then((r) => r.text())`);
        expect(csv.includes(`news.${STAMP}@example.org`), 'Not in the spreadsheet');
    });

    await step(area, 'Newsletters: a draft is previewed, tested and sent to the confirmed subscriber', async () => {
        const subject = `Test newsletter ${STAMP}`;
        await page.goto(`${ADMIN}/newsletters/create`);
        await fill(page, { '#f-subject': subject, '#f-body': '<div>News from the site check.</div>' });
        await page.clickAndWait('form[action$="/newsletters"] button[type="submit"]');
        expect((await text(page)).includes('Draft saved'), 'Draft not saved');
        const preview = await page.run('(async () => { const frame = document.querySelector("iframe"); return (await (await fetch(frame.src)).text()); })()');
        expect(preview.includes('News from the site check.') && preview.includes('Unsubscribe'), 'Preview missing the message or the unsubscribe link');
        await page.clickAndWait('form[action$="/test"] button[type="submit"]');
        expect(lastMailTo(ADMIN_EMAIL).includes(`[Test] ${subject}`), 'Test email not in the mail log');
        await fill(page, { 'form[action$="/send"] input[name="confirm"]': true });
        await page.clickAndWait('form[action$="/send"] button[type="submit"]');
        expect((await text(page)).includes('Newsletter sent to'), 'Not sent');
        const mail = lastMailTo(`news.${STAMP}@example.org`);
        expect(mail.includes(subject) && mail.includes('/newsletter/unsubscribe/'), 'Newsletter email missing, or without its unsubscribe link');
        await shot(page, 'admin-newsletter-sent');
    });

    // An upcoming event, from the admin to the website and back out again.
    const eventTitle = `Test Outreach ${STAMP}`;
    const eventSlug = `test-outreach-${STAMP}`;
    const start = new Date(Date.now() + 40 * 86400000);
    const startValue = `${start.toISOString().slice(0, 10)}T10:00`;
    let eventEdit = '';

    await step(area, 'Events: a new upcoming event is added', async () => {
        await page.goto(`${ADMIN}/events/create`);
        await fill(page, {
            '#f-title': eventTitle,
            '#f-starts-at': startValue,
            '#f-venue': 'Test Community Hall',
            '#f-address': 'Opoji',
            'input[name="venue_confirmed"][type="checkbox"]': true,
            '#f-summary': 'A test outreach added by the site check.',
            ...(firstPhoto ? { [`input[name="image_id"][value="${firstPhoto}"]`]: true } : {}),
        });
        await page.clickAndWait('form[action$="/events"] button[type="submit"]');
        expect((await text(page)).includes('Event added'), 'No "Event added" message');
        eventEdit = await page.run('location.href');
        await shot(page, 'admin-event-added');
    });

    await step(area, 'Events: it shows on the events page, the home page and its own page', async () => {
        await page.goto(`${BASE}/events`);
        expect((await text(page)).includes(eventTitle), 'Not on /events');
        await page.goto(`${BASE}/`);
        const home = await text(page);
        expect(home.includes(eventTitle), 'Not on the home page');
        expect((await allText(page)).includes(eventTitle), 'Not on the home page');
        expect(await page.run('!!document.querySelector("[x-data=countdown], [data-countdown], .countdown")'), 'No countdown on the home page');
        await page.goto(`${BASE}/events/${eventSlug}`);
        expect((await status(page)) === 200 && (await text(page)).includes('Test Community Hall'), 'Event page missing or without the venue');
        await shot(page, 'event-page');
        const api = await page.run(`fetch(${JSON.stringify(`${BASE}/api/v1/events?when=upcoming`)}).then((r) => r.json())`);
        expect(api.data.some((e) => e.slug === eventSlug), 'Not in the API');
        return 'events page, home with countdown, own page, API';
    });

    await step(area, 'Events: editing the venue changes the website', async () => {
        await page.goto(eventEdit);
        await fill(page, { '#f-venue': 'Changed Test Hall' });
        await page.clickAndWait('form[action*="/events/"] button[type="submit"]:not([class*="love"])');
        expect((await text(page)).includes('Changes saved'), 'Not saved');
        await page.goto(`${BASE}/events/${eventSlug}`);
        expect((await text(page)).includes('Changed Test Hall'), 'Website still shows the old venue');
    });

    await step(area, 'Events: deleting needs the tick, then removes it', async () => {
        await page.goto(eventEdit);
        await page.clickAndWait('form[action$="/delete"] button[type="submit"]');
        expect((await text(page)).includes('Tick the box'), 'Deleted without the tick');
        await fill(page, { 'form[action$="/delete"] input[name="confirm"]': true });
        await page.clickAndWait('form[action$="/delete"] button[type="submit"]');
        expect((await text(page)).includes('deleted'), 'No "deleted" message');
        await page.goto(`${BASE}/events/${eventSlug}`);
        expect((await status(page)) === 404, 'The event page still exists');
    });

    // A news story with a photo.
    const storyTitle = `Test Story ${STAMP}`;
    await step(area, 'News: a story with a photo from the computer is published and shows on the site', async () => {
        await page.goto(`${ADMIN}/news/create`);
        await fill(page, {
            '#f-title': storyTitle,
            '#f-excerpt': 'A short test story from the site check.',
            '#f-body': '<p>The <strong>full</strong> story text.</p>',
            'input[name="state"][value="published"]': true,
            '#f-image-id-upload-alt': 'A photo uploaded with the story by the site check',
        });
        await page.setFiles('#f-image-id-upload', photoFiles().slice(0, 1));
        await page.clickAndWait('form[action$="/news"] button[type="submit"]', 2000);
        expect((await text(page)).includes('Story added') || (await text(page)).includes('added'), 'Not added');
        await page.goto(`${BASE}/news`);
        expect((await text(page)).includes(storyTitle), 'Not on /news');
        await page.clickAndWait(`main a[href*="/news/test-story-${STAMP}"]`);
        const body = await text(page);
        expect(body.includes('The full story text.'), 'Story text missing');
        expect(await page.run('[...document.querySelectorAll("main img")].some((i) => i.alt === "A photo uploaded with the story by the site check")'), 'The uploaded photo is not on the story page');
        await shot(page, 'news-story');
        await page.goto(`${BASE}/`);
        expect((await allText(page)).includes(storyTitle), 'Not in Latest news on the home page');
        expect(await page.run('[...document.querySelectorAll("nav[aria-label=Main] a")].some((a) => a.textContent.trim() === "News")'), 'News is not in the menu once a story is published');
        return 'photo uploaded in the form; news list, story page, home page, menu';
    });

    // An album with uploaded photos.
    const albumTitle = `Test Album ${STAMP}`;
    await step(area, 'Gallery: a new album takes two uploaded photos and shows on the site', async () => {
        const files = photoFiles().slice(0, 2);
        expect(files.length === 2, 'Need two photos in database/media/photos');
        await page.goto(`${ADMIN}/gallery/create`);
        await fill(page, { '#f-title': albumTitle, '#f-description': 'Photos uploaded by the site check.' });
        await page.clickAndWait('form[action$="/gallery"] button[type="submit"]');
        expect((await page.run('location.pathname')).endsWith('/photos'), 'Not taken to the photos screen');
        await page.setFiles('input[type="file"]', files);
        await fill(page, { 'input[name="alt_text"]': 'Test photos from the site check' });
        await page.clickAndWait('form[action$="/photos/upload"] button[type="submit"]', 2000);
        expect((await text(page)).includes('2 photos added'), 'Upload message missing');
        await shot(page, 'admin-album-photos');
        await page.goto(`${BASE}/gallery`);
        expect((await text(page)).includes(albumTitle), 'Album not on /gallery');
        await page.goto(`${BASE}/gallery/test-album-${STAMP}`);
        expect((await page.run('document.querySelectorAll("main ul img").length')) >= 2, 'Photos not on the album page');
        await shot(page, 'album-page');
    });

    await step(area, 'Pages: changing the home heading changes the home page, then it is put back', async () => {
        await page.goto(`${ADMIN}/pages`);
        await page.clickAndWait('.adm-table a.adm-btn');
        const original = await page.run('document.querySelector("#f-hero-heading").value');
        await fill(page, { '#f-hero-heading': `Test heading ${STAMP}` });
        await page.clickAndWait('main form button[type="submit"]');
        const editUrl = await page.run('location.href');
        await page.goto(`${BASE}/`);
        expect((await text(page)).includes(`Test heading ${STAMP}`), 'Home heading did not change');
        await page.goto(editUrl);
        await fill(page, { '#f-hero-heading': original });
        await page.clickAndWait('main form button[type="submit"]');
        await page.goto(`${BASE}/`);
        expect((await text(page)).includes(original.slice(0, 20)), 'Heading not put back');
    });

    await step(area, 'Settings: saving without changes keeps the dummy markers', async () => {
        await page.goto(`${ADMIN}/settings`);
        await page.clickAndWait('main form button[type="submit"]');
        expect((await text(page)).includes('Nothing changed'), 'Unexpected result');
    });

    await step(area, 'Users: a new editor gets a temporary password', async () => {
        await page.goto(`${ADMIN}/users/create`);
        await fill(page, { '#f-name': `Test Editor ${STAMP}`, '#f-email': `editor.${STAMP}@example.org`, 'input[name="role"][value="editor"]': true });
        await page.clickAndWait('form[action$="/users"] button[type="submit"]');
        expect(/[A-Za-z0-9]{4}-[A-Za-z0-9]{4}-/.test(await text(page)), 'No temporary password shown');
    });

    await step(area, 'Media library: a photo with a description is uploaded', async () => {
        const file = photoFiles()[2];
        await page.goto(`${ADMIN}/media/upload`);
        await page.setFiles('input[type="file"]', [file]);
        await fill(page, { '#f-alt-text': 'A test photo uploaded by the site check' });
        await page.clickAndWait('main form button[type="submit"]', 1500);
        expect(/added|uploaded/i.test(await text(page)), 'No upload message');
    });
}

// Run ------------------------------------------------------------------

const page = await launch();
const started = Date.now();
try {
    await step('Setup', `Site answers at ${BASE}`, async () => {
        const r = await fetch(BASE + '/');
        expect(r.status === 200, `Home page gave ${r.status}`);
    });

    const crawled = await publicPages(page);
    await visitorForms(page);

    if (ADMIN_EMAIL && ADMIN_PASSWORD) {
        await step('Admin', 'Sign in with password and emailed code', () => signIn(page));
        await adminPages(page);
        const firstPhoto = await page.run(`(async () => { const html = await (await fetch(${JSON.stringify(`${ADMIN}/events/create`)})).text(); return html.match(/name="image_id" value="(\\d+)"/)?.[1] || null; })()`);
        await adminWork(page, firstPhoto);
    } else {
        record('Admin', 'Skipped: set ADMIN_EMAIL and ADMIN_PASSWORD', false);
    }

    // Report -------------------------------------------------------------
    const failed = results.filter((r) => !r.ok);
    const lines = [
        `# Site check, ${new Date().toISOString().replace('T', ' ').slice(0, 16)}`,
        '',
        `Site: ${BASE}  `,
        `Result: **${results.length - failed.length} of ${results.length} checks passed** in ${Math.round((Date.now() - started) / 1000)} seconds.`,
        '',
        '| Area | Check | Result |',
        '| --- | --- | --- |',
        ...results.map((r) => `| ${r.area} | ${r.check} | ${r.ok ? 'Pass' : 'FAIL'}${r.detail ? ': ' + r.detail.replace(/\|/g, '/') : ''} |`),
        '',
        `Pages opened on the public site: ${crawled.map((p) => p.path).join(', ')}`,
        '',
        `Screenshots: ${OUT}`,
    ];
    writeFileSync(join(OUT, 'report.md'), lines.join('\n') + '\n');
    console.log(`\n${results.length - failed.length} of ${results.length} checks passed. Report: ${join(OUT, 'report.md')}`);
    process.exitCode = failed.length > 0 ? 1 : 0;
} finally {
    await page.close();
}
