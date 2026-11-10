<?php
  $demandes = array_values(array_filter(
      $designations,
      static fn (array $designation): bool => $designation['statut_designation'] === 'en_attente'
  ));
  $planning = array_values(array_filter(
      $designations,
      static fn (array $designation): bool => $designation['statut_designation'] !== 'en_attente'
  ));
  $prochainMatch = null;
  foreach ($planning as $designation) {
      if ($designation['statut_designation'] === 'acceptee' && strtotime($designation['date_heure']) >= time()) {
          if ($prochainMatch === null || $designation['date_heure'] < $prochainMatch['date_heure']) {
              $prochainMatch = $designation;
          }
      }
  }
?>

<header class="referee-titlebar">
  <div>
    <p class="referee-eyebrow">Centre d’arbitrage <span> / </span> Saison active</p>
    <h1>Mes désignations</h1>
    <p>Les matchs qui te sont confiés, les réponses attendues et ton calendrier d’arbitrage.</p>
  </div>
  <a class="btn btn--ghost" href="/calendrier">Ouvrir le calendrier <span aria-hidden="true">↗</span></a>
</header>

<?php if ($prochainMatch !== null): ?>
  <?php
    $domicile = (bool) $prochainMatch['domicile'];
    $equipeDomicile = $domicile ? 'ASNL ' . $prochainMatch['nom_equipes'] : $prochainMatch['adversaire'];
    $equipeExterieure = $domicile ? $prochainMatch['adversaire'] : 'ASNL ' . $prochainMatch['nom_equipes'];
    $dateProchainMatch = new \DateTimeImmutable($prochainMatch['date_heure']);
  ?>
  <section class="referee-next-match" aria-labelledby="next-match-title">
    <div class="referee-next-match__pitch" aria-hidden="true">
      <span class="pitch-line pitch-line--mid"></span>
      <span class="pitch-circle"></span>
      <span class="pitch-line pitch-line--box pitch-line--left"></span>
      <span class="pitch-line pitch-line--box pitch-line--right"></span>
      <span class="pitch-mark pitch-mark--one"></span>
      <span class="pitch-mark pitch-mark--two"></span>
    </div>
    <div class="referee-next-match__content">
      <div class="referee-next-match__topline">
        <span class="live-tag"><i></i> PROCHAINE MISSION</span>
        <span><?= echapperHtml($prochainMatch['role_arbitre']) ?></span>
      </div>
      <p class="referee-next-match__date">
        <?= echapperHtml(mb_strtoupper(\App\Core\DatesFrancaises::dateLongue($dateProchainMatch))) ?>
        <span><?= echapperHtml(\App\Core\DatesFrancaises::heure($dateProchainMatch)) ?></span>
      </p>
      <h2 id="next-match-title">
        <span><?= echapperHtml($equipeDomicile) ?></span>
        <b aria-hidden="true">—</b>
        <span><?= echapperHtml($equipeExterieure) ?></span>
      </h2>
      <p class="referee-next-match__venue"><?= echapperHtml($prochainMatch['lieu'] ?: 'Lieu à confirmer') ?></p>
    </div>
    <div class="referee-next-match__aside">
      <span class="referee-next-match__count"><?= count($planning) ?></span>
      <span>match<?= count($planning) > 1 ? 's' : '' ?><br>au planning</span>
      <a href="/disponibilites">Gérer mes disponibilités <span aria-hidden="true">→</span></a>
    </div>
  </section>
<?php elseif ($designations === []): ?>
  <section class="referee-first-assignment">
    <div class="referee-first-assignment__mark" aria-hidden="true">90<span>′</span></div>
    <div>
      <p class="referee-eyebrow">Le terrain t’attend</p>
      <h2>Aucune désignation pour l’instant</h2>
      <p>Quand le président t’attribuera un match, tu pourras répondre ici et retrouver toutes les informations utiles.</p>
    </div>
    <a class="btn btn--primary" href="/disponibilites">Déclarer mes disponibilités</a>
  </section>
<?php else: ?>
  <section class="referee-empty-next">
    <span class="referee-empty-next__icon" aria-hidden="true">↗</span>
    <div><strong>Pas de match accepté à venir</strong><span>Les nouvelles demandes apparaîtront dans la liste ci-dessous.</span></div>
    <a href="/disponibilites">Mettre à jour mes disponibilités</a>
  </section>
<?php endif; ?>

