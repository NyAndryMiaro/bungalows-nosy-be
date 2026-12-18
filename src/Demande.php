<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Dates;
use Bungalows\Base;

/**
 * Outils de dates fournis aux étudiants. Toutes les dates sont des chaînes « AAAA-MM-JJ ».
 */
final class Demande
{
    public static function verifierDate($demande){
        $arrivee = Dates::lire($demande['arrivee']);
        $depart = Dates::lire($demande['depart']) ;
        $ecart = Dates::ecartJours($demande['depart'], $demande['arrivee']);

        if($arrivee == null){
            return 0;
        }
        if( $depart == null){
            return 0;
        }
        if($ecart > 0){
            return 0;
        }
        return 1;
    }

    public static function verifierCapacite($demande){
        $db = Base::ouvrir();
        $query = 'SELECT * FROM bungalow WHERE id = '. $demande['id_bungalow'];
        $bungalow = $db->query($query)->fetchAll();
        $capacite =  $bungalow[0]['capacite'];
        $personnes = $demande['adultes']+ floor($demande['enfants']/2); 
        if($personnes > $capacite){
            return 0;
        }
        return 1;
    }

    public static function verifierBesoinAdulte($demande) {
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        if(sizeof($nuits) > 30 ){ 
            if($demande['adultes'] == 0){
                return 0; 
            }
        }
        return 1;
    }
}