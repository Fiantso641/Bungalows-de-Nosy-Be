<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;
use Bungalows\Reservation;
use Bungalows\Tarification;

$chemin = __DIR__ . '/data/bungalows.sqlite';
@unlink($chemin);
$base = Base::ouvrir();

$demande = [
    'id_bungalow' => 1,
    'nom_client' => 'Client concurrence',
    'email' => 'concurrence@exemple.mg',
    'arrivee' => '2027-04-10',
    'depart' => '2027-04-12',
    'adultes' => 2,
    'enfants' => 0,
    'jour' => '2026-12-18',
];

echo "A. Vérification puis insertion sans verrou\n";
$a = new PDO('sqlite:' . $chemin);
$b = new PDO('sqlite:' . $chemin);
$a->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$b->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dispo = new Disponibilite();

$okA = !$dispo->conflit($a, 1, $demande['arrivee'], $demande['depart']);
$okB = !$dispo->conflit($b, 1, $demande['arrivee'], $demande['depart']);
$insert = 'INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
           VALUES (1, \'Client A\', \'a@exemple.mg\', \'2027-04-10\', \'2027-04-12\', 2, 0, \'CONFIRMEE\', 240000, 8000, 72000, \'2026-12-18\')';
$a->exec($insert);
$b->exec($insert);
echo 'Les deux vérifications ont accepté : ' . ($okA && $okB ? 'oui' : 'non') . ".\n";
echo "Les deux insertions ont été enregistrées.\n\n";

$base->exec('DELETE FROM reservation');
$a->exec('DELETE FROM reservation');
$b->exec('DELETE FROM reservation');

echo "B. Réservation protégée par BEGIN IMMEDIATE\n";
$holder = new PDO('sqlite:' . $chemin);
$holder->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$holder->setAttribute(PDO::ATTR_TIMEOUT, 200);
$holder->exec('PRAGMA busy_timeout = 200');
$holder->exec('BEGIN IMMEDIATE');
echo "Première connexion : transaction immédiate ouverte.\n";

$second = new PDO('sqlite:' . $chemin);
$second->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$second->setAttribute(PDO::ATTR_TIMEOUT, 200);
$second->exec('PRAGMA busy_timeout = 200');
$bungalow = $second->query('SELECT * FROM bungalow WHERE id = 1')->fetch();
$tarif = (new Tarification())->calculer($second, $bungalow, $demande, $demande['jour']);
$resultat = (new Reservation())->enregistrer($second, $demande, $tarif);
echo 'Second appel : ' . ($resultat['erreur'] ?? 'accepté') . "\n";

$holder->exec('ROLLBACK');
echo "Première connexion : transaction terminée.\n";
