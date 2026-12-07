<?php
/**
 * Plugin Name:       MD Concours
 * Plugin URI:        https://github.com/cedriclocqueneux/md-concours
 * Description:       Giveaways and prize draws with bonus actions: social networks, referrals, questions, polls and newsletter sign-up (Brevo, Mailchimp), advent calendar, country restriction. Takes over the display of old RafflePress giveaways.
 * Version:           1.5.0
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

define( 'MDC_VERSION', '1.5.0' );
define( 'MDC_FILE', __FILE__ );
define( 'MDC_DIR', plugin_dir_path( __FILE__ ) );
define( 'MDC_URL', plugin_dir_url( __FILE__ ) );
define( 'MDC_CPT', 'md_concours' );

require_once MDC_DIR . 'includes/class-mdc-i18n.php';
require_once MDC_DIR . 'includes/class-mdc-settings.php';
require_once MDC_DIR . 'includes/class-mdc-install.php';
require_once MDC_DIR . 'includes/class-mdc-actions.php';
require_once MDC_DIR . 'includes/class-mdc-contest.php';
require_once MDC_DIR . 'includes/class-mdc-rules.php';
require_once MDC_DIR . 'includes/class-mdc-rafflepress.php';
require_once MDC_DIR . 'includes/class-mdc-participants.php';
require_once MDC_DIR . 'includes/class-mdc-fraud.php';
require_once MDC_DIR . 'includes/class-mdc-geo.php';
require_once MDC_DIR . 'includes/class-mdc-newsletter.php';
require_once MDC_DIR . 'includes/class-mdc-mail.php';
require_once MDC_DIR . 'includes/class-mdc-rest.php';
require_once MDC_DIR . 'includes/class-mdc-front.php';
require_once MDC_DIR . 'includes/class-mdc-promo.php';
require_once MDC_DIR . 'includes/class-mdc-admin.php';

register_activation_hook( __FILE__, array( 'MDC_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MDC_Install', 'deactivate' ) );

add_action(
	'plugins_loaded',
	function () {
		MDC_I18n::init();
		MDC_Install::maybe_upgrade();
		MDC_Install::init();
		MDC_Geo::init();
		MDC_Rest::init();
		MDC_Front::init();
		MDC_Promo::init();
		MDC_RafflePress::init();
		MDC_Admin::init();
	}
);
