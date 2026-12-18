<?php
declare(strict_types=1);

/**
 * Preuve de concurrence (niveau 3, R15).
 *
 * Le script travaille sur une copie temporaire de la base : data/bungalows.sqlite
 * n'est pas modifié.
 *
 *   php concurrence.php
 *
 * (a) Vérification puis insertion SANS verrou : deux connexions passent toutes les
 *     deux la vérification de disponibilité, puis insèrent le même séjour.
 * (b) Reservation::reserver() (transaction BEGIN IMMEDIATE) : la seconde demande est
 *     refusée tant que la première est en cours, puis refusée comme occupée après commit.
 */

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;
use Bungalows\Reservation;

/** Ouvre une connexion SQLite sur le fichier donné. */
function connexion(string $fichier, int $delaiMs = 5000): PDO
{
    $pdo = new PDO('sqlite:' . $fichier);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = ' . $delaiMs);
    return $pdo;
}

/** Copie schéma + données de démonstration dans un fichier temporaire neuf. */
function baseTemporaire(): string
{
    $fichier = sys_get_temp_dir() . '/bungalows-concurrence-' . getmypid() . '.sqlite';
    if (file_exists($fichier)) {
        unlink($fichier);
    }
    $pdo = connexion($fichier);
    $pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));
    return $fichier;
}

/** Insertion directe d'une réservation confirmée (sans contrôle). */
function insererDirect(PDO $pdo, array $d, int $net, int $taxe, int $verse): void
{
    $stmt = $pdo->prepare(
        "INSERT INTO reservation
            (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
             statut, net, taxe, verse, cree_le)
         VALUES
            (:b, :nom, :email, :arrivee, :depart, :adultes, :enfants,
             'CONFIRMEE', :net, :taxe, :verse, '2026-12-18')"
    );
    $stmt->execute([
        ':b' => $d['id_bungalow'], ':nom' => $d['nom_client'], ':email' => $d['email'],
        ':arrivee' => $d['arrivee'], ':depart' => $d['depart'],
        ':adultes' => $d['adultes'], ':enfants' => $d['enfants'],
        ':net' => $net, ':taxe' => $taxe, ':verse' => $verse,
    ]);
}

$fichier = baseTemporaire();
$jour = '2026-12-18';
$echecs = 0;

function resultat(string $texte, bool $ok): void
{
    global $echecs;
    echo ($ok ? 'OK  ' : 'ECHEC ') . $texte . "\n";
    if (!$ok) {
        $echecs++;
    }
}

// ---------------------------------------------------------------------------
// (a) Sans verrou : une vérification suivie d'une insertion laisse passer
//     une double réservation.
// ---------------------------------------------------------------------------
echo "=== (a) Sans verrou : vérifier puis insérer ===\n";

$demandeA = [
    'id_bungalow' => 2, 'nom_client' => 'Client A', 'email' => 'client.a@exemple.mg',
    'arrivee' => '2027-06-07', 'depart' => '2027-06-10', 'adultes' => 2, 'enfants' => 0,
];

$connexionA = connexion($fichier);
$connexionB = connexion($fichier);

// Les deux clients vérifient avant qu'aucun n'ait inséré.
$libreA = (new Disponibilite($connexionA))->estDisponible(2, $demandeA['arrivee'], $demandeA['depart']);
$libreB = (new Disponibilite($connexionB))->estDisponible(2, $demandeA['arrivee'], $demandeA['depart']);
echo "Client A : bungalow libre ? " . ($libreA ? 'oui' : 'non') . "\n";
echo "Client B : bungalow libre ? " . ($libreB ? 'oui' : 'non') . "\n";

// Puis chacun insère.
$demandeB = ['nom_client' => 'Client B', 'email' => 'client.b@exemple.mg'] + $demandeA;
insererDirect($connexionA, $demandeA, 540000, 12000, 162000);
insererDirect($connexionB, $demandeB, 540000, 12000, 162000);

$nb = (int) $connexionA->query(
    "SELECT COUNT(*) FROM reservation
     WHERE id_bungalow = 2 AND statut = 'CONFIRMEE'
       AND arrivee < '2027-06-10' AND depart > '2027-06-07'"
)->fetchColumn();

echo "Réservations confirmées sur ce séjour après les deux insertions : {$nb}\n";
resultat('sans verrou, la double réservation passe (2 lignes)', $libreA && $libreB && $nb === 2);

// ---------------------------------------------------------------------------
// (b) Avec Reservation::reserver() : la seconde demande est refusée.
// ---------------------------------------------------------------------------
echo "\n=== (b) Avec Reservation::reserver() (BEGIN IMMEDIATE) ===\n";

$demandeC = [
    'id_bungalow' => 2, 'nom_client' => 'Client C', 'email' => 'client.c@exemple.mg',
    'arrivee' => '2027-06-14', 'depart' => '2027-06-17', 'adultes' => 2, 'enfants' => 0,
];
$demandeD = ['nom_client' => 'Client D', 'email' => 'client.d@exemple.mg'] + $demandeC;

// Première réservation « en cours » : verrou pris, ligne écrite, pas encore validée.
$enCours = connexion($fichier);
$enCours->exec('BEGIN IMMEDIATE');
insererDirect($enCours, $demandeC, 540000, 12000, 162000);
echo "Client C : réservation commencée, transaction non validée (verrou tenu).\n";

// Seconde connexion : délai d'attente court pour ne pas bloquer le script.
$seconde = connexion($fichier, 300);
$refusee = false;
try {
    $res = Reservation::reserver($demandeD, $jour, $seconde);
    if ($res['ok'] === false) {
        $refusee = true;
        echo "Client D : refusé - " . implode(' ', $res['erreurs']) . "\n";
    } else {
        echo "Client D : ACCEPTÉ (inattendu)\n";
    }
} catch (Throwable $e) {
    $refusee = true;
    echo "Client D : refusé pendant la transaction en cours - " . $e->getMessage() . "\n";
}
resultat('pendant la transaction de C, la demande de D est refusée', $refusee);

// C valide sa transaction.
$enCours->exec('COMMIT');
echo "Client C : transaction validée (COMMIT).\n";

// D redemande après le commit : la place est maintenant occupée.
$res = Reservation::reserver($demandeD, $jour, $seconde);
echo "Client D après COMMIT : " . ($res['ok'] ? 'accepté' : 'refusé - ' . implode(' ', $res['erreurs'])) . "\n";
resultat('après COMMIT, la place est occupée : D est refusé', $res['ok'] === false);

$nb = (int) $seconde->query(
    "SELECT COUNT(*) FROM reservation
     WHERE id_bungalow = 2 AND statut = 'CONFIRMEE'
       AND arrivee < '2027-06-17' AND depart > '2027-06-14'"
)->fetchColumn();
echo "Réservations confirmées sur ce séjour : {$nb}\n";
resultat('une seule réservation enregistrée pour ce séjour', $nb === 1);

// Nettoyage de la base temporaire.
unset($connexionA, $connexionB, $enCours, $seconde);
unlink($fichier);

echo $echecs === 0 ? "\nTOUS LES ESSAIS PASSENT\n" : "\n{$echecs} ESSAI(S) EN ECHEC\n";
exit($echecs === 0 ? 0 : 1);
