<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Demande;
use Bungalows\Disponibilite;
use Bungalows\Devis;
use Bungalows\Dates;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

/** Vérifie toutes les règles et affiche les erreurs dans la section « Résultat ». */
function calculerDevis(): void
{
    $demande = demande();
    $jour = jourDuFormulaire();
    $erreurs = [];

    // Les dates d'abord : certaines vérifications parcourent les nuits et en dépendent
    $datesOk = Demande::verifierDate($demande, $jour) === 1;
    if (!$datesOk) {
        $erreurs[] = "Dates invalides : date inexistante, champ vide, arrivée dans le passé ou départ pas après l'arrivée.";
    }

    // Capacité : indépendante des dates, toujours vérifiée
    if (Demande::verifierCapacite($demande) === 0) {
        $erreurs[] = "Capacité insuffisante (ou bungalow inexistant).";
    }

    // Vérifications qui ont besoin de dates valides
    if ($datesOk) {
        if (Demande::verifierBesoinAdulte($demande) === 0) {
            $erreurs[] = "Il faut au moins un adulte, et le séjour ne peut pas dépasser 30 nuits.";
        }
        if (!verifierDisponibilite($demande['id_bungalow'], $demande['arrivee'], $demande['depart'])) {
            $erreurs[] = "Le bungalow n'est pas disponible sur cette période (réservation confirmée ou fermeture).";
        }
        $minimum = Devis::sejourInclus($demande);
        if (count(Dates::nuits($demande['arrivee'], $demande['depart'])) < $minimum) {
            $erreurs[] = "Séjour trop court : {$minimum} nuits minimum pour ces dates.";
        }
    }

    if ($erreurs !== []) {
        page([
            'saisie' => $demande,
            'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false],
        ]);
        return;
    }


    $prix = Devis::prixSaison($demande);

    page([
        'saisie' => $demande,
        'message' => ['type' => 'ok', 'texte' => 'Demande acceptable.'],
        'resultat' => [
            'erreurs' => [],
            'lignes' => [
                ['Bungalow', $prix['bungalow']],
                ['Séjour', $demande['arrivee'] . ' → ' . $demande['depart']],
                ['Nombre de nuits', (string) count($prix['nuits'])],
                ['Total des nuits (saisons)', $prix['total']],
            ],
            'detail' => [],
            'reservable' => false, // passera à true quand /reserver existera
        ],
    ]);
}

function verifierDisponibilite(
    int $bungalowId,
    string $arrivee,
    string $depart,
    ?int $ignorerReservationId = null,
    ?\PDO $db = null
): bool {
    $pdo = $db ?? Base::ouvrir();
    $disponibilite = new Disponibilite($pdo);

    return $disponibilite->estDisponible(
        $bungalowId,
        $arrivee,
        $depart,
        $ignorerReservationId
    );
}

Flight::route('GET /', fn () => page());
Flight::route('POST /devis', fn () => calculerDevis());

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();