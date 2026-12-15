<?php
session_start();

if (!isset($_SESSION['id_utilisateur'])){
    header('Location: connexion.php');
    exit;
}
if($_SESSION['role']!="alumni" && $_SESSION['role']!="partenaire") {
    header('Location: accueil.php');
    exit;
}
require_once __DIR__ . "/../bdd/bdd.php";
require_once __DIR__ . "/../src/model/Entreprise.php";
require_once __DIR__ . "/../src/repository/EntrepriseRepository.php";

$idUser = (int) $_SESSION['id_utilisateur'];
$bdd    = (new Bdd())->getConnexionBdd();

/* ======================================================================
   A ADAPTER : le lien utilisateur -> entreprise.
   Ici on suppose une table `partenaire` avec les colonnes
   `ref_utilisateur` et `ref_entreprise`. Si ta structure est différente,
   ne modifie que ces deux fonctions.
   ====================================================================== */
function idEntrepriseDe(PDO $bdd, int $idUser)
{
    $req = $bdd->prepare("SELECT ref_entreprise FROM partenaire WHERE ref_utilisateur = :id");
    $req->execute([':id' => $idUser]);
    $id = $req->fetchColumn();
    return $id === false || $id === null ? null : (int) $id;
}

function membresEntreprise(PDO $bdd, int $idEntreprise)
{
    $req = $bdd->prepare(
        "SELECT u.id_utilisateur, u.nom, u.prenom, u.email
         FROM utilisateur AS u
         INNER JOIN partenaire AS p ON p.ref_utilisateur = u.id_utilisateur
         WHERE p.ref_entreprise = :id
         ORDER BY u.nom ASC"
    );
    $req->execute([':id' => $idEntreprise]);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}
/* ====================================================================== */

$estAdmin         = ($_SESSION['statut_validation'] ?? '') === 'admin';
$estGestionnaire  = ($_SESSION['role'] ?? '') === 'gestionnaire';
$peutVoirToutes   = $estAdmin || $estGestionnaire;

$monIdEntreprise = idEntrepriseDe($bdd, $idUser);

// Admin et gestionnaires peuvent consulter n'importe quelle entreprise via ?id=3
$idAffiche = $monIdEntreprise;
if ($peutVoirToutes && isset($_GET['id']) && ctype_digit($_GET['id'])) {
    $idAffiche = (int) $_GET['id'];
}

$entreprise = null;
$membres    = [];
if ($idAffiche !== null) {
    $repo       = new EntrepriseRepository();
    $entreprise = $repo->getEntreprise($idAffiche);
    if ($entreprise->getIdEntreprise() === null) {   // id inexistant
        $entreprise = null;
    } else {
        $membres = membresEntreprise($bdd, $idAffiche);
    }
}

// On ne peut modifier que sa propre entreprise
$peutModifier = ($entreprise !== null && $monIdEntreprise !== null && $monIdEntreprise === $idAffiche);

// Message de retour du traitement (succès ou erreur)
$flash = $_SESSION['flash_entreprise'] ?? null;
unset($_SESSION['flash_entreprise']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width,initial-scale=1" name="viewport"/>
    <title>LPRS - Entreprise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"/>
    <link href="style/style.css" rel="stylesheet"/>
</head>
<body>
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
                    <a class="nav-link" href="inscription.php">Inscription</a>
                    <a class="nav-link" href="connexion.php">Connexion</a>
                </div>
            <?php } ?>
        </div>
    </div>
</nav>

<header class="hero">
    <div class="container d-flex justify-content-between align-items-end">
        <div>
            <div class="eyebrow">LPRS · Entreprise</div>
            <h1>Entreprise</h1>
            <p>Consultez les informations de votre entreprise<?= $peutModifier ? ' et modifiez-les.' : '.' ?></p>
        </div>
        <?php if ($peutModifier): ?>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editModal">
                Modifier l'entreprise
            </button>
        <?php endif; ?>
    </div>
</header>

