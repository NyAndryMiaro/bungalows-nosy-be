<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Demande;
use Bungalows\Devis;
use Bungalows\Reservation;
use Bungalows\Dates;
use Bungalows\Annulation;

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
    $erreurs = Demande::controler($demande, $jour);

    if ($erreurs !== []) {
        page([
            'saisie' => $demande,
            'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false],
        ]);
        return;
    }


    $devis = Devis::calculer($demande, $jour);
    $libellesRemise = ['longue_duree' => 'longue durée', 'fidelite' => 'fidélité'];
    $remiseTexte = $devis['remise_pct'] > 0
        ? $libellesRemise[$devis['remise_type']] . ' (' . $devis['remise_pct'] . ' %)'
        : 'aucune';

    page([
        'saisie' => $demande,
        'message' => ['type' => 'ok', 'texte' => 'Demande acceptable.'],
        'resultat' => [
            'erreurs' => [],
            'lignes' => [
                ['Bungalow', $devis['bungalow']],
                ['Séjour', $demande['arrivee'] . ' → ' . $demande['depart']],
                ['Nombre de nuits', (string) $devis['nombre_nuits']],
                ['Sous-total', $devis['sous_total']],
                ['Remise', $remiseTexte],
                ['Montant de la remise', $devis['remise']],
                ['Net', $devis['net']],
                ['Taxe de séjour', $devis['taxe']],
                ['Total', $devis['total']],
                ['Acompte', $devis['acompte']],
            ],
            'detail' => $devis['detail'],
            'reservable' => true,
        ],
    ]);
}

/** R15 : refait les contrôles et le devis, puis enregistre la réservation dans une transaction. */
function reserverSejour(): void
{
    $demande = demande();
    $jour = jourDuFormulaire();

    try {
        $resultat = Reservation::reserver($demande, $jour);
    } catch (Throwable $e) {
        page([
            'saisie' => $demande,
            'message' => ['type' => 'erreur', 'texte' => 'Erreur pendant la réservation : ' . $e->getMessage()],
        ]);
        return;
    }

    if (!$resultat['ok']) {
        page([
            'saisie' => $demande,
            'resultat' => ['erreurs' => $resultat['erreurs'], 'lignes' => [], 'detail' => [], 'reservable' => false],
        ]);
        return;
    }

    page([
        'saisie' => $demande,
        'message' => [
            'type' => 'ok',
            'texte' => 'Réservation n°' . $resultat['id'] . ' enregistrée. Acompte versé : '
                . number_format($resultat['devis']['acompte'], 0, ',', ' ') . ' Ar.',
        ],
    ]);
}

/** Annule une réservation et affiche le détail dans la section « Résultat ». */
function annulation($id): void
{
    $resultat = Annulation::annuler(Base::ouvrir(), (int) $id, jourDuFormulaire());

    if ($resultat['erreurs'] !== []) {
        page(['resultat' => ['erreurs' => $resultat['erreurs'], 'lignes' => [], 'detail' => [], 'reservable' => false]]);
        return;
    }

    page([
        'message' => ['type' => 'ok', 'texte' => "Réservation n°{$id} annulée."],
        'resultat' => [
            'erreurs' => [],
            'lignes' => [
                ['Jours avant l\'arrivée', (string) $resultat['jours']],
                ['Net de la réservation', $resultat['net']],
                ['Déjà versé', $resultat['verse']],
                ['Pénalité', $resultat['pourcentage'] . ' %'],
                ['Montant de la pénalité', $resultat['penalite']],
                ['Remboursement', $resultat['remboursement']],
                ['Reste dû', $resultat['reste_du']],
            ],
            'detail' => [],
            'reservable' => false,
        ],
    ]);
}

Flight::route('GET /', fn () => page());
Flight::route('POST /devis', fn () => calculerDevis());
Flight::route('POST /reserver', fn () => reserverSejour());
Flight::route('POST /annuler/@id', fn($id) => annulation($id));

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /annuler/@id    annule une réservation (R13, R14) — en attente du binôme

Flight::start();