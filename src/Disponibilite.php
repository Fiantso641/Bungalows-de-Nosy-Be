<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

<<<<<<< Updated upstream
<<<<<<< Updated upstream
<<<<<<< Updated upstream
=======
/** Vérifie les chevauchements de réservations et les périodes de fermeture. */
>>>>>>> Stashed changes
=======
/** Vérifie les chevauchements de réservations et les périodes de fermeture. */
>>>>>>> Stashed changes
=======
/** Vérifie les chevauchements de réservations et les périodes de fermeture. */
>>>>>>> Stashed changes
final class Disponibilite
{
    public function __construct(private PDO $db) {}

<<<<<<< Updated upstream
<<<<<<< Updated upstream
<<<<<<< Updated upstream
=======
    /** Une réservation est libre si aucune réservation confirmée ni fermeture ne chevauche ses nuits. */
>>>>>>> Stashed changes
=======
    /** Une réservation est libre si aucune réservation confirmée ni fermeture ne chevauche ses nuits. */
>>>>>>> Stashed changes
=======
    /** Une réservation est libre si aucune réservation confirmée ni fermeture ne chevauche ses nuits. */
>>>>>>> Stashed changes
    public function estLibre(int $idBungalow, string $arrivee, string $depart, ?int $idReservationIgnoree = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM reservation
                WHERE id_bungalow = :id_bungalow
                  AND statut = \'CONFIRMEE\'
                  AND arrivee < :depart
                  AND depart > :arrivee';
<<<<<<< Updated upstream
<<<<<<< Updated upstream
<<<<<<< Updated upstream
=======

>>>>>>> Stashed changes
=======

>>>>>>> Stashed changes
=======

>>>>>>> Stashed changes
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
