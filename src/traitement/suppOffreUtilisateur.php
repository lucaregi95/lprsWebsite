<?php
session_start();

require_once "../../bdd/bdd.php";
require_once "../repository/OffreUtilisateurRepository.php";
require_once "../repository/OffreRepository.php";
require_once "../repository/UtilisateurRepository.php";
require_once "../service/MailService.php";

// Il faut être connecté
if (!isset($_SESSION['id_utilisateur'])) {
    header('Location: ../../public/connexion.php');
    exit();
}

if (isset($_POST['ref_offre'])) {
    $idOffre = $_POST['ref_offre'];
    $repo = new OffreUtilisateurRepository();

    if (isset($_POST['ref_utilisateur'])) {
        // Cas 1 : l'auteur de l'offre refuse une candidature
        // (on vérifie que c'est bien lui l'auteur)
        if ($repo->getAuteurOffre($idOffre) == $_SESSION['id_utilisateur']) {
            $repo->supprimerOffreUtilisateur($idOffre, $_POST['ref_utilisateur']);

            // Mail automatique au candidat
            $candidat = (new UtilisateurRepository())->getUtilisateur($_POST['ref_utilisateur']);
            $offre    = (new OffreRepository())->getOffre($idOffre);

            MailService::envoyer(
                $candidat['email'],
                "Votre candidature : " . $offre->getTitre(),
                "<p>Bonjour " . htmlspecialchars($candidat['prenom']) . ",</p>
                 <p>Nous vous remercions pour votre candidature à l'offre <strong>" . htmlspecialchars($offre->getTitre()) . "</strong>.</p>
                 <p>Malheureusement, elle n'a pas été retenue.</p>"
            );
        }
    } else {
        // Cas 2 : l'utilisateur retire sa propre candidature
        $repo->supprimerOffreUtilisateur($idOffre, $_SESSION['id_utilisateur']);
    }
}

header('Location: ../../public/offre.php');
exit();
