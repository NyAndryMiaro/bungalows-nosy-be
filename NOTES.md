# Notes du binôme

**Binôme :** RAJAONSON Ny Andry Miaro (A) et RAKOTOBE JOELY Rova Hoambinintsoa Samoelina (B)
**Groupe / classe :** P18

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | A | B |
| 2 | A | B |
| 3 | A | B |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 jours ou plus (28 ou plus en haute saison) | 0 % | 0 % |
| 7 à 13 jours (14 à 27 en haute saison) | 30 % | 30 % |
| 2 à 6 jours (4 à 13 en haute saison) | 70 % | 70 % |
| 0 ou 1 jour (0 à 3 en haute saison), ou arrivée dépassée | 100 % | 100 % |

## Réponses aux questions

1. La condition unique qui couvre les 4 cas, deux reservation se chevauchent si l'arrive du premier est avant le depart du deuxieme et l'arrive du deuxieme  est avant le depart du premier

2. Parce qu'une reservation compte les nuits, pas les journées : le client parti le matin ne dort plus là, donc le bungalow est vide / disponible.
Exemple de la vie reelle: un client part le 14 janvier à 10 h, le client suivant arrive à 14 h pour la nuit du 14. Aucune nuit en commun, donc pas de conflit.

3. `Non cumulable (R10)` : la remise existe bien pour le client, mais on ne peut pas l'additionner à une autre remise ; on garde seulement la plus forte (en C, fidélité 8 % est écartée au profit de longue durée 10 %).

4. Parce que R11 plafonne la taxe de séjour aux 7 premières nuits (les nuits au-delà ne comptent pas). Avec 2 adultes : 2 000 × 2 × 7 = 28 000 Ar.

`Non applicable (R9)` : les conditions d'activation ne sont pas réunies, donc la remise ne se déclenche même pas (en E, au moins une nuit est en haute saison, donc fidélité = 0 %).

5. Les dates ont des penalites differentes car quand on les annules 13 jours avant, leur penalites sont dans des seuils differentes.

6. Si elle supprimait la ligne avec `DELETE`, elle perdrait l'information de ce qui a ete paye et la date et ne pourrais pas calculer les penalites.

7. Deux clients reservent le bungalow quand il n'y a encore rien inseree dans la base. BEGIN IMMEDIATE empeche la base d'etre ecrite quand une transaction est en cours.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
