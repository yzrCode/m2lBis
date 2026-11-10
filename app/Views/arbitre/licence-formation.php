<header class="referee-titlebar referee-titlebar--profile">
  <div>
    <p class="referee-eyebrow">Identité sportive <span> / </span> Développement professionnel</p>
    <h1>Mon parcours d’arbitre</h1>
    <p>Ta licence et tes formations réunies dans un même carnet de carrière.</p>
  </div>
</header>

<section class="referee-profile-layout">
  <section class="referee-credential" aria-labelledby="license-title">
    <div class="referee-credential__card">
      <div class="referee-credential__top">
        <span>ASNL · PÔLE ARBITRAGE</span>
        <span class="referee-credential__crest" aria-hidden="true">M</span>
      </div>
      <div class="referee-credential__seal" aria-hidden="true">AR<br><span>ESPACE ARBITRE</span></div>
      <p class="referee-credential__label">LICENCE D’ARBITRE</p>
      <h2 id="license-title"><?= echapperHtml(trim($user['prenom'] . ' ' . $user['nom'])) ?></h2>
      <p class="referee-credential__number"><?= echapperHtml($licence['numero_licence'] ?? 'NUMÉRO À RENSEIGNER') ?></p>
      <div class="referee-credential__footer">
        <span><?= echapperHtml(($licence['niveau_qualification'] ?? '') ?: 'Niveau à renseigner') ?></span>
        <span><?= $licence && $licence['date_expiration'] ? 'VALABLE JUSQU’AU ' . echapperHtml(date('d.m.Y', strtotime($licence['date_expiration']))) : 'VALIDITÉ NON RENSEIGNÉE' ?></span>
      </div>
    </div>
    <div class="referee-credential__form">
      <div class="referee-section-heading">
        <div><p class="referee-eyebrow">Informations officielles</p><h2>Ma licence</h2></div>
        <?php if ($licence !== null): ?>
          <?php [$libelleLicence, $tonLicence] = match ($licence['statut_licence']) { 'valide' => ['Vérifiée', 'ok'], 'expiree' => ['Expirée', 'danger'], default => ['À vérifier', 'warn'] }; ?>
          <span class="badge badge--<?= $tonLicence ?>"><?= $libelleLicence ?></span>
        <?php endif; ?>
      </div>
      <form class="referee-form" method="post" action="/licence-arbitre">
        <?= champCsrf() ?>
        <div class="referee-form__grid">
          <label class="field-block"><span>Numéro de licence</span><input type="text" name="numero_licence" maxlength="60" value="<?= echapperHtml($ancienneSaisie['numero_licence'] ?? $licence['numero_licence'] ?? '') ?>"></label>
          <label class="field-block"><span>Catégorie d’arbitrage</span><input type="text" name="categorie_arbitrage" maxlength="100" value="<?= echapperHtml($ancienneSaisie['categorie_arbitrage'] ?? $licence['categorie_arbitrage'] ?? '') ?>" placeholder="Ex. Jeunes"></label>
        </div>
        <div class="referee-form__grid">
          <label class="field-block"><span>Date de délivrance</span><input type="date" name="date_delivrance" value="<?= echapperHtml($ancienneSaisie['date_delivrance'] ?? $licence['date_delivrance'] ?? '') ?>"></label>
          <label class="field-block"><span>Date d’expiration</span><input type="date" name="date_expiration" value="<?= echapperHtml($ancienneSaisie['date_expiration'] ?? $licence['date_expiration'] ?? '') ?>"></label>
        </div>
        <p class="referee-license-note">Après modification, les informations sont enregistrées en attente de vérification.</p>
        <label class="field-block"><span>Niveau de qualification</span><input type="text" name="niveau_qualification" maxlength="100" value="<?= echapperHtml($ancienneSaisie['niveau_qualification'] ?? $licence['niveau_qualification'] ?? '') ?>" placeholder="Ex. Régional"></label>
        <button class="btn btn--primary" type="submit">Mettre à jour mon profil officiel <span aria-hidden="true">→</span></button>
      </form>
    </div>
  </section>

  <section class="referee-career" aria-labelledby="training-title">
    <div class="referee-career__heading">
      <p class="referee-eyebrow">Progression continue</p>
      <h2 id="training-title">Carnet de formation</h2>
      <p>Chaque formation enrichit ton expérience et ton dossier sportif.</p>
    </div>
    <form class="referee-form referee-training-form" method="post" action="/licence-arbitre/formations">
        <?= champCsrf() ?>
        <div class="referee-form__grid">
          <label class="field-block"><span>Formation suivie</span><input type="text" name="titre" maxlength="160" value="<?= echapperHtml($ancienneSaisie['titre'] ?? '') ?>" required placeholder="Ex. Recyclage annuel"></label>
          <label class="field-block"><span>Organisme</span><input type="text" name="organisme" maxlength="160" value="<?= echapperHtml($ancienneSaisie['organisme'] ?? '') ?>" required placeholder="Ex. District"></label>
        </div>
        <div class="referee-form__grid">
          <label class="field-block"><span>Date</span><input type="date" name="date_formation" value="<?= echapperHtml($ancienneSaisie['date'] ?? '') ?>" required></label>
          <label class="field-block"><span>Frais (€)</span><input type="number" name="frais" min="0" max="999999.99" step="0.01" value="<?= echapperHtml($ancienneSaisie['frais'] ?? '0') ?>" required></label>
        </div>
        <button class="btn btn--ghost" type="submit">Ajouter une étape <span aria-hidden="true">+</span></button>
    </form>
    <div class="training-timeline">
        <?php if ($formations === []): ?>
          <div class="training-timeline__empty"><span>01</span><p>Ton parcours commence ici.<br>Ajoute ta première formation ci-dessus.</p></div>
        <?php else: ?>
          <?php foreach ($formations as $formation): ?>
            <article class="training-timeline__item">
              <div class="training-timeline__marker" aria-hidden="true"></div>
              <time datetime="<?= echapperHtml($formation['date_formation']) ?>"><?= echapperHtml(date('d.m.Y', strtotime($formation['date_formation']))) ?></time>
              <div class="training-timeline__content">
                <span>FORMATION · <?= echapperHtml($formation['organisme']) ?></span>
                <strong><?= echapperHtml($formation['titre_formation']) ?></strong>
                <small>Frais déclarés : <?= echapperHtml(number_format((float) $formation['frais'], 2, ',', ' ')) ?> €</small>
              </div>
              <span class="badge badge--<?= $formation['statut_validation'] === 'validee' ? 'ok' : 'neutral' ?>"><?= $formation['statut_validation'] === 'validee' ? 'Validée' : 'Déclarée' ?></span>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
    </div>
  </section>
</section>
