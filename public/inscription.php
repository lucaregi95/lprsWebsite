<?php
require_once "../bdd/bdd.php";
require_once "../src/model/Promotion.php";
require_once "../src/repository/PromotionRepository.php";
$repPromotion = new PromotionRepository();
$promotions = $repPromotion -> getAllPromotions();

require_once "../src/model/Entreprise.php";
require_once "../src/repository/EntrepriseRepository.php";
$repEntreprise = new EntrepriseRepository();
$entreprises = $repEntreprise -> getAllEntreprises();

require_once "../src/model/Formation.php";
require_once "../src/repository/FormationRepository.php";
$repFormation = new FormationRepository();
$formations = $repFormation -> getAllFormations();

$erreur="";
if(isset($_GET['erreur'])){
$messagesErreur = [
    'email'                 => "L'adresse email est déjà utilisée",
    'entreprise_manquante'  => "Un partenaire doit choisir ou créer une entreprise",
    'entreprise_incomplete' => "Pour créer une entreprise, renseigne son nom, son adresse et son site web",
    'site_invalide'         => "L'adresse du site web de l'entreprise n'est pas valide",
    'entreprise_inconnue'   => "L'entreprise choisie n'existe pas",
];
$erreur = $messagesErreur[$_GET['erreur']] ?? '';


}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width,initial-scale=1" name="viewport"/>
    <title>
        LPRS - Inscription
    </title>
    <style>
        .requis::after {
            content: " *";
            color: #e04e5c;
            font-weight: 700;
        }
    </style>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <link href="style/style.css" rel="stylesheet"/>

