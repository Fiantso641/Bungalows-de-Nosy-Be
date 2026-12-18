# Notes du binôme

**Binôme :** Prénom NOM (A) et Prénom NOM (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | | |
| 2 | | |
| 3 | | |

## Architecture choisie

- `Dates` : lecture et calcul des dates, déjà fourni dans `src/Dates.php`.
- `Demande` : validation des dates, du bungalow, de la durée, des adultes, des enfants et de la capacité.
- `Disponibilite` : requêtes SQL sur les réservations confirmées et les fermetures, avec possibilité d'ignorer une réservation précise.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | 30 février | Date invalide, aucun autre contrôle de date ou de durée | Requête POST avec curl |
| 2 | R1 | Arrivée passée | Refus « arrivée dans le passé » | Jeu d'essai du 10 décembre 2026 |
| 3 | R3 | 2 adultes + 1 enfant dans Ylang | Trois places pour une capacité de deux | Jeu d'essai du 10 février 2027 |
| 4 | R4 | Aucun adulte | Refus même si des enfants sont présents | Jeu d'essai avec 0 adulte |
| 5 | R4 | Plus de 30 nuits | Refus | Séjour du 10 février au 13 mars |
| 6 | R2 | Arrivée le jour du départ précédent | Accepté : aucun nuit commune | Séjour Ylang du 16 au 18 janvier |

## Chevauchements

| Période 1 | Période 2 | Chevauchement ? |
|---|---|---|
| 10 → 14 janvier | 14 → 16 janvier | Non |
| 10 → 14 janvier | 13 → 15 janvier | Oui |
| 10 → 20 janvier | 12 → 13 janvier | Oui |
| 10 → 12 janvier | 10 → 12 janvier | Oui |

Condition unique : `arrivee1 < depart2 AND arrivee2 < depart1`.

## Chevauchements

| Période 1 | Période 2 | Chevauchement ? |
|---|---|---|
| 10 → 14 janvier | 14 → 16 janvier | Non |
| 10 → 14 janvier | 13 → 15 janvier | Oui |
| 10 → 20 janvier | 12 → 13 janvier | Oui |
| 10 → 12 janvier | 10 → 12 janvier | Oui |

Condition unique : `arrivee1 < depart2 AND arrivee2 < depart1`.

## Chevauchements

| Période 1 | Période 2 | Chevauchement ? |
|---|---|---|
| 10 → 14 janvier | 14 → 16 janvier | Non |
| 10 → 14 janvier | 13 → 15 janvier | Oui |
| 10 → 20 janvier | 12 → 13 janvier | Oui |
| 10 → 12 janvier | 10 → 12 janvier | Oui |

Condition unique : `arrivee1 < depart2 AND arrivee2 < depart1`.

## Chevauchements

| Période 1 | Période 2 | Chevauchement ? |
|---|---|---|
| 10 → 14 janvier | 14 → 16 janvier | Non |
| 10 → 14 janvier | 13 → 15 janvier | Oui |
| 10 → 20 janvier | 12 → 13 janvier | Oui |
| 10 → 12 janvier | 10 → 12 janvier | Oui |

Condition unique : `arrivee1 < depart2 AND arrivee2 < depart1`.

## Réponses aux questions

1. Deux séjours se chevauchent lorsque leurs intervalles se croisent par au moins une nuit. La condition unique est `arrivee1 < depart2 AND arrivee2 < depart1`.
2. Une chambre libérée après le départ du matin peut accueillir un nouveau client qui arrive le même jour. Par exemple, le séjour 10 → 14 janvier donne à Rasoa le bungalow le 14 janvier ; les deux séjours ne partagent aucune nuit.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
