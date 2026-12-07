<?php
namespace app\controllers;

use app\models\ReservationModel;
use app\models\TypeVehiculeModel;
use app\models\VehiculeModel;
use app\utils\Auth;
use Flight;

class VehiculeController {

    // Liste avec filtre type / disponibilité, tri et pagination
    public function liste() {
        Auth::exiger();
        $query = Flight::request()->query;

        $filtres = [
            'recherche' => trim($query->recherche ?? ''),
            'type'      => $query->type ?? '',
            'dispo'     => $query->dispo ?? '',
            'tri'       => $query->tri ?? 'immatriculation',
            'ordre'     => $query->ordre ?? 'asc',
        ];
        $page = max(1, (int) ($query->page ?? 1));
        $parPage = 5;

        $vehiculeModel = new VehiculeModel(Flight::db());
        $total = $vehiculeModel->countVehicules($filtres);
        $nbPages = max(1, ceil($total / $parPage));
        $vehicules = $vehiculeModel->getVehicules($filtres, $page, $parPage);

        $typeModel = new TypeVehiculeModel(Flight::db());

        Flight::render('Modal', [
            'page'      => 'Vehicules',
            'vehicules' => $vehicules,
            'types'     => $typeModel->getAllTypes(),
            'filtres'   => $filtres,
            'pageActu'  => $page,
            'nbPages'   => $nbPages,
            'total'     => $total,
            'filAriane' => [['label' => 'Véhicules']],
        ]);
    }

    // Détail : infos + réservations à venir + historique + kilométrage
    public function detail($id) {
        Auth::exiger();
        $vehiculeModel = new VehiculeModel(Flight::db());
        $vehicule = $vehiculeModel->getVehiculeById($id);
        if (!$vehicule) {
            Flight::notFound();
            return;
        }
        $reservationModel = new ReservationModel(Flight::db());

        Flight::render('Modal', [
            'page'        => 'VehiculeDetail',
            'vehicule'    => $vehicule,
            'aVenir'      => $reservationModel->getReservationsAVenir($id),
            'historique'  => $reservationModel->getHistorique($id),
            'kilometrage' => $vehiculeModel->getHistoriqueKm($id),
            'filAriane'   => [
                ['label' => 'Véhicules', 'url' => '/vehicules'],
                ['label' => $vehicule['immatriculation']],
            ],
        ]);
    }

    // Formulaire ajout / modification (gestionnaire et admin)
    public function formulaire($id = null) {
        Auth::exiger(['gestionnaire', 'admin']);
        $vehicule = null;
        if ($id !== null) {
            $vehiculeModel = new VehiculeModel(Flight::db());
            $vehicule = $vehiculeModel->getVehiculeById($id);
            if (!$vehicule) {
                Flight::notFound();
                return;
            }
        }
        $this->afficherFormulaire($vehicule, $vehicule ?? [], []);
    }

    public function enregistrer($id = null) {
        Auth::exiger(['gestionnaire', 'admin']);
        $vehiculeModel = new VehiculeModel(Flight::db());
        $data = Flight::request()->data;

        $vehicule = null;
        if ($id !== null) {
            $vehicule = $vehiculeModel->getVehiculeById($id);
            if (!$vehicule) {
                Flight::notFound();
                return;
            }
        }

        $saisie = [
            'immatriculation' => strtoupper(trim($data->immatriculation ?? '')),
            'marque'          => trim($data->marque ?? ''),
            'modele'          => trim($data->modele ?? ''),
            'id_type'         => $data->id_type ?? '',
            'nb_places'       => $data->nb_places ?? '',
            'kilometrage'     => $data->kilometrage ?? '0',
            'statut'          => $data->statut ?? 'disponible',
        ];

        // Validation côté serveur
        $erreurs = [];
        if ($saisie['immatriculation'] === '') {
            $erreurs['immatriculation'] = "L'immatriculation est obligatoire";
        } elseif ($vehiculeModel->immatriculationExiste($saisie['immatriculation'], $id ?? 0)) {
            $erreurs['immatriculation'] = 'Cette immatriculation existe déjà';
        }
        if ($saisie['marque'] === '') {
            $erreurs['marque'] = 'La marque est obligatoire';
        }
        if ($saisie['modele'] === '') {
            $erreurs['modele'] = 'Le modèle est obligatoire';
        }
        if ($saisie['id_type'] === '') {
            $erreurs['id_type'] = 'Choisissez un type';
        }
        if (!ctype_digit((string) $saisie['nb_places']) || $saisie['nb_places'] < 1) {
            $erreurs['nb_places'] = 'Nombre de places invalide';
        }
        if ($id === null && !ctype_digit((string) $saisie['kilometrage'])) {
            $erreurs['kilometrage'] = 'Kilométrage invalide';
        }
        if (!in_array($saisie['statut'], ['disponible', 'maintenance'])) {
            $erreurs['statut'] = 'Statut invalide';
        }

        if (!empty($erreurs)) {
            $this->afficherFormulaire($vehicule, $saisie, $erreurs);
            return;
        }

        if ($id === null) {
            $nouvelId = $vehiculeModel->createVehicule([
                $saisie['immatriculation'], $saisie['marque'], $saisie['modele'],
                $saisie['id_type'], $saisie['nb_places'], $saisie['kilometrage'], $saisie['statut'],
            ]);
            $vehiculeModel->addHistoriqueKm([$nouvelId, $saisie['kilometrage'], null]);
            Flight::redirect('/vehicules/' . $nouvelId . '?msg=Véhicule ajouté');
        } else {
            $vehiculeModel->updateVehicule([
                $saisie['immatriculation'], $saisie['marque'], $saisie['modele'],
                $saisie['id_type'], $saisie['nb_places'], $saisie['statut'], $id,
            ]);
            Flight::redirect('/vehicules/' . $id . '?msg=Véhicule modifié');
        }
    }

