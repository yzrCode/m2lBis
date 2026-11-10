<header class="convocation-heading">
  <div class="convocation-heading__intro">
    <p class="convocation-eyebrow">Mon espace <span>/</span> Jour de match</p>
    <h1>Mes convocations</h1>
    <p>Retrouvez vos prochaines rencontres et indiquez votre disponibilité à votre éducateur.</p>
  </div>
  <div class="convocation-heading__mark" aria-hidden="true">
    <span>11</span>
    <i></i><i></i><i></i><i></i><i></i>
  </div>
</header>

<section class="member-convocations" aria-labelledby="member-convocations-title">
  <div class="convocation-section-heading">
    <div>
      <p class="convocation-eyebrow">Votre calendrier</p>
      <h2 id="member-convocations-title">Prochains matchs</h2>
    </div>
    <span class="convocation-count"><?= count($convocations) ?></span>
  </div>

  <?php if ($convocations === []): ?>
    <div class="convocation-empty">
      <span class="convocation-empty__icon" aria-hidden="true">◷</span>
      <div>
        <h2>Aucune convocation à venir</h2>
        <p>Lorsqu’un éducateur vous convoquera pour un match, vous pourrez répondre depuis cette page.</p>
        <a class="btn btn--ghost" href="/calendrier">Consulter le calendrier</a>
      </div>
    </div>
  <?php else: ?>
    <div class="member-convocation-list">
      <?php foreach ($convocations as $convocation): ?>
        <?php
          $dateMatch = new \DateTimeImmutable($convocation['date_heure']);
          $domicile = (bool) $convocation['domicile'];
          $titreMatch = $domicile
              ? 'ASNL ' . $convocation['nom_equipes'] . ' – ' . $convocation['adversaire']
              : $convocation['adversaire'] . ' – ASNL ' . $convocation['nom_equipes'];
          $statut = $convocation['statut_reponse'];
          $libelleStatut = match ($statut) {
              'present' => 'Vous serez présent',
              'absent' => 'Vous serez absent',
              default => 'Réponse attendue',
          };
        ?>
        <article class="member-convocation">
          <div class="member-convocation__date">
            <strong><?= echapperHtml($dateMatch->format('d')) ?></strong>
            <span><?= echapperHtml(mb_strtoupper(\App\Core\DatesFrancaises::mois($dateMatch, true))) ?></span>
            <small><?= echapperHtml($dateMatch->format('Y')) ?></small>
          </div>
          <div class="member-convocation__details">
            <span class="convocation-eyebrow"><?= echapperHtml($convocation['nom_equipes']) ?></span>
            <h3><?= echapperHtml($titreMatch) ?></h3>
            <p>
              <?= echapperHtml(\App\Core\DatesFrancaises::jourSemaine($dateMatch)) ?>
              · <?= echapperHtml(\App\Core\DatesFrancaises::heure($dateMatch)) ?>
              <?= $convocation['lieu'] ? ' · ' . echapperHtml($convocation['lieu']) : '' ?>
            </p>
          </div>
          <div class="member-convocation__response">
            <span class="convocation-status convocation-status--<?= echapperHtml($statut) ?>"><i></i><?= echapperHtml($libelleStatut) ?></span>
            <div class="member-convocation__actions">
              <form method="post" action="/convocations/repondre">
                <?= champCsrf() ?>
                <input type="hidden" name="id_convocation" value="<?= (int) $convocation['id_convocations'] ?>">
                <input type="hidden" name="statut" value="present">
                <button class="btn <?= $statut === 'present' ? 'btn--primary' : 'btn--ghost' ?> btn--sm" type="submit"<?= $statut === 'present' ? ' aria-pressed="true"' : '' ?>>Présent</button>
              </form>
              <form method="post" action="/convocations/repondre">
                <?= champCsrf() ?>
                <input type="hidden" name="id_convocation" value="<?= (int) $convocation['id_convocations'] ?>">
                <input type="hidden" name="statut" value="absent">
                <button class="btn <?= $statut === 'absent' ? 'btn--primary' : 'btn--ghost' ?> btn--sm" type="submit"<?= $statut === 'absent' ? ' aria-pressed="true"' : '' ?>>Absent</button>
              </form>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
