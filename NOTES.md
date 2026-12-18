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

Classes créées dans `src/` et rôle de chacune (une ligne par classe).
Validation : vérifie les dates, la capacité, les adultes et la durée maximale.
Disponibilite : recherche SQL les chevauchements des réservations confirmées et des fermetures.
Tarification : calcule saisons, week-ends, séjour minimal, remises, taxe et acompte.
Reservation : protège la disponibilité et l'insertion avec BEGIN IMMEDIATE.
Annulation : applique les paliers de pénalité et met à jour la réservation.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | 30 février 2027 | Refus date invalide seul | `curl` avec cette saisie |
| 2 | R1/R3/R4 | 0 adulte, 5 enfants | Erreurs adulte et capacité affichées ensemble | Jeu d'essai Vanille |
| 3 | R2 | Arrivée au jour du départ | Aucun chevauchement | Ylang 16 → 18 janvier |
| 4 | R7 | Nuit du 24 au 1er janvier | Minimum de 5 nuits | 24 → 27 décembre |
| 5 | R9 | Fidélité sur séjour en haute saison | Fidelité neutralisée | 13 → 18 juillet |
| 6 | R12 | Arrivée dans moins de 7 jours | Net exigé intégralement | Cas G |
| 7 | R15 | Deux réservations simultanées | Deuxième refusée par BEGIN IMMEDIATE | concurrence.php |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 28+ / 14+ | 0 % | 0 % |
| 14-27 / 7-13 | 30 % | 30 % |
| 4-13 / 2-6 | 70 % | 70 % |
| 0-3 / arrivée dépassée | 100 % | 100 % |

## Réponses aux questions

1. 
1. La condition est `arrivee_demande < depart_existant AND depart_demande > arrivee_existant`.
2. Une arrivée le jour du départ est possible quand le bungalow est nettoyé/libéré après le départ précédent, par exemple départ à 10 h et arrivée à 14 h : aucune nuit n'est commune.
3. Dans C, la fidélité à 8 % est applicable mais la remise de longue durée à 10 % est plus forte ; R10 les rend non cumulables et retient 10 %. Dans E, la remise de fidélité est interdite par R9 dès qu'une nuit est de haute saison.
4. La taxe couvre les 7 premières nuits, à 2 000 Ar par adulte : 7 × 2 × 2 000 = 28 000 Ar.
5. À 13 jours avant, hors haute saison les seuils donnent 30 %, tandis qu'en haute saison les seuils sont doublés et 13 jours reste dans le palier 70 %.
6. Supprimer une annulation effacerait l'historique financier et client, notamment la pénalité, le remboursement et la date d'annulation.
7. Sans verrou, A vérifie puis B vérifie : tous deux voient libre ; chacun insère. BEGIN IMMEDIATE donne à la première transaction le droit d'écriture, bloque la seconde vérification jusqu'à disponibilité finale, puis refuse ou autorise selon l'insertion confirmée.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
