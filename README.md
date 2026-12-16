# RelayDeck

**Open-source client onboarding and document collection for service businesses.**

RelayDeck is a Kanban board for agencies, accountants and consultants, with a strict workflow
behind every card. Clients upload requested documents through a passwordless magic-link portal.
RelayDeck moves the cards, chases late clients and keeps an audit trail of every step.

Built with Laravel 12, Inertia.js, Vue 3 (`<script setup>`), Pinia and Tailwind CSS.
Licensed under the [GNU AGPL-3.0](LICENSE).

---

## The workflow

| # | Stage | Meaning | Entered when |
|---|-------|---------|--------------|
| 1 | `invited` | Card created; portal link e-mailed | A client is added, or a card is moved back here (link re-sent) |
| 2 | `docs_pending` | Client is collecting documents | The client opens the portal or starts uploading |
| 3 | `under_review` | Every required file is in | **Automatically** when the last required file lands, or by drag (guarded) |
| 4 | `approved` | Every required file verified | By drag, once every required item is approved (guarded) |
| 5 | `live` | Handed off to delivery | By drag |

Allowed moves (anything else is rejected):

```
invited ⇄ docs_pending ⇄ under_review ⇄ approved → live
```

**Checklist guard:** entering `under_review` needs every required item to have a file that has not
been rejected. Entering `approved` needs every required item to be approved. The workspace owner can
bypass the guard with `force_override`. The override and its reason are written to the activity log.

**Automation:**

- **Card enters `invited`:** a queued job e-mails the magic portal link.
- **First portal visit:** the card moves from `invited` to `docs_pending`.
- **Final required upload:** the card moves from `docs_pending` to `under_review`, and the workspace owner is notified.
- **Required file rejected while under review:** the card goes back to `docs_pending`, and the client is e-mailed the rejection note.
- **Daily at 09:00:** `relaydeck:send-reminders` queues reminders for cards stuck in `docs_pending` for more than 48 hours.

Every stage transition, upload, approval, rejection, reminder and link e-mail is recorded in `activity_logs`.

## Features

- **Five-stage Kanban board** with drag-and-drop for mouse and touch (long-press a card on a phone; the board scrolls at the edges), guarded transitions and an owner-only override.
- **A "needs attention" bar** that filters the board to cards waiting for your review, stuck on documents, or waiting on a re-upload.
- **Passwordless client portal** that works well on phones. Clients see who to contact, and their replies go to the workspace owner.
- **Card drawer:** approve or reject files with a note, upload files you received another way, edit client details (a corrected e-mail re-sends the link), and see the full activity history.
- **Portal preview:** team members can open a client's portal to see what they see, without it counting as the client's visit.
- **Teams:** invite colleagues by e-mail or shareable link, remove members, and transfer ownership. A workspace is never left without an owner.
- **Subscriptions:** a free trial, then one monthly plan through Razorpay, with read-only mode when a plan lapses.
- **Public website:** home, features, how it works, pricing and contact pages, with scroll animations and a live demo board, plus terms, privacy and refund policies.
- **Light and dark themes** everywhere (website, app, client portal), following the device setting until someone picks one, with "liquid glass" surfaces over a softly drifting colour backdrop.

## Quick start

Requirements: PHP 8.2+, Composer, Node 20+, SQLite (default), MySQL or PostgreSQL.

```bash
git clone https://github.com/<you>/relaydeck.git && cd relaydeck
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
composer dev   # app server, queue worker, log tail and Vite together
```

Open http://localhost:8000 and sign in as **owner@relaydeck.test** / `password`. You can also sign in as
**member@relaydeck.test**, a member who cannot force transitions or delete clients. With the default
`MAIL_MAILER=log`, outgoing e-mails, including portal links, are written to `storage/logs/laravel.log`.

Prefer separate terminals (e.g. in VS Code)? `composer dev` is equivalent to running these three together:

```bash
php artisan serve          # http://localhost:8000
npm run dev                # Vite dev server with hot reload
php artisan queue:listen   # sends the e-mails and notifications
```

Without a queue worker the board and portal still work, but e-mails wait in the `jobs` table. You can
set `QUEUE_CONNECTION=sync` in `.env` to send them inline instead. Keep `APP_URL` matching the address
you browse (default `http://localhost:8000`), because e-mailed portal links are built from it.

