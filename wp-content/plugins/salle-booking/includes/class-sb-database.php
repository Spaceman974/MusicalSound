<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SB_Database {

    public static function install() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        // Table des salles
        $sql_salles = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}sb_salles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(100) NOT NULL,
            description TEXT,
            actif TINYINT(1) DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) $charset;";

        // Table des réservations
        $sql_reservations = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}sb_reservations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            salle_id INT NOT NULL,
            nom_client VARCHAR(100) NOT NULL,
            email_client VARCHAR(150) NOT NULL,
            telephone VARCHAR(30),
            date_reservation DATE NOT NULL,
            heure_debut TIME NOT NULL,
            heure_fin TIME NOT NULL,
            duree INT NOT NULL COMMENT 'en heures : 2, 4 ou 12',
            statut ENUM('en_attente','approuve','refuse','annule') DEFAULT 'en_attente',
            notes TEXT,
            token VARCHAR(64),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (salle_id) REFERENCES {$wpdb->prefix}sb_salles(id) ON DELETE CASCADE
        ) $charset;";

        // Table des blocages admin
        $sql_blocages = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}sb_blocages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            salle_id INT NOT NULL,
            date_blocage DATE NOT NULL,
            heure_debut TIME NOT NULL,
            heure_fin TIME NOT NULL,
            motif VARCHAR(200),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (salle_id) REFERENCES {$wpdb->prefix}sb_salles(id) ON DELETE CASCADE
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql_salles );
        dbDelta( $sql_reservations );
        dbDelta( $sql_blocages );

        // Insérer 8 salles par défaut
        $salles_existantes = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sb_salles");
        if ( $salles_existantes == 0 ) {
            for ( $i = 1; $i <= 8; $i++ ) {
                $wpdb->insert( $wpdb->prefix . 'sb_salles', array(
                    'nom'  => 'Salle ' . chr(64 + $i),
                    'actif' => 1
                ));
            }
        }
    }

    public static function uninstall() {
        // On garde les données à la désactivation (pas à la suppression)
    }
}
