/* Salle Booking – Public JS */
jQuery(function ($) {

    // ── Init pour chaque booking ─────────────────────────────
    $('.sb-booking').each(function () {
        initBooking($(this));
    });

    function initBooking($booking) {

        var $form   = $booking.find('.sb-form-booking');

        // ── Étape 1 → 2 : Vérifier les créneaux ───────────────
        $booking.on('click', '.sb-btn-check-creneaux', function () {

            // 🔥 salle récupérée dynamiquement (IMPORTANT)
            var salleId = $form.find('[name="salle_id"]').val();
            var date  = $form.find('[name="date_reservation"]').val();
            var duree = $form.find('[name="duree"]').val();

            clearError($booking);

            if (!salleId || !date || !duree) {
                showError($booking, 'Veuillez choisir une salle, une date et une durée.');
                return;
            }

            showLoading($booking, true);

            $.post(sbPublic.ajax_url, {
                action:   'sb_get_creneaux',
                nonce:    sbPublic.nonce,
                salle_id: salleId,
                date:     date,
                duree:    duree
            }, function (res) {

                showLoading($booking, false);

                if (!res.success) {
                    showError($booking, res.data || 'Erreur.');
                    return;
                }

                renderCreneaux($booking, $form, res.data);
                goToStep($booking, 2);

            }).fail(function () {
                showLoading($booking, false);
                showError($booking, 'Erreur de connexion.');
            });
        });

        // ── Sélection créneau ────────────────────────────────
        $booking.on('click', '.sb-creneau--libre', function () {

            $booking.find('.sb-creneau--selected').removeClass('sb-creneau--selected');
            $(this).addClass('sb-creneau--selected');

            $form.find('[name="heure_debut"]').val($(this).data('debut'));

            var date  = $form.find('[name="date_reservation"]').val();
            var duree = $form.find('[name="duree"]').val();
            var label = $(this).find('.sb-creneau__label').text();
            var dateFormatted = formatDate(date);

            $booking.find('.sb-recap').html(
                '<strong>🏢 Salle :</strong> ' + $booking.find('.sb-booking__header h3').text() + '<br>' +
                '<strong>📅 Date :</strong> ' + dateFormatted + '<br>' +
                '<strong>🕐 Créneau :</strong> ' + label + ' (' + duree + 'h)<br>' +
                '<strong>💳 Paiement :</strong> Sur place'
            );

            goToStep($booking, 3);
        });

        // ── Retour étapes ─────────────────────────────────────
        $booking.on('click', '.sb-btn-back', function () {
            goToStep($booking, parseInt($(this).data('target')));
        });

        // ── Submit réservation ───────────────────────────────
        $form.on('submit', function (e) {

            e.preventDefault();
            clearError($booking);

            var heure_debut = $form.find('[name="heure_debut"]').val();

            if (!heure_debut) {
                showError($booking, 'Veuillez sélectionner un créneau.');
                return;
            }

            showLoading($booking, true);

            var data = $form.serializeArray().reduce(function (o, v) {
                o[v.name] = v.value;
                return o;
            }, {});

            data.action = 'sb_submit';
            data.nonce  = sbPublic.nonce;

            $.post(sbPublic.ajax_url, data, function (res) {

                showLoading($booking, false);

                if (res.success) {
                    goToStep($booking, 4);
                } else {
                    showError($booking, res.data || 'Une erreur est survenue.');
                }

            }).fail(function () {
                showLoading($booking, false);
                showError($booking, 'Erreur de connexion.');
            });
        });

        // ── Reset ─────────────────────────────────────────────
        $booking.on('click', '.sb-btn-reset', function () {

            $form[0].reset();
            $booking.find('.sb-creneaux-grid').html('');
            $form.find('[name="heure_debut"]').val('');
            $booking.find('.sb-recap').html('');
            clearError($booking);

            goToStep($booking, 1);
        });
    }

    // ── Helpers ─────────────────────────────────────────────

    function renderCreneaux($booking, $form, creneaux) {

        var $grid = $booking.find('.sb-creneaux-grid');
        $grid.html('');

        if (!creneaux.length) {
            $grid.html('<p style="color:#666">Aucun créneau disponible pour cette durée.</p>');
            return;
        }

        creneaux.forEach(function (c) {

            var libre  = c.libre;
            var cls    = libre ? 'sb-creneau--libre' : 'sb-creneau--occupe';
            var status = libre ? '✅ Disponible' : '❌ Indisponible';

            var $btn = $(
                '<div class="sb-creneau ' + cls + '" data-debut="' + c.debut + '">' +
                    '<span class="sb-creneau__label">' + c.label + '</span>' +
                    '<span class="sb-creneau__status">' + status + '</span>' +
                '</div>'
            );

            $grid.append($btn);
        });
    }

    function goToStep($booking, step) {
        $booking.find('.sb-step').addClass('sb-step--hidden');
        $booking.find('[data-step="' + step + '"]').removeClass('sb-step--hidden');
        $('html, body').animate({ scrollTop: $booking.offset().top - 30 }, 300);
    }

    function showError($booking, msg) {
        $booking.find('.sb-error').text(msg);
    }

    function clearError($booking) {
        $booking.find('.sb-error').text('');
    }

    function showLoading($booking, state) {
        $booking.find('.sb-loading').toggleClass('sb-loading--hidden', !state);
    }

    function formatDate(dateStr) {
        if (!dateStr) return '';

        var parts = dateStr.split('-');
        var days = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
        var months = ['janvier','février','mars','avril','mai','juin',
                      'juillet','août','septembre','octobre','novembre','décembre'];

        var d = new Date(parts[0], parts[1] - 1, parts[2]);

        return days[d.getDay()] + ' ' + parts[2] + ' ' + months[d.getMonth()] + ' ' + parts[0];
    }

});