New sign-ups don't need to verify their e-mail locally (`RELAYDECK_VERIFY_EMAILS=false` in `.env.example`).
Set it to `true` in production.

In production, run a queue worker and the scheduler:

```bash
php artisan queue:work
* * * * * cd /path/to/relaydeck && php artisan schedule:run >> /dev/null 2>&1
```

### Configuration

All settings live in [`config/relaydeck.php`](config/relaydeck.php) and can be overridden in `.env`:

| Variable | Default | |
|---|---|---|
| `RELAYDECK_BILLING` | `false` | Turn on the trial and Razorpay subscriptions (see below) |
| `RELAYDECK_TRIAL_DAYS` | 14 | Free trial length for new workspaces |
| `RELAYDECK_PLAN_AMOUNT` | 99900 | Monthly price in paise; must match the Razorpay plan |
| `RELAYDECK_VERIFY_EMAILS` | `true` | Require new sign-ups to confirm their e-mail (invited teammates are verified by the invite) |
| `RELAYDECK_PORTAL_TOKEN_TTL_DAYS` | 30 | Portal link lifetime; extended whenever the link is re-sent |
| `RELAYDECK_PORTAL_RATE_LIMIT` | 60 | Portal requests per minute per IP |
| `RELAYDECK_UPLOAD_DISK` | `local` | Any private filesystem disk (e.g. `s3`) |
| `RELAYDECK_UPLOAD_MAX_KB` | 20480 | Max upload size |
| `RELAYDECK_REMINDER_AFTER_HOURS` | 48 | When a `docs_pending` card counts as stuck |
| `RELAYDECK_REMINDER_SEND_AT` | `09:00` | Daily reminder run time |

## Running it as a paid service

