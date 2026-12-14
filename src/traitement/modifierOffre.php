<?php
session_start();

require_once "../../bdd/bdd.php";
require_once "../model/Offre.php";
require_once "../repository/OffreRepository.php";
require_once "../repository/OffreUtilisateurRepository.php";

if(isset($_POST['titre']) && isset($_POST['description']) && isset($_POST['mission'])&& isset($_POST['salaire']) && isset($_POST['type_offre']) && isset($_POST['etat']) && isset($_POST['ref_entreprise']) ){
    $id_offre = (isset($_POST['id_offre'])) ? $_POST['id_offre'] : null;

    // Seul l'auteur de l'offre peut la modifier
    $auteur = (new OffreUtilisateurRepository())->getAuteurOffre($id_offre);
    if (!isset($_SESSION['id_utilisateur']) || $auteur != $_SESSION['id_utilisateur']) {
        header('Location: ../../public/offre.php');
        exit();
    }

    // Le salaire n'est pas obligatoire : 0 = non précisé
    $salaire = ($_POST['salaire'] === '') ? 0 : $_POST['salaire'];
    $profil  = isset($_POST['profil_cible']) ? $_POST['profil_cible'] : 'tous';



    $repo= new OffreRepository();
    $offre = new Offre($id_offre,$_POST['titre'],$_POST['description'],$_POST['mission'],$salaire, $_POST['type_offre'], $_POST['etat'],$_POST['ref_entreprise'], $profil );
    $repo ->modifierOffre($offre);

    header('Location: ../../public/offre.php');
    exit();
}

header('Location: ../../public/offre.php');
exit();
