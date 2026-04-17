<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SB_Public {

    public function __construct() {
        add_shortcode( 'salle_booking',     array( $this, 'shortcode_salle' ) );
        add_shortcode( 'salle_booking_all', array( $this, 'shortcode_all' ) );
        add_action( 'wp_enqueue_scripts',   array( $this, 'enqueue_assets' ) );
        add_action( 'wp_ajax_nopriv_sb_get_creneaux', array( $this, 'ajax_get_creneaux' ) );
        add_action( 'wp_ajax_sb_get_creneaux',        array( $this, 'ajax_get_creneaux' ) );
        add_action( 'wp_ajax_nopriv_sb_submit',       array( $this, 'ajax_submit' ) );
        add_action( 'wp_ajax_sb_submit',              array( $this, 'ajax_submit' ) );
    }

    public function enqueue_assets() {
        wp_enqueue_style( 'sb-public', SB_URL . 'public/css/public.css', array(), SB_VERSION );
        wp_enqueue_script( 'sb-public', SB_URL . 'public/js/public.js', array( 'jquery' ), SB_VERSION, true );
        wp_localize_script( 'sb-public', 'sbPublic', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'sb_public_nonce' ),
        ));
    }

    // ─── SHORTCODE SALLE UNIQUE ──────────────────────────────────

    public function shortcode_salle($atts)
    {
        global $wpdb;
    
        // Récupération de toutes les salles actives
        $salles = $wpdb->get_results("
            SELECT id, nom, description
            FROM {$wpdb->prefix}sb_salles
            WHERE actif = 1
            ORDER BY nom ASC
        ");
    
        if (!$salles) {
            return '<p>Aucune salle disponible.</p>';
        }
    
        ob_start();
        ?>
    
        <div class="sb-booking" data-salle="">
    
            <!-- Étape 0 : Choix salle -->
            <div class="sb-step" data-step="0">
                <h4>🏢 Choisissez une salle</h4>
    
                <div class="sb-field">
                    <label>Salle</label>
    
                    <select id="sb-select-salle" required>
                        <option value="">-- Choisir une salle --</option>
    
                        <?php foreach ($salles as $salle): ?>
                            <option 
                                value="<?= esc_attr($salle->id); ?>"
                                data-nom="<?= esc_attr($salle->nom); ?>"
                                data-description="<?= esc_attr($salle->description); ?>"
                            >
                                <?= esc_html($salle->nom); ?>
                            </option>
                        <?php endforeach; ?>
    
                    </select>
                </div>
    
                <div id="sb-salle-preview" class="sb-salle-preview"></div>
            </div>
    
            <!-- Formulaire -->
            <form class="sb-form-booking sb-hidden">
    
                <input type="hidden" name="salle_id">
    
                <!-- Étape 1 -->
                <div class="sb-step sb-step--hidden" data-step="1">
                    <h4>📅 Choisissez une date et une durée</h4>
    
                    <div class="sb-row">
                        <div class="sb-field">
                            <label>Date de réservation</label>
                            <input type="date" name="date_reservation" required min="<?= date('Y-m-d'); ?>">
                        </div>
    
                        <div class="sb-field">
                            <label>Durée</label>
    
                            <select name="duree" required>
                                <option value="">-- Choisir --</option>
                                <option value="2">2 heures</option>
                                <option value="4">4 heures</option>
                                <option value="12">12 heures</option>
                            </select>
                        </div>
                    </div>
    
                    <button type="button" class="sb-btn sb-btn-check-creneaux">
                        Voir les créneaux disponibles →
                    </button>
                </div>
    
                <!-- Étape 2 -->
                <div class="sb-step sb-step--hidden" data-step="2">
                    <h4>🕐 Choisissez un créneau</h4>
    
                    <div class="sb-creneaux-grid"></div>
    
                    <input type="hidden" name="heure_debut" required>
    
                    <button type="button" class="sb-btn sb-btn--outline sb-btn-back" data-target="1">
                        ← Modifier
                    </button>
                </div>
    
                <!-- Étape 3 -->
                <div class="sb-step sb-step--hidden" data-step="3">
                    <h4>👤 Vos informations</h4>
    
                    <div class="sb-row">
                        <div class="sb-field">
                            <label>Nom complet *</label>
                            <input type="text" name="nom_client" required>
                        </div>
    
                        <div class="sb-field">
                            <label>Email *</label>
                            <input type="email" name="email_client" required>
                        </div>
                    </div>
    
                    <div class="sb-row">
                        <div class="sb-field">
                            <label>Téléphone</label>
                            <input type="tel" name="telephone">
                        </div>
    
                        <div class="sb-field">
                            <label>Notes</label>
                            <textarea name="notes" rows="3"></textarea>
                        </div>
                    </div>
    
                    <div class="sb-recap"></div>
    
                    <div class="sb-form-actions">
                        <button type="button" class="sb-btn sb-btn--outline sb-btn-back" data-target="2">
                            ← Modifier
                        </button>
    
                        <button type="submit" class="sb-btn sb-btn--primary">
                            📨 Envoyer la demande
                        </button>
                    </div>
                </div>
    
                <!-- Étape 4 -->
                <div class="sb-step sb-step--hidden" data-step="4">
                    <div class="sb-success">
                        <div class="sb-success__icon">✅</div>
                        <h4>Demande envoyée !</h4>
                        <p>
                            Votre demande de réservation a été transmise.
                            Vous recevrez un email après validation.
                        </p>
    
                        <button type="button" class="sb-btn sb-btn--outline sb-btn-reset">
                            Nouvelle réservation
                        </button>
                    </div>
                </div>
    
                <div class="sb-error"></div>
    
                <div class="sb-loading sb-loading--hidden">
                    <span class="sb-spinner"></span> Chargement...
                </div>
    
            </form>
    
        </div>
    
        <script>
        document.addEventListener("DOMContentLoaded", function () {
    
            const selectSalle = document.getElementById("sb-select-salle");
            const form = document.querySelector(".sb-form-booking");
            const preview = document.getElementById("sb-salle-preview");
    
            selectSalle.addEventListener("change", function () {
    
                const option = this.options[this.selectedIndex];
    
                if (this.value !== "") {
    
                    // injecte salle_id
                    form.querySelector('[name="salle_id"]').value = this.value;
    
                    // affiche formulaire
                    form.classList.remove("sb-hidden");
    
                    // affiche étape 1
                    form.querySelector('[data-step="1"]').classList.remove("sb-step--hidden");
    
                    // preview salle
                    preview.innerHTML = `
                        <div class="sb-selected-room">
                            <h5>${option.dataset.nom}</h5>
                            <p>${option.dataset.description ?? ''}</p>
                        </div>
                    `;
    
                } else {
    
                    form.classList.add("sb-hidden");
                    preview.innerHTML = "";
    
                }
    
            });
    
        });
        </script>
    
        <?php
        return ob_get_clean();
    }

    // ─── SHORTCODE TOUTES LES SALLES ─────────────────────────────

    public function shortcode_all( $atts ) {
        $salles = SB_Booking::get_salles( true );
        if ( empty( $salles ) ) return '<p>Aucune salle disponible.</p>';

        $output = '<div class="sb-all-salles">';
        foreach ( $salles as $s ) {
            $output .= '<div class="sb-salle-block">';
            $output .= $this->shortcode_salle( array( 'salle_id' => $s->id ) );
            $output .= '</div>';
        }
        $output .= '</div>';
        return $output;
    }

    // ─── AJAX : Récupérer les créneaux ───────────────────────────

    public function ajax_get_creneaux() {
        check_ajax_referer( 'sb_public_nonce', 'nonce' );

        $salle_id = intval( $_POST['salle_id'] );
        $date     = sanitize_text_field( $_POST['date'] );
        $duree    = intval( $_POST['duree'] );

        if ( ! $salle_id || ! $date || ! in_array( $duree, SB_Booking::DUREES ) ) {
            wp_send_json_error( 'Paramètres invalides.' );
        }

        // Pas de réservation dans le passé
        if ( $date < date('Y-m-d') ) {
            wp_send_json_error( 'Date dans le passé.' );
        }

        $creneaux = SB_Booking::get_creneaux_disponibles( $salle_id, $date, $duree );
        wp_send_json_success( $creneaux );
    }

    // ─── AJAX : Soumettre la réservation ─────────────────────────

    public function ajax_submit() {
        check_ajax_referer( 'sb_public_nonce', 'nonce' );

        $data = array(
            'salle_id'         => intval( $_POST['salle_id'] ),
            'date_reservation' => sanitize_text_field( $_POST['date_reservation'] ),
            'heure_debut'      => sanitize_text_field( $_POST['heure_debut'] ),
            'duree'            => intval( $_POST['duree'] ),
            'nom_client'       => sanitize_text_field( $_POST['nom_client'] ),
            'email_client'     => sanitize_email( $_POST['email_client'] ),
            'telephone'        => sanitize_text_field( $_POST['telephone'] ?? '' ),
            'notes'            => sanitize_textarea_field( $_POST['notes'] ?? '' ),
        );

        // Validation basique
        if ( ! $data['salle_id'] || ! $data['date_reservation'] || ! $data['heure_debut'] ||
             ! $data['nom_client'] || ! is_email( $data['email_client'] ) ) {
            wp_send_json_error( 'Veuillez remplir tous les champs obligatoires.' );
        }

        $result = SB_Booking::create( $data );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( $result->get_error_message() );
        }

        SB_Email::nouvelle_reservation( $result );
        wp_send_json_success( array( 'id' => $result ) );
    }
}
