# Integration Constraints - Free Services Only

This note is for any AI agent or developer extending CAIRS.

## Hard rule

The project owner has **no budget** for third-party services. Do **not** add any
integration that requires payment, a subscription, prepaid credits, or a credit
card. The app must keep working on a plain Laragon/Apache + MySQL setup with no
paid accounts.

**Do not implement paid SMS.** Services such as Semaphore, Twilio, Vonage/Nexmo,
MessageBird, and similar are out of scope. SMS escalation was considered and
intentionally excluded from this project - do not re-add it unless the owner
explicitly provides a genuinely free method.

**Do not implement paid email either.** No SMTP provider, SendGrid, Mailgun,
Amazon SES, Postmark, etc. Password reset is currently handled in-app: the
resident requests help on `forgot_password.php` and active administrators get an
in-app notification so they can verify identity and set a temporary password.

## What is already used (all free)

- PHP 8+ / MySQL / MariaDB running locally, no build step.
- Leaflet 1.9.4 from cdnjs, OpenStreetMap tiles (free map data).
- Nominatim geocoding, geojs.io and ipwho.is for fallback location lookup.
- Google Fonts (Plus Jakarta Sans).
- In-app notifications stored in MySQL (`notifications` table) - the primary
  alert channel for residents, volunteers, and admins.

## If communication is ever needed again

Prefer, in order:

1. **In-app notifications** - already implemented, zero cost, works offline.
2. **Browser Notification API** for signed-in users - free, no account, but only
   while the site is open.
3. **Web Push with self-generated VAPID keys** - free and open standard, but
   needs HTTPS plus a service worker. Ask the owner before setting this up.
4. **Free Telegram Bot API** - free, but requires the owner to create a bot
   account and keep internet access. Ask first; never make it required for core
   flows.

## Do not

- Hardcode or require paid API keys, tokens, or trial accounts.
- Add dependencies that break the zero-setup Laragon workflow or require npm,
  Composer, or a build step.
- Make a core feature (reporting, SOS, dispatch) depend on an external account.
- Add secrets, `.env` files, or real credentials to the repo.

If a requirement cannot be met for free, leave it out and document the gap here
instead of adding a paid dependency.
