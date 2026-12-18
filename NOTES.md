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

- `Dates` : lecture des dates réelles, écart et liste des nuits.
- `Demande` : validation R1, R3 et R4 de la demande.
- `Disponibilite` : disponibilité R2 avec requêtes SQL sur les réservations confirmées et les fermetures.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | 30 février | Date invalide seule | curl avec `2027-02-30` |
| 2 | R1 | Arrivée dans le passé | Refus ajouté | curl avec 2026-12-10 |
| 3 | R3 | Ylang, 2 adultes + 1 enfant | 3 places pour 2 places | Jeu d'essai Ylang |
| 4 | R4 | Aucun adulte | Refus au moins un adulte | Jeu d'essai 0 adulte |
| 5 | R4 | Plus de 30 nuits | Refus durée maximum | Jeu d'essai du 10 février au 13 mars |
| 6 | R2 | Ylang occupé le 13 janvier | Chevauchement détecté | curl du 13 au 15 janvier |
| 7 | R2 | Vanille en fermeture | Fermeture détectée | curl du 2 au 4 mars |
| 8 | R2 | Arrivée le jour du départ | Aucun chevauchement | Ylang du 16 au 18 janvier |

## Chevauchements

| Période 1 | Période 2 | Chevauchement ? |
|---|---|---|
| 10 → 14 janvier | 14 → 16 janvier | Non |
| 10 → 14 janvier | 13 → 15 janvier | Oui |
| 10 → 20 janvier | 12 → 13 janvier | Oui |
| 10 → 12 janvier | 10 → 12 janvier | Oui |

Condition unique : `arrivee1 < depart2 AND arrivee2 < depart1`.

## Réponses aux questions

1. La condition unique est `arrivee1 < depart2 AND arrivee2 < depart1` : elle détecte une nuit commune sans confondre départ et arrivée du même jour.
2. Une arrivée le jour du départ permet de louer une nuit à un nouveau client dès que le bungalow est libéré. Exemple : le bungalow Ylang peut accueillir un nouveau séjour à partir du 16 janvier après un départ prévu le 16 janvier.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
