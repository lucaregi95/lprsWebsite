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

    // ----- Offres : les plus récentes en premier, et nombre d'offres ouvertes -----
    $offres = array_reverse($offres);
    $nbOffresOuvertes = 0;
    foreach ($offres as $offre) {
        if ($offre->getEtat() != 2) {
            $nbOffresOuvertes++;
        }
    }

    // ----- Posts du forum général (comme dans forum.php, selon le rôle) -----
    $role = $_SESSION['role'] ?? '';
    $estAdmin = isset($_SESSION['statut_validation']) && $_SESSION['statut_validation'] == 'admin';
    $peutVoirForum = ($estAdmin || $role == 'etudiant' || $role == 'alumni' || $role == 'entreprise');

    $postsForum = [];
    if ($peutVoirForum) {
        $connexionBdd = (new Bdd())->getConnexionBdd();
        $sql = "SELECT post.id_post, post.titre, post.date_post, utilisateur.nom, utilisateur.prenom,
                       (SELECT COUNT(*) FROM reponse WHERE reponse.ref_post = post.id_post) AS nb_reponses
                FROM post
                INNER JOIN utilisateur ON post.ref_utilisateur = utilisateur.id_utilisateur
                WHERE post.categorie_post = 'Général'
                ORDER BY post.date_post DESC
                LIMIT 3";
        $req = $connexionBdd->prepare($sql);
        $req->execute();
        $postsForum = $req->fetchAll(PDO::FETCH_ASSOC);
    }

    // ----- Calendrier -----
    $moisNoms = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $moisCourts = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

    // Mois affiché dans le CALENDRIER : 0 = mois en cours, 1 = mois suivant... jusqu'à 12.
    // On accepte uniquement ces valeurs (donc jamais de mois passé). La LISTE reste toujours sur le mois en cours.
    $decalage = 0;
    if (isset($_GET['mois']) && in_array($_GET['mois'], ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'], true)) {
        $decalage = $_GET['mois'];
    }
    $debutMois = mktime(0, 0, 0, date('n') + $decalage, 1, date('Y'));   // 1er jour du mois affiché

    $aujourdhui = date('j');                  // jour du mois (1 à 31)
    $moisCourant = date('n');                 // mois en cours (1 à 12)
    $mois = date('n', $debutMois);            // mois affiché dans le calendrier
    $annee = date('Y', $debutMois);
    $nbJours = date('t', $debutMois);         // nombre de jours dans le mois affiché
    $premierJour = date('N', $debutMois);     // 1 = lundi ... 7 = dimanche
    $estMoisCourant = ($decalage == 0);

    // On classe les évènements par jour : [jour => [évènement, évènement...]]
    $evenementsDuMois = [];          // pour la LISTE (mois en cours)
    $evenementsCalendrier = [];      // pour le CALENDRIER (mois affiché)
    $nbEvenementsMois = 0;
    $nbEvenementsCalendrier = 0;
    foreach ($evenements as $evenement) {
        $dateEvenement = strtotime($evenement->getDateEvenement());
        if (date('n Y', $dateEvenement) == date('n Y')) {
            $evenementsDuMois[date('j', $dateEvenement)][] = $evenement;
            $nbEvenementsMois++;
        }
        if (date('n Y', $dateEvenement) == date('n Y', $debutMois)) {
            $evenementsCalendrier[date('j', $dateEvenement)][] = $evenement;
            $nbEvenementsCalendrier++;
        }
    }
    ksort($evenementsDuMois);
    ksort($evenementsCalendrier);

    // Liste à droite du calendrier : les 3 prochains évènements du mois en cours (à partir d'aujourd'hui)
    $evenementsListe = [];
    $nbEvenementsListe = 0;
    foreach ($evenementsDuMois as $jourEvenement => $evenementsDuJour) {
        foreach ($evenementsDuJour as $evenement) {
            if ($jourEvenement >= $aujourdhui && $nbEvenementsListe < 3) {
                $evenementsListe[$jourEvenement][] = $evenement;
                $nbEvenementsListe++;
            }
        }
    }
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
                    <a class="nav-link active" href="accueil.php">Accueil</a>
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
                        <?php if($_SESSION["role"] == "alumni" || $_SESSION["role"] == "partenaire") { ?>
                        <li class="nav-item">
                            <a class="nav-link" href="entreprise.php">Entreprise</a>

                        </li>
                    <?php }} ?>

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

    <!-- ============ Présentation du lycée (visible par tous) ============ -->
    <section class="presentation">
        <div class="eyebrow">À propos</div>
        <h2 class="presentation-titre">Le lycée Robert Schuman</h2>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="box presentation-col">
                    <h6>Notre histoire</h6>
                    <p>
                        L’établissement a été créé en 1920 par quelques ingénieurs centraliens chrétiens qui fondèrent une association pour alphabétiser des jeunes gens en difficultés : c’était la naissance de « l’Entraide Éducative ».
                    </p>
                    <p>
                        Plus tard, s’ajouteront différentes formations professionnelles pour devenir le Lycée privé Robert Schuman, sous contrat d’association avec l’État.
                    </p>

                    <h6 class="mt-4">Nos valeurs</h6>
                    <p>
                        Aujourd’hui, le lycée compte <strong class="chiffre">450 élèves</strong>, guidés par une équipe exigeante. Son objectif est non seulement de donner une formation professionnelle et une formation générale, mais aussi une formation humaine fondée sur <strong>la ponctualité</strong>, <strong>l’assiduité</strong>, <strong>la rigueur</strong>, <strong>le respect de soi et des autres</strong> ainsi que <strong>le sens de l’effort</strong>.
                    </p>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="box presentation-col">
                    <h6>Nos formations</h6>

                    <div class="groupe-titre">3e</div>
                    <ul class="liste-formations">
                        <li>3e Prépa-Pro <small>Découverte Professionnelle</small></li>
                    </ul>

                    <div class="groupe-titre">Bac Professionnel · 3 ans</div>
                    <ul class="liste-formations">
                        <li>Technicien en Réalisation de Produit Mécanique (TRPM)</li>
                        <li>Maintenance des Equipements Industriels (MEI)</li>
                        <li>Cybersécurité, Informatique et Réseau, Electronique (CIEL) <small>Option Télécommunications et réseaux informatiques</small></li>
                    </ul>

                    <div class="groupe-titre">Bac Technologique</div>
                    <ul class="liste-formations">
                        <li>STI2D <small>Options SIN et ITEC</small></li>
                    </ul>

                    <div class="groupe-titre">BTS</div>
                    <ul class="liste-formations">
                        <li>Services Informatiques aux Organisations (SIO) <small>Alternance uniquement la 2ème année</small></li>
                        <li>Conception des Processus de Réalisation de Produits (CPRP) <small>Ouverture rentrée 2016 · Contrat de professionnalisation sur les 2 ans</small></li>
                        <li>Maintenance des systèmes (MS) <small>Contrat de professionnalisation sur les 2 ans</small></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <?php if (isset($_SESSION["id_utilisateur"])): ?>

        <!-- ============ Calendrier + évènements du mois ============ -->
        <div class="row g-4">

            <!-- Calendrier -->
            <div class="col-lg-5">
                <div class="box h-100" id="calendrier">
                    <!-- Navigation : on peut aller vers les mois suivants (jusqu'à 12 mois), jamais avant le mois en cours -->
                    <div class="calendrier-titre">
                        <?php if ($decalage > 0): ?>
                            <a class="cal-nav" href="accueil.php?mois=<?= $decalage - 1 ?>#calendrier" aria-label="Mois précédent"><i class="bi bi-chevron-left"></i></a>
                        <?php else: ?>
                            <span class="cal-nav disabled"><i class="bi bi-chevron-left"></i></span>
                        <?php endif; ?>

                        <h6 class="mb-0 text-center flex-grow-1"><?= ucfirst($moisNoms[$mois - 1]) ?> <?= $annee ?></h6>

                        <?php if ($decalage < 12): ?>
                            <a class="cal-nav" href="accueil.php?mois=<?= $decalage + 1 ?>#calendrier" aria-label="Mois suivant"><i class="bi bi-chevron-right"></i></a>
                        <?php else: ?>
                            <span class="cal-nav disabled"><i class="bi bi-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="tag"><?= $nbEvenementsCalendrier ?> évènement<?= $nbEvenementsCalendrier > 1 ? 's' : '' ?></span>
                        <?php if (!$estMoisCourant): ?>
                            <a class="link-more" href="accueil.php#calendrier">Revenir au mois en cours</a>
                        <?php endif; ?>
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
                             - jour avec évènement : infobulle (titre et lieu) au survol.
                               Si l'évènement est dans la liste à droite, le lien y mène. Sinon (autre jour ou autre mois), il mène à la page Évènement.
                             - jour sans évènement : simple case -->
                        <?php for ($jour = 1; $jour <= $nbJours; $jour++): ?>
                            <?php if (isset($evenementsCalendrier[$jour])): ?>
                                <a class="jour avec-event <?= ($estMoisCourant && $jour == $aujourdhui) ? 'aujourdhui' : '' ?> <?= ($estMoisCourant && $jour < $aujourdhui) ? 'passe' : '' ?>" href="<?= ($estMoisCourant && isset($evenementsListe[$jour])) ? '#jour-' . $jour : 'evenement.php' ?>">
                                    <?= $jour ?>
                                    <?php if (count($evenementsCalendrier[$jour]) > 1): ?>
                                        <small class="nb-event"><?= count($evenementsCalendrier[$jour]) ?></small>
                                    <?php endif; ?>
                                    <span class="infobulle">
                                        <?php foreach ($evenementsCalendrier[$jour] as $evenement): ?>
                                            <b><?= $evenement->getTitre() ?></b>
                                            <em><?= $evenement->getDescription() ?></em>
                                        <?php endforeach; ?>
                                    </span>
                                </a>
                            <?php else: ?>
                                <span class="jour <?= ($estMoisCourant && $jour == $aujourdhui) ? 'aujourdhui' : '' ?> <?= ($estMoisCourant && $jour < $aujourdhui) ? 'passe' : '' ?>"><?= $jour ?></span>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>

                    <div class="legende-calendrier">
                        <span><i class="pastille pleine"></i> Évènement à venir</span>
                        <span><i class="pastille claire"></i> Évènement passé</span>
                        <span><i class="pastille contour"></i> Aujourd'hui</span>
                    </div>
                    <p class="small-t mb-0 mt-2">
                        Survolez un jour coloré pour voir l'évènement, cliquez pour y accéder.
                    </p>
                </div>
            </div>

            <!-- Liste des évènements du mois -->
            <div class="col-lg-7">
                <div class="mb-2">
                    <h5 class="section-title">Prochains évènements</h5>
                </div>

                <?php if ($nbEvenementsListe == 0): ?>
                    <p class="muted">Aucun évènement à venir ce mois-ci.</p>
                <?php endif; ?>

                <!-- 3 évènements maximum, les plus proches d'abord -->
                <?php foreach ($evenementsListe as $jourEvenement => $evenementsDuJour): ?>
                    <!-- id="jour-N" : cible du clic sur le calendrier -->
                    <div class="groupe-jour" id="jour-<?= $jourEvenement ?>">
                        <?php foreach ($evenementsDuJour as $evenement): ?>
                            <a class="row-i text-decoration-none" href="evenement.php">
                                <div class="date">
                                    <span class="d-block fs-5"><?= $jourEvenement ?></span>
                                    <small><?= $moisCourts[$moisCourant - 1] ?></small>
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

                <!-- Bouton vers la page Évènement -->
                <div class="mt-2">
                    <a class="btn btn-outline-primary" href="evenement.php">Voir tous les évènements</a>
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
                    // On n'affiche que les offres ouvertes, et au maximum 3 (les plus récentes)
                    if ($offre->getEtat() == 2 || $nbOffresAffichees == 3) {
                        continue;
                    }
                    $nbOffresAffichees++;
                    ?>
                    <div class="col-12">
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

            <!-- Bouton affiché seulement s'il reste des offres non affichées -->
            <?php if ($nbOffresOuvertes > 3): ?>
                <div class="text-center mt-3">
                    <a class="btn btn-outline-primary" href="offre.php">Voir les autres offres (<?= $nbOffresOuvertes - 3 ?>)</a>
                </div>
            <?php endif; ?>
        </section>

        <!-- ============ Forum général ============ -->
        <?php if ($peutVoirForum): ?>
            <section class="mt-5">
                <div class="d-flex justify-content-between align-items-baseline mb-3">
                    <h5 class="section-title">Posts du forum général</h5>
                    <a class="link-more" href="forum.php?categorie_post=G%C3%A9n%C3%A9ral">Voir le forum →</a>
                </div>

                <?php if (empty($postsForum)): ?>
                    <p class="muted">Aucun post dans le forum général pour le moment.</p>
                <?php endif; ?>

                <?php foreach ($postsForum as $post): ?>
                    <a class="row-i text-decoration-none" href="sujet.php?id=<?= $post['id_post'] ?>">
                        <div class="logo-sq">
                            <i class="bi bi-chat-dots"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <h6 class="event-title"><?= $post['titre'] ?></h6>
                            <div class="small-t">
                                Par <?= $post['prenom'] . ' ' . $post['nom'] ?> · <?= date('d/m/Y', strtotime($post['date_post'])) ?>
                            </div>
                        </div>
                        <span class="tag"><?= $post['nb_reponses'] ?> réponse<?= $post['nb_reponses'] > 1 ? 's' : '' ?></span>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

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