<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Annulation
{
    /**
     * Annule une réservation (suppression logique) et enregistre la pénalité (R13, R14).
     *
     * @return array{erreurs: string[], jours?: int, net?: int, verse?: int, pourcentage?: int,
     *               penalite?: int, remboursement?: int, reste_du?: int}
     */
    public static function annuler(PDO $db, int $id, string $jour): array
    {
        if (Dates::lire($jour) === null) {
            return ['erreurs' => ["Date d'annulation invalide."]];
        }

        $stmt = $db->prepare('SELECT id, arrivee, depart, net, verse, statut FROM reservation WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $reservation = $stmt->fetch();

        // Refus d'annulation (§2.4)
        if ($reservation === false) {
            return ['erreurs' => ["Réservation inconnue."]];
        }
        if ($reservation['statut'] === 'ANNULEE') {
            return ['erreurs' => ["Cette réservation est déjà annulée."]];
        }
        if (Dates::ecartJours($jour, $reservation['depart']) <= 0) {
            return ['erreurs' => ["Annulation impossible : le séjour est terminé (date d'annulation égale ou postérieure au départ)."]];
        }

        $net = (int) $reservation['net'];
        $verse = (int) $reservation['verse'];
        $calcul = self::penaliteAnnulation($net, $verse, $reservation['arrivee'], $jour);

        // La condition sur le statut évite une double annulation
        $maj = $db->prepare(
            "UPDATE reservation
             SET statut = 'ANNULEE', penalite = :penalite, remboursement = :remboursement, annulee_le = :jour
             WHERE id = :id AND statut = 'CONFIRMEE'"
        );
        $maj->execute([
            'penalite' => $calcul['penalite'],
            'remboursement' => $calcul['remboursement'],
            'jour' => $jour,
            'id' => $id,
        ]);
        if ($maj->rowCount() === 0) {
            return ['erreurs' => ["Cette réservation est déjà annulée."]];
        }

        return [
            'erreurs' => [],
            'jours' => Dates::ecartJours($jour, $reservation['arrivee']),
            'net' => $net,
            'verse' => $verse,
        ] + $calcul;
    }

    /**
     * R13 + R14 : pénalité d'annulation.
     * Seuils (hors haute saison) : 14 / 7 / 2 jours. Si la NUIT D'ARRIVÉE est de haute saison, ils sont doublés.
     *
     * @return array{pourcentage: int, penalite: int, remboursement: int, reste_du: int}
     */
    public static function penaliteAnnulation(int $net, int $verse, string $arrivee, string $jourAnnulation): array
    {
        $jours = Dates::ecartJours($jourAnnulation, $arrivee);
        $coefficient = Devis::saison($arrivee)[0] === 'haute' ? 2 : 1;

        if ($jours >= 14 * $coefficient) {
            $pourcentage = 0;
        } elseif ($jours >= 7 * $coefficient) {
            $pourcentage = 30;
        } elseif ($jours >= 2 * $coefficient) {
            $pourcentage = 70;
        } else {
            $pourcentage = 100;
        }

        $penalite = Tarification::arrondirDivision($net * $pourcentage, 100);

        return [
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }
}