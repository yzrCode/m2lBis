<header class="page-head">
  <div>
    <div class="page-head__row"><h1>Mon dossier</h1></div>
    <p class="page-head__lead">Consultez les informations et l’état du dossier associé à votre compte.</p>
  </div>
</header>

<section class="card" aria-labelledby="mon-dossier-title">
  <div class="card__head">
    <h2 class="card__title" id="mon-dossier-title">Mon dossier licencié</h2>
    <?php if ($dossier !== null): ?>
      <span class="badge badge--<?= echapperHtml($dossier['status']['tone']) ?>"><?= echapperHtml($dossier['status']['label']) ?></span>
    <?php endif; ?>
  </div>
  <div class="card__body">
    <?php if ($dossier === null): ?>
      <p class="empty">Aucun dossier n’est encore associé à votre compte. Contactez le secrétariat du club.</p>
    <?php else: ?>
      <dl class="record-details">
        <div><dt>Licencié</dt><dd><?= echapperHtml($dossier['name']) ?></dd></div>
        <div><dt>E-mail du dossier</dt><dd><?= echapperHtml($dossier['email']) ?></dd></div>
        <div><dt>Catégorie</dt><dd><?= echapperHtml($dossier['category']) ?></dd></div>
        <div><dt>Date de naissance</dt><dd><?= $dossier['birthdate'] === null ? 'Non renseignée' : echapperHtml((new DateTimeImmutable($dossier['birthdate']))->format('d/m/Y')) ?></dd></div>
        <div><dt>Créé le</dt><dd><?= echapperHtml($dossier['created']) ?></dd></div>
        <div><dt>Pièces reçues</dt><dd><?= (int) $dossier['received'] ?> sur <?= (int) $dossier['total'] ?></dd></div>
        <div><dt>Pièces manquantes</dt><dd><?= (int) $dossier['missing'] ?></dd></div>
      </dl>
      <p class="record-note">Le suivi actuel conserve le nombre de pièces reçues, mais pas leur nom ni leur fichier. Pour toute correction, contactez le secrétariat.</p>
    <?php endif; ?>
  </div>
</section>
