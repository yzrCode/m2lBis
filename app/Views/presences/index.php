<?php
$statistiques = ['present' => 0, 'absent' => 0, 'retard' => 0, 'excuse' => 0];
foreach ($joueurs as $joueur) {
    $statut = $joueur['statut'] ?? '';
    if (isset($statistiques[$statut])) {
        $statistiques[$statut]++;
    }
}
$totalRenseigne = array_sum($statistiques);
$dateSelection = $matchSelectionne === null
    ? null
    : new \DateTimeImmutable($matchSelectionne['date_heure']);
$titreSelection = $matchSelectionne === null
    ? ''
    : ((bool) $matchSelectionne['domicile']
        ? 'ASNL ' . $matchSelectionne['nom_equipes'] . ' – ' . $matchSelectionne['adversaire']
        : $matchSelectionne['adversaire'] . ' – ASNL ' . $matchSelectionne['nom_equipes']);
?>

<header class="presence-heading">
  <div class="presence-heading__content">
    <p class="presence-eyebrow">Mon équipe <span>/</span> Gestion des matchs</p>
    <h1>Feuille de présence</h1>
    <p>Un suivi clair et fiable de votre effectif, avant et après chaque rencontre.</p>
  </div>
  <div class="presence-heading__graphic" aria-hidden="true">
    <span>11</span>
    <i></i><i></i><i></i><i></i><i></i><i></i>
  </div>
</header>

<?php if ($matchs === []): ?>
  <section class="presence-empty">
    <span class="presence-empty__icon" aria-hidden="true">✓</span>
    <div>
      <p class="presence-eyebrow">Tout est prêt</p>
      <h2>Aucune rencontre à pointer</h2>
      <p>Les matchs de vos équipes apparaîtront ici. Vous pourrez alors renseigner le statut de chaque joueur.</p>
      <a class="btn btn--primary" href="/calendrier">Voir le calendrier</a>
    </div>
  </section>
