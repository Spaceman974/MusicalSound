<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SB_Booking {

    const HEURE_DEBUT  = 8;
    const HEURE_FIN    = 20;
    const DUREES       = array( 2, 4, 12 );

    /**
     * Retourne tous les créneaux possibles pour une durée donnée
     */
    public static function get_creneaux( $duree ) {
        $creneaux = array();
        $heure = self::HEURE_DEBUT;
        while ( ( $heure + $duree ) <= self::HEURE_FIN ) {
            $debut = sprintf( '%02d:00', $heure );
            $fin   = sprintf( '%02d:00', $heure + $duree );
            $creneaux[] = array(
                'debut' => $debut,
                'fin'   => $fin,
                'label' => $debut . ' – ' . $fin,
            );
            $heure += $duree;
        }
        return $creneaux;
    }

    /**
     * Vérifie si un créneau est libre pour une salle et une date données
     */
    public static function is_creneau_libre( $salle_id, $date, $heure_debut, $heure_fin ) {
        global $wpdb;
        $salle_id   = intval( $salle_id );
        $date       = sanitize_text_field( $date );
        $heure_debut = sanitize_text_field( $heure_debut );
        $heure_fin   = sanitize_text_field( $heure_fin );

        // Vérifier les réservations existantes
        $conflit_resa = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}sb_reservations
             WHERE salle_id = %d
               AND date_reservation = %s
               AND statut IN ('en_attente','approuve')
               AND heure_debut < %s
               AND heure_fin > %s",
            $salle_id, $date, $heure_fin, $heure_debut
        ));

        if ( $conflit_resa > 0 ) return false;

        // Vérifier les blocages admin
        $conflit_blocage = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}sb_blocages
             WHERE salle_id = %d
               AND date_blocage = %s
               AND heure_debut < %s
               AND heure_fin > %s",
            $salle_id, $date, $heure_fin, $heure_debut
        ));

        return $conflit_blocage == 0;
    }

    /**
     * Retourne les créneaux disponibles pour une salle, une date et une durée
     */
    public static function get_creneaux_disponibles( $salle_id, $date, $duree ) {
        $creneaux = self::get_creneaux( $duree );
        foreach ( $creneaux as &$c ) {
            $c['libre'] = self::is_creneau_libre( $salle_id, $date, $c['debut'], $c['fin'] );
        }
        return $creneaux;
    }

    /**
     * Crée une nouvelle réservation
     */
    public static function create( $data ) {
        global $wpdb;

        $salle_id    = intval( $data['salle_id'] );
        $date        = sanitize_text_field( $data['date_reservation'] );
        $heure_debut = sanitize_text_field( $data['heure_debut'] );
        $duree       = intval( $data['duree'] );

        // Validation durée
        if ( ! in_array( $duree, self::DUREES ) ) {
            return new WP_Error( 'duree_invalide', 'Durée invalide.' );
        }

        // Calcul heure fin
        $heure_fin = date( 'H:i', strtotime( $heure_debut ) + $duree * 3600 );

        // Validation horaires
        if ( intval( $heure_debut ) < self::HEURE_DEBUT || intval( $heure_fin ) > self::HEURE_FIN ) {
            return new WP_Error( 'horaire_invalide', 'Créneau hors des horaires autorisés.' );
        }

        // Vérification disponibilité
        if ( ! self::is_creneau_libre( $salle_id, $date, $heure_debut, $heure_fin ) ) {
            return new WP_Error( 'creneau_indisponible', 'Ce créneau n\'est plus disponible.' );
        }

        $token = wp_generate_password( 32, false );

        $result = $wpdb->insert( $wpdb->prefix . 'sb_reservations', array(
            'salle_id'         => $salle_id,
            'nom_client'       => sanitize_text_field( $data['nom_client'] ),
            'email_client'     => sanitize_email( $data['email_client'] ),
            'telephone'        => sanitize_text_field( $data['telephone'] ?? '' ),
            'date_reservation' => $date,
            'heure_debut'      => $heure_debut,
            'heure_fin'        => $heure_fin,
            'duree'            => $duree,
            'statut'           => 'en_attente',
            'notes'            => sanitize_textarea_field( $data['notes'] ?? '' ),
            'token'            => $token,
        ), array( '%d','%s','%s','%s','%s','%s','%s','%d','%s','%s','%s' ) );

        if ( $result === false ) {
            return new WP_Error( 'db_error', 'Erreur lors de la création de la réservation.' );
        }

        return $wpdb->insert_id;
    }

    /**
     * Récupère une réservation par ID
     */
    public static function get( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT r.*, s.nom as salle_nom
             FROM {$wpdb->prefix}sb_reservations r
             JOIN {$wpdb->prefix}sb_salles s ON r.salle_id = s.id
             WHERE r.id = %d", intval( $id )
        ));
    }

    /**
     * Met à jour le statut d'une réservation
     */
    public static function update_statut( $id, $statut ) {
        global $wpdb;
        $statuts_valides = array( 'en_attente', 'approuve', 'refuse', 'annule' );
        if ( ! in_array( $statut, $statuts_valides ) ) return false;

        return $wpdb->update(
            $wpdb->prefix . 'sb_reservations',
            array( 'statut' => $statut ),
            array( 'id' => intval( $id ) ),
            array( '%s' ),
            array( '%d' )
        );
    }

    /**
     * Récupère toutes les réservations (admin)
     */
    public static function get_all( $filters = array() ) {
        global $wpdb;
        $where = array( '1=1' );
        $values = array();

        if ( ! empty( $filters['salle_id'] ) ) {
            $where[] = 'r.salle_id = %d';
            $values[] = intval( $filters['salle_id'] );
        }
        if ( ! empty( $filters['statut'] ) ) {
            $where[] = 'r.statut = %s';
            $values[] = $filters['statut'];
        }
        if ( ! empty( $filters['date'] ) ) {
            $where[] = 'r.date_reservation = %s';
            $values[] = $filters['date'];
        }

        $where_sql = implode( ' AND ', $where );
        $sql = "SELECT r.*, s.nom as salle_nom
                FROM {$wpdb->prefix}sb_reservations r
                JOIN {$wpdb->prefix}sb_salles s ON r.salle_id = s.id
                WHERE $where_sql
                ORDER BY r.date_reservation DESC, r.heure_debut ASC";

        if ( ! empty( $values ) ) {
            $sql = $wpdb->prepare( $sql, ...$values );
        }

        return $wpdb->get_results( $sql );
    }

    /**
     * Récupère toutes les salles
     */
    public static function get_salles( $actif_only = true ) {
        global $wpdb;
        $where = $actif_only ? 'WHERE actif = 1' : '';
        return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}sb_salles $where ORDER BY nom" );
    }

    /**
     * Ajoute un blocage admin
     */
    public static function add_blocage( $data ) {
        global $wpdb;
        return $wpdb->insert( $wpdb->prefix . 'sb_blocages', array(
            'salle_id'    => intval( $data['salle_id'] ),
            'date_blocage'=> sanitize_text_field( $data['date_blocage'] ),
            'heure_debut' => sanitize_text_field( $data['heure_debut'] ),
            'heure_fin'   => sanitize_text_field( $data['heure_fin'] ),
            'motif'       => sanitize_text_field( $data['motif'] ?? '' ),
        ), array( '%d','%s','%s','%s','%s' ) );
    }

    /**
     * Supprime un blocage
     */
    public static function delete_blocage( $id ) {
        global $wpdb;
        return $wpdb->delete( $wpdb->prefix . 'sb_blocages', array( 'id' => intval( $id ) ) );
    }

    /**
     * Récupère les blocages
     */
    public static function get_blocages( $salle_id = null ) {
        global $wpdb;
        $where = $salle_id ? $wpdb->prepare( 'WHERE b.salle_id = %d', intval( $salle_id ) ) : '';
        return $wpdb->get_results(
            "SELECT b.*, s.nom as salle_nom
             FROM {$wpdb->prefix}sb_blocages b
             JOIN {$wpdb->prefix}sb_salles s ON b.salle_id = s.id
             $where
             ORDER BY b.date_blocage DESC"
        );
    }
}
