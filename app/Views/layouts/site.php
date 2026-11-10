<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= echapperHtml($club['name']) ?> · Site officiel</title>
<meta name="description" content="Suivez les résultats, les calendriers, les actualités et les événements de l’AS Nancy Lorraine.">
<script src="<?= echapperHtml(urlRessource('js/theme.js')) ?>"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,500..900&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= echapperHtml(urlRessource('css/base.css')) ?>">
<link rel="stylesheet" href="<?= echapperHtml(urlRessource('css/site.css')) ?>">
</head>
<body class="site">
<a class="skip-link" href="#contenu">Aller au contenu</a>
<?php require BASE_PATH . '/app/Views/partials/sprite.php'; ?>

<header class="site-header" id="top">
  <div class="wrap site-header__in">
    <a class="site-brand" href="/" aria-label="<?= echapperHtml($club['name']) ?>, accueil">
      <img class="site-brand__logo" src="/images/ecusson.png" alt="">
      <span><strong>ASNL</strong><small>AS Nancy Lorraine</small></span>
    </a>
    <nav class="site-nav" id="siteNav" aria-label="Navigation du site">
      <a href="#resultats">Résultats</a>
      <a href="#classements">Bilan équipes</a>
      <a href="#calendriers">Calendriers</a>
      <a href="#actualites">Actualités</a>
      <a href="#evenements">Événements</a>
      <a href="#inscriptions">Inscriptions</a>
    </nav>
    <div class="site-header__actions">
      <button class="icon-btn" type="button" data-theme-toggle aria-label="Changer de thème"></button>
      <?php if (!empty($member)): ?>
        <a class="btn btn--primary btn--sm" href="/tableau-de-bord">Mon tableau de bord</a>
      <?php else: ?>
        <a class="btn btn--primary btn--sm" href="/connexion"><svg class="ic ic--sm" aria-hidden="true"><use href="#i-lock"/></svg>Espace membre</a>
      <?php endif; ?>
      <button class="icon-btn site-burger" type="button" data-site-burger aria-controls="siteNav" aria-expanded="false" aria-label="Ouvrir le menu">
        <svg class="ic" aria-hidden="true"><use href="#i-menu"/></svg>
      </button>
    </div>
  </div>
</header>

<main id="contenu"><?= $content ?></main>

<footer class="site-footer">
  <div class="wrap site-footer__grid">
    <div>
      <a class="site-brand site-brand--light" href="/">
        <img class="site-brand__logo" src="/images/ecusson.png" alt="">
        <span><strong>ASNL</strong><small>AS Nancy Lorraine</small></span>
      </a>
      <p class="site-footer__about"><?= echapperHtml($club['name']) ?>, club de football fondé en <?= (int) $club['founded'] ?>, au cœur de la Lorraine.</p>
    </div>
    <div>
      <h2>Le club</h2>
      <address>
      <?= echapperHtml($club['address']) ?><br><?= echapperHtml($club['city']) ?>
      <?php if ($club['phone'] !== null && $club['phone'] !== ''): ?><br><a href="tel:<?= echapperHtml(preg_replace('/\s+/', '', $club['phone'])) ?>"><?= echapperHtml($club['phone']) ?></a><?php endif; ?>
      <?php if ($club['email'] !== null && $club['email'] !== ''): ?><br><a href="mailto:<?= echapperHtml($club['email']) ?>"><?= echapperHtml($club['email']) ?></a><?php endif; ?>
      </address>
    </div>
    <div>
      <h2>Permanence</h2>
      <?php if ($club['permanence'] !== null && $club['permanence'] !== ''): ?><p><?= echapperHtml($club['permanence']) ?></p><?php endif; ?>
      <p>Inscriptions et renseignements.</p>
    </div>
    <div>
      <h2>Liens utiles</h2>
      <ul>
        <li><a href="#inscriptions">S'inscrire</a></li>
        <li><a href="/connexion">Espace membre</a></li>
      </ul>
    </div>
  </div>
  <div class="wrap site-footer__legal">
    <p>© <?= date('Y') ?> <?= echapperHtml($club['name']) ?>. Tous droits réservés.</p>
  </div>
</footer>

<script src="<?= echapperHtml(urlRessource('js/site.js')) ?>" defer></script>
</body>
</html>
