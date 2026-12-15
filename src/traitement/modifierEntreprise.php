<?php
session_start();

require_once __DIR__ . "/../../bdd/bdd.php";
require_once __DIR__ . "/../model/Entreprise.php";
require_once __DIR__ . "/../repository/EntrepriseRepository.php";

function retour(string $type, string $message)
{
    $_SESSION['flash_entreprise'] = ['type' => $type, 'message' => $message];
    header('Location: ../../public/entreprise.php');   // adapte le chemin si ton site n'est pas à la racine
    exit;
}

if (!isset($_SESSION['id_utilisateur']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../public/accueil.php');
    exit;
}

$idUser = (int) $_SESSION['id_utilisateur'];
$bdd    = (new Bdd())->getConnexionBdd();

// A ADAPTER : même lien utilisateur -> entreprise que dans entreprise.php
$req = $bdd->prepare("SELECT ref_entreprise FROM partenaire WHERE ref_utilisateur = :id");
$req->execute([':id' => $idUser]);
$monIdEntreprise = $req->fetchColumn();

$idEntreprise = isset($_POST['id_entreprise']) && ctype_digit($_POST['id_entreprise'])
    ? (int) $_POST['id_entreprise'] : null;

// Seul un membre de l'entreprise peut la modifier
if ($idEntreprise === null || $monIdEntreprise === false || (int) $monIdEntreprise !== $idEntreprise) {
    retour('erreur', "Vous n'avez pas le droit de modifier cette entreprise.");
}

$nom     = trim($_POST['nom_entreprise'] ?? '');
$adresse = trim($_POST['adresse'] ?? '');
$site    = trim($_POST['site_web'] ?? '');

if ($nom === '' || $adresse === '') {
    retour('erreur', "Le nom et l'adresse sont obligatoires.");
}
if (mb_strlen($nom) > 150 || mb_strlen($adresse) > 255 || mb_strlen($site) > 255) {
    retour('erreur', "Un des champs est trop long.");
}
if ($site !== '' && !filter_var(preg_match('#^https?://#i', $site) ? $site : 'https://' . $site, FILTER_VALIDATE_URL)) {
    retour('erreur', "L'adresse du site web n'est pas valide.");
}

$repo = new EntrepriseRepository();

// Anti-doublon : aucune AUTRE entreprise ne doit avoir ce site web
if ($site !== '') {
    $existante = $repo->getEntrepriseParSiteWeb($site);
    if ($existante !== null && (int) $existante->getIdEntreprise() !== $idEntreprise) {
        retour('erreur', "Une autre entreprise utilise déjà ce site web.");
    }
}

$repo->modifierEntreprise(new Entreprise($idEntreprise, $adresse, $nom, $site));

retour('ok', "Les informations de l'entreprise ont été mises à jour.");
