# Restauration Al Jazeera Hotel (runbook)

**Règle d’or :** un backup ne s’écrit jamais par-dessus la prod sans copie de sécurité fraîche + validation.

## Contenu d’un backup (`/var/backups/aljazeera-hotel/<stamp>/`)

| Élément | Rôle |
|---------|------|
| `json/hotel_*.json` | Données métier (réservations, état, présence, web) |
| `database.sql.gz` | Dump MySQL (users / tables Laravel) |
| `room-images.tar.gz` | Photos chambres |
| `app-snapshots/` | Anciens snapshots applicatifs |
| `SHA256SUMS` / `STATUS` | Intégrité |

## Vérifier un backup (sans toucher la prod)

```bash
sudo bash /var/www/h-aljazeera.a2spr.com/app/deploy/a2spr/restore-check.sh
# ou un stamp précis :
sudo bash .../restore-check.sh /var/backups/aljazeera-hotel/20261212-120000
```

## Créer un backup

```bash
sudo bash /var/www/h-aljazeera.a2spr.com/app/deploy/a2spr/backup.sh
```

## Restaurer (manuel, étape par étape)

1. Mettre l’app en maintenance : `php artisan down`
2. **Re-backup** de l’état actuel (sécurité)
3. Copier les JSON depuis le backup vers `storage/app/` (un fichier à la fois)
4. Restaurer MySQL dans une base **temporaire** d’abord, vérifier, puis bascule
5. `php artisan optimize:clear` puis `php artisan up`

Ne jamais lancer un `DROP DATABASE` ni écraser live sans validation humaine.
