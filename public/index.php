<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Sejour;
use Bungalows\Annulation;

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

Flight::route('POST /devis', function (): void {
    $db = Base::ouvrir();
    $sejour = new Sejour();
    $d = demande();
    $jour = jourDuFormulaire();
    $erreurs = $sejour->valider($db, $d, $jour);
    $devis = null;
    if ($erreurs === []) {
        if ($sejour->indisponible($db, $d['id_bungalow'], $d['arrivee'], $d['depart'])) {
            $erreurs[] = 'Le bungalow est occupé sur une partie du séjour.';
        }
        if ($erreurs === []) {
            $devis = $sejour->devis($db, $d, $jour);
            if (isset($devis['erreur'])) {
                $erreurs[] = $devis['erreur'];
                $devis = null;
            }
        }
    }
    $lignes = [];
    if ($devis !== null) {
        $lignes = [
            ['Nombre de nuits', $devis['nombre_nuits'] . ' nuit(s)'],
            ['Sous-total', $devis['sous_total']],
            ['Remise', $devis['remise_type'] . ' (' . $devis['remise_pourcentage'] . ' %)'],
            ['Montant de la remise', $devis['remise']],
            ['Net', $devis['net']],
            ['Taxe de séjour (sur place)', $devis['taxe']],
            ['Total', $devis['total']],
            ['Acompte', $devis['acompte']],
        ];
    }
    page([
        'jour' => $jour,
        'saisie' => $d,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $lignes,
            'detail' => $devis['detail'] ?? [],
            'reservable' => $devis !== null,
        ],
    ]);
});

Flight::route('POST /reserver', function (): void {
    $db = Base::ouvrir();
    $d = demande();
    $jour = jourDuFormulaire();
    $resultat = (new Sejour())->reserver($db, $d, $jour);
    if (isset($resultat['erreurs'])) {
        page([
            'jour' => $jour,
            'saisie' => $d,
            'message' => ['type' => 'erreur', 'texte' => implode(' ', $resultat['erreurs'])],
        ]);
        return;
    }
    page([
        'jour' => $jour,
        'saisie' => $d,
        'message' => ['type' => 'ok', 'texte' => 'Réservation enregistrée, numéro ' . $resultat['id'] . '.'],
    ]);
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $jour = jourDuFormulaire();
    $resultat = (new Annulation())->annuler(Base::ouvrir(), (int) $id, $jour);
    if (isset($resultat['erreur'])) {
        $message = ['type' => 'erreur', 'texte' => $resultat['erreur']];
    } else {
        $message = [
            'type' => 'ok',
            'texte' => 'Réservation annulée. Pénalité : ' . $resultat['penalite']
                . ' Ar; remboursement : ' . $resultat['remboursement']
                . ' Ar; reste dû : ' . $resultat['reste_du'] . ' Ar.',
        ];
    }
    page(['jour' => $jour, 'message' => $message]);
});

Flight::start();
