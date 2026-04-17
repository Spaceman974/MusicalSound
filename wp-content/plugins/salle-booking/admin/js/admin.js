/* Salle Booking – Admin JS */
jQuery(function ($) {

    // ── Approuver ──────────────────────────────────
    $(document).on('click', '.sb-btn-approve', function () {
        var id = $(this).data('id');
        if (!confirm('Approuver cette réservation et envoyer un email au client ?')) return;
        updateStatut(id, 'approuve', $(this).closest('tr'));
    });

    // ── Refuser ────────────────────────────────────
    $(document).on('click', '.sb-btn-refuse', function () {
        var id = $(this).data('id');
        if (!confirm('Refuser cette réservation et en informer le client ?')) return;
        updateStatut(id, 'refuse', $(this).closest('tr'));
    });

    // ── Annuler ────────────────────────────────────
    $(document).on('click', '.sb-btn-cancel', function () {
        var id = $(this).data('id');
        if (!confirm('Annuler cette réservation ?')) return;
        updateStatut(id, 'annule', $(this).closest('tr'));
    });

    function updateStatut(id, statut, $row) {
        $.post(sbAdmin.ajax_url, {
            action: 'sb_update_statut',
            nonce: sbAdmin.nonce,
            id: id,
            statut: statut
        }, function (res) {
            if (res.success) {
                location.reload();
            } else {
                alert('Erreur : ' + res.data);
            }
        });
    }

    // ── Ajouter un blocage ─────────────────────────
    $('#sb-form-blocage').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $msg  = $form.find('.sb-msg');
        var data  = $form.serializeArray().reduce(function(o, v) { o[v.name]=v.value; return o; }, {});
        data.action = 'sb_add_blocage';
        data.nonce  = sbAdmin.nonce;

        $.post(sbAdmin.ajax_url, data, function (res) {
            if (res.success) {
                $msg.text('Blocage ajouté !').attr('class', 'sb-msg sb-msg--ok');
                setTimeout(function() { location.reload(); }, 800);
            } else {
                $msg.text('Erreur : ' + res.data).attr('class', 'sb-msg sb-msg--err');
            }
        });
    });

    // ── Supprimer un blocage ───────────────────────
    $(document).on('click', '.sb-btn-delete-blocage', function () {
        var id = $(this).data('id');
        if (!confirm('Supprimer ce blocage ?')) return;
        $.post(sbAdmin.ajax_url, {
            action: 'sb_delete_blocage',
            nonce: sbAdmin.nonce,
            id: id
        }, function (res) {
            if (res.success) location.reload();
        });
    });

    // ── Enregistrer les salles ─────────────────────
    $('#sb-save-salles').on('click', function () {
        var salles = [];
        $('.sb-table tbody tr').each(function () {
            var id = $(this).find('.sb-salle-nom').data('id');
            if (!id) return;
            salles.push({
                id:    id,
                nom:   $(this).find('.sb-salle-nom').val(),
                desc:  $(this).find('.sb-salle-desc').val(),
                actif: $(this).find('.sb-salle-actif').is(':checked') ? 1 : 0,
            });
        });
        var $msg = $('.sb-msg');
        $.post(sbAdmin.ajax_url, {
            action: 'sb_update_salle',
            nonce: sbAdmin.nonce,
            salles: salles
        }, function (res) {
            if (res.success) {
                $msg.text('Modifications enregistrées !').attr('class', 'sb-msg sb-msg--ok');
            } else {
                $msg.text('Erreur.').attr('class', 'sb-msg sb-msg--err');
            }
        });
    });
});
