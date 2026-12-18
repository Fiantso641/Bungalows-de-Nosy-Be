# Journal de bord individuel

**Nom et prénom :** RAKOTOARIVELO Anjaraniavo Fiantso
**Numéro étudiant :** ETU4146
**Binôme avec :** RAKOTOARIVAO Nambinintoky Yvon (ETU004588)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 12h20 | 1 | Nettoyage du niveau 1 et des conflits | `d94163f` | Syntaxe PHP et requêtes POST niveau 1 | Branche `niveau1` |
| 2 | 18/12 13h00 | 2 | Saison, week-end et séjour minimal (R5 à R7) | `8bae619` | Prix 180 000, 216 000 et 324 000 | Branches `niveau2` |
| 3 | 18/12 13h06 | 3 | Annulation et pénalités (R13 à R14) | `0a4d0a4` | Annulation, déjà annulée et inconnue | Branche `niveau3` |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `d94163f` | Validation R1, R3, R4 et disponibilité R2 | |
| 2 | `8bae619` | Saisons R5, week-end R6 et durée minimale R7 | |
| 3 | `0a4d0a4` | Pénalités R13 et seuils R14 | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `d94163f` |
| 2 | `niveau-2` | `8bae619` |
| 3 | `niveau-3` | `0a4d0a4` |
