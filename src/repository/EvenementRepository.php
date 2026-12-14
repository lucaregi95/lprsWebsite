<?php
require_once __DIR__ . "/../../bdd/bdd.php";

class EvenementRepository{

    private $connexionBdd;
    public function __construct()
    {
        $this->connexionBdd = (new Bdd())->getConnexionBdd();
    }

    public function getEvenement($id_evenement){
        $sql = "SELECT * FROM evenement WHERE id_evenement = :id_evenement ";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':id_evenement', $id_evenement);
        $req->execute();
        $result = $req->fetch();
        $evenement = new Evenement($result['id_evenement'],$result['titre'],$result['description'],$result['lieu'],$result['nbr_places'],$result['date_evenement'], $result['lat'],$result['lng'], $result['type_evenement'], $result['elements_requis']);
        return $evenement;

    }

    public function getAllEvenements(){
        $sql = "SELECT * FROM evenement";
        $req = $this->connexionBdd->prepare($sql);
        $req->execute();
        $result = $req->fetchAll();
        $tabEvenement = array();
        foreach($result as $results){
            $evenement = new Evenement($results['id_evenement'],$results['titre'],$results['description'],$results['lieu'],$results['nbr_places'], $results['date_evenement'], $results['lat'],$results['lng'], $results['type_evenement'], $results['elements_requis']);
        $tabEvenement[] = $evenement;
        }
        return $tabEvenement;
    }

    public function getEvenementsByUtilisateur($id_utilisateur){
        $sql = "SELECT e.* FROM evenement e INNER JOIN participe p ON p.ref_evenement = e.id_evenement WHERE p.ref_utilisateur = :id_utilisateur ";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':id_utilisateur', $id_utilisateur);
        $req->execute();
        $result = $req->fetchAll();
        $tabEvenement = array();
        foreach($result as $results){
            $tabEvenement[] = new Evenement($results['id_evenement'],$results['titre'],$results['description'],$results['lieu'],$results['nbr_places'], $results['date_evenement'], $results['lat'],$results['lng'], $results['type_evenement'], $results['elements_requis']);
        }
        return $tabEvenement;
    }

    public function getEvenementOrganiseParUtilisateur($id_utilisateur, $id_evenement){
        $sql = "SELECT e.*
            FROM evenement e
            INNER JOIN participe p ON p.ref_evenement = e.id_evenement
            WHERE p.ref_utilisateur = :id_utilisateur
              AND p.est_orga = 1
              AND p.ref_evenement = :ref_evenement";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':id_utilisateur', $id_utilisateur);
        $req->bindValue(':ref_evenement', $id_evenement);
        $req->execute();
        $row = $req->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null; // l'utilisateur n'est pas organisateur de cet événement
        }

        return new Evenement($row['id_evenement'], $row['titre'], $row['description'], $row['lieu'], $row['nbr_places'], $row['date_evenement'], $row['lat'], $row['lng'], $row['type_evenement'], $row['elements_requis']);
    }

    public function ajouterEvenement(Evenement $evenement){
        $sql = "INSERT INTO evenement (type_evenement,titre,description,lieu,nbr_places,elements_requis,lat,lng, date_evenement) VALUES (:type_evenement,:titre,:description,:lieu,:nbr_places,:elements_requis,:lat,:lng, :date_evenement)";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':titre', $evenement->getTitre());
        $req->bindValue(':description', $evenement->getDescription());
        $req->bindValue(':lieu', $evenement->getLieu());
        $req->bindValue(':nbr_places', $evenement->getNbrPlaces());
        $req->bindValue(':lat', $evenement->getLat());
        $req->bindValue(':lng', $evenement->getLng());
        $req->bindValue(':type_evenement', $evenement->getTypeEvenement());
        $req->bindValue(':elements_requis', $evenement->getElementsRequis());
        $req->bindValue(':date_evenement', $evenement->getDateEvenement());
        $req -> execute();

        return (int) $this->connexionBdd->lastInsertId();
    }


    public function supprimerEvenement($id_evenement){
        $sql = "DELETE FROM evenement WHERE id_evenement = :id_evenement";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':id_evenement', $id_evenement);
        $req->execute();
    }

    public function modifierEvenement(Evenement $evenement){
        $sql = "UPDATE evenement SET titre=:titre,description=:description,lieu=:lieu,nbr_places=:nbr_places,date_evenement=:date_evenement, lat=:lat,lng=:lng, type_evenement=:type_evenement, elements_requis=:elements_requis WHERE id_evenement=:id_evenement";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':id_evenement', $evenement->getIdEvenement());
        $req->bindValue(':titre', $evenement->getTitre());
        $req->bindValue(':description', $evenement->getDescription());
        $req->bindValue(':lieu', $evenement->getLieu());
        $req->bindValue(':nbr_places', $evenement->getNbrPlaces());
        $req->bindValue(':date_evenement', $evenement->getDateEvenement());
        $req->bindValue(':lat', $evenement->getLat());
        $req->bindValue(':lng', $evenement->getLng());
        $req->bindValue(':type_evenement', $evenement->getTypeEvenement());
        $req->bindValue(':elements_requis', $evenement->getElementsRequis());

        $req -> execute();
    }

    public function getNbInscritsParEvenement(){
        $sql = "SELECT ref_evenement, COUNT(*) AS nb FROM participe WHERE est_orga = 0 GROUP BY ref_evenement";
        $req = $this->connexionBdd->prepare($sql);
        $req->execute();
        $tab = array();
        foreach($req->fetchAll() as $row){
            $tab[$row['ref_evenement']] = (int)$row['nb'];
        }
        return $tab;
    }




}