<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * Vérifications d'une demande de séjour (règles R1 à R4).
 * Chaque fonction retourne 1 si la règle est respectée, 0 sinon.
 */
final class Demande
{
    /** R1 : vraies dates, arrivée pas dans le passé (le jour même est permis), départ strictement après l'arrivée. */
    public static function verifierDate(array $demande, string $jour): int
    {
        // Les tests null passent AVANT tout appel à ecartJours (qui plante sur une date invalide)
        if (Dates::lire($demande['arrivee']) === null
            || Dates::lire($demande['depart']) === null
            || Dates::lire($jour) === null) {
            return 0;
        }

        // Arrivée dans le passé : écart négatif entre le jour et l'arrivée
        if (Dates::ecartJours($jour, $demande['arrivee']) < 0) {
            return 0;
        }

        // Départ strictement après l'arrivée : écart d'au moins 1 jour
        if (Dates::ecartJours($demande['arrivee'], $demande['depart']) < 1) {
            return 0;
        }

        return 1;
    }

    /** R3 : adultes + enfants/2 (arrondi supérieur) ne dépasse pas la capacité du bungalow. */
    public static function verifierCapacite(array $demande, ?PDO $db = null): int
    {
        $pdo = $db ?? Base::ouvrir();
        $stmt = $pdo->prepare('SELECT capacite FROM bungalow WHERE id = :id');
        $stmt->execute(['id' => $demande['id_bungalow']]);
        $bungalow = $stmt->fetch();

        if ($bungalow === false) { // bungalow inexistant
            return 0;
        }

        $personnes = $demande['adultes'] + (int) ceil($demande['enfants'] / 2);
        return $personnes > (int) $bungalow['capacite'] ? 0 : 1;
    }

    /** R4 : au moins un adulte, et 30 nuits au plus. À appeler seulement avec des dates valides. */
    public static function verifierBesoinAdulte(array $demande): int
    {
        if ($demande['adultes'] < 1) {
            return 0;
        }

        if (count(Dates::nuits($demande['arrivee'], $demande['depart'])) > 30) {
            return 0;
        }

        return 1;
    }

    /**
     * Tous les contrôles d'une demande (R1 à R4, R2, R7), dans l'ordre d'affichage.
     *
     * @return list<string> textes des refus, vide si la demande est acceptable
     */
    public static function controler(array $demande, string $jour, ?PDO $db = null): array
    {
        $pdo = $db ?? Base::ouvrir();
        $erreurs = [];

        // R1 : si une date est invalide, seul ce refus s'affiche (TP §2.4).
        if (self::verifierDate($demande, $jour) === 0) {
            return ["Dates invalides : date inexistante, champ vide, arrivée dans le passé ou départ pas après l'arrivée."];
        }

        // R3 et R4 : la capacité, l'adulte et la durée s'affichent ensemble s'ils se cumulent.
        if (self::verifierCapacite($demande, $pdo) === 0) {
            $erreurs[] = "Capacité insuffisante (ou bungalow inexistant).";
        }
        if (self::verifierBesoinAdulte($demande) === 0) {
            $erreurs[] = "Il faut au moins un adulte, et le séjour ne peut pas dépasser 30 nuits.";
        }
        if ($erreurs !== []) {
            return $erreurs;
        }

        // R2 et R7 : contrôlés seulement si la demande est valide ; les deux refus peuvent s'afficher ensemble.
        $disponibilite = new Disponibilite($pdo);
        if (!$disponibilite->estDisponible($demande['id_bungalow'], $demande['arrivee'], $demande['depart'])) {
            $erreurs[] = "Le bungalow n'est pas disponible sur cette période (réservation confirmée ou fermeture).";
        }
        $minimum = Devis::sejourInclus($demande);
        if (count(Dates::nuits($demande['arrivee'], $demande['depart'])) < $minimum) {
            $erreurs[] = "Séjour trop court : {$minimum} nuits minimum pour ces dates.";
        }

        return $erreurs;
    }
}