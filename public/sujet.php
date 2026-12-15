<?php
session_start();
require_once '../bdd/bdd.php';

if (!isset($_SESSION['nom']) || !isset($_SESSION['prenom'])) {
    header("location:connexion.php?page=f");
    exit();
}

$bdd = new Bdd();
$connexionBdd = $bdd->getConnexionBdd();

$id_post = (int)($_GET['id'] ?? 0);
$ref_utilisateur = $_SESSION['id_utilisateur'];

$stmt = $connexionBdd->prepare("SELECT v.*, p.* FROM post AS p INNER JOIN v_utilisateurwithrole AS v ON p.ref_utilisateur = v.id_utilisateur WHERE p.id_post = :id");
$stmt->execute(["id" => $id_post]);
$sujet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sujet) {
    header("location:forum.php");
    exit();
}

if (isset($_POST['supprimer_sujet']) && ($_SESSION['statut_validation'] ?? '') === 'admin') {
    $sql4 = "DELETE FROM reponse WHERE ref_post = :id";
    $req = $connexionBdd->prepare($sql4);
    $req->execute(['id' => $id_post]);

    $sql3 = "DELETE FROM post WHERE id_post = :id";
    $req = $connexionBdd->prepare($sql3);
    $req->execute(['id' => $id_post]);

    header("location:forum.php?supprime=1");
    exit();
}
if (isset($_POST['supprimer_reponse'], $_POST['id_reponse'])) {
    if (($_SESSION['statut_validation'] ?? '') === 'admin') {
        $sql5 = "DELETE FROM reponse WHERE id_reponse = :id AND ref_post = :post";
        $req = $connexionBdd->prepare($sql5);
        $req->execute(['id' => $_POST['id_reponse'], 'post' => $id_post]);
    } else {
        $sql5 = "DELETE FROM reponse WHERE id_reponse = :id AND ref_post = :post AND ref_utilisateur = :utilisateur";
        $req = $connexionBdd->prepare($sql5);
        $req->execute(['id' => $_POST['id_reponse'], 'post' => $id_post, 'utilisateur' => $ref_utilisateur]);
    }
    header("Location: sujet.php?id=" . $id_post);
    exit();
}


if (isset($_POST['ref_signale'], $_POST['titre'], $_POST['contenu'])) {
    $lien = "sujet.php?id=" . $id_post;
    if (isset($_POST['ref_reponse'])) {
        $lien .= "#reponse-" . (int)$_POST['ref_reponse'];
    }

    $dejaSignale = $connexionBdd->prepare("SELECT COUNT(*) FROM signalement WHERE ref_signalant = :u AND lien = :lien");
    $dejaSignale->execute(['u' => $ref_utilisateur, 'lien' => $lien]);

    if ($dejaSignale->fetchColumn() > 0) {
        $resultat = "deja";
    } else {
        $query = $connexionBdd->prepare(
            "INSERT INTO signalement (ref_signalant, ref_signale, titre, contenu, date, lien)
             VALUES (:ref_signalant, :ref_signale, :titre, :contenu, NOW(), :lien)"
        );
        $query->execute([
            'ref_signalant' => $ref_utilisateur,
            'ref_signale'   => $_POST['ref_signale'],
            'titre'         => $_POST['titre'],
            'contenu'       => $_POST['contenu'],
            'lien'          => $lien
        ]);
        $resultat = "ok";
    }

    header("Location: sujet.php?id=" . $id_post . "&signal=" . $resultat);
    exit();
}

// Nouvelle réponse
if (isset($_POST['submit_btn']) && !empty(($_POST['contenu'] ?? ''))) {
    $query = $connexionBdd->prepare(
        "INSERT INTO reponse (contenu, datetime_reponse, ref_utilisateur, ref_post)
         VALUES (:contenu, NOW(), :ref_utilisateur, :ref_post)"
    );
    $query->execute([
        'contenu'         => $_POST['contenu'],
        'ref_utilisateur' => $ref_utilisateur,
        'ref_post'        => $id_post
    ]);
    header("Location: sujet.php?id=" . $id_post);
    exit();
}

