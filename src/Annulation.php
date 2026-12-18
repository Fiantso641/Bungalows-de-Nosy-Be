<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Annulation
{
    public function __construct(private PDO $db) {}

    public function calculer(array $reservation, string $jour): array
    {
        $haute = (new Tarification())->estHauteSaison($reservation['arrivee']);
        $jours = Dates::ecartJours($jour, $reservation['arrivee']);

        if ($jours < 0) {
            $pourcentage = 100;
        } elseif ($haute ? $jours >= 28 : $jours >= 14) {
            $pourcentage = 0;
        } elseif ($haute ? $jours >= 14 : $jours >= 7) {
            $pourcentage = 30;
        } elseif ($haute ? $jours >= 4 : $jours >= 2) {
            $pourcentage = 70;
        } else {
            $pourcentage = 100;
        }

        $net = (int) $reservation['net'];
        $verse = (int) $reservation['verse'];
        $penalite = intdiv($net * $pourcentage + 50, 100);
        $remboursement = max(0, $verse - $penalite);
        $resteDû = max(0, $penalite - $verse);

        return [
            'pourcentage' => $pourcentage,
            'jours' => $jours,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDû,
        ];
    }

    public function annuler(int $id, string $jour): array
    {
        if (Dates::lire($jour) === null) {
            return ['erreur' => 'La date d’annulation est invalide.'];
        }

        $stmt = $this->db->prepare('SELECT * FROM reservation WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $reservation = $stmt->fetch();

        if (!$reservation) {
            return ['erreur' => 'Réservation inconnue.'];
        }
        if ($reservation['statut'] === 'ANNULEE') {
            return ['erreur' => 'Cette réservation est déjà annulée.'];
        }
        if ($jour >= $reservation['depart']) {
            return ['erreur' => 'Annulation refusée : le séjour est terminé.'];
        }

        $calcul = $this->calculer($reservation, $jour);
        $update = $this->db->prepare('UPDATE reservation
                                      SET statut = \'ANNULEE\', penalite = :penalite,
                                          remboursement = :remboursement, annulee_le = :jour
                                      WHERE id = :id');
        $update->execute([
            'penalite' => $calcul['penalite'],
            'remboursement' => $calcul['remboursement'],
            'jour' => $jour,
            'id' => $id,
        ]);

        return ['calcul' => $calcul];
    }
}
