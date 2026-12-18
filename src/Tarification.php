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
}