<?php if ($demandes !== []): ?>
  <section class="referee-inbox" aria-labelledby="designation-inbox-title">
    <div class="referee-section-heading">
      <div>
        <p class="referee-eyebrow">Action requise <span class="referee-inbox__pulse" aria-hidden="true"></span></p>
        <h2 id="designation-inbox-title">Demandes à confirmer</h2>
      </div>
      <span><?= count($demandes) ?> réponse<?= count($demandes) > 1 ? 's' : '' ?> attendue<?= count($demandes) > 1 ? 's' : '' ?></span>
    </div>
    <div class="referee-inbox__list">
      <?php foreach ($demandes as $designation): ?>
        <?php
          $domicile = (bool) $designation['domicile'];
          $dateDemande = new \DateTimeImmutable($designation['date_heure']);
          $equipeDomicile = $domicile ? 'ASNL ' . $designation['nom_equipes'] : $designation['adversaire'];
          $equipeExterieure = $domicile ? $designation['adversaire'] : 'ASNL ' . $designation['nom_equipes'];
        ?>
        <article class="referee-request">
          <div class="referee-request__date">
            <strong><?= echapperHtml($dateDemande->format('d')) ?></strong>
            <span><?= echapperHtml(mb_strtoupper(\App\Core\DatesFrancaises::mois($dateDemande, true))) ?></span>
          </div>
          <div class="referee-request__match">
            <span><?= echapperHtml(ucfirst(\App\Core\DatesFrancaises::jourSemaine($dateDemande)) . ' · ' . \App\Core\DatesFrancaises::heure($dateDemande)) ?> · <?= echapperHtml($designation['role_arbitre']) ?></span>
            <h3><?= echapperHtml($equipeDomicile) ?><b>vs</b><?= echapperHtml($equipeExterieure) ?></h3>
            <small><?= echapperHtml($designation['lieu'] ?: 'Lieu à confirmer') ?></small>
          </div>
          <div class="referee-request__actions">
            <form method="post" action="/designations/<?= (int) $designation['id_designations'] ?>/repondre">
              <?= champCsrf() ?>
              <input type="hidden" name="statut" value="refusee">
              <button class="btn btn--ghost btn--sm" type="submit">Indisponible</button>
            </form>
            <form method="post" action="/designations/<?= (int) $designation['id_designations'] ?>/repondre">
              <?= champCsrf() ?>
              <input type="hidden" name="statut" value="acceptee">
              <button class="btn btn--primary btn--sm" type="submit">J’accepte <span aria-hidden="true">→</span></button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php if ($planning !== []): ?>
  <section class="referee-appointments" aria-labelledby="appointments-title">
    <div class="referee-section-heading referee-section-heading--appointments">
      <div>
        <p class="referee-eyebrow">Mon calendrier d’arbitrage</p>
        <h2 id="appointments-title">Toutes les affectations</h2>
      </div>
      <a href="/rapports-match">Voir les rapports <span aria-hidden="true">↗</span></a>
    </div>
    <div class="referee-appointments__list">
      <?php foreach ($planning as $designation): ?>
        <?php
          $domicile = (bool) $designation['domicile'];
          $dateDesignation = new \DateTimeImmutable($designation['date_heure']);
          $equipeDomicile = $domicile ? 'ASNL ' . $designation['nom_equipes'] : $designation['adversaire'];
          $equipeExterieure = $domicile ? $designation['adversaire'] : 'ASNL ' . $designation['nom_equipes'];
          $acceptee = $designation['statut_designation'] === 'acceptee';
          $terminee = $dateDesignation < new \DateTimeImmutable();
        ?>
        <article class="referee-appointment<?= $acceptee ? ' referee-appointment--accepted' : ' referee-appointment--declined' ?>">
          <div class="referee-appointment__when">
            <span><?= echapperHtml(mb_strtoupper(\App\Core\DatesFrancaises::mois($dateDesignation, true))) ?></span>
            <strong><?= echapperHtml($dateDesignation->format('d')) ?></strong>
            <small><?= echapperHtml(\App\Core\DatesFrancaises::heure($dateDesignation)) ?></small>
          </div>
          <div class="referee-appointment__fixture">
            <span><?= $acceptee ? 'Affectation confirmée' : 'Affectation refusée' ?> · <?= echapperHtml($designation['role_arbitre']) ?></span>
            <h3><?= echapperHtml($equipeDomicile) ?><b>—</b><?= echapperHtml($equipeExterieure) ?></h3>
            <small><?= echapperHtml($designation['lieu'] ?: 'Lieu à confirmer') ?></small>
          </div>
          <div class="referee-appointment__status">
            <span class="referee-status-dot referee-status-dot--<?= $acceptee ? 'accepted' : 'declined' ?>"></span>
            <?= $acceptee ? ($terminee ? 'Joué' : 'Confirmé') : 'Refusé' ?>
          </div>
          <?php if ($acceptee && $terminee): ?>
            <a class="referee-appointment__report" href="/rapports-match">Rapport <span aria-hidden="true">→</span></a>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>
