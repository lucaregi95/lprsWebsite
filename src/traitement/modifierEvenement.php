<?php

require_once "../../bdd/bdd.php";
require_once "../model/Evenement.php";
require_once "../repository/EvenementRepository.php";

if (isset($_POST['titre'], $_POST['description'], $_POST['lieu'], $_POST['nbr_places'], $_POST['lat'], $_POST['lng'], $_POST['type_evenement'],$_POST['elements_requis'])
    && $_POST['lat'] !== '' && $_POST['lng'] !== '') {
    $idEvenement = $_POST['id_evenement'];
    $titre       = $_POST['titre'];
    $description = $_POST['description'];
    $lieu        = $_POST['lieu'];
    $nbr_places  = (int) $_POST['nbr_places'];
    $lat         = (float) $_POST['lat'];
    $lng         = (float) $_POST['lng'];
    $date_evenement = $_POST['date_evenement'];
    $typeEvent   =  $_POST['type_evenement'];
    $elementRequis = $_POST['element_requis'];

    if ($titre !== '' && $nbr_places > 0) {
        $evenement  = new Evenement($idEvenement, $titre, $description, $lieu, $nbr_places,$date_evenement, $lat, $lng,$typeEvent,$elementRequis);
        $repository = new EvenementRepository();
        $repository->modifierEvenement($evenement);
    }
}

header("Location: ../../public/evenement.php");
exit;