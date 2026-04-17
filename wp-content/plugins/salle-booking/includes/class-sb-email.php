<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SB_Email {

    /**
     * Envoie les emails lors d'une nouvelle réservation
     */
    public static function nouvelle_reservation( $reservation_id ) {
        $resa = SB_Booking::get( $reservation_id );
        if ( ! $resa ) return;

        $admin_email = get_option( 'admin_email' );
        $site_name   = get_bloginfo( 'name' );
        $headers     = array( 'Content-Type: text/html; charset=UTF-8' );

        // Email au client
        $sujet_client = "✅ Demande de réservation reçue – {$resa->salle_nom}";
        $message_client = self::template_client_attente( $resa, $site_name );
        wp_mail( $resa->email_client, $sujet_client, $message_client, $headers );

        // Email à l'admin
        $sujet_admin = "🔔 Nouvelle réservation en attente – {$resa->salle_nom} le " . date_i18n( 'd/m/Y', strtotime( $resa->date_reservation ) );
        $admin_url   = admin_url( 'admin.php?page=salle-booking-reservations' );
        $message_admin = self::template_admin( $resa, $site_name, $admin_url );
        wp_mail( $admin_email, $sujet_admin, $message_admin, $headers );
    }

    /**
     * Envoie un email lors du changement de statut
     */
    public static function changement_statut( $reservation_id, $statut ) {
        $resa = SB_Booking::get( $reservation_id );
        if ( ! $resa ) return;

        $site_name = get_bloginfo( 'name' );
        $headers   = array( 'Content-Type: text/html; charset=UTF-8' );

        if ( $statut === 'approuve' ) {
            $sujet   = "✅ Réservation confirmée – {$resa->salle_nom}";
            $message = self::template_client_confirme( $resa, $site_name );
        } elseif ( $statut === 'refuse' ) {
            $sujet   = "❌ Réservation refusée – {$resa->salle_nom}";
            $message = self::template_client_refuse( $resa, $site_name );
        } else {
            return;
        }

        wp_mail( $resa->email_client, $sujet, $message, $headers );
    }

    // ─── Templates ───────────────────────────────────────────────

    private static function base( $contenu, $site_name ) {
        return "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;border:1px solid #e0e0e0;border-radius:8px;overflow:hidden'>
            <div style='background:#2c3e50;padding:24px;text-align:center'>
                <h1 style='color:#fff;margin:0;font-size:20px'>{$site_name}</h1>
            </div>
            <div style='padding:32px;background:#fff'>
                {$contenu}
            </div>
            <div style='padding:16px;background:#f5f5f5;text-align:center;font-size:12px;color:#999'>
                Cet email a été envoyé automatiquement, merci de ne pas y répondre.
            </div>
        </div>";
    }

    private static function bloc_resa( $resa ) {
        $date = date_i18n( 'l d F Y', strtotime( $resa->date_reservation ) );
        return "
        <div style='background:#f8f9fa;border-left:4px solid #2c3e50;padding:16px;margin:20px 0;border-radius:4px'>
            <p style='margin:4px 0'><strong>🏢 Salle :</strong> {$resa->salle_nom}</p>
            <p style='margin:4px 0'><strong>📅 Date :</strong> {$date}</p>
            <p style='margin:4px 0'><strong>🕐 Créneau :</strong> {$resa->heure_debut} – {$resa->heure_fin} ({$resa->duree}h)</p>
        </div>";
    }

    private static function template_client_attente( $resa, $site_name ) {
        $bloc = self::bloc_resa( $resa );
        $contenu = "
            <h2 style='color:#2c3e50'>Bonjour {$resa->nom_client},</h2>
            <p>Votre demande de réservation a bien été reçue et est en attente de confirmation.</p>
            {$bloc}
            <p>Vous recevrez un email dès que votre réservation sera approuvée ou refusée.</p>
            <p style='color:#666;font-size:14px'>Si vous avez des questions, contactez-nous directement.</p>";
        return self::base( $contenu, $site_name );
    }

    private static function template_client_confirme( $resa, $site_name ) {
        $bloc = self::bloc_resa( $resa );
        $contenu = "
            <h2 style='color:#27ae60'>✅ Réservation confirmée !</h2>
            <p>Bonjour {$resa->nom_client},</p>
            <p>Votre réservation a été <strong>approuvée</strong>. Rendez-vous sur place le jour J !</p>
            {$bloc}
            <p><strong>Paiement :</strong> sur place à votre arrivée.</p>";
        return self::base( $contenu, $site_name );
    }

    private static function template_client_refuse( $resa, $site_name ) {
        $bloc = self::bloc_resa( $resa );
        $contenu = "
            <h2 style='color:#e74c3c'>Réservation refusée</h2>
            <p>Bonjour {$resa->nom_client},</p>
            <p>Nous sommes désolés, votre demande de réservation n'a pas pu être acceptée.</p>
            {$bloc}
            <p>N'hésitez pas à effectuer une nouvelle demande pour un autre créneau.</p>";
        return self::base( $contenu, $site_name );
    }

    private static function template_admin( $resa, $site_name, $admin_url ) {
        $bloc = self::bloc_resa( $resa );
        $contenu = "
            <h2 style='color:#2c3e50'>Nouvelle réservation en attente</h2>
            <p><strong>Client :</strong> {$resa->nom_client} ({$resa->email_client})</p>
            " . ( $resa->telephone ? "<p><strong>Téléphone :</strong> {$resa->telephone}</p>" : "" ) . "
            {$bloc}
            " . ( $resa->notes ? "<p><strong>Notes :</strong> {$resa->notes}</p>" : "" ) . "
            <p style='margin-top:24px'>
                <a href='{$admin_url}' style='background:#2c3e50;color:#fff;padding:12px 24px;border-radius:6px;text-decoration:none;display:inline-block'>
                    Gérer les réservations →
                </a>
            </p>";
        return self::base( $contenu, $site_name );
    }
}
