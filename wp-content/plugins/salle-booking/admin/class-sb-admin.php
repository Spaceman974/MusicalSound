<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SB_Admin {

    public function __construct() {
        add_action( 'admin_menu',            array( $this, 'register_menus' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'wp_ajax_sb_update_statut',  array( $this, 'ajax_update_statut' ) );
        add_action( 'wp_ajax_sb_add_blocage',    array( $this, 'ajax_add_blocage' ) );
        add_action( 'wp_ajax_sb_delete_blocage', array( $this, 'ajax_delete_blocage' ) );
        add_action( 'wp_ajax_sb_update_salle',   array( $this, 'ajax_update_salle' ) );
    }

    public function register_menus() {
        add_menu_page(
            'Salle Booking', 'Salle Booking', 'manage_options',
            'salle-booking', array( $this, 'page_dashboard' ),
            'dashicons-calendar-alt', 30
        );
        add_submenu_page( 'salle-booking', 'Réservations', 'Réservations', 'manage_options',
            'salle-booking-reservations', array( $this, 'page_reservations' ) );
        add_submenu_page( 'salle-booking', 'Blocages', 'Blocages', 'manage_options',
            'salle-booking-blocages', array( $this, 'page_blocages' ) );
        add_submenu_page( 'salle-booking', 'Salles', 'Salles', 'manage_options',
            'salle-booking-salles', array( $this, 'page_salles' ) );
    }

    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'salle-booking' ) === false ) return;
        wp_enqueue_style( 'sb-admin', SB_URL . 'admin/css/admin.css', array(), SB_VERSION );
        wp_enqueue_script( 'sb-admin', SB_URL . 'admin/js/admin.js', array( 'jquery' ), SB_VERSION, true );
        wp_localize_script( 'sb-admin', 'sbAdmin', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'sb_admin_nonce' ),
        ));
    }

    // ─── DASHBOARD ───────────────────────────────────────────────

    public function page_dashboard() {
        global $wpdb;
        $total     = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}sb_reservations" );
        $attentes  = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}sb_reservations WHERE statut='en_attente'" );
        $approuves = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}sb_reservations WHERE statut='approuve'" );
        $today     = date('Y-m-d');
        $aujourdhui = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}sb_reservations WHERE date_reservation=%s AND statut IN ('en_attente','approuve')", $today
        ));
        ?>
        <div class="wrap sb-wrap">
            <h1>🏢 Salle Booking – Tableau de bord</h1>
            <div class="sb-stats">
                <div class="sb-stat sb-stat--warning">
                    <span class="sb-stat__nb"><?= $attentes ?></span>
                    <span class="sb-stat__label">En attente</span>
                </div>
                <div class="sb-stat sb-stat--success">
                    <span class="sb-stat__nb"><?= $approuves ?></span>
                    <span class="sb-stat__label">Approuvées</span>
                </div>
                <div class="sb-stat sb-stat--info">
                    <span class="sb-stat__nb"><?= $aujourdhui ?></span>
                    <span class="sb-stat__label">Aujourd'hui</span>
                </div>
                <div class="sb-stat">
                    <span class="sb-stat__nb"><?= $total ?></span>
                    <span class="sb-stat__label">Total</span>
                </div>
            </div>

            <h2>Réservations en attente</h2>
            <?php
            $en_attente = SB_Booking::get_all( array( 'statut' => 'en_attente' ) );
            if ( empty( $en_attente ) ) {
                echo '<p class="sb-empty">Aucune réservation en attente. ✅</p>';
            } else {
                $this->render_table( $en_attente, true );
            }
            ?>
        </div>
        <?php
    }

    // ─── RÉSERVATIONS ────────────────────────────────────────────

    public function page_reservations() {
        $filters = array();
        if ( ! empty( $_GET['salle_id'] ) ) $filters['salle_id'] = intval( $_GET['salle_id'] );
        if ( ! empty( $_GET['statut'] ) )   $filters['statut']   = sanitize_text_field( $_GET['statut'] );
        if ( ! empty( $_GET['date'] ) )     $filters['date']     = sanitize_text_field( $_GET['date'] );

        $reservations = SB_Booking::get_all( $filters );
        $salles       = SB_Booking::get_salles( false );
        ?>
        <div class="wrap sb-wrap">
            <h1>📋 Toutes les réservations</h1>

            <form method="get" class="sb-filters">
                <input type="hidden" name="page" value="salle-booking-reservations">
                <select name="salle_id">
                    <option value="">Toutes les salles</option>
                    <?php foreach ( $salles as $s ) : ?>
                        <option value="<?= $s->id ?>" <?= selected( $_GET['salle_id'] ?? '', $s->id, false ) ?>><?= esc_html( $s->nom ) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="statut">
                    <option value="">Tous les statuts</option>
                    <option value="en_attente"  <?= selected( $_GET['statut'] ?? '', 'en_attente', false ) ?>>En attente</option>
                    <option value="approuve"    <?= selected( $_GET['statut'] ?? '', 'approuve', false ) ?>>Approuvé</option>
                    <option value="refuse"      <?= selected( $_GET['statut'] ?? '', 'refuse', false ) ?>>Refusé</option>
                    <option value="annule"      <?= selected( $_GET['statut'] ?? '', 'annule', false ) ?>>Annulé</option>
                </select>
                <input type="date" name="date" value="<?= esc_attr( $_GET['date'] ?? '' ) ?>">
                <button type="submit" class="button">Filtrer</button>
                <a href="?page=salle-booking-reservations" class="button">Réinitialiser</a>
            </form>

            <?php if ( empty( $reservations ) ) : ?>
                <p class="sb-empty">Aucune réservation trouvée.</p>
            <?php else : ?>
                <?php $this->render_table( $reservations, true ); ?>
            <?php endif; ?>
        </div>
        <?php
    }

    private function render_table( $reservations, $actions = false ) {
        ?>
        <table class="sb-table widefat">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Salle</th>
                    <th>Client</th>
                    <th>Date</th>
                    <th>Créneau</th>
                    <th>Statut</th>
                    <th>Créé le</th>
                    <?php if ( $actions ) : ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $reservations as $r ) : ?>
                <tr data-id="<?= $r->id ?>">
                    <td>#<?= $r->id ?></td>
                    <td><?= esc_html( $r->salle_nom ) ?></td>
                    <td>
                        <strong><?= esc_html( $r->nom_client ) ?></strong><br>
                        <small><?= esc_html( $r->email_client ) ?></small>
                        <?php if ( $r->telephone ) : ?><br><small>📞 <?= esc_html( $r->telephone ) ?></small><?php endif; ?>
                    </td>
                    <td><?= date_i18n( 'd/m/Y', strtotime( $r->date_reservation ) ) ?></td>
                    <td><?= esc_html( $r->heure_debut ) ?> – <?= esc_html( $r->heure_fin ) ?><br><small><?= $r->duree ?>h</small></td>
                    <td><span class="sb-badge sb-badge--<?= $r->statut ?>"><?= $this->label_statut( $r->statut ) ?></span></td>
                    <td><small><?= date_i18n( 'd/m/Y H:i', strtotime( $r->created_at ) ) ?></small></td>
                    <?php if ( $actions ) : ?>
                    <td class="sb-actions">
                        <?php if ( $r->statut === 'en_attente' ) : ?>
                            <button class="button button-primary sb-btn-approve" data-id="<?= $r->id ?>">✅ Approuver</button>
                            <button class="button sb-btn-refuse" data-id="<?= $r->id ?>">❌ Refuser</button>
                        <?php elseif ( $r->statut === 'approuve' ) : ?>
                            <button class="button sb-btn-cancel" data-id="<?= $r->id ?>">Annuler</button>
                        <?php else : ?>
                            <span style="color:#999">–</span>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php if ( $r->notes ) : ?>
                <tr class="sb-notes-row">
                    <td colspan="<?= $actions ? 8 : 7 ?>"><em>📝 <?= esc_html( $r->notes ) ?></em></td>
                </tr>
                <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    }

    private function label_statut( $statut ) {
        $labels = array(
            'en_attente' => '⏳ En attente',
            'approuve'   => '✅ Approuvé',
            'refuse'     => '❌ Refusé',
            'annule'     => '🚫 Annulé',
        );
        return $labels[ $statut ] ?? $statut;
    }

    // ─── BLOCAGES ────────────────────────────────────────────────

    public function page_blocages() {
        $salles   = SB_Booking::get_salles( false );
        $blocages = SB_Booking::get_blocages();
        ?>
        <div class="wrap sb-wrap">
            <h1>🔒 Blocages de créneaux</h1>

            <div class="sb-card">
                <h2>Ajouter un blocage</h2>
                <form id="sb-form-blocage" class="sb-form">
                    <div class="sb-form-row">
                        <label>Salle</label>
                        <select name="salle_id" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach ( $salles as $s ) : ?>
                                <option value="<?= $s->id ?>"><?= esc_html( $s->nom ) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sb-form-row">
                        <label>Date</label>
                        <input type="date" name="date_blocage" required min="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="sb-form-row">
                        <label>Heure début</label>
                        <select name="heure_debut" required>
                            <?php for ( $h = 8; $h < 20; $h++ ) : ?>
                                <option value="<?= sprintf('%02d:00', $h) ?>"><?= sprintf('%02d:00', $h) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="sb-form-row">
                        <label>Heure fin</label>
                        <select name="heure_fin" required>
                            <?php for ( $h = 9; $h <= 20; $h++ ) : ?>
                                <option value="<?= sprintf('%02d:00', $h) ?>"><?= sprintf('%02d:00', $h) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="sb-form-row">
                        <label>Motif</label>
                        <input type="text" name="motif" placeholder="Ex : Nettoyage, Maintenance...">
                    </div>
                    <button type="submit" class="button button-primary">Ajouter le blocage</button>
                    <span class="sb-msg"></span>
                </form>
            </div>

            <h2>Blocages existants</h2>
            <?php if ( empty( $blocages ) ) : ?>
                <p class="sb-empty">Aucun blocage configuré.</p>
            <?php else : ?>
                <table class="sb-table widefat">
                    <thead><tr><th>Salle</th><th>Date</th><th>Créneau</th><th>Motif</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ( $blocages as $b ) : ?>
                        <tr>
                            <td><?= esc_html( $b->salle_nom ) ?></td>
                            <td><?= date_i18n( 'd/m/Y', strtotime( $b->date_blocage ) ) ?></td>
                            <td><?= esc_html( $b->heure_debut ) ?> – <?= esc_html( $b->heure_fin ) ?></td>
                            <td><?= esc_html( $b->motif ) ?: '–' ?></td>
                            <td><button class="button sb-btn-delete-blocage" data-id="<?= $b->id ?>">🗑 Supprimer</button></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
    }

    // ─── SALLES ──────────────────────────────────────────────────

    public function page_salles() {
        $salles = SB_Booking::get_salles( false );
        ?>
        <div class="wrap sb-wrap">
            <h1>🏢 Gestion des salles</h1>
            <table class="sb-table widefat">
                <thead><tr><th>#</th><th>Nom</th><th>Description</th><th>Actif</th><th>Shortcode</th></tr></thead>
                <tbody>
                    <?php foreach ( $salles as $s ) : ?>
                    <tr>
                        <td><?= $s->id ?></td>
                        <td><input type="text" class="sb-salle-nom" data-id="<?= $s->id ?>" value="<?= esc_attr( $s->nom ) ?>" style="width:150px"></td>
                        <td><input type="text" class="sb-salle-desc" data-id="<?= $s->id ?>" value="<?= esc_attr( $s->description ) ?>" style="width:250px" placeholder="Description optionnelle"></td>
                        <td>
                            <input type="checkbox" class="sb-salle-actif" data-id="<?= $s->id ?>" <?= $s->actif ? 'checked' : '' ?>>
                        </td>
                        <td><code>[salle_booking salle_id="<?= $s->id ?>"]</code></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <button id="sb-save-salles" class="button button-primary" style="margin-top:16px">💾 Enregistrer les modifications</button>
            <span class="sb-msg"></span>
            <div class="sb-card" style="margin-top:32px">
                <h2>Comment afficher un formulaire de réservation ?</h2>
                <p>Utilisez le shortcode <code>[salle_booking salle_id="X"]</code> dans n'importe quelle page ou article.</p>
                <p>Pour afficher toutes les salles : <code>[salle_booking_all]</code></p>
            </div>
        </div>
        <?php
    }

    // ─── AJAX ────────────────────────────────────────────────────

    public function ajax_update_statut() {
        check_ajax_referer( 'sb_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Non autorisé' );

        $id     = intval( $_POST['id'] );
        $statut = sanitize_text_field( $_POST['statut'] );

        $result = SB_Booking::update_statut( $id, $statut );
        if ( $result !== false ) {
            SB_Email::changement_statut( $id, $statut );
            wp_send_json_success( array( 'statut' => $statut ) );
        } else {
            wp_send_json_error( 'Erreur lors de la mise à jour' );
        }
    }

    public function ajax_add_blocage() {
        check_ajax_referer( 'sb_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Non autorisé' );

        $result = SB_Booking::add_blocage( $_POST );
        if ( $result ) {
            wp_send_json_success();
        } else {
            wp_send_json_error( 'Erreur lors de l\'ajout du blocage' );
        }
    }

    public function ajax_delete_blocage() {
        check_ajax_referer( 'sb_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Non autorisé' );

        $result = SB_Booking::delete_blocage( intval( $_POST['id'] ) );
        wp_send_json_success();
    }

    public function ajax_update_salle() {
        check_ajax_referer( 'sb_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Non autorisé' );
        global $wpdb;

        $salles = $_POST['salles'] ?? array();
        foreach ( $salles as $salle ) {
            $wpdb->update( $wpdb->prefix . 'sb_salles', array(
                'nom'         => sanitize_text_field( $salle['nom'] ),
                'description' => sanitize_text_field( $salle['desc'] ),
                'actif'       => intval( $salle['actif'] ),
            ), array( 'id' => intval( $salle['id'] ) ),
            array( '%s','%s','%d' ), array( '%d' ) );
        }
        wp_send_json_success();
    }
}
