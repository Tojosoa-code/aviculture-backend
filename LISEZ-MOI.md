# Livraison Laravel : registre signé + données de démonstration

## 1. Copier les fichiers
Dézipper **par-dessus** `aviculture-backend` (même arborescence). Un seul fichier remplace un fichier existant :
`app/Services/VaccinationService.php` (modifié : il ajoute la vaccination au registre signé, dans la même transaction).

## 2. Ajouter UNE ligne à la fin de `routes/api.php`
```php
require __DIR__.'/registre.php';
```

## 3. Mettre la base à jour
```powershell
php artisan migrate
```
Les vaccinations déjà réalisées avant cette étape n'ont pas de signature : la vérification les signalera
(`hors_registre`). Pour repartir propre, le plus simple est :
```powershell
php artisan migrate:fresh --seed
```

## 4. Charger les données de démonstration (facultatif, après l'étape 3)
```powershell
php artisan db:seed --class=DonneesDemoSeeder
```
Ferme Mirana (Ambositra), 4 mois d'historique : 4 bâtiments, 4 lots (1 terminé, 3 en cours), 7 intrants,
vaccinations dans les 4 états, activités, productions, dépenses et recettes.
Comptes (mot de passe `password`) : `admin@mirana.test`, `responsable@mirana.test`,
`technicien@mirana.test`, `technicien2@mirana.test`.

## 5. Vérifier
```powershell
php artisan test
php artisan registre:verifier
```
Attendu : 64 tests (47 existants + 11 registre + 6 données de démo).

## Contenu de la livraison
| Fichier | Statut |
| --- | --- |
| `database/migrations/2026_12_17_100000_add_registre_to_vaccinations_table.php` | nouveau |
| `app/Services/RegistreService.php` | nouveau |
| `app/Services/VaccinationService.php` | **modifié** |
| `app/Http/Controllers/Api/RegistreVaccinationController.php` | nouveau |
| `app/Console/Commands/VerifierRegistre.php` | nouveau |
| `routes/registre.php` | nouveau (+ 1 ligne dans `routes/api.php`) |
| `database/seeders/DonneesDemoSeeder.php` | nouveau |
| `tests/Feature/RegistreTest.php`, `tests/Feature/DonneesDemoTest.php` | nouveaux |
| `docs/cryptographie.md` | nouveau (matière pour le cahier des charges) |

## Nouvelles routes (administrateur et responsable)
- `GET /api/registre-vaccinations` : les maillons, du plus récent au plus ancien (15 par page)
- `GET /api/registre-vaccinations/verification` : `{ valide, total, derniere_empreinte, anomalies[] }`
