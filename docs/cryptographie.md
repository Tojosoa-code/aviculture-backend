# Cryptographie : registre inviolable des vaccinations

## Le besoin
Une vaccination « faite » est une preuve : sanitaire, commerciale, parfois réglementaire.
Quelqu'un ayant accès à la base de données (administrateur, développeur, intrus) pourrait modifier une
date, une quantité ou supprimer une ligne sans laisser de trace. Le registre rend cette fraude **détectable**.

## Le principe : une chaîne de maillons signés
Chaque vaccination réalisée devient un maillon, numéroté (`rang`) dans la chaîne de sa ferme.

| Élément | Rôle |
| --- | --- |
| `empreinte` | SHA-256 de tout le contenu du maillon (lot, vaccin, dates, quantité, opérateur, rang) **et** de l'empreinte du maillon précédent |
| `empreinte_precedente` | Lien vers le maillon d'avant (le premier pointe vers 64 zéros) |
| `signature` | HMAC-SHA256 de l'empreinte, avec une clé dérivée de `APP_KEY` (jamais stockée en base) |

```
maillon 1 ──empreinte──▶ maillon 2 ──empreinte──▶ maillon 3
 (précédente = 000…)      (précédente = e1)        (précédente = e2)
```

## Ce qui est détecté (`GET /api/registre-vaccinations/verification`, `php artisan registre:verifier`)
| Fraude | Anomalie signalée |
| --- | --- |
| Modifier une date ou une quantité | `contenu_modifie` |
| Modifier puis recalculer l'empreinte | `signature_invalide` (la clé manque) et `chainage_rompu` sur le maillon suivant |
| Supprimer un maillon | `rang_manquant` et `chainage_rompu` |
| Marquer « faite » une vaccination sans passer par le registre | `hors_registre` |

## Pourquoi deux mécanismes
Une empreinte seule se recalcule : un fraudeur qui modifie un maillon peut refaire toute la chaîne.
La signature, elle, demande la clé secrète : sans elle, la chaîne refaite est rejetée.

## Intégration technique
- Le maillon est ajouté **dans la transaction** de réalisation (`VaccinationService::realiser`) : un stock insuffisant annule aussi le rang.
- Un verrou sur l'exploitation (`lockForUpdate`) évite que deux validations simultanées prennent le même rang ; l'index unique `(exploitation_id, rang)` est le filet de sécurité en base.
- Accès réservé à l'administrateur et au responsable ; chaque ferme ne voit que sa chaîne.

## Limites assumées
- **Suppression du dernier maillon** : indétectable seule. La vérification renvoie `derniere_empreinte` : la noter ailleurs (rapport, courriel) ancre la chaîne.
- **Changer `APP_KEY`** invalide toutes les signatures existantes : la clé doit être conservée comme un secret de production.
- Le registre prouve l'**intégrité** (rien n'a été modifié depuis), pas la **véracité** (la vaccination a vraiment eu lieu).
