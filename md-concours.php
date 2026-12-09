<?php
/**
 * Plugin Name:       MD Concours
 * Plugin URI:        https://github.com/cedriclocqueneux/md-concours
 * Description:       Giveaways and prize draws with bonus actions: social networks, referrals, questions, polls and newsletter sign-up (Brevo, Mailchimp), advent calendar, country restriction. Takes over the display of old RafflePress giveaways.
 * Version:           1.6.0
 * Author:            Maison et Domotique
 * Author URI:        https://www.maison-et-domotique.com/
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Text Domain:       md-concours
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

define( 'MD_CONCOURS_VERSION', '1.6.0' );
define( 'MD_CONCOURS_FILE', __FILE__ );
define( 'MD_CONCOURS_DIR', plugin_dir_path( __FILE__ ) );
define( 'MD_CONCOURS_URL', plugin_dir_url( __FILE__ ) );
define( 'MD_CONCOURS_CPT', 'md_concours' );

require_once MD_CONCOURS_DIR . 'includes/class-mdc-i18n.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-settings.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-install.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-actions.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-contest.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-rules.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-rafflepress.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-participants.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-fraud.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-geo.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-newsletter.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-mail.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-rest.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-front.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-promo.php';
require_once MD_CONCOURS_DIR . 'includes/class-mdc-admin.php';

register_activation_hook( __FILE__, array( 'MD_Concours_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MD_Concours_Install', 'deactivate' ) );

add_action(
	'plugins_loaded',
	function () {
		MD_Concours_I18n::init();
		MD_Concours_Install::maybe_upgrade();
		MD_Concours_Install::init();
		MD_Concours_Geo::init();
		MD_Concours_Rest::init();
		MD_Concours_Front::init();
		MD_Concours_Promo::init();
		MD_Concours_RafflePress::init();
		MD_Concours_Admin::init();
	}
);
