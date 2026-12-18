<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
<<<<<<< Updated upstream
<<<<<<< Updated upstream
<<<<<<< Updated upstream
use Bungalows\Dates;
use Bungalows\Demande;
use Bungalows\Disponibilite;
=======
use Bungalows\Demande;
use Bungalows\Disponibilite;
use Bungalows\Dates;
>>>>>>> Stashed changes
=======
use Bungalows\Demande;
use Bungalows\Disponibilite;
use Bungalows\Dates;
>>>>>>> Stashed changes
=======
use Bungalows\Demande;
use Bungalows\Disponibilite;
use Bungalows\Dates;
>>>>>>> Stashed changes

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

<<<<<<< Updated upstream
<<<<<<< Updated upstream
<<<<<<< Updated upstream
=======
// Règles de niveau 1 : validation de la demande puis disponibilité.
>>>>>>> Stashed changes
=======
// Règles de niveau 1 : validation de la demande puis disponibilité.
>>>>>>> Stashed changes
=======
// Règles de niveau 1 : validation de la demande puis disponibilité.
>>>>>>> Stashed changes
Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $erreurs = (new Demande($db))->valider($saisie, $jour);

    if ($erreurs === []) {
        $libre = (new Disponibilite($db))->estLibre(
            $saisie['id_bungalow'],
            $saisie['arrivee'],
            $saisie['depart']
        );
        if (!$libre) {
            $erreurs[] = 'Ce bungalow est occupé ou fermé sur les dates demandées.';
        }
    }

    if ($erreurs === []) {
        $nuits = count(Dates::nuits($saisie['arrivee'], $saisie['depart']));
        page([
            'saisie' => $saisie,
<<<<<<< Updated upstream
<<<<<<< Updated upstream
<<<<<<< Updated upstream
            'jour' => $jour,
=======
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
            'resultat' => [
                'erreurs' => [],
                'lignes' => [['Nombre de nuits', (string) $nuits]],
                'detail' => [],
                'reservable' => false,
            ],
            'message' => ['type' => 'ok', 'texte' => 'Demande acceptable.'],
        ]);
        return;
    }

    page([
        'saisie' => $saisie,
<<<<<<< Updated upstream
<<<<<<< Updated upstream
<<<<<<< Updated upstream
        'jour' => $jour,
=======
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => [],
            'detail' => [],
            'reservable' => false,
        ],
    ]);
});

<<<<<<< Updated upstream
<<<<<<< Updated upstream
<<<<<<< Updated upstream
// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
=======
// À AJOUTER AU NIVEAU 3 :
>>>>>>> Stashed changes
=======
// À AJOUTER AU NIVEAU 3 :
>>>>>>> Stashed changes
=======
// À AJOUTER AU NIVEAU 3 :
>>>>>>> Stashed changes
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
