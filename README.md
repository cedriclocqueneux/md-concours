# MD Concours

**Giveaways, prize draws and advent calendars for WordPress, with bonus actions, newsletter sign-up and fair, verifiable draws.**
A free, self-hosted alternative to paid giveaway plugins. No account, no external SaaS: everything stays in your WordPress database.

*[Version française plus bas](#français).*

## Features

- **Two giveaway types**
  - **Classic**: participants sign up, earn extra entries, and one draw takes place at the end.
  - **Advent calendar**: one box per day, one prize and one draw per day.
- **21 bonus actions**: visit or follow on Facebook, Instagram, X, YouTube, TikTok, Pinterest and LinkedIn; share; watch a YouTube video; leave a Trustpilot review; visit a page; answer a question; take a poll; refer friends (personal referral link); newsletter sign-up. Each action is worth the number of entries you choose and can be made required.
- **Newsletter**: Brevo (formerly Sendinblue) and Mailchimp, with optional double opt-in. Signing up is always optional (GDPR).
- **Manual, controlled draw**
  - A weighted draw (one entry = one ticket) suggests a winner, and you accept or refuse them.
  - You can also pick a winner by e-mail.
  - Only accepted winners are shown publicly, and only if you choose to.
- **Rules**
  - Shown in a dialog, or as a PDF or a link.
  - A ready-to-adapt rules template (classic and calendar), with tags such as `{prize}` and `{end_date}` that stay up to date.
- **Country restriction**
  - Restrict a giveaway to one or more countries. Visitors who seem to be elsewhere see a clear warning but can still enter (VPN, travel).
  - The guessed country of each participant is shown in the admin.
  - The country comes from Cloudflare and other CDN headers, or from a free local DB-IP database that is updated monthly. No IP address is sent anywhere.
- **Promotion card**: a block, widget and shortcode with image, prize, live countdown and a big "Enter now" button.
  - Two layouts: a wide banner for the home page, or a card for the sidebar.
  - "Automatic" mode shows the giveaway currently running and hides itself when there is none.
- **Anti-cheating**
  - Optional e-mail confirmation and a honeypot field.
  - Minimum time before submitting and a limit on sign-ups per connection.
  - Disposable e-mail addresses are refused, and addresses are normalized (Gmail dots, `+alias`).
  - IP addresses are only stored as a salted hash.
- **Cache friendly**: the widget talks to a small REST API without cookies or nonces, so it works behind WP Rocket, Varnish or Cloudflare.
- **RafflePress migration**: a giveaway can take over an old `[rafflepress id="…"]` shortcode or RafflePress block, without editing your posts, even after RafflePress is deactivated.
- **Translation ready**: English source strings, French translation included. Multilingual sites (Polylang, WPML, TranslatePress): the widget and e-mails follow the language of the page.
- **CSV export**, results of polls and questions, automatic deletion of participants N months after the end (GDPR).

## Requirements

- WordPress 6.2 or later
- PHP 7.4 or later. The `intl` extension is recommended for country names in every language.

## Installation

1. Download the latest release ZIP (or clone this repository into `wp-content/plugins/md-concours`).
2. Activate **MD Concours** in *Plugins*.
3. Go to **Giveaways → Settings**:
   - main color and organizer details (used in the rules);
   - Brevo or Mailchimp API keys, if you want newsletter actions;
   - anti-cheating options.
4. **Giveaways → New giveaway**:
   - the title is the prize, the main text its description, and the featured image is shown under the title;
   - set dates, actions and rules, then publish.
5. Paste the shortcode shown in the *Embedding* box into a post or page:

   ```
   [md_concours id="123"]
   ```

6. Optional: promote it on the home page or in the sidebar with the **Giveaway promotion** block, the **MD Concours – giveaway promotion** widget, or the shortcode:

   ```
   [md_concours_promo id="auto" layout="banner"]   (layout="card" for sidebars)
   ```

The draw happens in **Giveaways → Participants**: *Suggest a random winner*, then accept or refuse.

## Translations

- Strings use the `md-concours` text domain. `languages/md-concours.pot` is the template, and a French translation is included.
- To add a language, translate the `.pot` file with Loco Translate or Poedit, then put `md-concours-{locale}.mo` in `wp-content/languages/plugins/`.

## For developers

- **Filters**: `md_concours_action_types`, `md_concours_brands`, `md_concours_newsletter_providers`, `md_concours_newsletter_subscribe_{service}`, `md_concours_pre_enter`, `md_concours_front_config`, `md_concours_disposable_domains`, `md_concours_client_ip`, `md_concours_pre_country`, `md_concours_country`, `md_concours_countries`, `md_concours_promo_auto_contest`, `md_concours_mail_subject`, `md_concours_mail_body`, `md_concours_rafflepress_compat`.
- **Actions**: `md_concours_participant_created`, `md_concours_action_completed`, `md_concours_newsletter_subscribed`, `md_concours_winner_accepted`, `md_concours_winners_drawn`.
- **Template**: copy `templates/widget.php` to `your-theme/md-concours/widget.php` to override it.
- **CSS variables**: `--mdc-accent`, `--mdc-radius`, `--mdc-promo-bg`…
- **API keys**: they can be defined in `wp-config.php` with `MD_CONCOURS_BREVO_API_KEY` and `MD_CONCOURS_MAILCHIMP_API_KEY` (the older `MDC_…` names still work).

## External services

The plugin only contacts third-party services for features you turn on:

| Service | When | Data sent |
|---|---|---|
| [Brevo](https://www.brevo.com/) ([terms](https://www.brevo.com/legal/termsofuse/), [privacy](https://www.brevo.com/legal/privacypolicy/)) | A participant completes a Brevo newsletter action; listing your lists in the admin | E-mail, first and last name, list ID |
| [Mailchimp](https://mailchimp.com/) ([terms](https://mailchimp.com/legal/terms/), [privacy](https://mailchimp.com/legal/privacy/)) | A participant completes a Mailchimp newsletter action; listing your audiences | E-mail, first and last name, audience ID |
| [DB-IP](https://db-ip.com/) ([licence CC BY 4.0](https://db-ip.com/db/lite.php)) | You click *Download the country database*, then once a month | Nothing: the database file is downloaded |
| YouTube (`youtube-nocookie.com`) | A visitor plays a "Watch a video" action | Standard embed request from the visitor's browser |
| Facebook, X, LinkedIn, WhatsApp share links | A visitor clicks a share button | The page URL and suggested text, in the visitor's browser |

## Credits

- Country lookups: "IP to Country Lite" by [DB-IP](https://db-ip.com), licensed under CC BY 4.0.
- Country names: Unicode CLDR data.

## License

[GPL-2.0-or-later](LICENSE). Developed by [Maison et Domotique](https://www.maison-et-domotique.com/).

## Trademarks

RafflePress is a trademark of its owner. MD Concours is an independent project: it is not affiliated with, endorsed by or sponsored by RafflePress. The name is only used to describe compatibility with existing RafflePress shortcodes and blocks. Other product names (Brevo, Mailchimp, Facebook, Instagram, X, YouTube, TikTok, Pinterest, LinkedIn, Trustpilot, WhatsApp, Cloudflare) belong to their respective owners.

---

## Français

**Concours, tirages au sort et calendriers de l'Avent pour WordPress, avec actions bonus, inscription à la newsletter et tirage équitable et vérifiable.**
Une alternative gratuite et auto-hébergée aux extensions de concours payantes : pas de compte ni de service externe, tout reste dans votre base WordPress.

**Fonctions principales :**

- concours classique ou calendrier de l'Avent (un lot et un tirage par jour) ;
- 21 actions bonus (réseaux sociaux, vidéo, avis Trustpilot, question, sondage, parrainage, newsletter Brevo ou Mailchimp) ;
- tirage manuel : le tirage propose un gagnant, vous l'acceptez ou le refusez, ou vous le choisissez vous-même ;
- règlement en fenêtre, en PDF ou par lien, avec un modèle prêt à adapter ;
- restriction par pays, avec un avertissement sans blocage et le pays supposé de chaque participant ;
- carte de mise en avant pour l'accueil ou la barre latérale (bloc, widget, code court) ;
- anti-triche, compatibilité avec les caches, export CSV, purge RGPD ;
- reprise des anciens concours RafflePress sans modifier les articles ;
- traduction française incluse.

**Installation :** décompressez l'archive dans `wp-content/plugins/`, activez l'extension, puis réglez-la dans **Concours → Réglages**. Créez un concours dans **Concours → Nouveau concours** et collez son code court `[md_concours id="…"]` dans un article.

La documentation complète en français se trouve dans [LISEZMOI.md](LISEZMOI.md).

Licence GPL-2.0 ou ultérieure. Développé par [Maison et Domotique](https://www.maison-et-domotique.com/).

**Marques :** RafflePress est une marque de son propriétaire. MD Concours est un projet indépendant, ni affilié à RafflePress, ni approuvé ou parrainé par lui. Le nom n'est cité que pour décrire la compatibilité avec les anciens codes courts et blocs RafflePress. Les autres noms de produits (Brevo, Mailchimp, Facebook, Instagram, X, YouTube, TikTok, Pinterest, LinkedIn, Trustpilot, WhatsApp, Cloudflare) appartiennent à leurs propriétaires respectifs.
