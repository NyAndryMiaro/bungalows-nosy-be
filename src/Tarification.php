<?php

declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class Tarification
{
    public static function remiseLongueDureePct(int $nuits): int
    {
        if ($nuits < 0) {
            throw new InvalidArgumentException("Nombre de nuits invalide : {$nuits}");
        }

        if ($nuits >= 14) {
            return 15;
        }

        if ($nuits >= 7) {
            return 10;
        }

        return 0;
    }

    public static function arrondirDivision(int $valeur, int $diviseur): int
    {
        if ($diviseur <= 0) {
            throw new InvalidArgumentException("Diviseur invalide : {$diviseur}");
        }

        $moitie = intdiv($diviseur, 2);

        if ($valeur >= 0) {
            return intdiv($valeur + $moitie, $diviseur);
        }

        return -intdiv(-$valeur + $moitie, $diviseur);
    }

    /**
     * Retourne [type, pourcentage] pour la remise retenue (R10).
     * Types possibles : 'aucune', 'longue_duree', 'fidelite'.
     *
     * @return array{0: string, 1: int}
     */
    public static function meilleureRemise(int $longueDureePct, int $fidelitePct): array
    {
        if ($longueDureePct <= 0 && $fidelitePct <= 0) {
            return ['aucune', 0];
        }

        if ($longueDureePct >= $fidelitePct) {
            return ['longue_duree', $longueDureePct];
        }

        return ['fidelite', $fidelitePct];
    }

    public static function montantRemise(int $sousTotal, int $pourcentage): int
    {
        if ($sousTotal <= 0 || $pourcentage <= 0) {
            return 0;
        }

        return self::arrondirDivision($sousTotal * $pourcentage, 100);
    }

    public static function taxeSejour(int $adultes, int $nuits): int
    {
        if ($adultes < 0 || $nuits < 0) {
            throw new InvalidArgumentException(
                "Paramètres invalides pour la taxe de séjour : adultes={$adultes}, nuits={$nuits}"
            );
        }

        $nuitsTaxables = min($nuits, 7);

        return 2000 * $adultes * $nuitsTaxables;
    }

    public static function totalSejour(int $sousTotal, int $montantRemise, int $taxeSejour): int
    {
        if ($sousTotal < 0 || $montantRemise < 0 || $taxeSejour < 0) {
            throw new InvalidArgumentException("Les montants doivent être positifs ou nuls.");
        }

        return max(0, $sousTotal - $montantRemise) + $taxeSejour;
    }

    public static function acompte(int $total): int
    {
        if ($total <= 0) {
            return 0;
        }

        return self::arrondirDivision($total * 30, 100);
    }

    public static function solde(int $total, int $acompte): int
    {
        return max(0, $total - $acompte);
    }

}