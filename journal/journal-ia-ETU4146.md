# Journal d'usage de l'IA individuel

**Nom et prénom :** RAKOTOARIVELO Anjaraniavo Fiantso
**Numéro étudiant :** ETU4146
**Binôme avec :** RAKOTOARIVAO Nambinintoky Yvon (ETU004588)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | *(exemple)* 11h10 | Assistant X, modèle Y | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` après le tableau à la main | Tableau de l'énoncé : 4 cas sur 4 | `a1b2c3d` |
| 1 | 13h00 | GitHub Copilot, MAI Code 2 Flash | Implémenter les saisons, week-end et séjour minimal R5 à R7 | Modifiée | Arrondi entier en PHP, ajout de la classe `Tarification` | Prix 180 000, 216 000 et 324 000 | `8bae619` |
| 2 | 13h05 | GitHub Copilot, MAI Code 2 Flash | Implémenter les pénalités d'annulation R13 à R14 | Modifiée | Table de seuils séparée dans `Annulation`, en haute saison selon la nuit d'arrivée | Annulation normale, déjà annulée et inconnue | `0a4d0a4` |
| 3 | 13h10 | GitHub Copilot, MAI Code 2 Flash | Nettoyer les conflits Git et compléter les fichiers Markdown | Gardée | Conservation de la structure des modèles, ajout des vrais hashes | Validation PHP et recherche de marqueurs de conflit | `0a4d0a4` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré : la saison de fin d'année doit être calculée avec des bornes incluses sur chaque nuit.
2. Une chose comprise grâce à elle : les coefficients de saison et week-end se multiplient avant l'arrondi entier.
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle : R14 utilise uniquement la nuit d'arrivée pour choisir les seuils doubles.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
