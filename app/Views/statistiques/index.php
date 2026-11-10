<?php
$estEducateur = ($user['role'] ?? '') === 'educateur';
$libellesPresence = [
    'present' => 'Présent',
    'absent' => 'Absent',
    'retard' => 'En retard',
    'excuse' => 'Excusé',
];
$titreMatch = static fn (array $match): string => (bool) $match['domicile']
    ? 'ASNL ' . $match['nom_equipes'] . ' – ' . $match['adversaire']
    : $match['adversaire'] . ' – ASNL ' . $match['nom_equipes'];
?>

<header class="page-head">
  <div>
    <div class="page-head__row"><h1><?= $estEducateur ? 'Statistiques joueurs' : 'Mes performances' ?></h1></div>
    <p class="page-head__lead"><?= $estEducateur
      ? 'Renseignez les statistiques et appréciations des joueurs de vos équipes.'
      : 'Retrouvez les statistiques attribuées par votre éducateur après les rencontres.' ?></p>
  </div>
</header>

<?php if ($estEducateur): ?>
  <section class="card" aria-labelledby="stats-match-title">
    <div class="card__head">
      <h2 class="card__title" id="stats-match-title">Rencontre</h2>
      <?php if ($matchSelectionne !== null): ?>
        <span class="badge badge--neutral"><?= (int) $matchSelectionne['joueurs_renseignes'] ?> / <?= (int) $matchSelectionne['total_joueurs'] ?> joueurs renseignés</span>
      <?php endif; ?>
    </div>
    <div class="card__body">
      <?php if ($matchs === []): ?>
        <p class="empty">Aucune rencontre n’est rattachée à vos équipes.</p>
      <?php else: ?>
        <form class="stats-match-select" method="get" action="/statistiques">
          <label for="stats-match">Choisissez une rencontre</label>
          <select id="stats-match" name="match">
            <?php foreach ($matchs as $match): ?>
              <option value="<?= (int) $match['id_matchs'] ?>"<?= (int) $match['id_matchs'] === (int) $matchSelectionne['id_matchs'] ? ' selected' : '' ?>>
                <?= echapperHtml((new DateTimeImmutable($match['date_heure']))->format('d/m/Y')) ?> · <?= echapperHtml($titreMatch($match)) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn--ghost" type="submit">Afficher</button>
        </form>

        <h3 class="stats-match-title"><?= echapperHtml($titreMatch($matchSelectionne)) ?></h3>
        <?php if ($joueurs === []): ?>
          <p class="empty">Aucun joueur actif n’est inscrit dans l’effectif de cette équipe.</p>
        <?php else: ?>
          <form method="post" action="/statistiques">
            <?= champCsrf() ?>
            <input type="hidden" name="id_match" value="<?= (int) $matchSelectionne['id_matchs'] ?>">
            <div class="table-wrap">
              <table class="tbl stats-table">
                <thead>
                  <tr>
                    <th scope="col">Joueur</th>
                    <th scope="col">Présence</th>
                    <th scope="col">Buts</th>
                    <th scope="col">Passes décisives</th>
                    <th scope="col">Note / 10</th>
                    <th scope="col">Commentaire</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($joueurs as $joueur): ?>
                    <?php $idJoueur = (int) $joueur['joueur_id']; ?>
                    <tr>
                      <th scope="row"><?= echapperHtml($joueur['prenom'] . ' ' . $joueur['nom_utilisateurs']) ?></th>
                      <td><?= echapperHtml($libellesPresence[$joueur['presence'] ?? ''] ?? 'Non renseignée') ?></td>
                      <td><label class="sr-only" for="goals-<?= $idJoueur ?>">Buts</label><input id="goals-<?= $idJoueur ?>" type="number" min="0" max="99" name="statistiques[<?= $idJoueur ?>][buts]" value="<?= (int) ($joueur['buts'] ?? 0) ?>" required></td>
                      <td><label class="sr-only" for="assists-<?= $idJoueur ?>">Passes décisives</label><input id="assists-<?= $idJoueur ?>" type="number" min="0" max="99" name="statistiques[<?= $idJoueur ?>][passes_decisives]" value="<?= (int) ($joueur['passes_decisives'] ?? 0) ?>" required></td>
                      <td><label class="sr-only" for="rating-<?= $idJoueur ?>">Note sur 10</label><input id="rating-<?= $idJoueur ?>" type="number" min="0" max="10" step="0.1" name="statistiques[<?= $idJoueur ?>][note]" value="<?= $joueur['note'] === null ? '' : echapperHtml(number_format((float) $joueur['note'], 1, '.', '')) ?>"></td>
                      <td><label class="sr-only" for="comment-<?= $idJoueur ?>">Commentaire</label><input id="comment-<?= $idJoueur ?>" type="text" maxlength="500" name="statistiques[<?= $idJoueur ?>][commentaire]" value="<?= echapperHtml($joueur['commentaire'] ?? '') ?>"></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div class="stats-submit"><span>Les feuilles de présence restent gérées séparément dans Présences.</span><button class="btn btn--primary" type="submit">Enregistrer les performances</button></div>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </section>
<?php else: ?>
  <section class="card" aria-labelledby="stats-player-title">
    <div class="card__head"><h2 class="card__title" id="stats-player-title">Mes rencontres</h2></div>
    <div class="card__body">
      <?php if ($performances === []): ?>
        <p class="empty">Aucune performance n’a encore été renseignée pour votre compte.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="tbl">
            <thead>
              <tr><th scope="col">Date</th><th scope="col">Rencontre</th><th scope="col">Présence</th><th scope="col">Buts</th><th scope="col">Passes</th><th scope="col">Note</th><th scope="col">Commentaire</th></tr>
            </thead>
            <tbody>
              <?php foreach ($performances as $performance): ?>
                <tr>
                  <td><?= echapperHtml((new DateTimeImmutable($performance['date_heure']))->format('d/m/Y')) ?></td>
                  <td><?= echapperHtml($titreMatch($performance)) ?></td>
                  <td><?= echapperHtml($libellesPresence[$performance['presence'] ?? ''] ?? 'Non renseignée') ?></td>
                  <td><?= (int) $performance['buts'] ?></td>
                  <td><?= (int) $performance['passes_decisives'] ?></td>
                  <td><?= $performance['note'] === null ? '—' : echapperHtml(number_format((float) $performance['note'], 1, ',', '') . ' / 10') ?></td>
                  <td><?= $performance['commentaire'] === null || $performance['commentaire'] === '' ? '—' : echapperHtml($performance['commentaire']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>