$stmt2 = $connexionBdd->prepare("SELECT r.*, u.nom FROM reponse AS r INNER JOIN utilisateur AS u ON r.ref_utilisateur = u.id_utilisateur WHERE r.ref_post = :id ORDER BY r.datetime_reponse ASC");
$stmt2->execute(["id" => $id_post]);
$reponses = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($sujet['titre']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"/>
    <link href="style/style.css" rel="stylesheet"/>
</head>
<body class="bg-light">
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
                        <a class="nav-link active" href="forum.php">Forum</a>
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
<div class="container py-4" style="max-width: 800px;">

    <a href="forum.php" class="btn btn-outline-primary mb-3">&larr; Retour au forum</a>

    <?php if (($_GET['signal'] ?? '') === 'ok') { ?>
        <div class="alert alert-success">Votre signalement a bien été envoyé.</div>
    <?php } elseif (($_GET['signal'] ?? '') === 'deja') { ?>
        <div class="alert alert-warning">Vous avez déjà signalé ce message.</div>
    <?php } ?>

    <!-- Sujet -->
    <div class="card border-primary shadow-sm mb-4">
        <div class="card-header bg-primary text-white">
            <h1 class="h4 mb-0"><?= htmlspecialchars($sujet['titre']) ?></h1>
        </div>
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="text-muted small">
                    Par <strong><?= htmlspecialchars($sujet['nom']) ?></strong>
                    <span class="badge bg-primary"><?= htmlspecialchars($sujet['role']) ?></span>
                </div>

                <div class="d-flex gap-2">
                    <button class="btn btn-outline-danger btn-sm" type="button"
                            data-bs-toggle="collapse" data-bs-target="#signalSujet">
                        Signaler
                    </button>
                    <?php if (($_SESSION['statut_validation'] ?? '') === 'admin') { ?>
                        <form method="post" onsubmit="return confirm('Supprimer ce sujet et toutes ses réponses ?')">
                            <button type="submit" name="supprimer_sujet" class="btn btn-danger btn-sm">Supprimer le sujet</button>
                        </form>
                    <?php } ?>
                </div>
            </div>

            <p class="mb-0"><?= (htmlspecialchars($sujet['contenu'])) ?></p>

            <div class="collapse mt-3" id="signalSujet">
                <form method="post" class="border border-danger rounded p-3 bg-danger-subtle">
                    <input type="hidden" name="ref_signale" value="<?= $sujet['ref_utilisateur'] ?>">
                    <input type="text" name="titre" class="form-control form-control-sm mb-2" placeholder="Titre" required>
                    <textarea name="contenu" rows="2" class="form-control form-control-sm mb-2" placeholder="Contenu" required></textarea>
                    <button type="submit" class="btn btn-danger btn-sm">Envoyer le signalement</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Réponses -->
    <h2 class="h5 mb-3">Réponses <span class="badge bg-secondary"><?= count($reponses) ?></span></h2>
    <?php if (empty($reponses)) { ?>
        <div class="alert alert-info">Aucune réponse pour le moment.</div>
    <?php } ?>

    <?php foreach ($reponses as $reponse) { ?>
        <div class="card shadow-sm mb-3" id="reponse-<?= $reponse['id_reponse'] ?>">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="text-muted small">
                        <strong class="text-primary"><?= htmlspecialchars($reponse['nom']) ?></strong>
                        · <?= htmlspecialchars($reponse['datetime_reponse']) ?>
                    </div>
                    <button class="btn btn-outline-danger btn-sm" type="button"
                            data-bs-toggle="collapse" data-bs-target="#signal<?= $reponse['id_reponse'] ?>">
                        Signaler

                    </button>
                    <?php if (($_SESSION['statut_validation'] ?? '') === 'admin' || $reponse['ref_utilisateur'] == $ref_utilisateur) { ?>
                        <form method="post" onsubmit="return confirm('Supprimer cette réponse ?')">
                            <input type="hidden" name="id_reponse" value="<?= (int)$reponse['id_reponse'] ?>">
                            <button type="submit" name="supprimer_reponse" class="btn btn-danger btn-sm">Supprimer</button>
                        </form>
                    <?php } ?>

                </div>
                <p class="mb-0"><?= nl2br(htmlspecialchars($reponse['contenu'])) ?></p>

                <div class="collapse mt-3" id="signal<?= $reponse['id_reponse'] ?>">
                    <form method="post" class="border border-danger rounded p-3 bg-danger-subtle">
                        <input type="hidden" name="ref_signale" value="<?= $reponse['ref_utilisateur'] ?>">
                        <input type="hidden" name="ref_reponse" value="<?= $reponse['id_reponse'] ?>">
                        <input type="text" name="titre" class="form-control form-control-sm mb-2" placeholder="Titre" required>
                        <textarea name="contenu" rows="2" class="form-control form-control-sm mb-2" placeholder="Contenu" required></textarea>
                        <button type="submit" class="btn btn-danger btn-sm">Envoyer le signalement</button>
                    </form>
                </div>
            </div>
        </div>
    <?php } ?>

    <div class="card border-success shadow-sm">
        <div class="card-header bg-success text-white">Répondre</div>
        <div class="card-body">
            <form method="post">
                <textarea name="contenu" rows="4" class="form-control mb-2" placeholder="Votre réponse..." required></textarea>
                <button type="submit" name="submit_btn" class="btn btn-success">Envoyer</button>
            </form>
        </div>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>