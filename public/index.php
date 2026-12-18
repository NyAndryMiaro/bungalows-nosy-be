<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Demande;
use Bungalows\Disponibilite;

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
function calculerDevis(): void
{
    $demande = demande();
    if(Demande::verifierDate($demande) == 0 ){
        echo "Date inexistant/ champs vides/ date arrive est apres la date de depart";
        return;
    }
    if(Demande::verifierCapacite($demande) == 0){
        echo "Capacite insuffisante";
        return;
    }
    if(Demande::verifierBesoinAdulte($demande)== 0){
        echo "Il faut un adulte pour les sejours de plus de 30 nuits";
        return;
    }

    Flight::render('devis');
}

function verifierDisponibilite(
    int $bungalowId,
    string $arrivee,
    string $depart,
    ?int $ignorerReservationId = null,
    ?\PDO $db = null
): bool {
    $pdo = $db ?? Base::ouvrir();
    $disponibilite = new \Bungalows\Disponibilite($pdo);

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
