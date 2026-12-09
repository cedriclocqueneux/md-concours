# MD Concours

Extension WordPress de concours et tirages au sort, utilisable sur n’importe quel site. Elle remplace RafflePress.

## Installation

1. Extensions → Ajouter → Téléverser `md-concours.zip`, puis activer.
2. Concours → Réglages : couleur principale, organisateur, délai de réponse du gagnant et clause de politesse, clés API Brevo et/ou Mailchimp, anti-triche, durée de conservation des données.
3. Concours → Nouveau concours : titre (le lot), description, image mise en avant, dates, actions bonus.
4. Copier le code court affiché à droite (`[md_concours id="123"]`) dans un article ou une page, avec le bloc « Code court ».

Plusieurs concours peuvent tourner en même temps, et sur une même page.

## Types de concours

- **Classique** : inscription, puis actions bonus, puis un tirage au sort (un ou plusieurs gagnants).
- **Calendrier** (calendrier de l’Avent, etc.) : chaque jour entre le début et la fin devient une case, avec un lot par jour (une ligne par jour).
  Le participant s’inscrit une fois, puis revient ouvrir la case du jour. Un tirage au sort a lieu chaque jour, parmi ceux qui ont ouvert la case.
  Les actions bonus ajoutent des chances à chaque tirage. Par défaut, une personne ne peut gagner qu’une fois (option).

## Actions bonus

Visiter, liker ou voir un post Facebook, partager sur Facebook · Suivre sur X, tweeter un message · Instagram (page, post) ·
YouTube (chaîne, vidéo intégrée avec durée minimale) · TikTok (compte, vidéo) · Pinterest · LinkedIn (suivre, partager) ·
Avis Trustpilot · Visiter une page · Parrainage (« Envoyer à un ami ») · Question libre · Sondage · Newsletter Brevo ou Mailchimp.

- Les actions sur les réseaux sociaux reposent sur la confiance : les plateformes ne permettent pas de vérifier un abonnement. Le bouton « Valider » s’active après l’ouverture du lien et un court délai.
- Une action peut être marquée **obligatoire** pour être tiré au sort, sauf la newsletter (RGPD : consentement libre) et le parrainage.
- Les partages utilisent le lien de parrainage du participant : un ami qui s’inscrit par ce lien lui rapporte des participations, jusqu’à la limite réglée.

## Newsletter

- **Brevo** : clé API v3, ID de liste, attributs PRENOM/NOM (ou FIRSTNAME/LASTNAME). Double opt-in possible avec un modèle Brevo contenant `{{ doubleoptin }}`.
- **Mailchimp** : clé API (se termine par `-us21`…), ID d’audience, champs FNAME/LNAME. En double opt-in, Mailchimp envoie l’e-mail de confirmation.
- Les clés peuvent aussi être placées dans `wp-config.php` : `MD_CONCOURS_BREVO_API_KEY`, `MD_CONCOURS_MAILCHIMP_API_KEY` (les anciens noms `MDC_…` fonctionnent toujours).
- Les erreurs sont visibles en bas de Concours → Réglages.

## Règlement

Encadré « Règlement du concours » : texte affiché dans une fenêtre, fichier PDF (fenêtre sur ordinateur, nouvel onglet sur mobile) ou lien vers une page.
Le bouton « Insérer le modèle de règlement » remplit un modèle (classique ou calendrier) à relire et adapter ; ce n’est pas un conseil juridique.
Balises remplacées à l’affichage : {organisateur}, {adresse}, {identifiant}, {email_contact} (Concours → Réglages), {lot}, {valeur}, {date_debut}, {date_fin}, {nb_gagnants}, {pays}, {zone} (« résidant en France »…), {lots_calendrier}, {site}, {url_site}, {url_concours}, {delai_reponse}, {politesse}.
Chaque balise existe aussi en anglais ({organizer}, {address}, {company_id}, {contact_email}, {prize}, {value}, {start_date}, {end_date}, {winners_count}, {countries}, {area}, {calendar_prizes}, {site_url}, {contest_url}, {reply_delay}, {politeness}) : les deux fonctionnent, l’admin affiche celles de sa langue.

