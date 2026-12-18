<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Reservation;

$db1 = Base::ouvrir();
$db2 = Base::ouvrir();
$arrivee = '2027-04-10';
$depart = '2027-04-12';

$requete = $db1->prepare("SELECT COUNT(*) FROM reservation
                          WHERE id_bungalow = 1 AND statut = 'CONFIRMEE'
                            AND arrivee < :depart AND depart > :arrivee");

$requete->execute(['arrivee' => $arrivee, 'depart' => $depart]);
$avant = (int) $requete->fetchColumn();

$insert = $db1->prepare("INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
     statut, net, taxe, verse, cree_le)
    VALUES (1, 'Test sans verrou', 'test-sans-verrou-1@exemple.mg', :arrivee, :depart,
            2, 0, 'CONFIRMEE', 240000, 8000, 72000, '2026-12-18')");

$insert->execute(['arrivee' => $arrivee, 'depart' => $depart]);

$requete2 = $db2->prepare("SELECT COUNT(*) FROM reservation
                           WHERE id_bungalow = 1 AND statut = 'CONFIRMEE'
                             AND arrivee < :depart AND depart > :arrivee");
$requete2->execute(['arrivee' => $arrivee, 'depart' => $depart]);
$apresPremier = (int) $requete2->fetchColumn();

$insert2 = $db2->prepare("INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
     statut, net, taxe, verse, cree_le)
    VALUES (1, 'Test sans verrou 2', 'test-sans-verrou-2@exemple.mg', :arrivee, :depart,
            2, 0, 'CONFIRMEE', 240000, 8000, 72000, '2026-12-18')");
$insert2->execute(['arrivee' => $arrivee, 'depart' => $depart]);

$requete2->execute(['arrivee' => $arrivee, 'depart' => $depart]);
$apresDeuxieme = (int) $requete2->fetchColumn();

echo 'Sans verrou : avant=' . $avant . ', après première=' . $apresPremier . ', après deuxième=' . $apresDeuxieme . "\n";

$db1->prepare("DELETE FROM reservation WHERE email LIKE 'test-sans-verrou%@exemple.mg'")->execute();

try {
    $db1->exec('BEGIN IMMEDIATE');
    echo 'Verrou 1 : acquise par la première connexion' . "\n";

    try {
        $db2->exec('BEGIN IMMEDIATE');
        echo 'Verrou 2 : mauvaise situation, deuxième verrou acquis' . "\n";
        $db2->exec('ROLLBACK');
    } catch (Throwable $e) {
        echo 'Verrou 2 : refusée, double réservation bloquée (' . $e->getMessage() . ')' . "\n";
    }

    $db1->exec('ROLLBACK');
} catch (Throwable $e) {
    echo 'Erreur de démonstration : ' . $e->getMessage() . "\n";
}

$db1->exec("DELETE FROM reservation WHERE email LIKE 'test-sans-verrou%@exemple.mg'");
