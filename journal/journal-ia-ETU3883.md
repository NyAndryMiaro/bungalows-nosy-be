# Journal d'usage de l'IA individuel

**Nom et prénom :** RAKOTOBE JOELY Rova Hoambinintsoa Samoelina
**Numéro étudiant :** ETU3883
**Binôme avec :** RAJAONSON Ny Andry Miaro (ETU4176)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | *(exemple)* 11h10 | Assistant X, modèle Y | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` après le tableau à la main | Tableau de l'énoncé : 4 cas sur 4 | `a1b2c3d` |
| 1 | 18/12 ~13:30–13:45 | Gemini | Vérification de la règle de calcul de remise R10 et implémentation des méthodes R11 et R12 dans `src/Tarification.php` | Modifiée | Relecture de R12 par rapport à l'énoncé (arrondi au millier supérieur sur le net, net entier si < 7 j) | CLI `php -r` sur les jeux d'essai R11/R12 + relecture de l'énoncé | `c8c2d98` / `0921897` / `5e8082d` |
| 2 | 18/12 ~13:50 | Gemini | Plan d'intégration des règles R5–R7 de mon binôme avec R8–R12 | Gardée | Adaptation des noms de classes/méthodes selon le code de Miaro | Revue de contrat (`sousTotal`, `contientHauteSaison`, `Dates::nuits`) | `d114592` |
| 3 | 18/12 ~13:55 | Gemini | Vérification de l'obligation de répondre aux questions dans `NOTES.md` et explication de la Question 2 | Gardée | Rédaction de la réponse à la question 2 dans `NOTES.md` | Relecture des sections 1.1, 3 et 7 de l'énoncé | `dcae817` |
| 4 | 18/12 ~14:45 | Buffy (Freebuff) | Réunir le niveau 2 : R5 à R7 du binôme avec R8 à R12, calculer et afficher le devis complet | Gardée | Ajout de `Devis::calculer()`, correction de `Tarification::acompte()` (30 % du net, millier supérieur, net entier si arrivée < 7 jours), affichage du détail des nuits | Jeux d'essai A à H et séjour minimal de l'énoncé : tous corrects | `6ede401` |
| 5 | 18/12 ~15:05 | Buffy (Freebuff) | Faire R15 sans R13 ni R14 : route `POST /reserver` avec vérification et enregistrement dans une seule transaction verrouillée | Gardée | Création de `src/Reservation.php` (`BEGIN IMMEDIATE`, `COMMIT` / `ROLLBACK` dans tous les cas), ajout de `Demande::controler()` (contrôles réutilisables), même connexion pour tout le devis, bouton « Réserver » activé | Essai de réservation, doublon refusé, contrôles refaits, deux processus simultanés : une seule ligne enregistrée | *(à compléter après le commit)* |
| 6 | 18/12 ~15:15 | Buffy (Freebuff) | Écrire le script `concurrence.php` demandé au niveau 3 (deux connexions SQLite) | Gardée | Création de `concurrence.php` sur une copie temporaire de la base : (a) double réservation sans verrou, (b) `Reservation::reserver()` refuse la seconde demande | Exécution de `php concurrence.php` : tous les essais passent (2 lignes sans verrou, 1 seule avec verrou) | *(à compléter après le commit)* |


## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré : Sur **R12**, l'IA a d'abord proposé un acompte calculé sur le `total` avec un arrondi au plus proche (`arrondirDivision($total * 30, 100)`), alors que l'énoncé impose 30 % du `net` arrondi au millier d'ariary supérieur (et le net entier si l'arrivée est à moins de 7 jours) ; je l'ai repéré en relisant le texte complet du TP et en vérifiant les colonnes/valeurs de `bungalows.sqlite`.
2. Une chose comprise grâce à elle : Le rôle exact du verrou `BEGIN IMMEDIATE` dans SQLite pour éviter qu'une double lecture de disponibilité ne produise une réservation concurrente.
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle : **R11** (taxe de séjour : 2 000 Ar par adulte et par nuit, plafonnée à 7 nuits, enfants exonérés).

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.