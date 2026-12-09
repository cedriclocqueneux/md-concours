# Changelog

All notable changes to MD Concours.

## 1.6.0
- Participants page: statistics per action (participants who did it, percentage, entries earned) and global indicators (confirmed e-mails, newsletter, referrals, average entries).
- Click a participant (name or number of entries) to see everything they did; a summary shows on hover.
- WordPress.org readiness: classes and constants renamed `MD_Concours_*` / `MD_CONCOURS_*`, hooks renamed `md_concours_*` (previously `mdc_*`), all SQL queries prepared (`%i` for table names). Saved data (options, tables, meta) is unchanged.
- `wp-config.php` constants are now `MD_CONCOURS_BREVO_API_KEY` and `MD_CONCOURS_MAILCHIMP_API_KEY`; the old `MDC_…` names still work.

## 1.5.0
- Winners: response deadline (days or hours) and optional politeness clause, shown in the rules with the `{reply_delay}` / `{politeness}` tags (`{delai_reponse}` / `{politesse}` in French).

## 1.4.0
- Promotion card: `md-concours/promo` block, *MD Concours – giveaway promotion* widget and `[md_concours_promo]` shortcode. Banner (home page) and card (sidebar) layouts, live countdown, automatic mode.

## 1.3.x
- 1.3.0: translation ready (English source strings, French translation). Widget, error messages and e-mails follow the language of the page.
- 1.3.1: saved API keys shown masked (last 5 characters); "Clear the log" button.
- 1.3.2 – 1.3.5: new widget design (featured image under the title, chips, stat cards), advent calendar "doors", mobile tweaks.

## 1.2.0
- Country restriction: non-blocking warning for visitors who seem to be abroad, guessed country stored and shown in the admin and CSV export. Country from CDN headers or a local DB-IP Lite database.

## 1.1.0
- Rules shown in a dialog, as a PDF or as a link, with a template and tags.
- RafflePress takeover (shortcode and block).
- Manual draw: suggest, accept or refuse; pick a winner by e-mail.

## 1.0.0
- First release: classic giveaways and advent calendar, 21 bonus actions, Brevo and Mailchimp, anti-cheating, CSV export.