<main class="container mt-4">

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'ok' ? 'success' : 'danger' ?>" role="alert">
            <?= htmlspecialchars($flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if ($entreprise === null): ?>
        <div class="box text-center py-5">
            <i class="bi bi-building fs-1 muted"></i>
            <p class="muted mt-2 mb-0">
                <?= $peutVoirToutes && isset($_GET['id'])
                    ? "Cette entreprise n'existe pas."
                    : "Vous n'êtes rattaché à aucune entreprise pour le moment." ?>
            </p>
        </div>
    <?php else: ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="box">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="logo-sq"><i class="bi bi-building fs-4"></i></span>
                        <div class="min-w-0">
                            <div class="eyebrow">Fiche entreprise</div>
                            <h4 class="mb-0"><?= htmlspecialchars($entreprise->getNomEntreprise()) ?></h4>
                        </div>
                    </div>

                    <div class="info-grid mb-0">
                        <div class="info-item info-wide">
                            <i class="bi bi-geo-alt"></i>
                            <div>
                                <span class="info-label">Adresse</span>
                                <?= htmlspecialchars($entreprise->getAdresse()) ?>
                            </div>
                        </div>
                        <div class="info-item info-wide">
                            <i class="bi bi-globe"></i>
                            <div>
                                <span class="info-label">Site web</span>
                                <?php
                                $site = trim((string) $entreprise->getSiteWeb());
                                if ($site === '') {
                                    echo '<span class="muted">Non renseigné</span>';
                                } else {
                                    // On n'autorise que http(s) dans le lien
                                    $lien = preg_match('#^https?://#i', $site) ? $site : 'https://' . $site;
                                    ?>
                                    <a class="link-more" href="<?= htmlspecialchars($lien) ?>" target="_blank" rel="noopener noreferrer">
                                        <?= htmlspecialchars($site) ?>
                                    </a>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <aside class="col-lg-4">
                <div class="box">
                    <h6>Membres de l'entreprise</h6>
                    <span class="tag mb-3"><?= count($membres) ?> membre<?= count($membres) > 1 ? 's' : '' ?></span>

                    <?php if (empty($membres)): ?>
                        <p class="muted small mb-0">Aucun membre.</p>
                    <?php else: ?>
                        <?php foreach ($membres as $m): ?>
                            <div class="d-flex align-items-center gap-2 mt-2">
                                <span class="avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($m['prenom'], 0, 1) . mb_substr($m['nom'], 0, 1))) ?></span>
                                <div class="min-w-0">
                                    <div class="fw-semibold"><?= htmlspecialchars($m['prenom'] . ' ' . $m['nom']) ?></div>
                                    <div class="small-t text-truncate"><?= htmlspecialchars($m['email']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </aside>
        </div>

        <?php if ($peutModifier): ?>
            <!-- Modal : modification -->
            <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalTitre" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <div class="min-w-0">
                                <div class="eyebrow">Modifier l'entreprise</div>
                                <h5 class="modal-title" id="editModalTitre"><?= htmlspecialchars($entreprise->getNomEntreprise()) ?></h5>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                        </div>

                        <form method="POST" action="../src/traitement/modifierEntreprise.php">
                            <input type="hidden" name="id_entreprise" value="<?= (int) $entreprise->getIdEntreprise() ?>">

                            <div class="modal-body">
                                <p class="form-hint mb-3"><span style="color:#e04e5c">*</span> Champ obligatoire</p>

                                <div class="mb-3">
                                    <label class="form-label requis" for="edit-nom">Nom de l'entreprise</label>
                                    <input type="text" class="form-event" id="edit-nom" name="nom_entreprise" maxlength="150"
                                           value="<?= htmlspecialchars($entreprise->getNomEntreprise()) ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label requis" for="edit-adresse">Adresse</label>
                                    <input type="text" class="form-event" id="edit-adresse" name="adresse" maxlength="255"
                                           value="<?= htmlspecialchars($entreprise->getAdresse()) ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="edit-site">Site web</label>
                                    <input type="text" class="form-event" id="edit-site" name="site_web" maxlength="255"
                                           placeholder="exemple.com"
                                           value="<?= htmlspecialchars((string) $entreprise->getSiteWeb()) ?>">
                                </div>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                                <button type="submit" class="btn btn-success">Enregistrer</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</main>

<footer>
    <div class="container d-flex flex-wrap justify-content-between">
        <b class="text-dark">LPRS</b>
        <div>
            <a href="#">Aide</a>
            <a href="#">Règles de la communauté</a>
            <a href="#">Mentions légales</a>
            <a href="#">Confidentialité</a>
        </div>
    </div>
    <div class="container mt-2">© 2026 LPRS. Tous droits réservés.</div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