RelayDeck includes everything needed to sell it as a SaaS: a public website (home, pricing, contact), the policy pages
payment gateways ask for (`/terms`, `/privacy`, `/refunds`), and subscription billing through
[Razorpay](https://razorpay.com).

**How billing works**

- Every new workspace gets a free trial (`RELAYDECK_TRIAL_DAYS`, default 14). No card is needed.
- The owner subscribes from **Billing** in the user menu, which opens Razorpay Checkout (UPI AutoPay, cards, net banking).
  If they subscribe during the trial, the first charge is taken when the trial ends.
- When a trial or subscription lapses, the board becomes **read-only**. Nothing is deleted, and client portals keep
  accepting uploads.
- Cancelling keeps access until the end of the paid month.
- Webhooks keep the subscription status and payment history in sync. Owners are e-mailed when a payment fails, when
  access is paused, and three days before their trial ends.
- Set `RELAYDECK_BILLING=false` to switch all of this off for a self-hosted install.

**Setting up Razorpay**

1. Create a Razorpay account. Switch to **Test mode** and copy the key id and secret into `RAZORPAY_KEY_ID` and
   `RAZORPAY_KEY_SECRET`.
2. Enable **Subscriptions** for your account, then create the plan:

   ```bash
   php artisan relaydeck:razorpay-plan
   ```

   Put the printed id in `RAZORPAY_PLAN_ID`. Keep `RELAYDECK_PLAN_AMOUNT` the same as the plan's price.
3. In **Settings → Webhooks**, add `https://your-domain/webhooks/razorpay` with a secret of your choice, saved as
   `RAZORPAY_WEBHOOK_SECRET`. Select every `subscription.*` event. To test webhooks on your own computer, expose
   `php artisan serve` through a tunnel such as `cloudflared` or `ngrok`.
4. Fill in `RELAYDECK_OPERATOR_NAME`, `RELAYDECK_SUPPORT_EMAIL` and `RELAYDECK_OPERATOR_ADDRESS`. They appear on the
   contact page and in the policies, which Razorpay reviews before activating live payments.
5. When you're ready, switch to live keys, create the plan again in live mode, and update the webhook.

> The terms, privacy and refund pages are a sensible starting point, not legal advice. Review them, or have them
> reviewed, before taking real payments.

**Production checklist**

- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, and `APP_URL` set to your domain.
- `RELAYDECK_VERIFY_EMAILS=true` and a real mail service (`MAIL_MAILER=smtp`, Postmark, SES…).
- A queue worker kept running (e.g. Supervisor: `php artisan queue:work --tries=3`) and the scheduler cron entry above.
- MySQL or PostgreSQL instead of SQLite, with daily backups of the database and of `storage/app/private`
  (or `RELAYDECK_UPLOAD_DISK=s3`).
- `npm run build`, then `php artisan config:cache route:cache view:cache` on each deploy.

## Architecture

```
app/
├── Enums/                 ClientStage (the state machine map), ChecklistItemStatus, ActivityEvent, ActorType, WorkspaceRole
├── Services/
│   ├── ClientOnboardingStateService.php   ← every stage change goes through here
│   ├── DocumentUploadService.php          store file → update item → reconcile stage
│   ├── ChecklistService.php               add/remove items, approve/reject files
│   ├── TeamService.php                    invitations, removal, ownership, account deletion
│   └── Billing/                           RazorpayClient (API + signatures), BillingService (checkout, webhooks)
│   └── ActivityLogger.php
├── Events/                ClientStageChanged, DocumentUploaded, ChecklistItemReviewed (all dispatched after commit)
├── Listeners/             QueuePortalInvitation, NotifyOwnerOfReadyForReview, NotifyClientOfRejectedDocument
├── Jobs/                  SendPortalInvitation, SendDocumentReminder (unique per client)
├── Console/Commands/      SendDocumentReminders  (relaydeck:send-reminders)
├── Exceptions/            StageTransitionException (422 JSON with blockers), ChecklistLockedException
├── Http/
│   ├── Controllers/Board/   Kanban page + JSON endpoints used by the Pinia store
│   ├── Controllers/Portal/  Magic-link portal (no auth)
│   └── Middleware/ResolvePortalClient.php
├── Policies/              Workspace tenancy; owner-only force override and delete
└── Models/                Workspace, Client, ChecklistItem, Document, ActivityLog

resources/js/
├── Stores/useKanbanStore.js       optimistic moves with exact-slot rollback
├── Pages/Board/Index.vue          5-column board, native drag-and-drop, force-override dialog
├── Pages/Portal/Show.vue          mobile-first client upload portal
└── Components/Board/              KanbanCard, ClientDrawer (checklist review + activity), NewClientModal
```

### Key design decisions

- **One place for stage changes.** Controllers, listeners and the portal never write `clients.stage`
  directly. `ClientOnboardingStateService` locks the client row (`SELECT … FOR UPDATE`), validates the
  move against `ClientStage::allowedTransitions()`, applies the checklist guard, reorders the column,
  logs the change and fires `ClientStageChanged`. Two people dragging the same card, or a drag racing
  a client's upload, are handled one at a time.
- **Side effects run after commit.** Events implement `ShouldDispatchAfterCommit`, so an e-mail is
  never queued for a transition that was rolled back.
- **Optimistic UI, server authority.** The Pinia store moves the card immediately and sends
  `PATCH /board/clients/{id}/stage`. A `422` puts the card back in its exact original slot. When the
  failure is a checklist guard and the user is the owner, the board offers a "Move anyway" override.
  The store checks adjacency locally only to skip requests that can never succeed.
- **Magic-link security.** Tokens are 256-bit random hex. Lookups use a SHA-256 hash with a unique
  index. The plain token is stored encrypted (via `APP_KEY`) so the team can copy the link again,
  and it can be rotated at any time. Tenants are kept apart by the token alone: a token can only reach
  its own client's items and files. Portal responses send `no-store`, `noindex` and a same-origin
  referrer policy, and the portal is rate-limited per IP.
- **Files are private.** Uploads go to a non-public disk and are streamed through authorised
  controllers. Only PDFs and raster images display inline. Everything else downloads, and every
  response sends `nosniff`. Re-uploads keep earlier versions as history.

## Testing

```bash
php artisan test
```

The Pest suite covers the state machine (allowed and blocked moves, guards, force override, ordering),
the automation (auto-advance, auto-regress, notifications, reminders), the board API (422 payloads,
permissions, tenant isolation) and the portal (token handling, uploads, validation, scoping).

## Contributing

Issues and pull requests are welcome. Please run `vendor/bin/pint` and `php artisan test` before
opening a PR. By contributing, you agree that your contributions are licensed under the AGPL-3.0.

## License

RelayDeck is free software: you can redistribute it and/or modify it under the terms of the
[GNU Affero General Public License v3.0](LICENSE). If you run a modified version as a network
service, you must make your modified source available to its users.
