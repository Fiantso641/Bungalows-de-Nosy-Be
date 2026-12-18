<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Validation des règles du niveau 1 pour une demande de séjour. */
final class Demande
{
    public function __construct(private PDO $db) {}

    public function valider(array $demande, string $jour): array
    {
        $arrivee = (string) ($demande['arrivee'] ?? '');
        $depart = (string) ($demande['depart'] ?? '');

        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);
        if ($dateArrivee === null || $dateDepart === null) {
            return ['Date invalide : les deux dates doivent être des dates réelles au format AAAA-MM-JJ.'];
        }

        $erreurs = [];

        $stmt = $this->db->prepare('SELECT id, nom, capacite, prix_base FROM bungalow WHERE id = :id');
        $stmt->execute(['id' => (int) ($demande['id_bungalow'] ?? 0)]);
        $bungalow = $stmt->fetch();
        if (!$bungalow) {
            $erreurs[] = 'Le numéro de bungalow n’existe pas.';
        }

        if (Dates::lire($jour) === null) {
            $erreurs[] = 'La date du jour est invalide.';
        } elseif ($arrivee < $jour) {
            $erreurs[] = 'L’arrivée est dans le passé.';
        }

        if ($depart <= $arrivee) {
            $erreurs[] = 'Le départ doit être strictement après l’arrivée.';
        }

        $adultes = (int) ($demande['adultes'] ?? 0);
        $enfants = (int) ($demande['enfants'] ?? 0);

        if ($adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        if ($enfants < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }

        if ($depart > $arrivee) {
            $nuits = count(Dates::nuits($arrivee, $depart));
            if ($nuits > 30) {
                $erreurs[] = 'Un séjour dure 30 nuits au plus.';
            }
        }

        if ($bungalow && $enfants >= 0) {
            $placesEnfants = intdiv($enfants + 1, 2);
            $places = $adultes + $placesEnfants;
            if ($places > (int) $bungalow['capacite']) {
                $erreurs[] = 'Capacité dépassée : ' . $adultes . ' adulte(s) et ' . $enfants . ' enfant(s) occupent ' . $places . ' place(s) pour ' . $bungalow['capacite'] . ' place(s).';
            }
        }

        return $erreurs;
    }
}
