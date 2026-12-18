<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public function __construct(private PDO $db) {}

    public function estLibre(int $idBungalow, string $arrivee, string $depart, ?int $idReservationIgnoree = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM reservation
                WHERE id_bungalow = :id_bungalow
                  AND statut = \'CONFIRMEE\'
                  AND arrivee < :depart
                  AND depart > :arrivee';
        $params = [
            'id_bungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ];

        if ($idReservationIgnoree !== null) {
            $sql .= ' AND id <> :id_reservation';
            $params['id_reservation'] = $idReservationIgnoree;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        if ((int) $stmt->fetchColumn() > 0) {
            return false;
        }

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM fermeture
                                    WHERE id_bungalow = :id_bungalow
                                      AND debut < :depart
                                      AND fin > :arrivee');
        $stmt->execute([
            'id_bungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ]);

        return (int) $stmt->fetchColumn() === 0;
    }
}
