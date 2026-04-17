<?php
/**
 * Plugin Name: Salle Booking
 * Description: Réservation de salles par créneaux horaires (2h, 4h, 12h) de 8h à 20h
 * Version: 1.0.0
 * Author: Custom
 * Text Domain: salle-booking
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'SB_VERSION', '1.0.0' );
define( 'SB_PATH', plugin_dir_path( __FILE__ ) );
define( 'SB_URL', plugin_dir_url( __FILE__ ) );

require_once SB_PATH . 'includes/class-sb-database.php';
require_once SB_PATH . 'includes/class-sb-booking.php';
require_once SB_PATH . 'includes/class-sb-email.php';
require_once SB_PATH . 'admin/class-sb-admin.php';
require_once SB_PATH . 'public/class-sb-public.php';

register_activation_hook( __FILE__, array( 'SB_Database', 'install' ) );
register_deactivation_hook( __FILE__, array( 'SB_Database', 'uninstall' ) );

function sb_init() {
    new SB_Admin();
    new SB_Public();
}
add_action( 'plugins_loaded', 'sb_init' );
