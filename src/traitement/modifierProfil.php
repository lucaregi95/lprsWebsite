<?php
session_start();

require_once "../../bdd/bdd.php";
require_once "../../src/repository/UtilisateurRepository.php";
require_once "../../src/model/Utilisateur.php";

require_once "../../src/repository/EtudiantRepository.php";
require_once "../../src/model/Etudiant.php";

require_once "../../src/repository/AlumniRepository.php";
require_once "../../src/model/Alumni.php";

require_once "../../src/repository/ProfesseurRepository.php";
require_once "../../src/model/Professeur.php";

require_once "../../src/repository/PartenaireRepository.php";
require_once "../../src/model/Partenaire.php";

require_once "../../public/upload.php";

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: ../../public/connexion.php");
    exit;
}

if (!isset($_POST['prenom'])) {
    header("Location: ../../public/profil.php");
    exit;
}

$id   = $_SESSION['id_utilisateur'];
$role = $_SESSION['role'];

// Upload du CV (étudiant et alumni), avant toute modification en base
$nouveauCv = null;
if ($role == 'etudiant' || $role == 'alumni') {
    try {
        $nouveauCv = uploadCv('cv', DOSSIER_CV);
    } catch (RuntimeException $e) {
        header("Location: ../../public/profil.php?erreur=" . $e->getMessage());
        exit;
    }
}

switch ($role) {
    case 'etudiant':
        $utilisateurRepo = new EtudiantRepository();
        $etudiant = $utilisateurRepo->getEtudiant($id);
        $ancienCv = $etudiant->getCv();

        $etudiant->setNom($_POST['nom']);
        $etudiant->setPrenom($_POST['prenom']);
        $etudiant->setEmail($_POST['email']);
        if ($nouveauCv !== null) {
            $etudiant->setCv($nouveauCv);
        }
        $utilisateurRepo->modifierEtudiant($etudiant);
        $_SESSION["prenom"] = $_POST['prenom'];
        $_SESSION["nom"] = $_POST['nom'];
        break;

    case 'alumni':
        $alumniRepo = new AlumniRepository();
        $alumni = $alumniRepo->getAlumni($id);
        $ancienCv = $alumni->getCv();

        $alumni->setNom($_POST['nom']);
        $alumni->setPrenom($_POST['prenom']);
        $alumni->setEmail($_POST['email']);
        $alumni->setPosteOccupe($_POST['poste_occupe'] ?? $alumni->getPosteOccupe());
        if ($nouveauCv !== null) {
            $alumni->setCv($nouveauCv);
        }
        $alumniRepo->modifierAlumni($alumni);
        $_SESSION["prenom"] = $_POST['prenom'];
        $_SESSION["nom"] = $_POST['nom'];
        break;

    case 'professeur':
        $professeurRepo = new ProfesseurRepository();
        $professeur = $professeurRepo->getProfesseur($id);
        $professeur->setNom($_POST['nom']);
        $professeur->setPrenom($_POST['prenom']);
        $professeur->setSpecialite($_POST['specialite']);
        $professeurRepo->modifierProfesseur($professeur);
        $_SESSION["prenom"] = $_POST['prenom'];
        $_SESSION["nom"] = $_POST['nom'];
        break;

    case 'partenaire':
        $partenaireRepo = new PartenaireRepository();
        $partenaire = $partenaireRepo->getPartenaire($id);
        $partenaire->setNom($_POST['nom']);
        $partenaire->setPrenom($_POST['prenom']);
        $partenaire->setPosteOccupe($_POST['poste_occupe']);
        $partenaire->setMotifInscription($_POST['motif_inscription']);
        $partenaireRepo->modifierPartenaire($partenaire);
        $_SESSION["prenom"] = $_POST['prenom'];
        $_SESSION["nom"] = $_POST['nom'];
        break;
}

// Suppression de l'ancien CV une fois le nouveau enregistré en base
if ($nouveauCv !== null && !empty($ancienCv)) {
    @unlink(DOSSIER_CV . $ancienCv);
}

header("Location: ../../public/profil.php?succes=modifier");
exit;