</head>
<body class="body_connexion">
<?php
// ===== Navbar (identique sur toutes les pages, seul le lien actif change) =====
$navConnecte      = isset($_SESSION['id_utilisateur']);
$navRole          = $_SESSION['role'] ?? '';
$navEstAdmin      = ($_SESSION['statut_validation'] ?? '') === 'admin';
$navEstGestion    = $navRole === 'gestionnaire';
$navEstProf       = $navRole === 'professeur';
$navPeutAdmin     = $navEstAdmin || $navEstGestion;
$navVoitEtudiants = $navEstProf || $navPeutAdmin;
$navLibelleRole = [
    'etudiant'     => 'Étudiant',
    'alumni'       => 'Alumni',
    'partenaire'   => 'Entreprise',
    'professeur'   => 'Professeur',
    'gestionnaire' => 'Gestionnaire',
][$navRole] ?? '';
if ($navEstAdmin) { $navLibelleRole = 'Administrateur'; }
?>
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="brand" href="accueil.php">
            <img class="logo" src="img/logo.png" alt="LPRS">
        </a>
        <button class="navbar-toggler" type="button" data-bs-target="#navLprs" data-bs-toggle="collapse" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navLprs">
            <ul class="navbar-nav ms-4 me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="accueil.php">Accueil</a>
                </li>

                <?php if ($navConnecte) { ?>
                    <li class="nav-item">
                        <a class="nav-link" href="evenement.php">Évènements</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="offre.php">Offres</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="forum.php">Forum</a>
                    </li>

                    <?php if ($navVoitEtudiants) { ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Annuaires</a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="annuaireAlumni.php">Alumnis</a></li>
                                <li><a class="dropdown-item" href="annuaireEtudiants.php">Étudiants</a></li>
                            </ul>
                        </li>
                    <?php } else { ?>
                        <li class="nav-item">
                            <a class="nav-link" href="annuaireAlumni.php">Annuaire</a>
                        </li>
                    <?php } ?>

                    <?php if ($navPeutAdmin) { ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Administration</a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="admin.php">Validation des comptes</a></li>
                                <li><a class="dropdown-item" href="gestionnaire.php">Gestionnaires</a></li>
                                <li><a class="dropdown-item" href="formation/tabFormation.php">Formations</a></li>
                                <?php if ($navEstAdmin) { ?>
                                    <li><a class="dropdown-item" href="admin_signalement.php">Signalements</a></li>
                                <?php } ?>
                            </ul>
                        </li>
                    <?php } ?>
                <?php } ?>
            </ul>

            <?php if ($navConnecte) { ?>
                <div class="dropdown">
                    <a class="text-decoration-none text-dark d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
                        <span class="avatar"><?= htmlspecialchars(mb_substr($_SESSION['prenom'] ?? '', 0, 1) . mb_substr($_SESSION['nom'] ?? '', 0, 1)) ?></span>
                        <span class="small">
                            <?= htmlspecialchars(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')) ?>
                            <?php if ($navLibelleRole !== '') { ?>
                                <span class="badge text-bg-light border ms-1"><?= $navLibelleRole ?></span>
                            <?php } ?>
                            <i class="bi bi-chevron-down"></i>
                        </span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profil.php"><i class="bi bi-person me-2"></i>Profil</a></li>
                        <li><a class="dropdown-item" href="mespost.php"><i class="bi bi-chat-square-text me-2"></i>Mes posts</a></li>
                        <?php if (!$navPeutAdmin) { ?>
                            <li><a class="dropdown-item" href="contact.php"><i class="bi bi-envelope me-2"></i>Contacter un gestionnaire</a></li>
                        <?php } ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="deconnexion.php"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</a></li>
                    </ul>
                </div>
            <?php } else { ?>
                <div class="d-flex gap-2">
                    <a class="nav-link active" href="inscription.php">Inscription</a>
                    <a class="nav-link" href="connexion.php">Connexion</a>
                </div>
            <?php } ?>
        </div>
    </div>
</nav>
<main class="container mt-5">
    <div class="auth-wrapper">
        <div class="auth">
            <div class="p-4 p-lg-5">
                <div class="auth-form">

                    <h4 class="fw-bold text-center">Inscription</h4>
                    <p class="muted small-t text-center">Renseigne tes informations.</p>

                    <form method="POST" action="inscription2.php" autocomplete="off" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label small-t requis">
                                Prénom
                            </label>
                            <input class="form-control form-control-sm" type="text" value="" name="prenom" id="prenom" required autocomplete="off"/>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small-t requis">
                                Nom
                            </label>
                            <input class="form-control form-control-sm" type="text" value="" name="nom" id="nom" autocomplete="off" required/>
                        </div>
                        <div class="mb-3">
                            <label class="form-label requis small-t">
                                Adresse e-mail
                            </label>
                            <input class="form-control form-control-sm" type="email" value="" name="email" id="email" autocomplete="off" required/>
                        </div>
                        <div class="mb-3">
                            <label class="form-label requis small-t">
                                Mot de passe
                            </label>
                            <input class="form-control form-control-sm" type="password" value="" name="mdp" id="mdp" autocomplete="new-password" required/>
                        </div>
                        <div class="mb-3">
                            <label class="form-label requis small-t">
                                Je suis
                            </label>
                            <select class="form-select form-select-sm" id="type" name="type" required>
                                <option value="etudiant">
                                    Étudiant
                                </option>
                                <option value="alumni">
                                    Alumni
                                </option>
                                <option value="partenaire">
                                    Partenaire
                                </option>
                                <option value="professeur">
                                    Professeur
                                </option>
                            </select>
                        </div>
                        <div class="type-grp row g-3 mb-3" data-type="etudiant" hidden="">
                            <div class="col-md-6">
                                <label class="form-label requis small-t">
                                    Formation
                                </label>
                                <select class="form-select form-select-sm" name="ref_formation" id="ref_formation" required>
                                    <?php foreach ($formations as $formation) {?>
                                        <option value="<?=$formation->getIdFormation()?>">
                                            <?=$formation->getNomFormation()?>
                                        </option>
                                    <?php }?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small-t">
                                    Promotion
                                </label>
                                <select class="form-select requis form-select-sm" name="ref_promotion" id="ref_promotion" required>
                                    <?php foreach ($promotions as $promotion) {?>
                                        <option value="<?=$promotion->getIdPromotion()?>">
                                            <?=$promotion->getAnnee()?>
                                        </option>
                                    <?php }?>

                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small-t">
                                    CV
                                </label>
                                <input class="form-control form-control-sm" type="file" name="cv" id="cv_etudiant" accept=".pdf,application/pdf"/>
                            </div>
                        </div>
                        <div class="type-grp row g-3 mb-3" data-type="alumni" hidden="">
                            <div class="col-md-6">
                                <label class="form-label small-t">
                                    Poste occupé
                                </label>
                                <input class="form-control form-control-sm" type="text" value="" name="poste_occupe" id="poste_occupe" placeholder="Laisser vide si vous n'êtes pas liés à une entreprise"/>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label requis small-t">
                                    Promotion
                                </label>
                                <select class="form-select form-select-sm" name="ref_promotion" id="ref_promotion" required>
                                    <?php foreach ($promotions as $promotion) {?>
                                        <option value="<?=$promotion->getIdPromotion()?>">
                                            <?=$promotion->getAnnee()?>
                                        </option>
                                    <?php }?>

                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label small-t">
                                    CV
                                </label>
                                <input class="form-control form-control-sm" type="file" name="cv" id="cv_alumni" accept=".pdf,application/pdf"/>
                            </div>
                        </div>
                        <div class="type-grp row g-3 mb-3" data-type="partenaire" hidden="">
                            <div class="col-md-6">
                                <label class="form-label small-t requis">
                                    Poste occupé
                                </label>
                                <input class="form-control form-control-sm" type="text" value="" name="poste_occupe" id="poste_occupe" required/>
                            </div>
                            <div class="col-12">
                                <label class="form-label small-t requis">
                                    Motif d'inscription
                                </label>
                                <input class="form-control form-control-sm" type="text" value="" name="motif_inscription" id="motif_inscription" required/>
                            </div>
                        </div>
                        <div class="type-grp row g-3 mb-3" data-type="alumni partenaire" hidden="">
                            <div class="col-12">
                                <label class="form-label small-t" for="ref_entreprise">
                                    Entreprise
                                </label>
                                <select class="form-select form-select-sm" name="ref_entreprise" id="ref_entreprise">
                                    <option value="" id="opt-aucune">Aucune entreprise</option>
                                    <?php foreach ($entreprises as $entreprise) {?>
                                        <option value="<?=$entreprise->getIdEntreprise()?>">
                                            <?=htmlspecialchars($entreprise->getNomEntreprise())?>
                                        </option>
                                    <?php }?>
                                    <option value="nouvelle">+ Mon entreprise n'est pas dans la liste</option>
                                </select>
                            </div>
                            <div class="col-12" id="bloc-nouvelle-entreprise" hidden>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small-t" for="nom_entreprise">Nom de l'entreprise</label>
                                        <input class="form-control form-control-sm" type="text" name="nom_entreprise" id="nom_entreprise"/>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small-t" for="site_web_entreprise">Site web</label>
                                        <input class="form-control form-control-sm" type="text" name="site_web_entreprise" id="site_web_entreprise" placeholder="ex. www.monentreprise.fr"/>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small-t" for="adresse_entreprise">Adresse</label>
                                        <input class="form-control form-control-sm" type="text" name="adresse_entreprise" id="adresse_entreprise"/>
                                    </div>
                                    <p class="muted small-t mb-0">
                                        Si une entreprise avec ce site web existe déjà, tu y seras rattaché automatiquement.
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="type-grp row g-3 mb-3" data-type="professeur" hidden="">
                            <div class="col-md-6">
                                <label class="form-label requis small-t">
                                    Spécialité
                                </label>
                                <input class="form-control form-control-sm" type="text" value="" name="specialite" id="specialite" required/>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label requis small-t">
                                    Formation(s) enseignée(s)
                                </label>
                                <select id="formations" name="formations[]" multiple placeholder="ex. BTS SIO" required>
                                    <?php foreach ($formations as $formation) {?>
                                        <option value="<?=$formation->getIdFormation()?>">
                                            <?=$formation->getNomFormation()?>
                                        </option>
                                    <?php }?>
                                </select>
                            </div>
                        </div>
                        <input type="hidden" name="date_inscription" id="date_inscription" value="<?=date("Y-m-d")?>"/>
                        <input type="hidden" name="statut_validation" id="statut_validation" value="en attente"/>
                        <p class="muted small-t">
                            Ton compte sera vérifié (statut : en attente) avant validation.
                        </p>
                        <div class="form-check small-t mb-3">
                            <input class="form-check-input" type="checkbox" required/>
                            J'accepte les <a href="condition_utilisation.html">conditions d’utilisation</a>

                        </div>
                        <h6 class="text-danger"><?=$erreur?></h6>
                        <button class="btn btn-primary w-100" type="submit">
                            Créer mon compte
                        </button>
                    </form>

                    <p class="small-t text-center mt-3 mb-0">
                        Déjà inscrit ?
                        <a href="connexion.php">Connexion</a>
                    </p>

                </div>
            </div>
        </div>
    </div>
</main>
<footer>
    <div class="container d-flex flex-wrap justify-content-between">
        <b class="text-dark">
            LPRS
        </b>
        <div>
            <a href="#">
                Aide
            </a>
            <a href="#">
                Règles de la communauté
            </a>
            <a href="#">
                Mentions légales
            </a>
            <a href="#">
                Confidentialité
            </a>
        </div>
    </div>
    <div class="container mt-2">
        © 2026 LPRS. Tous droits réservés.
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
    const tsFormations = new TomSelect('#formations', {
        plugins: ['remove_button'],
        maxOptions: null,
        hidePlaceholder: true
    });
</script>
<script>
    const selectType       = document.getElementById("type");
    const selectEntreprise = document.getElementById("ref_entreprise");
    const blocNouvelle     = document.getElementById("bloc-nouvelle-entreprise");
    const optAucune        = document.getElementById("opt-aucune");

    // Affiche les champs du profil choisi et DÉSACTIVE ceux des autres profils :
    // un champ désactivé n'est pas envoyé, ce qui évite les doublons (ref_promotion, poste_occupe...)
    function majType() {
        const type = selectType.value;
        document.querySelectorAll(".type-grp").forEach(function (groupe) {
            const visible = groupe.dataset.type.split(" ").includes(type);
            groupe.hidden = !visible;
            groupe.querySelectorAll("input, select, textarea").forEach(function (champ) {
                champ.disabled = !visible;
            });
        });
        if (type === "professeur") { tsFormations.enable(); } else { tsFormations.disable(); }

        // Entreprise obligatoire pour un partenaire, facultative pour un alumni
        const partenaire = (type === "partenaire");
        selectEntreprise.required = partenaire;
        optAucune.textContent = partenaire ? "Choisir une entreprise" : "Aucune entreprise";
        majEntreprise();
    }

    // Affiche le mini-formulaire de création quand on choisit "nouvelle"
    function majEntreprise() {
        const nouvelle = (selectEntreprise.value === "nouvelle") && !selectEntreprise.disabled;
        blocNouvelle.hidden = !nouvelle;
        blocNouvelle.querySelectorAll("input").forEach(function (champ) {
            champ.disabled = !nouvelle;
            champ.required = nouvelle;
        });
    }

    selectType.addEventListener("change", majType);
    selectEntreprise.addEventListener("change", majEntreprise);
    majType();
</script>
</body>
</html>