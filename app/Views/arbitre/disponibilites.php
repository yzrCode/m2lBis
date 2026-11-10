<header class="referee-titlebar referee-titlebar--availability">
  <div>
    <p class="referee-eyebrow">Préparation de saison <span> / </span> Planning personnel</p>
    <h1>Mes disponibilités</h1>
    <p>Un planning à jour permet au club de te désigner au bon moment.</p>
  </div>
  <div class="availability-key"><span><i class="availability-key__yes"></i>Disponible</span><span><i class="availability-key__no"></i>Indisponible</span></div>
</header>

<section class="referee-availability-layout">
  <article class="availability-compose">
    <div class="availability-compose__intro">
      <span class="availability-compose__glyph" aria-hidden="true">+</span>
      <p class="referee-eyebrow">Nouvelle période</p>
      <h2>Ton planning,<br>à ta main.</h2>
      <p>Déclare une plage de dates, que tu sois disponible ou non. Tu peux la modifier à tout moment.</p>
    </div>
    <div class="availability-compose__form">
      <form class="referee-form" method="post" action="/disponibilites">
        <?= champCsrf() ?>
        <div class="referee-form__grid">
          <label class="field-block"><span>Du</span><input type="date" name="date_debut" value="<?= echapperHtml($ancienneSaisie['date_debut'] ?? '') ?>" required></label>
          <label class="field-block"><span>Au</span><input type="date" name="date_fin" value="<?= echapperHtml($ancienneSaisie['date_fin'] ?? '') ?>" required></label>
        </div>
        <label class="field-block">
          <span>État</span>
          <select name="est_disponible" required>
            <option value="1"<?= ($ancienneSaisie['est_disponible'] ?? '1') === '1' ? ' selected' : '' ?>>Disponible</option>
            <option value="0"<?= ($ancienneSaisie['est_disponible'] ?? '') === '0' ? ' selected' : '' ?>>Indisponible</option>
          </select>
        </label>
        <label class="field-block"><span>Commentaire (facultatif)</span><textarea name="commentaire" rows="3" maxlength="500" placeholder="Précision sur la période"><?= echapperHtml($ancienneSaisie['commentaire'] ?? '') ?></textarea></label>
        <button class="btn btn--primary" type="submit">Enregistrer la période</button>
      </form>
    </div>
  </article>

  <section class="availability-agenda" aria-labelledby="availability-title">
    <div class="availability-agenda__heading">
      <div>
        <p class="referee-eyebrow">Mon agenda</p>
        <h2 id="availability-title">Périodes déclarées</h2>
      </div>
      <span class="availability-agenda__count"><?= count($disponibilites) ?></span>
    </div>
      <?php if ($disponibilites === []): ?>
        <div class="availability-agenda__empty"><span aria-hidden="true">◷</span><strong>Ton agenda est libre</strong><p>Les périodes que tu ajouteras seront affichées ici par ordre chronologique.</p></div>
      <?php else: ?>
        <div class="availability-list">
          <?php foreach ($disponibilites as $disponibilite): ?>
            <?php $dateDebut = new \DateTimeImmutable($disponibilite['date_debut']); ?>
            <article class="availability-item availability-item--<?= (int) $disponibilite['est_disponible'] === 1 ? 'yes' : 'no' ?>">
              <div class="availability-item__date">
                <strong><?= echapperHtml($dateDebut->format('d')) ?></strong>
                <span><?= echapperHtml(mb_strtoupper(\App\Core\DatesFrancaises::mois($dateDebut, true))) ?></span>
              </div>
              <div class="availability-item__main">
                <strong><?= (int) $disponibilite['est_disponible'] === 1 ? 'Disponible pour arbitrer' : 'Indisponible' ?></strong>
                <span>
                  <?= echapperHtml($dateDebut->format('d/m/Y')) ?>
                  <?= $disponibilite['date_fin'] !== $disponibilite['date_debut'] ? ' → ' . echapperHtml((new \DateTimeImmutable($disponibilite['date_fin']))->format('d/m/Y')) : '' ?>
                  <?= $disponibilite['commentaire'] ? ' · ' . echapperHtml($disponibilite['commentaire']) : '' ?>
                </span>
              </div>
              <form method="post" action="/disponibilites/<?= (int) $disponibilite['id_disponibilites'] ?>/supprimer">
                <?= champCsrf() ?>
                <button class="btn btn--ghost btn--sm" type="submit">Supprimer</button>
              </form>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
  </section>
</section>
