<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

/** R15 : enregistrement d'une réservation dans une transaction verrouillée. */
final class Reservation
{
    /**
     * Refait tous les contrôles, calcule le devis, vérifie la disponibilité puis
     * enregistre la réservation, le tout dans une seule transaction BEGIN IMMEDIATE.
     *
     * @return array{ok: bool, erreurs?: array, id?: int, devis?: array}
     */
    public static function reserver(array $demande, string $jour, ?PDO $db = null): array
    {
        $pdo = $db ?? Base::ouvrir();

        // Verrou pris dès le début : un autre client ne peut pas vérifier ni écrire en même temps.
        $pdo->exec('BEGIN IMMEDIATE');
        $ouverte = true;

        try {
            $erreurs = Demande::controler($demande, $jour, $pdo);
            if ($erreurs !== []) {
                self::annuler($pdo, $ouverte);
                $ouverte = false;
                return ['ok' => false, 'erreurs' => $erreurs];
            }

            // Le calcul se fait dans la même transaction, avec la même connexion.
            $devis = Devis::calculer($demande, $jour, $pdo);

            $stmt = $pdo->prepare(
                'INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                     statut, net, taxe, verse, cree_le)
                 VALUES
                    (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                     \'CONFIRMEE\', :net, :taxe, :verse, :cree_le)'
            );
            $stmt->execute([
                ':id_bungalow' => $demande['id_bungalow'],
                ':nom_client'  => $demande['nom_client'],
                ':email'       => $demande['email'],
                ':arrivee'     => $demande['arrivee'],
                ':depart'      => $demande['depart'],
                ':adultes'     => $demande['adultes'],
                ':enfants'     => $demande['enfants'],
                ':net'         => $devis['net'],
                ':taxe'        => $devis['taxe'],
                ':verse'       => $devis['acompte'],
                ':cree_le'     => $jour,
            ]);
            $id = (int) $pdo->lastInsertId();

            $pdo->exec('COMMIT');
            $ouverte = false;

            return ['ok' => true, 'id' => $id, 'devis' => $devis];
        } catch (Throwable $e) {
            if ($ouverte) {
                try {
                    $pdo->exec('ROLLBACK');
                } catch (Throwable) {
                    // La transaction est déjà fermée : rien de plus à faire.
                }
            }
            throw $e;
        }
    }

    private static function annuler(PDO $pdo, bool &$ouverte): void
    {
        if (!$ouverte) {
            return;
        }
        try {
            $pdo->exec('ROLLBACK');
        } catch (Throwable) {
            // Transaction déjà fermée.
        }
    }
}
