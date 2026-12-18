<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public function conflit(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorerId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM (
                    SELECT arrivee, depart FROM reservation
                    WHERE id_bungalow = :id
                      AND statut = \'CONFIRMEE\'
                      AND arrivee < :depart
                      AND depart > :arrivee';
        $params = [
            ':id' => $idBungalow,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
        ];

        if ($ignorerId !== null) {
            $sql .= ' AND id <> :ignorer';
            $params[':ignorer'] = $ignorerId;
        }
        $sql .= ' UNION ALL
                    SELECT debut AS arrivee, fin AS depart FROM fermeture
                    WHERE id_bungalow = :id
                      AND debut < :depart
                      AND fin > :arrivee
                  )';

        $st = $db->prepare($sql);
        $st->execute($params);
        return (int) $st->fetchColumn() > 0;
    }
}