<?php else: ?>
  <section class="presence-workspace">
    <aside class="presence-matches" aria-labelledby="presence-matches-title">
      <div class="presence-section-heading">
        <div>
          <p class="presence-eyebrow">Votre planning</p>
          <h2 id="presence-matches-title">Rencontres</h2>
        </div>
        <span class="presence-counter"><?= count($matchs) ?></span>
      </div>

      <nav class="presence-match-list" aria-label="Choisir une rencontre">
        <?php foreach ($matchs as $match): ?>
          <?php
            $dateMatch = new \DateTimeImmutable($match['date_heure']);
            $titreMatch = (bool) $match['domicile']
                ? 'ASNL ' . $match['nom_equipes'] . ' – ' . $match['adversaire']
                : $match['adversaire'] . ' – ASNL ' . $match['nom_equipes'];
            $selectionne = (int) $match['id_matchs'] === (int) ($matchSelectionne['id_matchs'] ?? 0);
            $feuilleFaite = (int) $match['total_joueurs'] > 0
                && (int) $match['total_renseignes'] >= (int) $match['total_joueurs'];
          ?>
          <a
            class="presence-match<?= $selectionne ? ' presence-match--active' : '' ?>"
            href="/presences?match=<?= (int) $match['id_matchs'] ?>"
            <?= $selectionne ? 'aria-current="page"' : '' ?>
          >
            <span class="presence-match__date">
              <strong><?= echapperHtml($dateMatch->format('d')) ?></strong>
              <small><?= echapperHtml(mb_strtoupper(\App\Core\DatesFrancaises::mois($dateMatch, true))) ?></small>
            </span>
            <span class="presence-match__details">
              <span><?= echapperHtml($dateMatch->format('H:i')) ?> · <?= echapperHtml($match['code_categories'] ?: $match['nom_equipes']) ?></span>
              <strong><?= echapperHtml($titreMatch) ?></strong>
              <small><?= echapperHtml($match['nom_equipes']) ?></small>
            </span>
            <span class="presence-match__state<?= $feuilleFaite ? ' presence-match__state--done' : '' ?>" aria-label="<?= $feuilleFaite ? 'Feuille complète' : 'Feuille en cours' ?>">
              <?= $feuilleFaite ? '✓' : (int) $match['total_renseignes'] . '/' . (int) $match['total_joueurs'] ?>
            </span>
          </a>
        <?php endforeach; ?>
      </nav>
    </aside>

    <?php if ($matchSelectionne !== null): ?>
      <section class="presence-sheet" aria-labelledby="presence-sheet-title">
        <header class="presence-sheet__hero">
          <div class="presence-sheet__topline">
            <span class="presence-live"><i></i> FEUILLE DE MATCH</span>
            <span class="presence-category"><?= echapperHtml($matchSelectionne['code_categories'] ?: 'Équipe') ?></span>
          </div>
          <h2 id="presence-sheet-title"><?= echapperHtml($titreSelection) ?></h2>
          <p>
            <?= echapperHtml(\App\Core\DatesFrancaises::dateLongue($dateSelection)) ?>
            · <?= echapperHtml(\App\Core\DatesFrancaises::heure($dateSelection)) ?>
            <?= $matchSelectionne['lieu'] ? ' · ' . echapperHtml($matchSelectionne['lieu']) : '' ?>
          </p>
          <div class="presence-summary" aria-label="Résumé des présences">
            <span><strong><?= $statistiques['present'] ?></strong> présents</span>
            <span><strong><?= $statistiques['absent'] ?></strong> absents</span>
            <span><strong><?= $statistiques['retard'] ?></strong> en retard</span>
            <span><strong><?= $statistiques['excuse'] ?></strong> excusés</span>
          </div>
        </header>

        <div class="presence-sheet__body">
          <div class="presence-section-heading presence-section-heading--sheet">
            <div>
              <p class="presence-eyebrow">Pointage de l’effectif</p>
              <h3>Joueurs convoqués</h3>
            </div>
            <span class="presence-completion"><?= $totalRenseigne ?> <span>/</span> <?= count($joueurs) ?> renseignés</span>
          </div>

          <?php if ($joueurs === []): ?>
            <div class="presence-no-players">
              <strong>Aucun joueur actif dans l’effectif</strong>
              <p>Ajoutez des licenciés à cette équipe avant de remplir sa feuille de présence.</p>
              <a href="/equipes">Voir mes équipes</a>
            </div>
          <?php else: ?>
            <form class="presence-form" method="post" action="/presences/enregistrer">
              <?= champCsrf() ?>
              <input type="hidden" name="id_match" value="<?= (int) $matchSelectionne['id_matchs'] ?>">

              <div class="presence-table-head" aria-hidden="true">
                <span>Joueur</span>
                <span>Statut</span>
              </div>
              <div class="presence-player-list">
                <?php foreach ($joueurs as $joueur): ?>
                  <?php $idJoueur = (int) $joueur['joueur_id']; ?>
                  <article class="presence-player">
                    <span class="presence-player__avatar" aria-hidden="true"><?= echapperHtml(initiales($joueur['prenom'] . ' ' . $joueur['nom_utilisateurs'])) ?></span>
                    <span class="presence-player__identity">
                      <strong><?= echapperHtml($joueur['prenom'] . ' ' . $joueur['nom_utilisateurs']) ?></strong>
                      <small><?= echapperHtml($joueur['num_licence'] ?: 'Licence non renseignée') ?></small>
                    </span>
                    <fieldset class="presence-options">
                      <legend class="sr-only">Statut de <?= echapperHtml($joueur['prenom'] . ' ' . $joueur['nom_utilisateurs']) ?></legend>
                      <?php foreach ([
                          'present' => 'Présent',
                          'absent' => 'Absent',
                          'retard' => 'Retard',
                          'excuse' => 'Excusé',
                      ] as $valeurStatut => $libelleStatut): ?>
                        <?php $identifiantOption = 'presence-' . $idJoueur . '-' . $valeurStatut; ?>
                        <label class="presence-option presence-option--<?= $valeurStatut ?><?= $joueur['statut'] === $valeurStatut ? ' presence-option--selected' : '' ?>" for="<?= echapperHtml($identifiantOption) ?>">
                          <input
                            id="<?= echapperHtml($identifiantOption) ?>"
                            type="radio"
                            name="statuts[<?= $idJoueur ?>]"
                            value="<?= echapperHtml($valeurStatut) ?>"
                            <?= $joueur['statut'] === $valeurStatut ? 'checked' : '' ?>
                            required
                          >
                          <span><?= echapperHtml($libelleStatut) ?></span>
                        </label>
                      <?php endforeach; ?>
                    </fieldset>
                  </article>
                <?php endforeach; ?>
              </div>

              <footer class="presence-form__footer">
                <span>Chaque joueur doit avoir un statut pour enregistrer la feuille.</span>
                <button class="btn btn--primary" type="submit">Enregistrer la feuille</button>
              </footer>
            </form>
          <?php endif; ?>
        </div>
      </section>
    <?php endif; ?>
  </section>
<?php endif; ?>
