<?php
session_start();

if (!(isset($_SESSION['id_utilisateur']))) {
    header('Location: connexion.php');
    exit;
} else {

    require_once "../bdd/bdd.php";
    require_once "../src/model/Evenement.php";
    require_once "../src/repository/EvenementRepository.php";
    require_once "../src/model/Participe.php";
    require_once "../src/repository/ParticipeRepository.php";

    // Échappe une valeur avant de l'afficher (protège contre le XSS, comme dans sujet.php)
    function e($v) {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }

    $idUser = $_SESSION['id_utilisateur'];

    $eventRepository = new EvenementRepository();
    $evenements = $eventRepository->getAllEvenements();
    $inscrits = $eventRepository->getNbInscritsParEvenement();

    $participeRepository = new ParticipeRepository();
    $participes = $participeRepository->getAllParticipes();

    $connexionBdd = (new Bdd())->getConnexionBdd();

    $sql = "SELECT role, statut_validation FROM v_utilisateurwithrole WHERE id_utilisateur=:id";
    $req = $connexionBdd->prepare($sql);
    $req->execute([':id' => $idUser]);
    $result = $req->fetch(PDO::FETCH_ASSOC);
    $vueRole   = $result['role'] ?? '';
    $vueStatut = $result['statut_validation'] ?? '';

    // Liste de tous les utilisateurs dont le rôle est "professeur"
    $sql = "SELECT id_utilisateur, nom, prenom FROM v_utilisateurwithrole WHERE role = :role COLLATE utf8mb4_unicode_ci";
    $req = $connexionBdd->prepare($sql);
    $req->execute([':role' => 'professeur']);
    $profUtilisateurs = $req->fetchAll(PDO::FETCH_ASSOC);

    // Liste de tous les utilisateurs dont le rôle est "alumni" (sauf l'utilisateur connecté)
    $sql = "SELECT id_utilisateur, nom, prenom FROM v_utilisateurwithrole WHERE role = :role COLLATE utf8mb4_unicode_ci AND id_utilisateur != :id";
    $req = $connexionBdd->prepare($sql);
    $req->execute([':role' => 'alumni', ':id' => $idUser]);
    $alumniUtilisateurs = $req->fetchAll(PDO::FETCH_ASSOC);

    // Liste de tous les utilisateurs dont le rôle est "partenaire" (sauf l'utilisateur connecté)
    $sql = "SELECT id_utilisateur, nom, prenom FROM v_utilisateurwithrole WHERE role = :role COLLATE utf8mb4_unicode_ci AND id_utilisateur != :id";
    $req = $connexionBdd->prepare($sql);
    $req->execute([':role' => 'partenaire', ':id' => $idUser]);
    $partenaireUtilisateurs = $req->fetchAll(PDO::FETCH_ASSOC);

    function nbInscrits($idevent) {
        $connexionBdd = (new Bdd())->getConnexionBdd();
        // On ne compte que les inscrits (est_orga = 2) : les organisateurs (est_orga = 1) ne sont pas des inscrits
        $sql = "SELECT COUNT(*) FROM participe WHERE ref_evenement = :idevent AND est_orga = 2";
        $req = $connexionBdd->prepare($sql);
        $req->execute([':idevent' => $idevent]);
        return $req->fetchColumn();
    }

    $demain = date('Y-m-d', strtotime('tomorrow'));

    $sql = "SELECT SUM(nbr_places) FROM evenement WHERE 1";
    $req = $connexionBdd->prepare($sql);
    $req->execute();
    $totNb_places = (int)$req->fetchColumn();

    $rolePasAutoriser = ($vueRole === "gestionnaire" || $vueStatut === "admin");

    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="utf-8"/>
        <meta content="width=device-width,initial-scale=1" name="viewport"/>
        <title>LPRS - Évènement</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"/>
        <link href="style/style.css" rel="stylesheet"/>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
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
                            <a class="nav-link active" href="evenement.php">Évènements</a>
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
                <div class="eyebrow">LPRS · Évènements</div>
                <h1>Évènement</h1>
                <p>Retrouve tous les évènements de LPRS.</p>
            </div>
            <?php if (!$rolePasAutoriser): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                    + Proposer un évènement
                </button>
            <?php endif; ?>
        </div>
    </header>

    <main class="container mt-4">

        <!-- Modal : proposer un évènement -->
        <div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalTitre" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <div class="eyebrow">Nouvel évènement</div>
                            <h5 class="modal-title" id="addModalTitre">Proposer un évènement</h5>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                    </div>
                    <form method="POST" action="../src/traitement/newEvenement.php">
                        <div class="modal-body">

                            <div class="mb-3">
                                <label class="form-label requis" for="type_evenement">Type d'évènement</label>
                                <input type="text" class="form-event" id="type_evenement" name="type_evenement" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label requis" for="add-titre">Nom de l'évènement</label>
                                <input type="text" class="form-event" id="add-titre" name="titre" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label requis" for="description">Description</label>
                                <textarea class="form-event" id="description" name="description" rows="3" required></textarea>
                            </div>

                            <input type="hidden" name="lieu" required>

                            <!-- Recherche + carte -->
                            <div class="mb-3">
                                <label class="form-label requis" for="recherche">Position exacte</label>
                                <div class="input-group mb-2">
                                    <input type="text" id="recherche" class="form-control" placeholder="Tapez une adresse (ex : 10 rue de Rivoli, Paris)">
                                    <button type="button" id="btnRecherche" class="btn btn-outline-primary">Rechercher</button>
                                </div>
                                <div id="map" class="map-box"></div>
                                <small class="form-hint">Vous pouvez aussi cliquer sur la carte pour ajuster le point.</small>
                                <input type="hidden" name="lat" id="lat">
                                <input type="hidden" name="lng" id="lng">
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label requis" for="add-places">Nombre de places</label>
                                    <input type="number" min="1" max="350" step="1" class="form-event" id="add-places" name="nbr_places" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label requis" for="add-date">Date de l'évènement</label>
                                    <input type="date" min="<?= $demain ?>" class="form-event" id="add-date" name="date_evenement" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label requis" for="elements_requis">Éléments requis</label>
                                <textarea class="form-event" id="elements_requis" name="elements_requis" rows="3" required></textarea>
                            </div>

                            <?php if ($vueRole === "etudiant"): ?>
                                <div class="mb-3">
                                    <label class="form-label requis" for="add-prof">Professeur organisateur</label>
                                    <select class="form-event" id="add-prof" name="ref_professeur" required>
                                        <option value="" disabled selected>Choisir un professeur</option>
                                        <?php foreach ($profUtilisateurs as $profUtilisateur): ?>
                                            <option value="<?= e($profUtilisateur['id_utilisateur']) ?>"><?= e($profUtilisateur['prenom'] . ' ' . $profUtilisateur['nom']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-hint">Un professeur doit faire partie des organisateurs pour que l'évènement soit publié.</small>
                                </div>
                            <?php else: ?>
                                <div class="mb-3">
                                    <label class="form-label" for="add-alumni">Alumni organisateur</label>
                                    <select class="form-event" id="add-alumni" name="ref_alumni">
                                        <option value="" disabled selected>Choisir un alumni</option>
                                        <?php foreach ($alumniUtilisateurs as $alumniUtilisateur): ?>
                                            <option value="<?= e($alumniUtilisateur['id_utilisateur']) ?>"><?= e($alumniUtilisateur['prenom'] . ' ' . $alumniUtilisateur['nom']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="add-partenaire">Partenaire organisateur</label>
                                    <select class="form-event" id="add-partenaire" name="ref_partenaire">
                                        <option value="" disabled selected>Choisir un partenaire</option>
                                        <?php foreach ($partenaireUtilisateurs as $partenaireUtilisateur): ?>
                                            <option value="<?= e($partenaireUtilisateur['id_utilisateur']) ?>"><?= e($partenaireUtilisateur['prenom'] . ' ' . $partenaireUtilisateur['nom']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="add-prof">Professeur organisateur</label>
                                    <select class="form-event" id="add-prof" name="ref_professeur">
                                        <option value="" disabled selected>Choisir un professeur</option>
                                        <?php foreach ($profUtilisateurs as $profUtilisateur): ?>
                                            <?php if ($profUtilisateur['id_utilisateur'] != $idUser): ?>
                                                <option value="<?= e($profUtilisateur['id_utilisateur']) ?>"><?= e($profUtilisateur['prenom'] . ' ' . $profUtilisateur['nom']) ?></option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-hint">Vous pouvez ajouter des co-organisateurs de profils différents.</small>
                                </div>
                            <?php endif; ?>

                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-primary">Ajouter l'évènement</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="row g-4">

            <!-- Aside : recherche, tri, statistiques -->
            <aside class="col-lg-3">
                <div class="box filter-box mb-3">
                    <h6>Rechercher et filtrer</h6>

                    <label class="form-label mt-2" for="recherche-event">Recherche</label>
                    <input class="form-control form-control-sm" id="recherche-event" placeholder="Nom d'un évènement">

                    <label class="form-label mt-3" for="tri-event">Trier par</label>
                    <select class="form-select form-select-sm" id="tri-event">
                        <option value="proche">Date la plus proche</option>
                        <option value="loin">Date la plus lointaine</option>
                    </select>

                    <div class="form-check mt-3 small-t">
                        <input class="form-check-input" type="checkbox" id="mes-events">
                        <label class="form-check-label" for="mes-events">Évènements que j'organise</label>
                    </div>
                </div>

                <div class="box mb-3">
                    <h6>Statistiques</h6>
                    <span class="tag tag-warn">Nombre de places totales : <?= $totNb_places ?></span>
                </div>
            </aside>

            <div class="col-lg-9">
                <h5>Évènements à venir</h5>

                <div class="row g-3" id="liste-events">
                    <?php if (empty($evenements)): ?>
                        <p class="muted">Aucun évènement pour le moment.</p>
                    <?php endif; ?>

                    <?php foreach ($evenements as $id => $evenement): ?>
                        <?php
                        // Évènement déjà passé : on saute au suivant, il n'est pas affiché
                        if (strtotime($evenement->getDateEvenement()) < strtotime('today')) {
                            continue;
                        }

                        $nbInscrits      = nbInscrits($evenement->getIdEvenement());
                        $placesRestantes = $evenement->getNbrPlaces() - $nbInscrits;

                        $complet   = ($placesRestantes <= 0);
                        $eventUser = $eventRepository->getEvenementOrganiseParUtilisateur($idUser, $evenement->getIdEvenement());
                        $partie    = $participeRepository->getParticipe($idUser, $evenement->getIdEvenement());
                        $Yparticipe = ($partie == null) ? null : $partie->getEstOrga();

                        $estOrga       = $eventUser !== null;
                        $inscrit       = $Yparticipe == 2;

                        $peutSinscrire = (!$complet && !$inscrit && $Yparticipe == null && $vueRole !== "gestionnaire");
                        $peutModifier  = (!$complet && !$inscrit && $estOrga);
                        $peutApercu    = ($complet || $inscrit || $peutSinscrire || $peutModifier);

                        $pourcentage = $evenement->getNbrPlaces() > 0
                                ? min(100, round($nbInscrits / $evenement->getNbrPlaces() * 100))
                                : 0;

                        $moisCourts = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
                        $ts         = strtotime($evenement->getDateEvenement());
                        $jour       = $ts ? date('j', $ts) : '–';
                        $mois       = $ts ? $moisCourts[date('n', $ts) - 1] : '';
                        $dateLongue = $ts ? date('d/m/Y', $ts) : $evenement->getDateEvenement();

                        $lat = $evenement->getLat();
                        $lng = $evenement->getLng();
                        $aPosition = ($lat !== null && $lat !== '' && $lng !== null && $lng !== '');

                        // Organisateurs (est_orga = 1) puis inscrits (est_orga = 2), avec leur statut
                        $sql = "SELECT u.id_utilisateur, u.nom, u.prenom, u.email, p.est_orga FROM participe AS p INNER JOIN `utilisateur` AS u ON p.ref_utilisateur = u.id_utilisateur WHERE p.ref_evenement = :id ORDER BY p.est_orga ASC, u.nom ASC";
                        $req = $connexionBdd->prepare($sql);
                        $req->execute([':id' => $evenement->getIdEvenement()]);
                        $listesInscrit = $req->fetchAll();
                        ?>

                        <!-- Card évènement -->
                        <div class="col-md-6 event-col"
                             data-titre="<?= e(mb_strtolower($evenement->getTitre())) ?>"
                             data-date="<?= (int)$ts ?>"
                             data-orga="<?= $estOrga ? '1' : '0' ?>">
                            <article class="event-card <?= $complet ? 'is-full' : '' ?>">
                                <div class="event-head">
                                    <div class="date">
                                        <span class="d-block fs-5"><?= $jour ?></span>
                                        <small><?= $mois ?></small>
                                    </div>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="event-tags">
                                            <?php if ($complet): ?>
                                                <span class="tag tag-full">Complet</span>
                                            <?php else: ?>
                                                <span class="tag"><?= $placesRestantes ?> place<?= $placesRestantes > 1 ? 's' : '' ?> restante<?= $placesRestantes > 1 ? 's' : '' ?></span>
                                            <?php endif; ?>
                                            <?php if ($inscrit): ?>
                                                <span class="tag tag-ok"><i class="bi bi-check2"></i> Inscrit</span>
                                            <?php endif; ?>
                                        </div>
                                        <h6 class="event-title"><?= e($evenement->getTitre()) ?></h6>
                                    </div>
                                </div>

                                <?php if ($evenement->getTypeEvenement()): ?>
                                    <div class="event-lieu">
                                        <i class="bi bi-tag"></i>
                                        <span><?= e($evenement->getTypeEvenement()) ?></span>
                                    </div>
                                <?php endif; ?>

                                <div class="event-lieu">
                                    <i class="bi bi-geo-alt"></i>
                                    <span><?= e($evenement->getLieu()) ?></span>
                                </div>

                                <p class="event-desc"><?= e($evenement->getDescription()) ?></p>

                                <div class="event-fill">
                                    <div class="event-fill-label">
                                    <span><i class="bi bi-people"></i>
                                        <?= $nbInscrits == 0 ? 'Aucun inscrit' : $nbInscrits . ' inscrit' . ($nbInscrits > 1 ? 's' : '') ?>
                                    </span>
                                        <span><?= e($evenement->getNbrPlaces()) ?> places</span>
                                    </div>
                                    <div class="event-progress" role="progressbar" aria-valuenow="<?= $pourcentage ?>" aria-valuemin="0" aria-valuemax="100">
                                        <span style="width:<?= $pourcentage ?>%"></span>
                                    </div>
                                </div>

                                <div class="event-foot">
                                    <?php if ($peutModifier): ?>
                                        <button type="button" class="btn btn-inscrits btn-sm"
                                                data-bs-toggle="modal" data-bs-target="#inscrit<?= $id ?>">
                                            Voir inscrit
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($peutApercu): ?>
                                        <button type="button" class="btn btn-outline-secondary btn-sm"
                                                data-bs-toggle="modal" data-bs-target="#preview<?= $id ?>">
                                            Aperçu
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($peutModifier): ?>
                                        <button type="button" class="btn btn-success btn-sm"
                                                data-bs-toggle="modal" data-bs-target="#edit<?= $id ?>">
                                            Modifier
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($peutSinscrire && !$rolePasAutoriser): ?>
                                        <form method="POST" action="../src/traitement/newParticipe.php">
                                            <input type="hidden" name="ref_utilisateur" value="<?= e($_SESSION['id_utilisateur']) ?>">
                                            <input type="hidden" name="ref_evenement" value="<?= e($evenement->getIdEvenement()) ?>">
                                            <button class="btn btn-primary btn-sm">S'inscrire</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($inscrit): ?>
                                        <form method="POST" action="../src/traitement/suppParticipe.php">
                                            <input type="hidden" name="id_evenement" value="<?= e($evenement->getIdEvenement()) ?>">
                                            <input type="hidden" name="id_user" value="<?= e($idUser) ?>">
                                            <button class="btn btn-outline-danger btn-sm">Se désinscrire</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </article>
                        </div>

                        <!-- Modal : aperçu -->
                        <div class="modal fade preview-modal" id="preview<?= $id ?>" tabindex="-1" aria-hidden="true"
                             data-lat="<?= e($lat) ?>" data-lng="<?= e($lng) ?>">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <div class="min-w-0">
                                            <div class="eyebrow">Aperçu de l'évènement</div>
                                            <h5 class="modal-title"><?= e($evenement->getTitre()) ?></h5>
                                        </div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                    </div>

                                    <div class="modal-body">
                                        <div class="event-tags mb-3">
                                            <?php if ($complet): ?>
                                                <span class="tag tag-full">Complet</span>
                                            <?php else: ?>
                                                <span class="tag"><?= $placesRestantes ?> place<?= $placesRestantes > 1 ? 's' : '' ?> restante<?= $placesRestantes > 1 ? 's' : '' ?></span>
                                            <?php endif; ?>
                                            <?php if ($inscrit): ?>
                                                <span class="tag tag-ok"><i class="bi bi-check2"></i> Inscrit</span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="info-grid">
                                            <div class="info-item">
                                                <i class="bi bi-calendar-event"></i>
                                                <div>
                                                    <span class="info-label">Date</span>
                                                    <?= e($dateLongue) ?>
                                                </div>
                                            </div>
                                            <div class="info-item">
                                                <i class="bi bi-people"></i>
                                                <div>
                                                    <span class="info-label">Participants</span>
                                                    <?= $nbInscrits ?> / <?= e($evenement->getNbrPlaces()) ?> places
                                                </div>
                                            </div>
                                            <div class="info-item info-wide">
                                                <i class="bi bi-tag"></i>
                                                <div>
                                                    <span class="info-label">Type d'évènement</span>
                                                    <?= e($evenement->getTypeEvenement()) ?>
                                                </div>
                                            </div>
                                            <div class="info-item info-wide">
                                                <i class="bi bi-geo-alt"></i>
                                                <div>
                                                    <span class="info-label">Lieu</span>
                                                    <?= e($evenement->getLieu()) ?>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <span class="info-label">Description</span>
                                            <p class="mb-0 event-full-desc"><?= nl2br(e($evenement->getDescription())) ?></p>
                                        </div>

                                        <div class="mb-3">
                                            <span class="info-label">Éléments requis</span>
                                            <p class="mb-0 event-full-desc"><?= nl2br(e($evenement->getElementsRequis())) ?></p>
                                        </div>

                                        <?php if ($aPosition): ?>
                                            <div>
                                                <span class="info-label">Localisation</span>
                                                <div class="map-preview map-box"></div>
                                                <a class="link-more d-inline-block mt-2" target="_blank" rel="noopener"
                                                   href="https://www.openstreetmap.org/?mlat=<?= e($lat) ?>&mlon=<?= e($lng) ?>#map=17/<?= e($lat) ?>/<?= e($lng) ?>">
                                                    Ouvrir dans OpenStreetMap
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>

                                        <?php if ($estOrga): ?>
                                            <form method="POST" action="../src/traitement/suppEvenement.php">
                                                <input type="hidden" name="id_evenement" value="<?= e($evenement->getIdEvenement()) ?>">
                                                <input type="hidden" name="titre" value="<?= e($evenement->getTitre()) ?>">
                                                <input type="hidden" name="nbr_places" value="<?= e($evenement->getNbrPlaces()) ?>">
                                                <button class="btn btn-outline-danger">Supprimer</button>
                                            </form>
                                        <?php elseif ($peutSinscrire && !$rolePasAutoriser): ?>
                                            <form method="POST" action="../src/traitement/newParticipe.php">
                                                <input type="hidden" name="ref_utilisateur" value="<?= e($_SESSION['id_utilisateur']) ?>">
                                                <input type="hidden" name="ref_evenement" value="<?= e($evenement->getIdEvenement()) ?>">
                                                <button class="btn btn-primary">S'inscrire</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($inscrit): ?>
                                            <form method="POST" action="../src/traitement/suppParticipe.php">
                                                <input type="hidden" name="id_evenement" value="<?= e($evenement->getIdEvenement()) ?>">
                                                <input type="hidden" name="id_user" value="<?= e($idUser) ?>">
                                                <button class="btn btn-outline-danger">Se désinscrire</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Modal : modification -->
                        <div class="modal fade edit-modal" id="edit<?= $id ?>" tabindex="-1" aria-hidden="true"
                             data-lat="<?= $aPosition ? e($lat) : '' ?>" data-lng="<?= $aPosition ? e($lng) : '' ?>">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <div class="min-w-0">
                                            <div class="eyebrow">Modifier l'évènement</div>
                                            <h5 class="modal-title"><?= e($evenement->getTitre()) ?></h5>
                                        </div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                    </div>

                                    <form method="POST" action="../src/traitement/modifierEvenement.php">
                                        <input type="hidden" name="id_evenement" value="<?= e($evenement->getIdEvenement()) ?>">

                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label requis">Type d'évènement</label>
                                                <input type="text" class="form-event" name="type_evenement"
                                                       value="<?= e($evenement->getTypeEvenement()) ?>" required>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label requis">Nom de l'évènement</label>
                                                <input type="text" class="form-event" name="titre"
                                                       value="<?= e($evenement->getTitre()) ?>" required>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label requis">Description</label>
                                                <textarea class="form-event" name="description" rows="3" required><?= e($evenement->getDescription()) ?></textarea>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label">Lieu</label>
                                                <input type="text" class="form-event" name="lieu"
                                                       value="<?= e($evenement->getLieu()) ?>" readonly>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label">Position actuelle</label>
                                                <div class="edit-map map-box"></div>
                                                <small class="form-hint">Cliquez sur la carte pour déplacer le point.</small>
                                            </div>

                                            <div class="row g-3 mb-3">
                                                <div class="col-sm-6">
                                                    <label class="form-label">Latitude</label>
                                                    <input type="number" step="any" min="-360" max="360" class="form-event edit-lat" name="lat"
                                                           value="<?= $aPosition ? e($lat) : '' ?>">
                                                </div>
                                                <div class="col-sm-6">
                                                    <label class="form-label">Longitude</label>
                                                    <input type="number" step="any" min="-360" max="360" class="form-event edit-lng" name="lng"
                                                           value="<?= $aPosition ? e($lng) : '' ?>">
                                                </div>
                                                <div class="col-12">
                                                    <small class="form-hint">
                                                        Pour trouver des coordonnées : clic droit sur un lieu dans Google Maps, puis cliquez sur les chiffres pour les copier.
                                                    </small>
                                                </div>
                                            </div>

                                            <div class="row g-3 mb-3">
                                                <div class="col-sm-6">
                                                    <label class="form-label requis">Nombre de places</label>
                                                    <input type="number" class="form-event" name="nbr_places" min="<?= $nbInscrits ?>" max="350" step="1" value="<?= e($evenement->getNbrPlaces()) ?>" required>
                                                </div>
                                                <div class="col-sm-6">
                                                    <label class="form-label requis">Date de l'évènement</label>
                                                    <input type="date" min="<?= $demain ?>" class="form-event" name="date_evenement" value="<?= e($evenement->getDateEvenement()) ?>" required>
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label requis">Éléments requis</label>
                                                <textarea class="form-event" name="elements_requis" rows="3" required><?= e($evenement->getElementsRequis()) ?></textarea>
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

                        <!-- Modal : organisateurs et inscrits -->
                        <div class="modal fade inscrit-modal" id="inscrit<?= $id ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <div class="min-w-0">
                                            <div class="eyebrow">Organisateurs et inscrits</div>
                                            <h5 class="modal-title"><?= e($evenement->getTitre()) ?></h5>
                                        </div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                    </div>

                                    <div class="modal-body">
                                        <div class="table-wrap">
                                            <table class="table-inscrits">
                                                <colgroup>
                                                    <col style="width:17%">
                                                    <col style="width:17%">
                                                    <col style="width:26%">
                                                    <col style="width:18%">
                                                    <col style="width:22%">
                                                </colgroup>
                                                <thead>
                                                <tr>
                                                    <th>Nom</th>
                                                    <th>Prénom</th>
                                                    <th>Email</th>
                                                    <th>Statut</th>
                                                    <th>Action</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                <?php foreach ($listesInscrit as $inscritsDeLevent) { ?>
                                                    <tr>
                                                        <td><?= e($inscritsDeLevent['nom']) ?></td>
                                                        <td><?= e($inscritsDeLevent['prenom']) ?></td>
                                                        <td class="cellule-email"><?= e($inscritsDeLevent['email']) ?></td>

                                                        <?php if ($inscritsDeLevent['est_orga'] == 1): ?>
                                                            <!-- Organisateur : visible dans la liste mais impossible à supprimer -->
                                                            <td><span class="tag">Organisateur</span></td>
                                                            <td><span class="non-supprimable"><i class="bi bi-lock"></i> Non supprimable</span></td>
                                                        <?php else: ?>
                                                            <td><span class="tag tag-ok">Inscrit</span></td>
                                                            <td>
                                                                <form method="POST" action="../src/traitement/suppParticipe.php">
                                                                    <input type="hidden" name="id_evenement" value="<?= e($evenement->getIdEvenement()) ?>">
                                                                    <input type="hidden" name="id_user" value="<?= e($inscritsDeLevent['id_utilisateur']) ?>">
                                                                    <button class="btn btn-outline-danger btn-sm">Désinscrire</button>
                                                                </form>
                                                            </td>
                                                        <?php endif; ?>
                                                    </tr>
                                                <?php } ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container d-flex flex-wrap justify-content-between">
            <b class="foot-brand">LPRS</b>
            <div>
                <a href="#">Aide</a>
                <a href="#">Règles de la communauté</a>
                <a href="#">Mentions légales</a>
                <a href="#">Confidentialité</a>
            </div>
        </div>
        <div class="container mt-2">
            © 2026 LPRS. Tous droits réservés.
        </div>
    </footer>

    <!-- Leaflet (cartes) et Bootstrap JS (modals) -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- ================= 0) RECHERCHE, TRI ET FILTRE DE LA LISTE ================= -->
    <script>
        (function () {
            var liste = document.getElementById('liste-events');
            var champ = document.getElementById('recherche-event');
            var tri   = document.getElementById('tri-event');
            var mes   = document.getElementById('mes-events');
            var cols  = Array.prototype.slice.call(liste.querySelectorAll('.event-col'));

            // Affiche seulement les évènements qui correspondent à la recherche / à la case cochée
            function filtrer() {
                var q = champ.value.trim().toLowerCase();
                cols.forEach(function (c) {
                    var ok = c.dataset.titre.indexOf(q) !== -1 && (!mes.checked || c.dataset.orga === '1');
                    c.classList.toggle('d-none', !ok);
                });
            }

            // Réordonne les cartes par date
            function trier() {
                var sens = tri.value === 'proche' ? 1 : -1;
                cols.slice().sort(function (a, b) {
                    return (a.dataset.date - b.dataset.date) * sens;
                }).forEach(function (c) { liste.appendChild(c); });
            }

            champ.addEventListener('input', filtrer);
            mes.addEventListener('change', filtrer);
            tri.addEventListener('change', trier);
        })();
    </script>

    <!-- ================= 1) MODAL "PROPOSER UN ÉVÈNEMENT" ================= -->
    <script>
        var map = null;
        var marker = null;

        // Pose (ou déplace) le marqueur et copie les coordonnées dans les champs cachés
        function placerMarqueur(lat, lng) {
            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.marker([lat, lng]).addTo(map);
            }
            document.getElementById('lat').value = lat;
            document.getElementById('lng').value = lng;
        }

        // Coordonnées -> adresse (géocodage inverse, Nominatim)
        function remplirLieu(lat, lng) {
            var champLieu = document.querySelector('#addModal input[name="lieu"]');
            champLieu.placeholder = "Recherche de l'adresse...";

            fetch('https://nominatim.openstreetmap.org/reverse?format=json&accept-language=fr&lat=' + lat + '&lon=' + lng)
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data && data.display_name) {
                        champLieu.value = data.display_name;
                    }
                })
                .catch(function () {
                    champLieu.placeholder = "";
                });
        }

        // Adresse -> coordonnées (géocodage)
        function rechercher() {
            var q = document.getElementById('recherche').value.trim();
            if (!q) return;

            fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(q))
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.length === 0) {
                        alert("Adresse introuvable.");
                        return;
                    }
                    var lat = parseFloat(data[0].lat);
                    var lng = parseFloat(data[0].lon);
                    map.setView([lat, lng], 17);
                    placerMarqueur(lat, lng);
                    document.querySelector('#addModal input[name="lieu"]').value = data[0].display_name;
                });
        }

        // La carte est créée seulement quand la modal est affichée
        var addModal = document.getElementById('addModal');
        if (addModal) {
            addModal.addEventListener('shown.bs.modal', function () {
                if (!map) {
                    map = L.map('map').setView([48.8566, 2.3522], 12);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '© OpenStreetMap'
                    }).addTo(map);

                    map.on('click', function (e) {
                        placerMarqueur(e.latlng.lat, e.latlng.lng);
                        remplirLieu(e.latlng.lat, e.latlng.lng);
                    });
                }
                setTimeout(function () { map.invalidateSize(); }, 100);
            });

            document.getElementById('btnRecherche').addEventListener('click', rechercher);

            // Entrée dans le champ de recherche : lance la recherche sans envoyer le formulaire
            document.getElementById('recherche').addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    rechercher();
                }
            });
        }
    </script>

    <!-- ================= 2) MODALS "APERÇU" ================= -->
    <script>
        document.querySelectorAll('.preview-modal').forEach(function (modal) {
            var carte = null;

            modal.addEventListener('shown.bs.modal', function () {
                var lat = parseFloat(modal.dataset.lat);
                var lng = parseFloat(modal.dataset.lng);
                var div = modal.querySelector('.map-preview');

                if (!div || isNaN(lat) || isNaN(lng)) return;

                if (!carte) {
                    carte = L.map(div).setView([lat, lng], 16);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '© OpenStreetMap'
                    }).addTo(carte);
                    L.marker([lat, lng]).addTo(carte);
                }
                setTimeout(function () { carte.invalidateSize(); }, 100);
            });
        });
    </script>

    <!-- ================= 3) MODALS "MODIFIER" ================= -->
    <script>
        document.querySelectorAll('.edit-modal').forEach(function (modal) {
            var carte = null, marqueur = null;
            var champLat  = modal.querySelector('.edit-lat');
            var champLng  = modal.querySelector('.edit-lng');
            var champLieu = modal.querySelector('input[name="lieu"]');

            function placer(lat, lng) {
                if (marqueur) {
                    marqueur.setLatLng([lat, lng]);
                } else {
                    marqueur = L.marker([lat, lng]).addTo(carte);
                }
                champLat.value = lat;
                champLng.value = lng;
            }

            modal.addEventListener('shown.bs.modal', function () {
                var lat = parseFloat(modal.dataset.lat);
                var lng = parseFloat(modal.dataset.lng);
                var aPosition = !isNaN(lat) && !isNaN(lng);

                if (!carte) {
                    carte = L.map(modal.querySelector('.edit-map'))
                        .setView(aPosition ? [lat, lng] : [48.8566, 2.3522], aPosition ? 16 : 12);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '© OpenStreetMap'
                    }).addTo(carte);

                    if (aPosition) placer(lat, lng);

                    carte.on('click', function (e) {
                        placer(e.latlng.lat, e.latlng.lng);

                        fetch('https://nominatim.openstreetmap.org/reverse?format=json&accept-language=fr&lat='
                            + e.latlng.lat + '&lon=' + e.latlng.lng)
                            .then(function (r) { return r.json(); })
                            .then(function (data) {
                                if (data && data.display_name) champLieu.value = data.display_name;
                            });
                    });

                    function depuisChamps() {
                        var a = parseFloat(champLat.value), b = parseFloat(champLng.value);
                        if (!isNaN(a) && !isNaN(b)) {
                            placer(a, b);
                            carte.setView([a, b], 16);
                        }
                    }
                    champLat.addEventListener('change', depuisChamps);
                    champLng.addEventListener('change', depuisChamps);
                }

                setTimeout(function () { carte.invalidateSize(); }, 100);
            });
        });
    </script>
    </body>
    </html>
<?php } ?>