<?php
session_start();
require_once "../bdd/bdd.php";

if (!isset($_SESSION['id_utilisateur']) || !isset($_SESSION['nom']) || !isset($_SESSION['prenom'])) {
    header("location:connexion.php?page=f");
    exit();
}

$bdd = new Bdd();
$connexionBdd = $bdd->getConnexionBdd();

// Suppression d'un post (uniquement par son auteur)
if (isset($_POST['supprimer_post'], $_POST['id_post'])) {
    $idPost = $_POST['id_post'];
    $idUser = $_SESSION['id_utilisateur'];

    // Réponses du post, seulement si le post appartient à l'utilisateur connecté
    $req = $connexionBdd->prepare(
        "DELETE FROM reponse
         WHERE ref_post = :id_post
           AND ref_post IN (SELECT id_post FROM post WHERE ref_utilisateur = :id_utilisateur)"
    );
    $req->execute(['id_post' => $idPost, 'id_utilisateur' => $idUser]);

    // Le post lui-même
    $req = $connexionBdd->prepare("DELETE FROM post WHERE id_post = :id_post AND ref_utilisateur = :id_utilisateur");
    $req->execute(['id_post' => $idPost, 'id_utilisateur' => $idUser]);

    header("location:mespost.php?supprime=1");
    exit();
}

// les postes par id et les réponses que l'utilisateur à répondu
$sql = "SELECT DISTINCT p.id_post, p.titre, p.date_post, p.categorie_post, p.ref_utilisateur,
        (SELECT COUNT(*) FROM reponse WHERE ref_post = p.id_post) AS nb_reponses
        FROM post p
        LEFT  JOIN reponse r ON r.ref_post = p.id_post
        WHERE :id IN (p.ref_utilisateur, r.ref_utilisateur)
        ORDER BY p.date_post DESC";
$req = $connexionBdd->prepare($sql);
$req->execute(['id' => $_SESSION['id_utilisateur']]);
$sujets = $req->fetchAll(PDO::FETCH_ASSOC);

$sql1 = "SELECT COUNT(id_post) AS nb_posts FROM post WHERE ref_utilisateur = :id_utilisateur";
$req = $connexionBdd->prepare($sql1);
$req->execute(['id_utilisateur' => $_SESSION['id_utilisateur']]);
$nbSujets = $req->fetch(PDO::FETCH_ASSOC)['nb_posts'];

$sql2 = "SELECT COUNT(r.id_reponse) AS nb_reponses
         FROM reponse r
         INNER JOIN post p ON r.ref_post = p.id_post
         WHERE p.ref_utilisateur = :id_utilisateur";
$req = $connexionBdd->prepare($sql2);
$req->execute(['id_utilisateur' => $_SESSION['id_utilisateur']]);
$nbReponses = $req->fetch(PDO::FETCH_ASSOC)['nb_reponses'];

