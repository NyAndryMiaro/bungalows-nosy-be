<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Devis
{
    /**
     * Devis complet d'une demande valide (R5, R6, R8 à R12).
     *
     * @return array{bungalow: string, nuits: array, detail: array, nombre_nuits: int,
     *               sous_total: int, remise_type: string, remise_pct: int, remise: int,
     *               net: int, taxe: int, total: int, acompte: int}
     */
    public static function calculer(array $demande, string $jour, ?PDO $db = null): array
    {
        $pdo = $db ?? Base::ouvrir();
        $prix = self::prixSaison($demande, $pdo);
        $nombreNuits = count($prix['nuits']);
        $sousTotal = $prix['total'];

        $detail = [];
        $hauteSaison = false;
        foreach ($prix['nuits'] as [$nuit, $saison, $pctSaison, $prixNuit, $pctWeekend]) {
            $detail[] = [$nuit, $prixNuit];
            if ($saison === 'haute') {
                $hauteSaison = true;
            }
        }

        // R8 et R9 : les deux remises possibles, puis R10 : une seule, la plus forte.
        $pctLongueDuree = Tarification::remiseLongueDureePct($nombreNuits);
        $fidelite = new Fidelite($pdo);
        $pctFidelite = $fidelite->pourcentageApplicable((string) ($demande['email'] ?? ''), $jour, $hauteSaison);
        [$remiseType, $remisePct] = Tarification::meilleureRemise($pctLongueDuree, $pctFidelite);
        $remise = Tarification::montantRemise($sousTotal, $remisePct);

        $net = $sousTotal - $remise;
        $taxe = Tarification::taxeSejour((int) $demande['adultes'], $nombreNuits);
        $total = Tarification::totalSejour($sousTotal, $remise, $taxe);
        $acompte = Tarification::acompte($net, $jour, (string) $demande['arrivee']);

        return [
            'bungalow' => $prix['bungalow'],
            'nuits' => $prix['nuits'],
            'detail' => $detail,
            'nombre_nuits' => $nombreNuits,
            'sous_total' => $sousTotal,
            'remise_type' => $remiseType,
            'remise_pct' => $remisePct,
            'remise' => $remise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
        ];
    }

    /**
     * R5 + R6 : prix de chaque nuit selon la saison et le week-end (sans remise pour l'instant).
     * Retourne ['bungalow' => nom, 'nuits' => [[nuit, saison, % saison, prix, % week-end], ...], 'total' => int].
     * À appeler avec une demande dont les dates sont déjà validées.
     */
    public static function prixSaison(array $demande, ?PDO $db = null): array
    {
        $pdo = $db ?? Base::ouvrir();
        $stmt = $pdo->prepare('SELECT nom, prix_base FROM bungalow WHERE id = :id');
        $stmt->execute(['id' => $demande['id_bungalow']]);
        $bungalow = $stmt->fetch();
        $base = (int) $bungalow['prix_base'];

        // 1. Les nuits du séjour : arrivée incluse, départ exclu
        $nuits = [];
        $total = 0;
        foreach (Dates::nuits($demande['arrivee'], $demande['depart']) as $nuit) {
            // 2. Saison (R5) et week-end (R6) de la nuit
            [$saison, $pourcentage] = self::saison($nuit);
            $weekend = self::prixWeekend($nuit);

            // R6 : base × saison% × week-end% / 10 000, arrondi à l'ariary le plus proche (0,5 vers le haut).
            // Un seul arrondi, à la fin : on ne arrondit pas le prix de saison avant d'appliquer le week-end.
            $prix = intdiv($base * $pourcentage * $weekend + 5000, 10000);

            $nuits[] = [$nuit, $saison, $pourcentage, $prix, $weekend];
            $total += $prix;
        }

        return ['bungalow' => (string) $bungalow['nom'], 'nuits' => $nuits, 'total' => $total];
    }

    public static function prixWeekend(string $nuit): int
    {
        $jourSemaine = (int) Dates::lire($nuit)->format('N'); // 1 = lundi ... 5 = vendredi, 6 = samedi, 7 = dimanche
        return ($jourSemaine === 5 || $jourSemaine === 6) ? 120 : 100;
    }

    /** Saison d'une nuit « AAAA-MM-JJ » : [nom, pourcentage]. Bornes incluses. */
    public static function saison(string $nuit): array
    {
        $md = Dates::lire($nuit)->format('m-d'); // on compare mois-jour, indépendant de l'année

        // Haute : 15 juillet → 15 septembre, et 15 décembre → 5 janvier (à cheval sur deux années)
        if (($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05') {
            return ['haute', 150];
        }
        // Moyenne : 1er mai → 14 juillet, et 16 septembre → 30 novembre
        if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) {
            return ['moyenne', 120];
        }
        // Basse : le reste (6 janvier → 30 avril, 1er → 14 décembre)
        return ['basse', 100];
    }

        /**
     * R7 : nombre minimal de nuits exigé pour ce séjour (l'exigence la plus forte s'applique).
     *   5 nuits : au moins une nuit entre le 24 décembre et le 1er janvier (inclus)
     *   3 nuits : sinon, au moins une nuit de haute saison
     *   1 nuit  : sinon
     * À appeler avec une demande dont les dates sont déjà validées.
     */
    public static function sejourInclus(array $demande): int
    {
        $minimum = 1;

        foreach (Dates::nuits($demande['arrivee'], $demande['depart']) as $nuit) {
            $md = Dates::lire($nuit)->format('m-d'); // mois-jour, indépendant de l'année

            // Période des fêtes (à cheval sur deux années) : c'est le maximum, on s'arrête
            if ($md >= '12-24' || $md <= '01-01') {
                return 5;
            }

            if (self::saison($nuit)[0] === 'haute') {
                $minimum = 3;
            }
        }

        return $minimum;
    }
}