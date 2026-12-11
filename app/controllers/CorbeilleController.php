<?php
namespace app\controllers;

use app\models\AuditModel;
use app\models\UtilisateurModel;
use app\models\VehiculeModel;
use app\utils\Auth;
use Flight;

// Corbeille : éléments dont deleted_at n'est pas vide
class CorbeilleController {

    public function afficher() {
        Auth::exiger(['gestionnaire', 'admin']);
        $vehiculeModel = new VehiculeModel(Flight::db());
        $userModel = new UtilisateurModel(Flight::db());

        Flight::render('Modal', [
            'page'         => 'Corbeille',
            'vehicules'    => $vehiculeModel->getVehiculesSupprimes(),
            'utilisateurs' => $userModel->getUtilisateursSupprimes(),
            'filAriane'    => [['label' => 'Administration'], ['label' => 'Corbeille']],
        ]);
    }

    public function restaurerVehicule($id) {
        $acteur = Auth::exiger(['gestionnaire', 'admin']);
        $vehiculeModel = new VehiculeModel(Flight::db());
        $vehicule = $vehiculeModel->getVehiculeInclusSupprime($id);
        if (!$vehicule || empty($vehicule['deleted_at'])) {
            Flight::notFound();
            return;
        }

        // Les réservations et l'historique n'ont pas été supprimés : rien d'autre à restaurer
        $vehiculeModel->restaurer($id);

        $auditModel = new AuditModel(Flight::db());
        $auditModel->enregistrer(
            $acteur['id_utilisateur'],
            'restauration_vehicule',
            $vehicule['immatriculation'],
            $vehicule['marque'] . ' ' . $vehicule['modele'],
            Flight::request()->ip
        );

        Flight::redirect('/corbeille?msg=Véhicule restauré');
    }

    public function supprimerVehicule($id) {
        $acteur = Auth::exiger(['admin']);
        $vehiculeModel = new VehiculeModel(Flight::db());
        $vehicule = $vehiculeModel->getVehiculeInclusSupprime($id);
        if (!$vehicule || empty($vehicule['deleted_at'])) {
            Flight::notFound();
            return;
        }
        if ($vehiculeModel->compterReservations($id) > 0) {
            Flight::redirect('/corbeille?erreur=Suppression impossible : des réservations sont liées à ce véhicule');
            return;
        }

        $vehiculeModel->supprimerDefinitivement($id);

        $auditModel = new AuditModel(Flight::db());
        $auditModel->enregistrer(
            $acteur['id_utilisateur'],
            'suppression_definitive_vehicule',
            $vehicule['immatriculation'],
            $vehicule['marque'] . ' ' . $vehicule['modele'],
            Flight::request()->ip
        );

        Flight::redirect('/corbeille?msg=Véhicule supprimé définitivement');
    }

    public function restaurerUtilisateur($id) {
        $acteur = Auth::exiger(['gestionnaire', 'admin']);
        $userModel = new UtilisateurModel(Flight::db());
        $cible = $userModel->findByIdInclusInactif($id);
        if (!$cible || empty($cible['deleted_at'])) {
            Flight::notFound();
            return;
        }

        // Ses réservations et son historique restent tels quels : on ne restaure que le compte
        $userModel->restaurer($id);

        $auditModel = new AuditModel(Flight::db());
        $auditModel->enregistrer(
            $acteur['id_utilisateur'],
            'reactivation_utilisateur',
            $cible['email'],
            $cible['prenom'] . ' ' . $cible['nom'],
            Flight::request()->ip
        );

        Flight::redirect('/corbeille?msg=Utilisateur restauré');
    }

    public function supprimerUtilisateur($id) {
        $acteur = Auth::exiger(['admin']);
        $userModel = new UtilisateurModel(Flight::db());
        $cible = $userModel->findByIdInclusInactif($id);
        if (!$cible || empty($cible['deleted_at'])) {
            Flight::notFound();
            return;
        }
        if ($userModel->aDesDonneesLiees($id)) {
            Flight::redirect('/corbeille?erreur=Suppression impossible : des réservations ou un historique sont liés à cet utilisateur');
            return;
        }

        $userModel->supprimerDefinitivement($id);

        $auditModel = new AuditModel(Flight::db());
        $auditModel->enregistrer(
            $acteur['id_utilisateur'],
            'suppression_definitive_utilisateur',
            $cible['email'],
            $cible['prenom'] . ' ' . $cible['nom'],
            Flight::request()->ip
        );

        Flight::redirect('/corbeille?msg=Utilisateur supprimé définitivement');
    }
}
