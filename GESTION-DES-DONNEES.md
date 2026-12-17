# Actions contrôlées sur les données

Consulter `../frontend/GESTION-DES-DONNEES.md` dans le paquet de livraison pour le tableau des règles et les commandes d'installation.

## Routes API ajoutées

- `PATCH /api/lots/{lot}/cloturer`
- `PATCH /api/intrants/{intrant}` (actif / archivé)
- `DELETE /api/intrants/{intrant}` (uniquement sans stock et sans historique)
- `PATCH /api/vaccinations/{vaccination}/annuler` (programmation non réalisée uniquement)
- `PATCH /api/activites/{activite}/annuler` (motif obligatoire, compensation du stock)
- `PATCH /api/productions/{production}/annuler` (motif obligatoire)
- `PATCH /api/depenses/{depense}/annuler` (motif obligatoire)
- `PATCH /api/recettes/{recette}/annuler` (motif obligatoire)
- `DELETE /api/batiments/{batiment}` (uniquement sans lot historique)

Les actions d'annulation conservent les données d'origine et leurs motifs. Les autorisations, contrôles d'appartenance à l'exploitation et règles de stock restent côté serveur.

## Migration

```bash
php artisan migrate
php artisan optimize:clear
```

Faire une sauvegarde avant migration et conserver la valeur `APP_KEY` actuelle, nécessaire à la validation des signatures du registre cryptographique.
