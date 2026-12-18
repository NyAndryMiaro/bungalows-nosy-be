<?php
declare(strict_types=1);

namespace Bungalows;

final class Devis
{
    /**
     * R5 : prix de chaque nuit selon la saison (sans week-end ni remise pour l'instant).
     * Retourne ['bungalow' => nom, 'nuits' => [[nuit, saison, pourcentage, prix], ...], 'total' => int].
     * À appeler avec une demande dont les dates sont déjà validées.
     */
    public static function prixSaison(array $demande): array
    {
        $db = Base::ouvrir();
        $stmt = $db->prepare('SELECT nom, prix_base FROM bungalow WHERE id = :id');
        $stmt->execute(['id' => $demande['id_bungalow']]);
        $bungalow = $stmt->fetch();
        $base = (int) $bungalow['prix_base'];

        // 1. Les nuits du séjour : arrivée incluse, départ exclu
        $nuits = [];
        $total = 0;
        foreach (Dates::nuits($demande['arrivee'], $demande['depart']) as $nuit) {
            // 2. Saison de la nuit, puis prix = base × pourcentage / 100, arrondi à l'ariary le plus proche
            [$saison, $pourcentage] = self::saison($nuit);
            $prix = intdiv($base * $pourcentage + 50, 100);

            $nuits[] = [$nuit, $saison, $pourcentage, $prix];
            $total += $prix;
        }

        return ['bungalow' => (string) $bungalow['nom'], 'nuits' => $nuits, 'total' => $total];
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
}