    // Confirmation de la suppression logique
    public function confirmerSuppression($id) {
        Auth::exiger(['gestionnaire', 'admin']);
        $vehiculeModel = new VehiculeModel(Flight::db());
        $vehicule = $vehiculeModel->getVehiculeById($id);
        if (!$vehicule) {
            Flight::notFound();
            return;
        }
        $this->afficherConfirmation($vehicule, false);
    }

    // Suppression logique : le véhicule est désactivé, l'historique est conservé
    public function supprimer($id) {
        Auth::exiger(['gestionnaire', 'admin']);
        $vehiculeModel = new VehiculeModel(Flight::db());
        $vehicule = $vehiculeModel->getVehiculeById($id);
        if (!$vehicule) {
            Flight::notFound();
            return;
        }
        if ($vehiculeModel->aReservationsAVenir($id) > 0) {
            Flight::redirect('/vehicules/' . $id . '?erreur=Annulez d\'abord les réservations à venir');
            return;
        }
        $vehiculeModel->desactiver($id);
        Flight::redirect('/vehicules?msg=Véhicule supprimé');
    }

    // Confirmation de la suppression définitive (admin)
    public function confirmerSuppressionDefinitive($id) {
        Auth::exiger(['admin']);
        $vehiculeModel = new VehiculeModel(Flight::db());
        $vehicule = $vehiculeModel->getVehiculeById($id);
        if (!$vehicule) {
            Flight::notFound();
            return;
        }
        $this->afficherConfirmation($vehicule, true);
    }

    // Suppression définitive : refusée s'il reste des réservations (historique)
    public function supprimerDefinitivement($id) {
        Auth::exiger(['admin']);
        $vehiculeModel = new VehiculeModel(Flight::db());
        $vehicule = $vehiculeModel->getVehiculeById($id);
        if (!$vehicule) {
            Flight::notFound();
            return;
        }
        if ($vehiculeModel->compterReservations($id) > 0) {
            Flight::redirect('/vehicules/' . $id . '?erreur=Suppression impossible : des réservations existent');
            return;
        }
        $vehiculeModel->supprimerDefinitivement($id);
        Flight::redirect('/vehicules?msg=Véhicule supprimé définitivement');
    }

    private function afficherConfirmation($vehicule, $definitive) {
        $vehiculeModel = new VehiculeModel(Flight::db());
        $id = $vehicule['id_vehicule'];
        Flight::render('Modal', [
            'page'           => 'ConfirmerSuppression',
            'definitive'     => $definitive,
            'action'         => '/vehicules/' . $id . ($definitive ? '/supprimer-definitif' : '/supprimer'),
            'vehicule'       => $vehicule,
            'nbReservations' => $vehiculeModel->compterReservations($id),
            'nbAVenir'       => $vehiculeModel->aReservationsAVenir($id),
            'filAriane'      => [
                ['label' => 'Véhicules', 'url' => '/vehicules'],
                ['label' => $vehicule['immatriculation'], 'url' => '/vehicules/' . $id],
                ['label' => $definitive ? 'Supprimer définitivement' : 'Supprimer'],
            ],
        ]);
    }

    private function afficherFormulaire($vehicule, $saisie, $erreurs) {
        $typeModel = new TypeVehiculeModel(Flight::db());
        Flight::render('Modal', [
            'page'     => 'VehiculeForm',
            'vehicule' => $vehicule,
            'saisie'   => $saisie,
            'erreurs'  => $erreurs,
            'types'    => $typeModel->getAllTypes(),
            'filAriane' => $vehicule
                ? [
                    ['label' => 'Véhicules', 'url' => '/vehicules'],
                    ['label' => $vehicule['immatriculation'], 'url' => '/vehicules/' . $vehicule['id_vehicule']],
                    ['label' => 'Modifier'],
                ]
                : [
                    ['label' => 'Véhicules', 'url' => '/vehicules'],
                    ['label' => 'Ajouter'],
                ],
        ]);
    }
}
