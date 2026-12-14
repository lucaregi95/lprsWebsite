<?php
session_start();
require_once "../../bdd/bdd.php";
require_once "../model/Evenement.php";
require_once "../repository/EvenementRepository.php";

require_once "../model/Participe.php";
require_once "../repository/ParticipeRepository.php";

if (empty($_SESSION['id_utilisateur'])) {
    header("Location: ../../public/evenement.php");
    exit;
}

if (isset($_POST['titre'], $_POST['description'], $_POST['lieu'], $_POST['nbr_places'], $_POST['lat'], $_POST['lng'],$_POST['date_evenement']) && $_POST['lat'] !== '' && $_POST['lng'] !== '') {

    $titre       = $_POST['titre'];
    $description = $_POST['description'];
    $lieu        = $_POST['lieu'];
    $nbr_places  = (int) $_POST['nbr_places']+1;
    $lat         = (float) $_POST['lat'];
    $lng         = (float) $_POST['lng'];
    $date_evenement = $_POST['date_evenement'];
    $id_user     = (int) $_SESSION['id_utilisateur'];
    $ref_professeur = $_POST['ref_professeur'];

    if ($titre !== '' && $nbr_places > 0) {
        $evenement  = new Evenement(null, $titre, $description, $lieu, $nbr_places, $date_evenement, $lat, $lng);
        $repository = new EvenementRepository();
        $idEvenement =$repository->ajouterEvenement($evenement);

        $repo= new ParticipeRepository();
        $part= new Participe(1,$id_user,$idEvenement);
        $repo->ajouterParticipe($part);

        if(!($ref_professeur = null)){

            $prof= new Participe(1,$ref_professeur,$idEvenement);
            $repo->ajouterParticipe($part);
        }
        if( !($ref_alumni= null)){

            $almn= new Participe(1,$ref_alumni,$idEvenement);
            $repo->ajouterParticipe($part);
        }
        if( !($ref_partenaire= null)){

            $parten= new Participe(1,$ref_partenaire,$idEvenement);
            $repo->ajouterParticipe($part);
        }
    }
}

header("Location: ../../public/evenement.php");
exit;