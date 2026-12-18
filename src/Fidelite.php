<?php

declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use PDO;

final class Fidelite
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function compterSejoursTermines(string $email, string $dateJour): int
    {
        $emailNorm = mb_strtolower(trim($email));
        if ($emailNorm === '') {
            return 0;
        }

        if (Dates::lire($dateJour) === null) {
            throw new InvalidArgumentException("Date du jour invalide : {$dateJour}");
        }

        $sql = <<<'SQL'
            SELECT COUNT(*)
            FROM reservation
            WHERE LOWER(TRIM(email)) = :email
              AND statut = 'CONFIRMEE'
              AND depart <= :jour
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':email' => $emailNorm,
            ':jour'  => $dateJour,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public static function pourcentageDepuisSejours(int $nbSejoursTermines): int
    {
        if ($nbSejoursTermines >= 5) {
            return 8;
        }

        if ($nbSejoursTermines >= 2) {
            return 5;
        }

        return 0;
    }

    public function pourcentageApplicable(
        string $email,
        string $dateJour,
        bool $contientHauteSaison
    ): int {
        if ($contientHauteSaison) {
            return 0;
        }

        return self::pourcentageDepuisSejours(
            $this->compterSejoursTermines($email, $dateJour)
        );
    }
}