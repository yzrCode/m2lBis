<?php
$totalPresents = count(array_filter($joueurs, static fn (array $joueur): bool => $joueur['statut_reponse'] === 'present'));
$totalAbsents = count(array_filter($joueurs, static fn (array $joueur): bool => $joueur['statut_reponse'] === 'absent'));
$totalAttente = count(array_filter($joueurs, static fn (array $joueur): bool => $joueur['statut_reponse'] === 'en_attente'));
$joueursAConvoquer = array_filter($joueurs, static fn (array $joueur): bool => $joueur['id_convocations'] === null && (int) $joueur['actif'] === 1);
?>

<header class="convocation-heading">
  <div class="convocation-heading__intro">
    <p class="convocation-eyebrow">Espace équipe <span>/</span> Organisation</p>
    <h1>Convocations</h1>
    <p>Préparez vos rencontres, convoquez votre effectif et suivez les réponses en un clin d’œil.</p>
  </div>
  <div class="convocation-heading__mark" aria-hidden="true">
    <span>11</span>
    <i></i><i></i><i></i><i></i><i></i>
  </div>
</header>

<?php if ($matchs === []): ?>
  <section class="convocation-empty">
    <span class="convocation-empty__icon" aria-hidden="true">◷</span>
    <div>
      <p class="convocation-eyebrow">Votre planning est à jour</p>
      <h2>Aucun match à convoquer pour le moment</h2>
      <p>Les prochaines rencontres de vos équipes apparaîtront ici dès qu’elles seront programmées.</p>
      <a class="btn btn--primary" href="/calendrier">Consulter le calendrier</a>
    </div>
  </section>