### Gagnants : délai de réponse et clause de politesse

Concours → Réglages → Gagnants :

- **Délai de réponse** (en jours ou en heures, 7 jours par défaut) : temps laissé au gagnant pour répondre et donner son adresse. Il s’affiche dans le règlement avec la balise {delai_reponse}.
- **Clause de politesse** (case à cocher, décochée par défaut) : le règlement exige alors un « Bonjour » et un « Merci » dans la réponse du gagnant, faute de quoi le lot revient à un autre participant. La balise {politesse}, seule sur sa ligne, affiche la clause et son explication, ou rien si l’option est décochée.

Les deux balises sont dans le modèle de règlement (article 6). Elles sont remplacées à l’affichage : changer le réglage met à jour tous les règlements qui les contiennent, sans les retoucher. Les règlements insérés avant la version 1.5.0 ne les contiennent pas : réinsérez le modèle ou ajoutez les balises à la main.

## Tirage au sort et suivi

Concours → Participants : statistiques, résultats des sondages, dernières réponses aux questions, export CSV (Excel), suppression d’un participant.

- **Statistiques** : e-mails confirmés, inscrits à la newsletter et participants venus par un ami (nombre et pourcentage), participations moyennes ; puis, pour chaque action, combien de participants l’ont faite (nombre, pourcentage, barre) et les participations qu’elle a rapportées. En calendrier : participants ayant ouvert au moins une case.
- **Détail d’un participant** : cliquez sur son nom ou sur son nombre de participations pour voir ce qu’il a fait (actions faites ou non, date, réponses, cases ouvertes, amis parrainés, page d’inscription, parrain). Au survol du nombre de participations, un résumé s’affiche.

Tirage : « Proposer un gagnant au hasard » tire un participant (pondéré : une participation = un ticket) et affiche ses chances. Vous l’acceptez ou le refusez (il ne sera plus proposé pour ce tirage).
Vous pouvez aussi choisir vous-même un gagnant par son e-mail. Seuls les gagnants acceptés sont visibles sur le concours, et seulement si « Afficher les gagnants » est coché.

## Concours réservés à certains pays

Dans les paramètres du concours, « Réserver le concours à certains pays » puis choisir les pays (bouton pour ajouter d’un coup les départements et collectivités d’outre-mer, qui ont leur propre code pays). Le pays est deviné à partir de l’adresse IP :

- un visiteur qui semble se connecter d’un autre pays voit un avertissement bien visible, mais peut quand même participer (VPN, déplacement) ; le message est personnalisable ;
- le pied du concours indique toujours « Concours réservé aux résidents de : … » ;
- le pays supposé de chaque participant est enregistré à l’inscription et affiché dans la liste des participants, les tirages et l’export, avec la mention « hors zone » si besoin.

Sources du pays, dans l’ordre : filtre `md_concours_pre_country`, en-tête du CDN ou du serveur (Cloudflare `CF-IPCountry`, CloudFront, mod_geoip…), puis base locale gratuite « IP to Country Lite » de DB-IP.com (licence CC BY 4.0) à télécharger dans Concours → Réglages → Géolocalisation, mise à jour automatique chaque mois. Aucune adresse IP n’est envoyée à un service extérieur. Ce n’est qu’une indication : un en-tête peut être falsifié et un VPN change le pays apparent.

## Mettre un concours en avant (accueil, barre latérale)

Une carte sombre qui donne envie de participer : image mise en avant, titre, lot (ou « Aujourd’hui (jour 4) : … » pour un calendrier), nombre de participants, compte à rebours en direct et gros bouton « Je participe » vers la page du concours. Deux formats : grand bandeau (page d’accueil) ou carte (barre latérale).

- **Bloc** « Mise en avant d’un concours » dans l’éditeur (catégorie Widgets).
- **Widget** « MD Concours – mise en avant » dans Apparence → Widgets.
- **Code court** `[md_concours_promo id="auto" layout="banner"]` (`layout="card"` pour la carte, `button="…"` pour changer le texte du bouton).

