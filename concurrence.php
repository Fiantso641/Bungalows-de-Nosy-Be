<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;

$db1 = Base::ouvrir();
$db2 = Base::ouvrir();
$db1->exec('PRAGMA busy_timeout = 500');
$db2->exec('PRAGMA busy_timeout = 500');
$arrivee = '2027-04-10';
$depart = '2027-04-12';

$db1->exec('BEGIN IMMEDIATE');
$db1->exec("DELETE FROM reservation WHERE email LIKE 'test-sans-verrou%@exemple.mg'");
$db1->exec('COMMIT');

$insert1 = $db1->prepare("INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
     statut, net, taxe, verse, cree_le)
    VALUES (1, 'Sans verrou 1', 'test-sans-verrou-1@exemple.mg', :arrivee, :depart,
            2, 0, 'CONFIRMEE', 240000, 8000, 72000, '2026-12-18')");

$db1->exec('BEGIN IMMEDIATE');
$insert1->execute(['arrivee' => $arrivee, 'depart' => $depart]);
$db1->exec('COMMIT');

$insert2 = $db2->prepare("INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
     statut, net, taxe, verse, cree_le)
    VALUES (1, 'Sans verrou 2', 'test-sans-verrou-2@exemple.mg', :arrivee, :depart,
            2, 0, 'CONFIRMEE', 240000, 8000, 72000, '2026-12-18')");

$db2->exec('BEGIN IMMEDIATE');
$insert2->execute(['arrivee' => $arrivee, 'depart' => $depart]);
$db2->exec('COMMIT');

$requete = $db1->prepare("SELECT COUNT(*) FROM reservation
                          WHERE id_bungalow = 1 AND statut = 'CONFIRMEE'
                            AND arrivee < :depart AND depart > :arrivee");
$requete->execute(['arrivee' => $arrivee, 'depart' => $depart]);
$apres = (int) $requete->fetchColumn();
echo 'Sans verrou : double réservation acceptée, conflits = ' . $apres . "\n";

$db1->exec('BEGIN IMMEDIATE');
$db1->exec("DELETE FROM reservation WHERE email LIKE 'test-sans-verrou%@exemple.mg'");
$db1->exec('COMMIT');

try {
    $db1->exec('BEGIN IMMEDIATE');
    echo 'Verrou 1 : première connexion a obtenu BEGIN IMMEDIATE' . "\n";

    try {
        $db2->exec('BEGIN IMMEDIATE');
        echo 'Verrou 2 : erreur inattendue, le second verrou a été obtenu' . "\n";
        $db2->exec('ROLLBACK');
    } catch (Throwable $e) {
        echo 'Verrou 2 : refusé pendant que la première connexion verrouille la base' . "\n";
    }

    $db1->exec('ROLLBACK');
} catch (Throwable $e) {
    echo 'Erreur de démonstration : ' . $e->getMessage() . "\n";
}
