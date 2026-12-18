# Journal de bord individuel

**Nom et prénom :** RAKOTOBE JOELY Rova Hoambinintsoa Samoelina
**Numéro étudiant :** ETU3883
**Binôme avec :** RAJAONSON Ny Andry Miaro (ETU4176)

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
| 1 | 18/12 12:05 | 1 | Verification de disponibilité | `4ef25ba` | Ylang 14→16/01 : refus ; 16→18/01 : ok ; Vanille 02→04/03 : refus | Corrigé `Base0000` -> `Base` et colonnes SQLite |
| 2 | 18/12 12:56 | 2 | Remise longue durée (R8) | `43c6ad5` | 6→0%, 7→10%, 14→15% | |
| 3 | 18/12 13:30 | 2 | Remise de fidélité (R9) | `67d8171` | faly@exemple.mg : 8%, rakoto@exemple.mg : 5%, haute saison : 0% | Email normalisé (`LOWER(TRIM)`), `dateJour` en paramètre |
| 4 | 18/12 13:19 | 2 | Remise sans cumul (R10) | `67dd964` | C: 10% LD, D: 8% fid, E: 0% | |`
| 5 | 18/12 13:38 | 2 | Taxe de séjour (R11) | `c8c2d98` | 2 ad. 5n → 20 000 Ar, 2 ad. 10n → 28 000 Ar (plafond 7n) | |
| 6 | 18/12 13:41 | 2 | Total et acompte 30% (R12) | `0921897` | B: 1 226 800 → 368 040 Ar, D: 881 120 → 264 336 Ar | |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | |
| 2 | `niveau-2` | `6ede401` |
| 3 | `niveau-3` | |