<?php else: ?>
  <section class="convocation-overview" aria-label="Résumé des prochains matchs">
    <div class="convocation-overview__copy">
      <span class="convocation-overview__icon" aria-hidden="true">↗</span>
      <div><strong><?= count($matchs) ?></strong><span>match<?= count($matchs) > 1 ? 's' : '' ?> à venir</span></div>
    </div>
    <p>Choisissez une rencontre pour gérer son groupe convoqué.</p>
  </section>

  <div class="convocation-layout">
    <section class="convocation-fixtures" aria-labelledby="fixtures-title">
      <div class="convocation-section-heading">
        <div>
          <p class="convocation-eyebrow">À venir</p>
          <h2 id="fixtures-title">Vos rencontres</h2>
        </div>
        <span class="convocation-count"><?= count($matchs) ?></span>
      </div>

      <div class="convocation-fixture-list">
        <?php foreach ($matchs as $match): ?>
          <?php
            $dateMatch = new \DateTimeImmutable($match['date_heure']);
            $matchActif = (int) $match['id_matchs'] === (int) $matchSelectionne['id_matchs'];
            $titreMatch = (bool) $match['domicile']
                ? 'ASNL ' . $match['nom_equipes'] . ' – ' . $match['adversaire']
                : $match['adversaire'] . ' – ASNL ' . $match['nom_equipes'];
          ?>
          <a
            class="convocation-fixture<?= $matchActif ? ' convocation-fixture--active' : '' ?>"
            href="/convocations?match=<?= (int) $match['id_matchs'] ?>"
            <?= $matchActif ? 'aria-current="true"' : '' ?>
          >
            <span class="convocation-fixture__date">
              <strong><?= echapperHtml($dateMatch->format('d')) ?></strong>
              <small><?= echapperHtml(mb_strtoupper(\App\Core\DatesFrancaises::mois($dateMatch, true))) ?></small>
            </span>
            <span class="convocation-fixture__details">
              <span class="convocation-fixture__meta">
                <?= echapperHtml(\App\Core\DatesFrancaises::jourSemaine($dateMatch)) ?>
                · <?= echapperHtml(\App\Core\DatesFrancaises::heure($dateMatch)) ?>
                <?= $match['code_categories'] ? ' · ' . echapperHtml($match['code_categories']) : '' ?>
              </span>
              <strong><?= echapperHtml($titreMatch) ?></strong>
              <small><?= echapperHtml($match['nom_equipes']) ?><?= $match['lieu'] ? ' · ' . echapperHtml($match['lieu']) : '' ?></small>
            </span>
            <span class="convocation-fixture__progress">
              <strong><?= (int) $match['total_convoques'] ?></strong>
              <small>convoqué<?= (int) $match['total_convoques'] > 1 ? 's' : '' ?></small>
            </span>
            <span class="convocation-fixture__arrow" aria-hidden="true">→</span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="convocation-roster" aria-labelledby="roster-title">
      <?php
        $dateSelection = new \DateTimeImmutable($matchSelectionne['date_heure']);
        $titreSelection = (bool) $matchSelectionne['domicile']
            ? 'ASNL ' . $matchSelectionne['nom_equipes'] . ' – ' . $matchSelectionne['adversaire']
            : $matchSelectionne['adversaire'] . ' – ASNL ' . $matchSelectionne['nom_equipes'];
      ?>
      <div class="convocation-roster__hero">
        <div class="convocation-roster__top">
          <span class="convocation-live"><i></i> PRÉPARATION DU MATCH</span>
          <span class="convocation-category"><?= echapperHtml($matchSelectionne['code_categories'] ?: 'Équipe') ?></span>
        </div>
        <h2 id="roster-title"><?= echapperHtml($titreSelection) ?></h2>
        <p>
          <?= echapperHtml(\App\Core\DatesFrancaises::dateLongue($dateSelection)) ?>
          · <?= echapperHtml(\App\Core\DatesFrancaises::heure($dateSelection)) ?>
          <?= $matchSelectionne['lieu'] ? ' · ' . echapperHtml($matchSelectionne['lieu']) : '' ?>
        </p>
        <div class="convocation-roster__metrics" aria-label="État des réponses">
          <span><strong><?= count(array_filter($joueurs, static fn (array $j): bool => $j['id_convocations'] !== null)) ?></strong> convoqués</span>
          <span><strong><?= $totalPresents ?></strong> présents</span>
          <span><strong><?= $totalAttente ?></strong> en attente</span>
          <span><strong><?= $totalAbsents ?></strong> absents</span>
        </div>
      </div>

      <div class="convocation-roster__body">
        <div class="convocation-section-heading convocation-section-heading--roster">
          <div>
            <p class="convocation-eyebrow">Le groupe</p>
            <h3>Effectif convoqué</h3>
          </div>
          <span class="convocation-count"><?= count(array_filter($joueurs, static fn (array $j): bool => $j['id_convocations'] !== null)) ?></span>
        </div>

        <?php if ($joueurs === []): ?>
          <p class="convocation-roster__empty">Aucun joueur actif n’est associé à cette équipe.</p>
        <?php else: ?>
          <div class="convocation-player-list">
            <?php foreach ($joueurs as $joueur): ?>
              <?php if ($joueur['id_convocations'] === null): ?>
                <?php continue; ?>
              <?php endif; ?>
              <?php
                $statut = $joueur['statut_reponse'];
                $libelleStatut = match ($statut) {
                    'present' => 'Présent',
                    'absent' => 'Absent',
                    default => 'En attente',
                };
              ?>
              <article class="convocation-player">
                <span class="convocation-player__avatar" aria-hidden="true"><?= echapperHtml(initiales($joueur['prenom'] . ' ' . $joueur['nom_utilisateurs'])) ?></span>
                <span class="convocation-player__identity">
                  <strong><?= echapperHtml($joueur['prenom'] . ' ' . $joueur['nom_utilisateurs']) ?></strong>
                  <small><?= echapperHtml($joueur['num_licence'] ?: 'Licence non renseignée') ?></small>
                </span>
                <span class="convocation-status convocation-status--<?= echapperHtml($statut) ?>">
                  <i></i><?= echapperHtml($libelleStatut) ?>
                </span>
                <form method="post" action="/convocations/supprimer">
                  <?= champCsrf() ?>
                  <input type="hidden" name="id_match" value="<?= (int) $matchSelectionne['id_matchs'] ?>">
                  <input type="hidden" name="id_convocation" value="<?= (int) $joueur['id_convocations'] ?>">
                  <button class="convocation-player__remove" type="submit" aria-label="Retirer <?= echapperHtml($joueur['prenom'] . ' ' . $joueur['nom_utilisateurs']) ?> de la convocation" title="Retirer de la convocation">×</button>
                </form>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ($joueursAConvoquer !== []): ?>
          <form class="convocation-add" method="post" action="/convocations/ajouter">
            <?= champCsrf() ?>
            <input type="hidden" name="id_match" value="<?= (int) $matchSelectionne['id_matchs'] ?>">
            <p class="convocation-eyebrow">Compléter le groupe</p>
            <label class="convocation-add__label" for="joueur_ids">Ajouter des joueurs</label>
            <select id="joueur_ids" name="joueur_ids[]" multiple size="<?= min(5, count($joueursAConvoquer)) ?>">
              <?php foreach ($joueursAConvoquer as $joueur): ?>
                <option value="<?= (int) $joueur['joueur_id'] ?>"><?= echapperHtml($joueur['prenom'] . ' ' . $joueur['nom_utilisateurs']) ?></option>
              <?php endforeach; ?>
            </select>
            <p class="convocation-add__hint">Maintenez Ctrl (ou ⌘) pour sélectionner plusieurs joueurs.</p>
            <button class="btn btn--primary" type="submit">Convoquer la sélection</button>
          </form>
        <?php else: ?>
          <p class="convocation-all-done">Tout l’effectif actif est convoqué pour ce match.</p>
        <?php endif; ?>
      </div>
    </section>
  </div>
<?php endif; ?>
