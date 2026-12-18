<?php

declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use PDO;

final class Disponibilite
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function estDisponible(
        int $bungalowId,
        string $arrivee,
        string $depart,
        ?int $ignorerReservationId = null
    ): bool {
        return $this->compterConflits($bungalowId, $arrivee, $depart, $ignorerReservationId) === 0;
    }

    public function compterConflits(
        int $bungalowId,
        string $arrivee,
        string $depart,
        ?int $ignorerReservationId = null
    ): int {
        $arriveeNorm = self::verifierDate($arrivee, 'arrivee');
        $departNorm  = self::verifierDate($depart, 'depart');

        $sql = <<<'SQL'
            SELECT COUNT(*) AS nb_conflits
            FROM (
                SELECT 1
                FROM reservation
                WHERE id_bungalow = :bungalow_id_res
                  AND statut = 'CONFIRMEE'
                  AND arrivee < :depart_res
                  AND depart > :arrivee_res
                  AND (:ignorer_id IS NULL OR id != :ignorer_id_check)

                UNION ALL

                SELECT 1
                FROM fermeture
                WHERE id_bungalow = :bungalow_id_ferm
                  AND debut < :depart_ferm
                  AND fin > :arrivee_ferm
            ) AS conflits
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':bungalow_id_res', $bungalowId, PDO::PARAM_INT);
        $stmt->bindValue(':depart_res', $departNorm, PDO::PARAM_STR);
        $stmt->bindValue(':arrivee_res', $arriveeNorm, PDO::PARAM_STR);
        $stmt->bindValue(':ignorer_id', $ignorerReservationId, $ignorerReservationId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':ignorer_id_check', $ignorerReservationId, $ignorerReservationId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':bungalow_id_ferm', $bungalowId, PDO::PARAM_INT);
        $stmt->bindValue(':depart_ferm', $departNorm, PDO::PARAM_STR);
        $stmt->bindValue(':arrivee_ferm', $arriveeNorm, PDO::PARAM_STR);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    private static function verifierDate(string $date, string $champ): string
    {
        if (Dates::lire($date) === null) {
            throw new InvalidArgumentException("Date invalide pour {$champ} : {$date}");
        }

        return $date;
    }
}