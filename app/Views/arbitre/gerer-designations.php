<header class="referee-titlebar referee-titlebar--manager">
  <div>
    <p class="referee-eyebrow">Organisation sportive <span> / </span> Pôle arbitral</p>
    <h1>Planifier les désignations</h1>
    <p>Associe les arbitres aux rencontres et suis leurs réponses depuis le tableau d’affectation.</p>
  </div>
  <a class="btn btn--ghost" href="/tableau-de-bord">Retour au tableau de bord <span aria-hidden="true">↗</span></a>
</header>

<section class="assignment-studio" aria-labelledby="assign-title">
  <div class="assignment-studio__intro">
    <span class="assignment-studio__index">01 <i>/ 02</i></span>
    <p class="referee-eyebrow">Nouvelle mission</p>
    <h2 id="assign-title">Composer<br>une désignation.</h2>
    <p>Choisis une rencontre, un arbitre et sa fonction. Une notification lui permettra ensuite de confirmer ou refuser la mission.</p>
    <div class="assignment-studio__rule"><span></span><span>ATTRIBUTION ARBITRALE</span></div>
  </div>
  <div class="assignment-studio__form">
    <?php if ($matchs === [] || $arbitres === []): ?>
      <div class="assignment-studio__notice" role="status">
        <strong>Attribution momentanément impossible</strong>
        <p>
          <?= $matchs === [] ? 'Aucun match futur n’est enregistré.' : 'Aucun compte arbitre actif n’est disponible.' ?>
          <?= $arbitres === [] ? 'Crée ou active un compte avec le rôle arbitre avant de procéder.' : '' ?>
        </p>
      </div>
    <?php else: ?>
      <form class="referee-form referee-form--assignment" method="post" action="/designations/gerer">
        <?= champCsrf() ?>
        <label class="field-block">
          <span>01 · Rencontre</span>
          <select name="match_id" required>
            <option value="">Sélectionner un match</option>
            <?php foreach ($matchs as $match): ?>
              <?php $domicile = (bool) $match['domicile']; ?>
              <option value="<?= (int) $match['id_matchs'] ?>">
                <?= echapperHtml(date('d/m/Y H\hi', strtotime($match['date_heure']))) ?> ·
                <?= $domicile ? 'ASNL ' . echapperHtml($match['nom_equipes']) : echapperHtml($match['adversaire']) ?>
                – <?= $domicile ? echapperHtml($match['adversaire']) : 'ASNL ' . echapperHtml($match['nom_equipes']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field-block">
          <span>02 · Officiel</span>
          <select name="arbitre_id" required>
            <option value="">Sélectionner un arbitre</option>
            <?php foreach ($arbitres as $arbitre): ?>
              <option value="<?= (int) $arbitre['id_utilisateurs'] ?>"><?= echapperHtml($arbitre['prenom'] . ' ' . $arbitre['nom_utilisateurs']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field-block">
          <span>03 · Fonction sur le terrain</span>
          <select name="role_arbitre" required>
            <option>Arbitre central</option>
            <option>Assistant</option>
            <option>Quatrième arbitre</option>
          </select>
        </label>
        <button class="btn btn--primary" type="submit">Créer la désignation <span aria-hidden="true">→</span></button>
      </form>
    <?php endif; ?>
  </div>
</section>

<section class="assignment-register" aria-labelledby="all-designations-title">
  <div class="assignment-register__heading">
    <div>
      <p class="referee-eyebrow">02 <span> / </span> Registre de saison</p>
      <h2 id="all-designations-title">Suivi des attributions</h2>
    </div>
    <span class="referee-count"><?= count($designations) ?> attribution<?= count($designations) > 1 ? 's' : '' ?></span>
  </div>
  <?php if ($designations === []): ?>
    <div class="assignment-register__empty"><span aria-hidden="true">—</span><p>Aucune désignation n’a été créée.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tbl referee-table">
        <thead><tr><th scope="col">Date</th><th scope="col">Match</th><th scope="col">Arbitre</th><th scope="col">Fonction</th><th scope="col">Réponse</th></tr></thead>
        <tbody>
          <?php foreach ($designations as $designation): ?>
            <?php
              $domicile = (bool) $designation['domicile'];
              $statuts = ['en_attente' => ['En attente', 'warn'], 'acceptee' => ['Acceptée', 'ok'], 'refusee' => ['Refusée', 'danger']];
              [$libelleStatut, $tonStatut] = $statuts[$designation['statut_designation']] ?? ['Inconnu', 'neutral'];
            ?>
            <tr>
              <td data-label="Date"><?= echapperHtml(date('d/m/Y H\hi', strtotime($designation['date_heure']))) ?></td>
              <td data-label="Match"><?= $domicile ? 'ASNL ' . echapperHtml($designation['nom_equipes']) : echapperHtml($designation['adversaire']) ?> – <?= $domicile ? echapperHtml($designation['adversaire']) : 'ASNL ' . echapperHtml($designation['nom_equipes']) ?></td>
              <td data-label="Arbitre"><?= echapperHtml($designation['arbitre']) ?></td>
              <td data-label="Fonction"><?= echapperHtml($designation['role_arbitre']) ?></td>
              <td data-label="Réponse"><span class="badge badge--<?= echapperHtml($tonStatut) ?>"><?= echapperHtml($libelleStatut) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
