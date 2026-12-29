# Ehijie Ebhodaghe Love Support Foundation website

Read `docs/PLAN.md` before starting any step. It is the source of truth for
pages, design, database, API, SEO and build order.

## Rules

- Vanilla PHP, 8.2 minimum (local XAMPP runs 8.2.4). Use no features newer than
  PHP 8.2. Choose a live host with PHP 8.3 or newer. Do not install Laravel, Symfony, Slim, Livewire,
  Blade or any other framework or template engine.
- Follow the Laravel-style flow: routes -> middleware -> request -> controller ->
  model -> view. Use the folder layout and names in the plan.
- Use only the Composer and npm packages the plan names. Ask before adding others.
- Work on one build step at a time. Run its check, show the result, then stop.
- SQL only in models, always with PDO prepared statements.
- Escape all output with `e()`. CSRF token on every site and admin POST.
- JavaScript: Alpine.js for interface, GSAP for motion, Vite to build. Node.js is
  never needed on the live server. Pages must work without JavaScript.
- Write styles for a 360px phone first, then larger screens.
- Donations stay switched off (`FEATURE_DONATIONS=false`). Do not add Paystack yet.

## Content rules

- Text about the foundation comes from `docs/private/foundation-profile.txt`. Never invent
  impact figures, quotes, people, dates or partnerships.
- Contact details are dummies for now. Use the values in the plan's "Dummy details
  to replace later", stored in settings with `is_placeholder = 1`.
- Never write that the foundation is registered. That is not confirmed.
- Photo folders are described in `docs/private/MEDIA.md`. Read
  `docs/private/CLIENT-NOTES.md` before writing public text.

## Git

- `docs/private/` and `design-assets/` are ignored on purpose. Never commit them.
- Photos chosen for the site are copied into `database/media/photos/` and committed
  (approved by the client on 29 December 2026). The hero video loop lives in
  `public/assets/video/`. Raw video clips stay in `design-assets/` for YouTube.
- Never commit `.env`, keys or donor data.
- Commit at the end of each step with a short message naming the step.
