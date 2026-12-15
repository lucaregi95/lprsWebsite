<?php
require_once __DIR__ . '/../model/Entreprise.php';
require_once __DIR__ . '/../repository/EntrepriseRepository.php';


function resoudreEntreprise(array $post, bool $obligatoire): array
{
    $choix = trim($post['ref_entreprise'] ?? '');
    $rep = new EntrepriseRepository();

    if ($choix === '') {
        return $obligatoire
            ? ['id' => null, 'erreur' => 'entreprise_manquante']
            : ['id' => null, 'erreur' => null];
    }

    if ($choix === 'nouvelle') {
        $nom     = trim($post['nom_entreprise'] ?? '');
        $adresse = trim($post['adresse_entreprise'] ?? '');
        $site    = trim($post['site_web_entreprise'] ?? '');

        if ($nom === '' || $adresse === '' || $site === '') {
            return ['id' => null, 'erreur' => 'entreprise_incomplete'];
        }

        // Ajoute https:// si l'utilisateur ne l'a pas mis
        if (!preg_match('#^https?://#i', $site)) {
            $site = 'https://' . $site;
        }
        if (!filter_var($site, FILTER_VALIDATE_URL)) {
            return ['id' => null, 'erreur' => 'site_invalide'];
        }

        // Contrôle anti-doublon sur le site web
        $existante = $rep->getEntrepriseParSiteWeb($site);
        if ($existante !== null) {
            return ['id' => $existante->getIdEntreprise(), 'erreur' => null];
        }

        $id = $rep->ajouterEntreprise(new Entreprise(null, $adresse, $nom, $site));
        return ['id' => $id, 'erreur' => null];
    }

    // Rattachement à une entreprise existante : on vérifie qu'elle existe
    foreach ($rep->getAllEntreprises() as $entreprise) {
        if ((string) $entreprise->getIdEntreprise() === $choix) {
            return ['id' => (int) $choix, 'erreur' => null];
        }
    }
    return ['id' => null, 'erreur' => 'entreprise_inconnue'];
}
