# Changelog

All notable changes to this package are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow [Semantic Versioning](https://semver.org/).

## [0.6.0] - 2026-12-03

### Added

- Attachments per recipient, opt-in for host code. A class that implements `J87NL\Mailing\Contracts\RecipientAttachmentResolver` returns the attachments of one mail for one address. `RecipientAttachments::use($campaign, ResolverClass::class, $context)` stores only that class name and a small JSON context on the campaign (`attachment_resolver`, `attachment_resolver_context`), so nothing large is stored per recipient. At send time every campaign mail gets the resolved attachments on top of the stored ones, made for the address of the send. A test mail gets them for the test address, and the pre-flight spam score uses the version for no address (`null`); a resolver that fails there makes the spam score a warning. Addresses reach the resolver trimmed and lowercased. A class that does not implement the contract is refused.
- Pre-flight item `recipient_attachments` on campaigns that use a resolver: green when it can be resolved, red when the class no longer exists or no longer implements the contract. The spam score is then a warning that it was not measured.
- Migration that adds the nullable columns `attachment_resolver` and `attachment_resolver_context` to `mailing_campaigns`. Campaigns without a resolver send exactly as before.

## [0.5.1] - 2026-11-30

### Changed

- Clicking a row in the list table opens the subscribers index filtered on that list and status `subscribed`, the same as the subscribed count. Only for a user with `mailing.subscribers`; without it the row does nothing.

## [0.5.0] - 2026-11-30

### Changed

- The subscribed and pending counts in the list table link to the subscribers index, filtered on that list and on status `subscribed` or `pending`. They only link for a user with `mailing.subscribers`.
- Clicking a row in the list table no longer opens the list form. An "Edit" row action does, as the first action before "Sending".
- Requires `tranquil-tools/laravel-vue-table-builder` 1.23, which brings `tranquil-tools/laravel-table-builder` 1.10 with column links.

## [0.4.1] - 2026-11-25

### Fixed

- The import form no longer sends confirmation mails without the admin knowing. The help text of the consent note says plainly that a note subscribes the addresses directly without mail, and that without a note every address gets a confirmation mail and only joins after clicking it. While the note is empty, a `send_confirmations` checkbox ("I know every address gets a confirmation mail") must be ticked, otherwise the import is refused with a validation error and nothing is imported or sent. With a note the checkbox is ignored.
- An import with a consent note never sends mail. A pending subscription on the list that never got a confirmation mail is now confirmed directly (`subscribed`, with `consent_at`, `confirmed_at` and an `imported` consent record holding the note and the acting admin) instead of getting a confirmation mail.

## [0.4.0] - 2026-11-25

### Added

- An "Add subscriber" button on the subscribers index opens a form (`SubscriberForm`) with the list, the address, an optional name, a required consent source and a required consent note. It needs `mailing.subscribers` and calls `SubscribeAddress` with the acting admin, so the address is `subscribed` at once with a `confirmed` consent record, and the admin lands on the subscriber page. An address that is already subscribed stays as it is with a neutral message. A suppressed address, or one whose subscription on that list ended, is refused with a validation error. The button is disabled while no list exists.

## [0.3.1] - 2026-11-25

### Fixed

- The mailer select on the transport page shows known mailers by name (Mailgun, SMTP, Lettermint, Postfix, Amazon SES, Postmark, Sendmail, Resend) through `mailing::lists.mailers.<name>`, and any other mailer as a headline of its key, instead of the raw config key.
- The help text for mails per minute no longer assumes Postfix.
- The active item of the section menu stays visible on a grey host background: it is marked with a translucent tint instead of `bg-gray-100`.

## [0.3.0] - 2026-11-25

### Added

- A `mailgun` driver (`MailgunDriver`) for Laravel's built-in `mailgun` mailer, mapped from the mailer name `mailgun`. It marks every campaign message with the send id as the Mailgun user variable `mailing_send_id` and a `campaign-<id>` tag, through Symfony's `MetadataHeader` and `TagHeader`, so the API, MIME and SMTP transports all carry them. Webhooks on `/mailing/webhooks/mailgun` are verified with the HMAC-SHA256 of timestamp and token and `mailing.drivers.mailgun.webhook_signing_key` (`MAILING_MAILGUN_WEBHOOK_SIGNING_KEY`) within `mailing.drivers.mailgun.tolerance` (300 seconds). `delivered`, `failed` (temporary as soft bounce, permanent with a 5xx code as hard bounce, other permanent failures as failed), `complained` and `unsubscribed` feed the same rules as Lettermint. Events without the user variable are ignored. Install `symfony/mailgun-mailer` and `symfony/http-client` to use it.
- Host API: `SubscribeAddress` puts an address on a list as `subscribed` without a confirmation mail, with a required consent source (stored as `host: <source>`), an optional consent note, acting user id and name, and a `confirmed` consent record. It confirms a `pending` subscription and returns `null` for a suppressed address or one whose subscription on that list ended. `UnsubscribeAddress` ends the subscription of an address on one list with an `unsubscribed` consent record. `EmailAddress::isValid()` holds the address check that imports and `SubscribeAddress` share.

### Changed

- Inertia 2 is supported next to Inertia 3: `inertiajs/inertia-laravel` may be `^2.0.16` (the first version with flash data) or `^3.0`. The pages only call `setLayoutProps()` when `@inertiajs/vue3` provides it, so on Inertia 2 a layout reads the breadcrumbs from the `breadcrumbs` page prop.

### Fixed

- An `HttpTransportException` without a code, as the Symfony Mailgun transport throws, is read by the HTTP status of its response. A 408, 429 or 5xx from such an API is retried and a 401 or 403 reads as refused credentials, instead of failing the send as interrupted.

## [0.2.7] - 2026-11-24

### Fixed

- `AttachmentFiles::fileRules()` takes its rules as variadic arguments, matching `Files::fileRules()` in tranquil-tools/laravel-form-builder 1.25, so an application on that version no longer hits a fatal signature mismatch. Passing one array of rules works as before.

## [0.2.6] - 2026-10-24

### Added

- `BatchArchivingMailboxReader`, an optional extension of the `MailboxReader` contract with `archiveMany(array $messages)`. When the bound reader implements it, `mailing:process-bounces` archives the messages of a run in batches of 100 instead of one `archive()` call per message, so a reader can move them in one IMAP operation. Readers that only implement `MailboxReader` work as before.
- `mailing.host_sections`: sections an application places in its own menu, for example a settings menu. They leave the module submenu, their pages show no submenu, and `mailing.home`, the `mailing.access` ability and the `active` patterns of the `mailing` menu item only count the other sections. Routes, URLs and permissions stay the same. An unknown key throws an `InvalidArgumentException`.
- `MailingNavigation::hostSections()` and `moduleSections()` expose the sections (key, label, route, route patterns and permission) for a host menu.
- `mailing.section_navigation`: `false` hides the module submenu on every page.
- A layout that provides `pagePadding` as `false` drops the `p-4` padding of `MailingLayout`, for pages rendered inside a host layout that pads its content itself. Without a provider nothing changes.

## [0.2.5] - 2026-10-22

### Changed

- Campaigns, lists and subscribers open their detail or edit page by clicking the row, instead of a separate "View" or "Edit" row action.

### Fixed

- Choosing "All statuses" in the subscriber filter jumped back to "Subscribed". It is now a real option of the filter.

## [0.2.4] - 2026-10-22

### Added

- Campaign attachments: add PDF, JPG or PNG files in the composer (types, a 7 MB total and the private disk are configurable under `mailing.attachments`). They can only change while the campaign is a draft, and go along with every campaign mail and test mail.
- Per attachment, "send as download link": the mail gets a Downloads block with a temporary signed URL (30 days) served by the package at `/mailing/attachments/{token}`, without session or cookie, also when the host adds `web` to the public middleware. Real attachments are the default.
- The pre-flight check gets an `attachments` item that warns when the real attachments exceed 2 MB together, or when a mail with an attachment has less than 200 characters of text.
- The pre-flight check turns red, and a test send is refused, when the file of an attachment is missing from the disk. When a file goes missing while sending, the campaign pauses and the send goes back to the queue with the path in its last response, instead of going out without the file or failing every send.
- `mailing:prune` deletes the attachments of sent and cancelled campaigns 30 days after they finished, never before their links expire, and records it in the new `mailing_campaigns.attachments_pruned_at`. It locks the campaign first and skips it when a retry started it again. Retrying failed sends is refused from then on. Deleting a draft deletes its files. Two new migrations: `mailing_campaign_attachments` and the `attachments_pruned_at` column.

### Fixed

- A visitor who corrected the address after a `422` and posted again within `mailing.signup.min_seconds` got the silent success, and nothing was stored. A form shown again after an error now carries a token dated `min_seconds` in the past: `SignupGuard::token(int $listId, bool $resubmission = false)`, as `ContactFormGuard` in laravel-cms 0.2.2.
- A sign-up form shown again after an error on the sign-up page dropped the `return_to` of a post from a CMS page, so the corrected sign-up redirected to the standalone page and recorded it as the consent source. The form now keeps the `return_to`.

## [0.2.3] - 2026-10-21

### Added

- Optional delivery results from Postfix's own log. With `mailing.postfix_log.path` (`MAILING_POSTFIX_LOG_PATH`) set, `mailing:read-postfix-log` runs every minute, reads the new lines of the log, follows rotation to `<path>.1` and moves a Postfix send from `handed_over` to `delivered`, `deferred` or `bounced` through the same rules as webhooks and bounce messages. A message that expired in the Postfix queue counts as a soft bounce and fails the send. Only lines of the package's own sends, matched by Message-ID, are stored. `--file` and `-` read a file or standard input once, for backfills and journald-only hosts. Two new tables: `mailing_postfix_log_cursors` and `mailing_postfix_queue_ids`. See `docs/delivery/postfix.md` for the host setup.
- A `Delivered` event stores the reply of the receiving server, when the event carries one, as the last response of the send. The send list on the campaign page shortens long responses to 160 characters.

### Changed

- Cancelling a campaign no longer cancels a `deferred` send that was handed over: the provider or Postfix is still retrying it, so it can still be delivered.

## [0.2.2] - 2026-10-21

### Added

- `mailing.signup.privacy_url` (`MAILING_PRIVACY_URL`): the sign-up form links to this privacy statement. It accepts a local path starting with one `/` (with query or fragment) or an `http`/`https` URL with a host.

### Fixed

- The sending job tells SMTP codes and HTTP statuses apart, as the test send already did: for a mail API such as Lettermint, 408, 429 and 5xx are retried and every other 4xx fails at once. Before, a 401 or 422 was retried three times and a 503 failed at once.
- The test-send route refuses a campaign that is no longer a draft, also when the request does not come from the campaign page.
- Lifting a suppression through a provider webhook normalises the address the same way as adding it, so an address with capitals outside ASCII or surrounding spaces is found.
- `mailing_bounce_events.source` is widened to 255 characters by a new migration, so the webhook source of a driver key longer than 11 characters fits.

## [0.2.1] - 2026-10-21

### Changed

- The subscriber list starts filtered on "subscribed". Other statuses show when you pick them or "All statuses", and with a list chosen the status applies to the subscription on that list.

## [0.2.0] - 2026-10-21

### Changed

- The host menu gets one "Mailing" item that opens the first mailing page the user may see, and the mailing pages share a submenu with campaigns, lists, subscribers, suppressions and imports, each gated on its own permission.
- The confirmation page submits itself with a small same-origin script, so one click in the mail is enough. Without JavaScript the button stays, and a GET still never confirms. Mail scanners that run JavaScript can confirm too: an accepted trade-off.

### Fixed

- A failed test send no longer gives a 500. It shows why the mail server refused it, for SMTP as well as for HTTP API transports such as Lettermint.

## [0.1.1]

### Fixed

- The preheader no longer uses tiny or transparent text, and test and preview mails get a non-hex Message-ID, so SpamAssassin's FONT_INVIS_MSGID no longer fires.

## [0.1.0]

### Added

- Mailing lists with double opt-in sign-up, consent records, one-click unsubscribe (RFC 8058), suppressions, CSV imports and exports, and erasure.
- Campaigns with a composer, a table-based layout with inlined CSS, a plain-text part, pre-flight checks, throttled and idempotent sending, retries, pause, resume and cancel.
- Drivers for Postfix (VERP bounces, DSN parsing) and Lettermint (signed webhooks).
- A sign-up block for `j87nl/laravel-cms`.

[0.5.0]: https://github.com/J87NL/laravel-mailing/compare/v0.4.1...v0.5.0
[0.4.1]: https://github.com/J87NL/laravel-mailing/compare/v0.4.0...v0.4.1
[0.4.0]: https://github.com/J87NL/laravel-mailing/compare/v0.3.1...v0.4.0
[0.3.1]: https://github.com/J87NL/laravel-mailing/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/J87NL/laravel-mailing/compare/v0.2.7...v0.3.0
[0.2.6]: https://github.com/J87NL/laravel-mailing/compare/v0.2.5...v0.2.6
[0.2.5]: https://github.com/J87NL/laravel-mailing/compare/v0.2.4...v0.2.5
[0.2.4]: https://github.com/J87NL/laravel-mailing/compare/v0.2.3...v0.2.4
[0.2.3]: https://github.com/J87NL/laravel-mailing/compare/v0.2.2...v0.2.3
[0.2.2]: https://github.com/J87NL/laravel-mailing/compare/v0.2.1...v0.2.2
[0.2.1]: https://github.com/J87NL/laravel-mailing/compare/v0.2.0...v0.2.1
[0.2.0]: https://github.com/J87NL/laravel-mailing/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/J87NL/laravel-mailing/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/J87NL/laravel-mailing/releases/tag/v0.1.0
