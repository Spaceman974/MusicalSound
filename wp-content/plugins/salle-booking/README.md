# Salle Booking – Plugin WordPress

Plugin de réservation de salles par créneaux horaires (2h, 4h, 12h) de 8h à 20h.

## Installation

1. Copier le dossier `salle-booking/` dans `wp-content/plugins/`
2. Activer le plugin dans **Extensions → Extensions installées**
3. Les 8 salles (A à H) sont créées automatiquement

## Utilisation

### Afficher le formulaire d'une salle
```
[salle_booking salle_id="1"]
```

### Afficher toutes les salles
```
[salle_booking_all]
```

## Administration (menu "Salle Booking")

| Page | Description |
|---|---|
| Tableau de bord | Vue d'ensemble + réservations en attente |
| Réservations | Toutes les réservations, filtres, approbation/refus |
| Blocages | Bloquer des créneaux sur une salle |
| Salles | Renommer les salles, activer/désactiver |

## Fonctionnement

- Le client choisit une date, une durée (2h/4h/12h), un créneau disponible puis remplit ses infos
- Un email est envoyé à l'admin et au client (confirmation en attente)
- L'admin approuve ou refuse depuis l'interface → email automatique au client
- Les créneaux bloqués par l'admin sont invisibles pour les clients

## Emails

En local (XAMPP), les emails ne partent pas réellement.  
Installer **Mailpit** + configurer SMTP sur `localhost:1025` pour les intercepter.
