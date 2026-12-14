<?php
session_start();

require_once "../../bdd/bdd.php";
require_once "../model/OffreUtilisateur.php";
require_once "../repository/OffreUtilisateurRepository.php";
require_once "../repository/OffreRepository.php";
require_once "../repository/UtilisateurRepository.php";
require_once "../service/MailService.php";

// Il faut être connecté pour postuler
if (!isset($_SESSION['id_utilisateur'])) {
    header('Location: ../../public/connexion.php');
    exit();
}

if (isset($_POST['ref_offre'], $_POST['motivation']) && trim($_POST['motivation']) !== '') {

    $idOffre = $_POST['ref_offre'];
    $idUser  = $_SESSION['id_utilisateur'];

    // 1 = a postulé (2 = celui qui gère l'offre)
    $repo = new OffreUtilisateurRepository();
    $oU = new OffreUtilisateur($idOffre, $idUser, 1, trim($_POST['motivation']));
    $repo->ajouterOffreUtilisateur($oU);

    // Mail au créateur de l'offre
    $idAuteur = $repo->getAuteurOffre($idOffre);
    if ($idAuteur != null) {
        $auteur = (new UtilisateurRepository())->getUtilisateur($idAuteur);
        $offre  = (new OffreRepository())->getOffre($idOffre);

        $candidat = htmlspecialchars($_SESSION['prenom'] . " " . $_SESSION['nom']);
        $titre    = htmlspecialchars($offre->getTitre());

        MailService::envoyer(
            $auteur['email'],
            "Nouvelle candidature pour votre offre : " . $offre->getTitre(),
            "<p>Bonjour " . htmlspecialchars($auteur['prenom']) . ",</p>
             <p><strong>$candidat</strong> vient de postuler à votre offre <strong>$titre</strong>.</p>
             <p>Connectez-vous sur le site LPRS pour consulter sa candidature.</p>"
        );
    }
}

header('Location: ../../public/offre.php');
exit();