Avec « Automatique » (`id="auto"`), la carte affiche le concours en cours qui se termine le plus tôt, et disparaît quand il n’y en a aucun : on peut la laisser en place en permanence. Le lien mène à la « Page du concours » des paramètres, ou à défaut au dernier contenu publié qui contient le concours. Concours terminé : bouton « Voir les résultats ».

## Reprise des concours RafflePress

Dans l’encadré « Intégration » d’un concours, choisissez le concours RafflePress qu’il remplace. Les articles qui contiennent `[rafflepress id="…"]` ou le bloc RafflePress
affichent alors ce concours, sans modifier les articles, dès qu’il est publié (RafflePress actif ou non). Les anciens concours non repris n’affichent plus rien une fois RafflePress désactivé.

## Anti-triche

Champ piège invisible, délai minimum avant envoi, limite d’inscriptions par connexion et par heure (IP jamais stockée en clair),
refus des e-mails jetables, détection des doublons Gmail (points et `+alias`), confirmation d’e-mail facultative, un parrain ne gagne rien sur sa propre connexion.

## Langues

L’extension est traduisible (domaine `md-concours`). Les textes sources sont en anglais ; la traduction française est fournie dans `languages/` et sert aussi pour fr_BE, fr_CA, fr_CH… Sur un site dans une autre langue, l’extension s’affiche en anglais.

- Ajouter une langue : traduire `languages/md-concours.pot` avec Loco Translate ou Poedit, puis placer `md-concours-{locale}.mo` dans `wp-content/languages/plugins/` (prioritaire, conservé lors des mises à jour).
- Les noms de pays suivent la langue du site (extension PHP intl ; à défaut, listes française et anglaise incluses).
- Sites multilingues (Polylang, WPML, TranslatePress) : le widget, les messages d’erreur et les e-mails envoyés au participant sont dans la langue de la page où le concours est affiché. Le contenu du concours (titre, description, titres des actions, règlement) est celui que vous saisissez : pour plusieurs langues, créez un concours par langue, ou un concours unique rédigé dans une langue.
- Les concours, actions et règlements déjà enregistrés gardent leur texte : seuls les textes de l’interface changent de langue.

## Compatibilité

- Fonctionne avec le cache de page (WP Rocket, Cloudflare…) : rien ne dépend des cookies ni des nonces. Les CSS et JS ne sont chargés que sur les pages qui contiennent un concours.
- **WP Rocket** : si « Retarder l’exécution du JavaScript » est activé, ajouter `md-concours/assets/js/front.js` aux exclusions.
- Derrière Cloudflare, transmettre la vraie IP avec le filtre `md_concours_client_ip` (pour l’anti-triche ; le pays est lu dans l’en-tête de Cloudflare).
- Apparence : couleur principale dans les réglages ; variables CSS `--mdc-accent`, `--mdc-radius`… ; gabarit surchargeable dans le thème (`md-concours/widget.php`).

## Données

Tables `{prefix}mdc_participants` et `{prefix}mdc_entries`. Suppression automatique des participants N mois après la fin (12 par défaut).
Les données ne sont effacées à la suppression de l’extension que si l’option est cochée.

## Points d’extension

Filtres : `md_concours_action_types`, `md_concours_brands`, `md_concours_newsletter_providers`, `md_concours_newsletter_subscribe_{service}`, `md_concours_pre_enter`, `md_concours_front_config`,
`md_concours_disposable_domains`, `md_concours_client_ip`, `md_concours_promo_auto_contest`, `md_concours_pre_country`, `md_concours_country`, `md_concours_countries`, `md_concours_mail_subject`, `md_concours_mail_body`, `md_concours_rafflepress_compat`.
Actions : `md_concours_participant_created`, `md_concours_action_completed`, `md_concours_newsletter_subscribed`, `md_concours_winners_drawn`, `md_concours_winner_accepted`.
