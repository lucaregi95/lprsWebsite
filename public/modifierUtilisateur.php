<?php
session_start();

require_once "../bdd/bdd.php";
require_once "../src/repository/UtilisateurRepository.php";
require_once "../src/model/Utilisateur.php";

require_once "../src/repository/EtudiantRepository.php";
require_once "../src/model/Etudiant.php";

require_once "../src/repository/AlumniRepository.php";
require_once "../src/model/Alumni.php";

require_once "../src/repository/ProfesseurRepository.php";
require_once "../src/model/Professeur.php";

require_once "../src/repository/PartenaireRepository.php";
require_once "../src/model/Partenaire.php";

$provenance=$_POST["source"];

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: connexion.php");
    exit;
}




switch ($_POST["role"]) {
    case 'etudiant':
        $utilisateurRepo = new EtudiantRepository();
        $etudiant = $utilisateurRepo->getEtudiant($_POST['id_utilisateur']);
        $etudiant->setNom($_POST['nom']);
        $etudiant->setPrenom($_POST['prenom']);
        $etudiant->setEmail($_POST['email']);
        $utilisateurRepo->modifierEtudiant($etudiant);
        break;

    case 'alumni':
        $alumniRepo = new AlumniRepository();
        $alumni = $alumniRepo->getAlumni($_POST['id_utilisateur']);
        $alumni->setNom($_POST['nom']);
        $alumni->setPrenom($_POST['prenom']);
        $alumni->setEmail($_POST['email']);
        $alumni->setPosteOccupe($_POST['poste_occupe']);
        $alumniRepo->modifierAlumni($alumni);
        break;

    case 'professeur':
        $professeurRepo = new ProfesseurRepository();

        $professeur = $professeurRepo->getProfesseur($_POST['id_utilisateur']);
        $professeur->setNom($_POST['nom']);
        $professeur->setPrenom($_POST['prenom']);
        $professeur->setSpecialite($_POST['specialite']);
        $professeurRepo->modifierProfesseur($professeur);
        break;
    case 'partenaire':
        $partenaireRepo = new PartenaireRepository();

        $partenaire = $partenaireRepo->getPartenaire($_POST['id_utilisateur']);
        $partenaire->setNom($_POST['nom']);
        $partenaire->setPrenom($_POST['prenom']);
        $partenaire->setPosteOccupe($_POST['poste_occupe']);
        $partenaire->setMotifInscription($_POST['motif_inscription']);
        $partenaireRepo->modifierPartenaire($partenaire);
        break;
}


if(isset($provenance)){
    header("Location: ../public/".$provenance);
    exit();
}else{
    header("Location: accueil.php");
    exit();
}


