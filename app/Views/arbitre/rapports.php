<header class="referee-titlebar referee-titlebar--reports">
  <div>
    <p class="referee-eyebrow">Après-match <span> / </span> Feuille officielle</p>
    <h1>Rapports de match</h1>
    <p>Chaque feuille reprend le score, la discipline et tes observations d’arbitre.</p>
  </div>
  <a class="btn btn--ghost" href="/designations">Mes désignations <span aria-hidden="true">↗</span></a>
</header>

<section class="referee-report-list">
  <?php if ($matchs === []): ?>
    <div class="report-empty-state">
      <span class="report-empty-state__whistle" aria-hidden="true">〰</span>
      <div><p class="referee-eyebrow">Feuilles de match</p><h2>Tout est à jour.</h2><p>Après un match accepté, sa feuille officielle sera prête à compléter ici.</p></div>
      <a href="/designations" class="btn btn--primary">Voir mes matchs</a>
    </div>
  <?php endif; ?>
  <?php foreach ($matchs as $match): ?>
    <?php
      $domicile = (bool) $match['domicile'];
      $homeTeam = $domicile ? 'ASNL ' . $match['nom_equipes'] : $match['adversaire'];
      $awayTeam = $domicile ? $match['adversaire'] : 'ASNL ' . $match['nom_equipes'];
    ?>
    <article class="referee-report-card">
      <div class="referee-report-card__head">
        <div>
          <span class="referee-eyebrow">Feuille <?= echapperHtml(date('d.m.Y', strtotime($match['date_heure']))) ?> <span> / </span> <?= echapperHtml($match['role_arbitre']) ?></span>
          <p class="referee-report-card__venue"><?= echapperHtml($match['lieu'] ?: 'Lieu non renseigné') ?></p>
        </div>
        <?php if ($match['id_rapports_match']): ?>
          <?php [$statutRapport, $tonRapport] = match ($match['statut_rapport']) { 'valide' => ['Validé', 'ok'], 'a_completer' => ['À compléter', 'warn'], default => ['Soumis', 'neutral'] }; ?>
          <span class="badge badge--<?= echapperHtml($tonRapport) ?>"><?= echapperHtml($statutRapport) ?></span>
        <?php else: ?>
          <span class="badge badge--warn">À rédiger</span>
        <?php endif; ?>
      </div>
      <div class="referee-scoreboard">
        <div class="referee-scoreboard__team"><span class="referee-scoreboard__crest"><?= echapperHtml(mb_substr($homeTeam, 0, 1)) ?></span><span><?= echapperHtml($homeTeam) ?></span></div>
        <div class="referee-scoreboard__score">
          <strong><?= $match['score_domicile'] === null ? '–' : (int) $match['score_domicile'] ?></strong>
          <span>VS</span>
          <strong><?= $match['score_exterieur'] === null ? '–' : (int) $match['score_exterieur'] ?></strong>
        </div>
        <div class="referee-scoreboard__team referee-scoreboard__team--away"><span class="referee-scoreboard__crest"><?= echapperHtml(mb_substr($awayTeam, 0, 1)) ?></span><span><?= echapperHtml($awayTeam) ?></span></div>
      </div>
      <form class="referee-form referee-report-form" method="post" action="/rapports-match">
        <?= champCsrf() ?>
        <input type="hidden" name="match_id" value="<?= (int) $match['id_matchs'] ?>">
        <div class="report-form__columns">
          <div class="report-form__scores">
            <p class="report-form__legend"><span>01</span> Score final</p>
            <div class="referee-report-form__scores">
              <label><span><?= echapperHtml($homeTeam) ?></span><input type="number" name="score_domicile" min="0" max="255" value="<?= echapperHtml($match['score_domicile'] ?? '') ?>" required></label>
              <span class="referee-report-form__separator">—</span>
              <label><span><?= echapperHtml($awayTeam) ?></span><input type="number" name="score_exterieur" min="0" max="255" value="<?= echapperHtml($match['score_exterieur'] ?? '') ?>" required></label>
            </div>
          </div>
          <div class="report-form__discipline">
            <p class="report-form__legend"><span>02</span> Discipline</p>
            <div class="referee-form__grid">
              <label class="field-block"><span>🟨 Cartons jaunes</span><input type="number" name="cartons_jaunes" min="0" max="255" value="<?= (int) ($match['cartons_jaunes'] ?? 0) ?>" required></label>
              <label class="field-block"><span>🟥 Cartons rouges</span><input type="number" name="cartons_rouges" min="0" max="255" value="<?= (int) ($match['cartons_rouges'] ?? 0) ?>" required></label>
            </div>
          </div>
        </div>
        <label class="field-block report-form__remarks"><span><b>03</b> Observations de l’arbitre</span><textarea name="remarques" rows="3" maxlength="5000" placeholder="Faits de jeu, incidents ou éléments à signaler…"><?= echapperHtml($match['remarques'] ?? '') ?></textarea></label>
        <div class="referee-report-form__footer">
          <span>Rapport rattaché au match du <?= echapperHtml(date('d/m/Y', strtotime($match['date_heure']))) ?></span>
          <button class="btn btn--primary" type="submit"><?= $match['id_rapports_match'] ? 'Enregistrer les modifications' : 'Soumettre la feuille' ?> <span aria-hidden="true">→</span></button>
        </div>
      </form>
    </article>
  <?php endforeach; ?>
</section>
