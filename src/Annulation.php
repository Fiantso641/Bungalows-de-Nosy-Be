<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Annulation
{
    public function annuler(PDO $db, int $id, string $jour): array
    {
        if (Dates::lire($jour) === null) {
            return ['erreur' => 'Date d’annulation invalide.'];
        }
        $st = $db->prepare('SELECT * FROM reservation WHERE id = ?');
        $st->execute([$id]);
        $reservation = $st->fetch();
        if (!$reservation) {
            return ['erreur' => 'Réservation inconnue.'];
        }
        if ($reservation['statut'] === 'ANNULEE') {
            return ['erreur' => 'Cette réservation est déjà annulée.'];
        }
        if ($jour >= $reservation['depart']) {
            return ['erreur' => 'Impossible d’annuler un séjour terminé.'];
        }

        $joursAvant = Dates::ecartJours($jour, $reservation['arrivee']);
        $md = substr($reservation['arrivee'], 5);
        $haute = ($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05';
        if ($haute) {
            $taux = $joursAvant >= 28 ? 0 : ($joursAvant >= 14 ? 30 : ($joursAvant >= 4 ? 70 : 100));
        } else {
            $taux = $joursAvant >= 14 ? 0 : ($joursAvant >= 7 ? 30 : ($joursAvant >= 2 ? 70 : 100));
        }
        $penalite = intdiv((int) $reservation['net'] * $taux + 50, 100);
        $remboursement = max(0, (int) $reservation['verse'] - $penalite);
        $reste = max(0, $penalite - (int) $reservation['verse']);
        $upd = $db->prepare(
            'UPDATE reservation
             SET statut = \'ANNULEE\', penalite = ?, remboursement = ?, annulee_le = ?
             WHERE id = ?'
        );
        $upd->execute([$penalite, $remboursement, $jour, $id]);

        return [
            'taux' => $taux,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $reste,
        ];
    }
}