// Catégories pour les filtres
$categoriesPresentes = array_values(array_unique(array_column($sujets, 'categorie_post')));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width,initial-scale=1" name="viewport"/>
    <title>LPRS - Mes sujets</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"/>
    <link href="style/style.css" rel="stylesheet"/>
    <style>
        :root { --accent: #1c66ce; --accent-dark: #0e36d8; --accent-soft:#fff1f2; --ink:#1f2937; --muted:#6b7280; --line:#e5e7eb; }
        body { background:#f8fafc; color:var(--ink); font-family:system-ui,-apple-system,"Segoe UI",sans-serif; }

        .navbar { background:#fff; border-bottom:1px solid var(--line); box-shadow:0 1px 8px rgba(0,0,0,.04); }
        .navbar .logo { height:38px; }
        .navbar .nav-link { color:var(--ink); font-weight:500; border-radius:8px; padding:.4rem .8rem; }
        .navbar .nav-link:hover, .navbar .nav-link.active { background:var(--accent-soft); color:var(--accent); }
        .avatar { background:var(--accent); color:#fff; width:36px; height:36px; border-radius:50%;
            display:inline-flex; align-items:center; justify-content:center; font-weight:600; font-size:.8rem; text-transform:uppercase; }

        .hero { background:linear-gradient(135deg, #1d55e1, #12299f); color:#fff; padding:3rem 0; }
        .hero h1 { font-weight:800; margin:0; }
        .hero p { opacity:.9; margin:.4rem 0 0; }
        .hero .eyebrow { text-transform:uppercase; letter-spacing:.12em; font-size:.75rem; opacity:.8; }
        .btn-light-hero { background:#fff; color:var(--accent); border-radius:10px; font-weight:600; border:none; }
        .btn-light-hero:hover { background:var(--accent-soft); color:var(--accent-dark); }

        /* Statistiques */
        .stats { margin-top:-2rem; }
        .stat { background:#fff; border:1px solid var(--line); border-radius:16px; padding:1.1rem 1.25rem;
            box-shadow:0 2px 12px rgba(0,0,0,.05); display:flex; align-items:center; gap:1rem; height:100%; }
        .stat .icon { width:46px; height:46px; border-radius:12px; background:var(--accent-soft); color:var(--accent);
            display:flex; align-items:center; justify-content:center; font-size:1.3rem; flex-shrink:0; }
        .stat .num { font-size:1.6rem; font-weight:800; line-height:1; }
        .stat .lbl { color:var(--muted); font-size:.85rem; }

        /* Barre d'outils */
        .toolbar .form-control { border-radius:12px; padding:.6rem 1rem 0.6rem 2.5rem; border:1px solid var(--line); }
        .toolbar .form-control:focus { border-color:var(--accent); box-shadow:0 0 0 .2rem rgba(225,29,72,.15); }
        .search-wrap { position:relative; }
        .search-wrap i { position:absolute; left:1rem; top:50%; transform:translateY(-50%); color:var(--muted); }
        .chip { border:1px solid var(--line); background:#fff; color:var(--muted); border-radius:999px;
            padding:.35rem .9rem; font-size:.85rem; font-weight:500; cursor:pointer; transition:.15s; }
        .chip:hover { border-color:var(--accent); color:var(--accent); }
        .chip.on { background:var(--accent); border-color:var(--accent); color:#fff; }

        /* Cartes de sujets */
        .sujet { background:#fff; border:1px solid var(--line); border-radius:16px; padding:1.1rem 1.25rem;
            display:flex; align-items:center; gap:1rem; text-decoration:none; color:inherit;
            box-shadow:0 2px 10px rgba(0,0,0,.04); transition:transform .15s, box-shadow .15s, border-color .15s; }
        .sujet:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(225,29,72,.10); border-color:#fecdd3; color:inherit; }
        .sujet .titre { font-weight:700; font-size:1.05rem; margin-bottom:.25rem; }
        .sujet .meta { color:var(--muted); font-size:.85rem; }
        .badge-cat { background:var(--accent-soft); color:var(--accent); font-weight:600; border-radius:999px; padding:.35rem .8rem; font-size:.75rem; }
        .rep { text-align:center; min-width:64px; padding:.5rem .7rem; border-radius:12px; background:#f3f4f6; }
        .rep .n { font-weight:800; font-size:1.2rem; line-height:1; }
        .rep .t { font-size:.7rem; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; }
        .rep.vide { background:#fffbeb; }
        .rep.vide .n { color:#b45309; }
        .arrow { color:var(--muted); font-size:1.2rem; }
        .sujet:hover .arrow { color:var(--accent); }

        /* État vide */
        .empty { background:#fff; border:2px dashed var(--line); border-radius:16px; padding:3.5rem 1rem; text-align:center; }
        .empty i { font-size:2.8rem; color:#fda4af; }

        .btn-primary { background:var(--accent); border-color:var(--accent); border-radius:10px; font-weight:600; }
        .btn-primary:hover { background:var(--accent-dark); border-color:var(--accent-dark); }
        .btn-forum:hover, .btn-forum:hover i { color:#bcd4ff; }

        footer { margin-top:3rem; padding:1.5rem 0; background:#fff; border-top:1px solid var(--line); color:var(--muted); font-size:.9rem; }

        @media (max-width:576px) {
            .sujet { flex-wrap:wrap; }
            .sujet .arrow { display:none; }
        }
    </style>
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

<header class="hero pb-5">
    <div class="container d-flex justify-content-between align-items-end flex-wrap gap-3">
        <div>
            <div class="eyebrow">LPRS · Forum</div>
            <h1>Mes posts et participations</h1>
            <p>Retrouve les sujets que tu as publiés ou auxquels tu as répondu.</p>
        </div>
        <a class="btn btn-light-hero" href="forum.php"><i class="bi bi-arrow-left"></i> Retour au forum</a>
    </div>
</header>

<main class="container">
    <?php if (isset($_GET['supprime'])) { ?>
        <div class="alert alert-success mt-4">Votre sujet a bien été supprimé.</div>
    <?php } ?>

    <!-- Statistiques -->
    <div class="row g-3 stats">
        <div class="col-6 col-md-6">
            <div class="stat">
                <div class="icon"><i class="bi bi-chat-square-text"></i></div>
                <div><div class="num"><?= $nbSujets ?></div><div class="lbl">Sujets publiés</div></div>
            </div>
        </div>
        <div class="col-6 col-md-6">
            <div class="stat">
                <div class="icon"><i class="bi bi-reply"></i></div>
                <div><div class="num"><?= $nbReponses ?></div><div class="lbl">Réponses reçues</div></div>
            </div>
        </div>
    </div>

    <?php if (empty($sujets)) { ?>
        <div class="empty mt-4">
            <i class="bi bi-chat-square-dots"></i>
            <h5 class="fw-bold mt-3">Tu n'as encore publié ni répondu à aucun sujet</h5>
            <p class="text-muted">Pose une question ou partage une idée avec la communauté.</p>
            <a class="btn btn-primary btn-forum" href="forum.php"><i class="bi bi-plus-lg btn-mespost"></i> Aller au forum</a>
        </div>
    <?php } else { ?>

        <!-- Recherche + filtres -->
        <div class="toolbar mt-4 mb-3 d-flex flex-wrap align-items-center gap-3">
            <div class="search-wrap flex-grow-1">
                <i class="bi bi-search"></i>
                <input id="recherche" type="search" class="form-control" placeholder="Rechercher dans mes sujets…">
            </div>
            <div class="d-flex flex-wrap gap-2" id="filtres">
                <button type="button" class="chip on" data-cat="">Toutes</button>
                <?php foreach ($categoriesPresentes as $categoriesPresente) { ?>
                    <button type="button" class="chip" data-cat="<?= htmlspecialchars($categoriesPresente) ?>"><?= htmlspecialchars($categoriesPresente) ?></button>
                <?php } ?>
            </div>
        </div>

        <!-- Liste -->
        <div class="d-flex flex-column gap-3" id="liste">
            <?php foreach ($sujets as $sujet) {
                $nb = $sujet['nb_reponses']; ?>
                <div class="item d-flex align-items-center gap-2"
                     data-cat="<?= htmlspecialchars($sujet['categorie_post']) ?>"
                     data-titre="<?= htmlspecialchars($sujet['titre']) ?>">

                    <a class="sujet flex-grow-1" href="sujet.php?id=<?= $sujet['id_post'] ?>">
                        <div class="flex-grow-1">
                            <div class="titre"><?= htmlspecialchars($sujet['titre']) ?></div>
                            <div class="meta">
                                <i class="bi bi-calendar3"></i> <?= date('d/m/Y', strtotime($sujet['date_post'])) ?>
                                <span class="mx-1">·</span>
                                <span class="badge-cat"><?= htmlspecialchars($sujet['categorie_post']) ?></span>
                                <?php if ($sujet['ref_utilisateur'] == $_SESSION['id_utilisateur']) { ?>
                                    <span class="badge-cat" style="background:#dcfce7;color:#166534;">Auteur</span>
                                <?php } else { ?>
                                    <span class="badge-cat" style="background:#fef9c3;color:#854d0e;">Participé</span>
                                <?php } ?>
                            </div>
                        </div>
                        <div class="rep <?= $nb == 0 ? 'vide' : '' ?>">
                            <div class="n"><?= $nb ?></div>
                            <div class="t"><?= $nb > 1 ? 'réponses' : 'réponse' ?></div>
                        </div>
                        <i class="bi bi-chevron-right arrow"></i>
                    </a>

                    <?php if ($sujet['ref_utilisateur'] == $_SESSION['id_utilisateur']) { ?>
                        <form method="post" onsubmit="return confirm('Supprimer ce sujet et toutes ses réponses ?')">
                            <input type="hidden" name="id_post" value="<?= $sujet['id_post'] ?>">
                            <button type="submit" name="supprimer_post" class="btn btn-outline-danger" title="Supprimer">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>

        <div id="aucun" class="empty mt-3" style="display:none;">
            <i class="bi bi-search"></i>
            <p class="fw-semibold mt-3 mb-0">Aucun sujet ne correspond à ta recherche</p>
        </div>
    <?php } ?>
</main>

<footer>
    <div class="container">© 2026 LPRS. Tous droits réservés.</div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Filtrage instantané (recherche + catégorie) côté navigateur
    const champ = document.getElementById('recherche');
    const filtres = document.querySelectorAll('#filtres .chip');
    const cartes = document.querySelectorAll('#liste .item');
    const aucun = document.getElementById('aucun');
    let categorieActive = '';

    function filtrer() {
        if (!champ) return;
        const q = champ.value.trim().toLowerCase();
        let visibles = 0;
        cartes.forEach(c => {
            const ok = (categorieActive === '' || c.dataset.cat === categorieActive)
                && c.dataset.titre.includes(q);
            c.style.display = ok ? '' : 'none';
            if (ok) visibles++;
        });
        aucun.style.display = visibles === 0 ? '' : 'none';
    }

    if (champ) champ.addEventListener('input', filtrer);
    filtres.forEach(btn => btn.addEventListener('click', () => {
        filtres.forEach(b => b.classList.remove('on'));
        btn.classList.add('on');
        categorieActive = btn.dataset.cat;
        filtrer();
    }));
</script>
</body>
</html>