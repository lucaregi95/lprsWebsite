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

if (isset($_POST['titre'], $_POST['description'], $_POST['lieu'], $_POST['nbr_places'], $_POST['lat'], $_POST['lng'],$_POST['date_evenement'],$_POST['elements_requis']) && $_POST['lat'] !== '' && $_POST['lng'] !== '' ) {

    $titre       = $_POST['titre'];
    $description = $_POST['description'];
    $lieu        = $_POST['lieu'];
    $nbr_places  = (int) $_POST['nbr_places'];   // les organisateurs ne prennent plus de place : plus de "+1"
    $lat         = (float) $_POST['lat'];
    $lng         = (float) $_POST['lng'];
    $date_evenement = $_POST['date_evenement'];
    $id_user     = (int) $_SESSION['id_utilisateur'];
    if (isset($_POST['type_evenement'])) {
        $typeEvent = $_POST['type_evenement'];
    }else{
        $typeEvent = null;
    }

    $elementRequis = $_POST['elements_requis'];

    if ($titre !== '' && $nbr_places > 0) {
        $evenement  = new Evenement(null, $titre, $description, $lieu, $nbr_places, $date_evenement, $lat, $lng,$typeEvent, $elementRequis);
        $repository = new EvenementRepository();

        $idEvenement =$repository->ajouterEvenement($evenement);

        $repo= new ParticipeRepository();
        $part= new Participe(1,$id_user,$idEvenement);
        $repo->ajouterParticipe($part);

        // Co-organisateurs choisis dans le formulaire (professeur, alumni, partenaire).
        // Chacun est enregistré comme le créateur : est_orga = 1 (organisateur).
        $organisateurs = [$id_user];   // ids déjà enregistrés, pour ne jamais ajouter deux fois la même personne
        foreach (['ref_professeur', 'ref_alumni', 'ref_partenaire'] as $champ) {
            $ref_coorganisateur = $_POST[$champ] ?? '';   // vide si le champ n'existe pas ou n'a pas été choisi

            if ($ref_coorganisateur !== '' && !in_array($ref_coorganisateur, $organisateurs)) {
                $coorganisateur = new Participe(1, $ref_coorganisateur, $idEvenement);
                $repo->ajouterParticipe($coorganisateur);
                $organisateurs[] = $ref_coorganisateur;
            }
        }
    }
}

header("Location: ../../public/evenement.php");
exit;