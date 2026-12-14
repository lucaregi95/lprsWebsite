<?php
session_start();

// Le calendrier et les offres ne sont chargés que pour un utilisateur connecté
if (isset($_SESSION["id_utilisateur"])) {

    require_once "../bdd/bdd.php";
    require_once "../src/model/Evenement.php";
    require_once "../src/repository/EvenementRepository.php";
    require_once "../src/model/Offre.php";
    require_once "../src/repository/OffreRepository.php";

    $evenements = (new EvenementRepository())->getAllEvenements();
    $offres = (new OffreRepository())->getAllOffres();

    // ----- Calendrier du mois en cours -----
    $moisNoms = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $moisCourts = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

    $aujourdhui = date('j');                                  // jour du mois (1 à 31)
    $mois = date('n');                                        // mois (1 à 12)
    $annee = date('Y');
    $nbJours = date('t');                                     // nombre de jours dans le mois
    $premierJour = date('N', mktime(0, 0, 0, $mois, 1, $annee)); // 1 = lundi ... 7 = dimanche

    // On classe les évènements du mois par jour : [jour => [évènement, évènement...]]
    $evenementsDuMois = [];
    $nbEvenementsMois = 0;
    foreach ($evenements as $evenement) {
        $dateEvenement = strtotime($evenement->getDateEvenement());
        if (date('n Y', $dateEvenement) == date('n Y')) {
            $evenementsDuMois[date('j', $dateEvenement)][] = $evenement;
            $nbEvenementsMois++;
        }
    }
    ksort($evenementsDuMois);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width,initial-scale=1" name="viewport"/>
    <title>LPRS - Accueil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"/>
    <link href="style/style.css" rel="stylesheet"/>
</head>
<body>
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="brand" href="accueil.php">
            <img class="logo" src="img/logo.png" alt="LPRS">
        </a>
        <button class="navbar-toggler" data-bs-target="#m" data-bs-toggle="collapse">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="m">
            <ul class="navbar-nav ms-4 me-auto">
                <li class="nav-item"><a class="nav-link active" href="accueil.php">Accueil</a></li>
                <li class="nav-item"><a class="nav-link" href="evenement.php">Évènement</a></li>
                <li class="nav-item"><a class="nav-link" href="offre.php">Offre</a></li>
                <li class="nav-item"><a class="nav-link" href="forum.php">Forum</a></li>
                <?php if(isset($_SESSION['role']) && ($_SESSION['role'] == 'professeur' || $_SESSION['statut_validation'] == 'admin')) { ?>
                    <li class="nav-item"><div class="dropdown">
                            <a class="nav-link text-decoration-none text-dark d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">Annuaires<i class="bi bi-chevron-down"></i></a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="annuaireAlumni.php">Alumnis</a></li>
                                <li><a class="dropdown-item" href="annuaireEtudiants.php">Etudiants</a></li>
                            </ul>
                        </div></li>
                <?php }if((isset($_SESSION['statut_validation']) && $_SESSION['statut_validation'] == 'admin')||(isset($_SESSION['role']) && $_SESSION['statut_validation'] == 'gestionnaire')) { ?>
                    <li class="nav-item"><div class="dropdown">
                            <a class="nav-link text-decoration-none text-dark d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">Administration<i class="bi bi-chevron-down"></i></a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="admin.php">Inscrits à valider</a></li>
                                <li><a class="dropdown-item" href="gestionnaire.php">Gestionnaire</a></li>
                                <li><a class="dropdown-item" href="admin_signalement.php">Signalement</a></li>
                                <li><a class="dropdown-item" href="formation/tabFormation.php">Formation</a></li>
                            </ul>
                        </div></li>
                <?php } ?>
            </ul>


            <?php if(isset($_SESSION["id_utilisateur"])){ ?>
                <div class="dropdown">
                    <a class="text-decoration-none text-dark d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
                        <span class="avatar"><?php echo $_SESSION["prenom"][0].$_SESSION["nom"][0] ?></span>
                        <span class="small"><?php echo $_SESSION["prenom"]." ".$_SESSION["nom"]." " ?><i class="bi bi-chevron-down"></i></span>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="profil.php">Profil</a></li>
                        <li><a class="dropdown-item" href="deconnexion.php">Déconnexion</a></li>
                    </ul>
                </div>
            <?php }else{ ?>
                <a class="nav-link" href="inscription.php">Inscription/</a>
                <a class="nav-link" href="connexion.php">Connexion</a>
            <?php } ?>
        </div>
    </div>
</nav>

<header class="hero">
    <div class="container">
        <div class="eyebrow">LPRS · Accueil</div>
        <?php if(isset($_SESSION["id_utilisateur"])){?>
            <h1>Bonjour <?=$_SESSION["prenom"]?>, bienvenue sur ton espace LPRS.</h1>
        <?php }else{ ?>
            <h1>Créer votre compte ou connectez vous pour accéder a votre espace LPRS</h1>
        <?php }?>

        <p>Étudiants, alumni, professeurs et entreprises sont réunis sur une seule plateforme afin d'améliorer la circulation d'information à travers le lycée.</p>
    </div>
</header>

<main class="container my-4">

    <?php if (isset($_SESSION["id_utilisateur"])): ?>

        <!-- ============ Calendrier + évènements du mois ============ -->
        <div class="row g-4">

            <!-- Calendrier -->
            <div class="col-lg-5">
                <div class="box h-100">
                    <div class="calendrier-titre">
                        <h6 class="mb-0"><?= ucfirst($moisNoms[$mois - 1]) ?> <?= $annee ?></h6>
                        <span class="tag"><?= $nbEvenementsMois ?> évènement<?= $nbEvenementsMois > 1 ? 's' : '' ?></span>
                    </div>

                    <div class="calendrier">
                        <!-- Noms des jours -->
                        <span class="nom-jour">L</span>
                        <span class="nom-jour">M</span>
                        <span class="nom-jour">M</span>
                        <span class="nom-jour">J</span>
                        <span class="nom-jour">V</span>
                        <span class="nom-jour">S</span>
                        <span class="nom-jour">D</span>

                        <!-- Cases vides avant le 1er du mois -->
                        <?php for ($i = 1; $i < $premierJour; $i++): ?>
                            <span></span>
                        <?php endfor; ?>

                        <!-- Un jour = une case.
                             - jour avec évènement : lien vers la liste + infobulle (titre et lieu) au survol
                             - jour sans évènement : simple case -->
                        <?php for ($jour = 1; $jour <= $nbJours; $jour++): ?>
                            <?php if (isset($evenementsDuMois[$jour])): ?>
                                <a class="jour avec-event <?= $jour == $aujourdhui ? 'aujourdhui' : '' ?> <?= $jour < $aujourdhui ? 'passe' : '' ?>" href="#jour-<?= $jour ?>">
                                    <?= $jour ?>
                                    <?php if (count($evenementsDuMois[$jour]) > 1): ?>
                                        <small class="nb-event"><?= count($evenementsDuMois[$jour]) ?></small>
                                    <?php endif; ?>
                                    <span class="infobulle">
                                        <?php foreach ($evenementsDuMois[$jour] as $evenement): ?>
                                            <b><?= $evenement->getTitre() ?></b>
                                            <em><?= $evenement->getDescription() ?></em>
                                        <?php endforeach; ?>
                                    </span>
                                </a>
                            <?php else: ?>
                                <span class="jour <?= $jour == $aujourdhui ? 'aujourdhui' : '' ?> <?= $jour < $aujourdhui ? 'passe' : '' ?>"><?= $jour ?></span>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>

                    <div class="legende-calendrier">
                        <span><i class="pastille pleine"></i> Évènement à venir</span>
                        <span><i class="pastille claire"></i> Évènement passé</span>
                        <span><i class="pastille contour"></i> Aujourd'hui</span>
                    </div>
                    <p class="small-t mb-0 mt-2">Survolez un jour coloré pour voir l'évènement, cliquez pour le retrouver dans la liste.</p>
                </div>
            </div>

            <!-- Liste des évènements du mois -->
            <div class="col-lg-7">
                <div class="d-flex justify-content-between align-items-baseline mb-2">
                    <h5 class="section-title">Évènements de <?= $moisNoms[$mois - 1] ?></h5>
                    <a class="link-more" href="evenement.php">Voir tous les évènements →</a>
                </div>

                <?php if ($nbEvenementsMois == 0): ?>
                    <p class="muted">Aucun évènement prévu ce mois-ci.</p>
                <?php endif; ?>

                <!-- Liste déroulante : on peut faire défiler les évènements du mois -->
                <div class="liste-scroll">
                    <?php foreach ($evenementsDuMois as $jourEvenement => $evenementsDuJour): ?>
                        <!-- id="jour-N" : cible du clic sur le calendrier -->
                        <div class="groupe-jour" id="jour-<?= $jourEvenement ?>">
                            <?php foreach ($evenementsDuJour as $evenement): ?>
                                <a class="row-i text-decoration-none <?= $jourEvenement < $aujourdhui ? 'passe' : '' ?>" href="evenement.php">
                                    <div class="date">
                                        <span class="d-block fs-5"><?= $jourEvenement ?></span>
                                        <small><?= $moisCourts[$mois - 1] ?></small>
                                    </div>
                                    <div class="flex-grow-1 min-w-0">
                                        <h6 class="event-title"><?= $evenement->getTitre() ?></h6>
                                        <div class="event-lieu">
                                            <i class="bi bi-geo-alt"></i>
                                            <span><?= $evenement->getLieu() ?></span>
                                        </div>
                                    </div>
                                    <span class="tag"><?= $evenement->getNbrPlaces() ?> places</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ============ Offres ============ -->
        <section class="mt-5">
            <div class="d-flex justify-content-between align-items-baseline mb-3">
                <h5 class="section-title">Dernières offres</h5>
                <a class="link-more" href="offre.php">Voir toutes les offres →</a>
            </div>

            <div class="row g-3">
                <?php $nbOffresAffichees = 0; ?>
                <?php foreach ($offres as $offre): ?>
                    <?php
                    // On n'affiche que les offres ouvertes, et au maximum 4
                    if ($offre->getEtat() == 2 || $nbOffresAffichees == 4) {
                        continue;
                    }
                    $nbOffresAffichees++;
                    ?>
                    <div class="col-md-6">
                        <article class="offer-card h-100">
                            <div class="logo-sq">
                                <i class="bi bi-briefcase"></i>
                            </div>

                            <div class="flex-grow-1 min-w-0">
                                <div class="event-tags">
                                    <span class="tag"><?= $offre->getTypeOffre() ?></span>
                                    <span class="tag tag-ok">Ouvert</span>
                                </div>
                                <h6 class="event-title"><?= $offre->getTitre() ?></h6>
                                <div class="offer-meta">
                                    <span><i class="bi bi-cash-coin"></i> <?= number_format($offre->getSalaire(), 0, ',', ' ') ?> €/mois</span>
                                </div>
                                <p class="event-desc mt-2 mb-0"><?= $offre->getMission() ?></p>
                            </div>

                            <div class="offer-actions">
                                <a class="btn btn-outline-primary btn-sm" href="offre.php">Voir</a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>

                <?php if ($nbOffresAffichees == 0): ?>
                    <p class="muted">Aucune offre ouverte pour le moment.</p>
                <?php endif; ?>
            </div>
        </section>

    <?php else: ?>

        <a class="banner" href="connexion.php">
            <i class="bi bi-calendar-event"></i>
            <span>Connectez-vous pour consulter le calendrier des évènements et les dernières offres.</span>
            <span class="go">Se connecter →</span>
        </a>

    <?php endif; ?>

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
    <div class="container mt-2">© 2026 LPRS. Tous droits réservés.</div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>