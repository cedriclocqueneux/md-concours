=== MD Concours ===
Contributors: TODO-wordpress-org-username
Tags: giveaway, contest, sweepstakes, advent calendar, prize draw
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Giveaways and advent calendars with bonus actions, Brevo/Mailchimp sign-up, country restriction and a fair, controlled prize draw.

== Description ==

MD Concours runs giveaways on your own WordPress site. You need no account, and no data leaves your site unless you turn on a newsletter service.

**Two giveaway types**

* **Classic**: participants sign up, earn extra entries with bonus actions, and one draw takes place at the end.
* **Advent calendar**: one box per day, with one prize and one draw per day.

**21 bonus actions**

Follow or visit on Facebook, Instagram, X, YouTube, TikTok, Pinterest and LinkedIn, share, watch a YouTube video, leave a Trustpilot review, visit a page, answer a question, take a poll, refer friends with a personal link, or sign up to your newsletter. You choose how many entries each action is worth, and which actions are required.

**Fair and controlled draw**

* The draw is weighted: one entry is one ticket.
* The draw suggests a winner, and you accept or refuse them. You can also pick a winner yourself.
* Only accepted winners are shown, and only if you want them to be.

**Everything a real giveaway needs**

* Rules shown in a dialog, as a PDF or as a link, with a ready-to-adapt template whose tags (prize, dates, organizer…) stay up to date.
* Country restriction: visitors who seem to be elsewhere see a warning but can still enter, and the guessed country of each participant is shown in the admin.
* A promotion card (block, widget, shortcode) for your home page or sidebar, with a live countdown and an "Enter now" button.
* Anti-cheating:
  * optional e-mail confirmation and a honeypot field;
  * a limit on sign-ups per connection;
  * disposable e-mail addresses are refused.
* Cache friendly: it works with page caches and CDNs.
* CSV export, poll results, and automatic deletion of participants after a delay you choose (GDPR).
* Old RafflePress giveaways can be taken over without editing your posts.
* Translation ready, with French included. On multilingual sites, the widget and e-mails follow the page language.

== Installation ==

1. Upload the `md-concours` folder to `/wp-content/plugins/`, or install the ZIP from *Plugins → Add New → Upload*.
2. Activate the plugin.
3. Go to *Giveaways → Settings* to set the colors, the organizer details used in the rules and, optionally, your Brevo or Mailchimp API key.
4. Create a giveaway in *Giveaways → New giveaway*, then paste its shortcode `[md_concours id="…"]` into a post or page.
5. Draw the winners in *Giveaways → Participants*.

== Frequently Asked Questions ==

= Does it work with page caching? =

Yes. The widget loads its data from a small REST API that uses no cookies or nonces, so cached pages keep working.

= How is the country detected? =

From your CDN or server headers (Cloudflare `CF-IPCountry`, CloudFront…). Otherwise, it uses a free local database (DB-IP Lite) that you download from the settings. Lookups happen on your server. The country is only a hint: it is used to warn visitors and never blocks them.

= Is the newsletter sign-up required to enter? =

No. For GDPR reasons, newsletter actions can never be required. They only give extra entries.

= Can I replace my RafflePress giveaways? =

Yes. In the *Embedding* box of a giveaway, choose the RafflePress giveaway it replaces. Posts that contain the old shortcode or block then show the new giveaway, even after RafflePress is deactivated.

== External services ==

This plugin connects to the following third-party services, only for features you turn on.

**Brevo** – newsletter sign-up. When a participant completes a Brevo newsletter action, their e-mail, first name, last name and the chosen list ID are sent to the Brevo API (api.brevo.com). Your lists are also read from the API to fill the action editor. [Terms of use](https://www.brevo.com/legal/termsofuse/), [privacy policy](https://www.brevo.com/legal/privacypolicy/).

**Mailchimp** – newsletter sign-up. When a participant completes a Mailchimp newsletter action, their e-mail, first name, last name and the chosen audience ID are sent to the Mailchimp API. Your audiences are also read from the API to fill the action editor. [Terms](https://mailchimp.com/legal/terms/), [privacy policy](https://mailchimp.com/legal/privacy/).

**DB-IP** – country database. When you click *Download the country database*, and then once a month, the free "IP to Country Lite" file is downloaded from download.db-ip.com. No data about your visitors is sent. [Licence (CC BY 4.0)](https://db-ip.com/db/lite.php).

**YouTube** – when a visitor plays a "Watch a video" action, the video is embedded from youtube-nocookie.com. [Terms](https://www.youtube.com/t/terms), [privacy policy](https://policies.google.com/privacy).

**Social share links** – the share buttons open Facebook, X, LinkedIn or WhatsApp in the visitor's browser with the page address and suggested text. Nothing is sent until the visitor clicks.

== Trademarks ==

RafflePress is a trademark of its owner. MD Concours is an independent project: it is not affiliated with, endorsed by or sponsored by RafflePress. The name is only used to describe compatibility with existing RafflePress shortcodes and blocks. Other product names mentioned belong to their respective owners.

== Changelog ==

= 1.6.0 =
* Participants page: statistics per action (participants who did it, percentage, entries earned) and global indicators.
* Click a participant to see everything they did; a summary shows on hover.
* Code prefixed `MD_Concours_` / `md_concours_` (hooks renamed from `mdc_*`), all SQL queries prepared. Saved data is unchanged.

= 1.5.0 =
* Winners: response deadline (days or hours) and optional politeness clause, with the {reply_delay} and {politeness} tags in the rules.

= 1.4.0 =
* Promotion card (block, widget, shortcode) with live countdown, in banner and card layouts.

= 1.3.0 =
* Translation ready. English source strings, French translation included. Widget and e-mails follow the page language.

= 1.2.0 =
* Country restriction with a non-blocking warning, and the guessed country in the admin.

= 1.1.0 =
* Rules in a dialog, as a PDF or as a link, with a template. RafflePress takeover. Manual draw: suggest, accept or refuse, or pick a winner.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.5.0 =
New winner settings (response deadline, politeness clause). Re-insert the rules template to use the new tags.
