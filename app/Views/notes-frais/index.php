<header class="page-head claim-head">
  <div>
    <p class="claim-eyebrow"><?= $tresorier ? 'Contrôle des remboursements' : 'Mon espace membre' ?></p>
    <div class="page-head__row"><h1><?= $formulaireVisible ? 'Déposer une note de frais' : 'Notes de frais' ?></h1></div>
    <p class="page-head__lead">
      <?= $tresorier
        ? 'Saisis les dépenses et suis leur validation dans le registre des notes de frais.'
        : 'Transmets tes dépenses au trésorier et consulte le suivi de tes demandes.' ?>
    </p>
  </div>
  <div class="page-head__side">
    <?php if ($formulaireVisible): ?>
      <a class="btn btn--ghost" href="/notes-de-frais">← Retour aux notes</a>
    <?php else: ?>
      <a class="btn btn--primary" href="/notes-de-frais/nouvelle">
        + <?= $tresorier ? 'Saisir une note de frais' : 'Déposer une note' ?>
      </a>
    <?php endif; ?>
  </div>
</header>

<?php if ($formulaireVisible): ?>
  <section class="card claim-form-card" aria-labelledby="claim-form-title">
    <div class="card__head">
      <div>
        <h2 class="card__title" id="claim-form-title">Détails de la dépense</h2>
        <p class="card__sub">
          <?= $tresorier
            ? 'Enregistre la dépense dans le suivi des notes de frais.'
            : 'Ta demande sera transmise au trésorier pour examen.' ?>
        </p>
      </div>
    </div>
    <div class="card__body">
      <form class="claim-form" method="post" action="/notes-de-frais/nouvelle">
        <?= champCsrf() ?>
        <label class="field-block">
          <span>Libellé</span>
          <input
            type="text"
            name="libelle"
            maxlength="160"
            value="<?= echapperHtml($ancienneSaisie['libelle'] ?? '') ?>"
            placeholder="Ex. Déplacement pour un tournoi"
            required
          >
        </label>
        <label class="field-block">
          <span>Description</span>
          <textarea name="description" rows="4" maxlength="2000" required><?= echapperHtml($ancienneSaisie['description'] ?? '') ?></textarea>
        </label>
        <div class="claim-form__grid">
          <label class="field-block">
            <span>Date de la dépense</span>
            <input type="date" name="date_depense" max="<?= date('Y-m-d') ?>" value="<?= echapperHtml($ancienneSaisie['date_depense'] ?? date('Y-m-d')) ?>" required>
          </label>
          <label class="field-block">
            <span>Montant (€)</span>
            <input
              type="number"
              name="montant"
              min="0.01"
              max="99999999.99"
              step="0.01"
              value="<?= echapperHtml($ancienneSaisie['montant'] ?? '') ?>"
              placeholder="0,00"
              required
            >
          </label>
        </div>
        <div class="claim-form__actions">
          <button class="btn btn--primary" type="submit">
            <?= $tresorier ? 'Enregistrer la note de frais' : 'Déposer ma demande' ?>
          </button>
          <a class="btn btn--ghost" href="/notes-de-frais">Annuler</a>
        </div>
      </form>
    </div>
  </section>
<?php endif; ?>

<section class="card claims-card" aria-labelledby="claims-title">
  <div class="card__head claims-card__head">
    <div>
      <h2 class="card__title" id="claims-title"><?= $tresorier ? 'Demandes de remboursement' : 'Historique de mes demandes' ?></h2>
      <p class="card__sub"><?= $tresorier ? 'Les demandes en attente apparaissent en premier.' : 'Le statut est actualisé après examen par le trésorier.' ?></p>
    </div>
    <span class="claims-count"><?= count($notes) ?> note<?= count($notes) > 1 ? 's' : '' ?></span>
  </div>
  <?php if ($tresorier && !$formulaireVisible): ?>
    <form class="card__body" method="get" action="/notes-de-frais">
      <label class="field-block">
        <span>Filtrer par statut</span>
        <select name="statut">
          <option value=""<?= $statutFiltre === '' ? ' selected' : '' ?>>Tous les statuts</option>
          <option value="en_attente"<?= $statutFiltre === 'en_attente' ? ' selected' : '' ?>>En attente</option>
          <option value="validee"<?= $statutFiltre === 'validee' ? ' selected' : '' ?>>Validées</option>
          <option value="refusee"<?= $statutFiltre === 'refusee' ? ' selected' : '' ?>>Refusées</option>
        </select>
      </label>
      <button class="btn btn--ghost btn--sm" type="submit">Filtrer</button>
    </form>
  <?php endif; ?>
  <div class="card__body">
    <?php if ($notes === []): ?>
      <div class="claims-empty">
        <span class="claims-empty__icon" aria-hidden="true">€</span>
        <p class="claims-empty__title">
          <?= $statutFiltre !== ''
            ? 'Aucune note ne correspond à ce statut.'
            : ($tresorier ? 'Aucune demande à examiner' : 'Aucune note de frais déposée') ?>
        </p>
        <p>
          <?= $statutFiltre !== ''
            ? 'Essaie un autre statut ou affiche toutes les notes.'
            : ($tresorier ? 'Les demandes des membres apparaîtront ici.' : 'Dépose ta première demande pour la transmettre au trésorier.') ?>
        </p>
        <?php if (!$tresorier && !$formulaireVisible): ?>
          <a class="btn btn--primary" href="/notes-de-frais/nouvelle">Déposer une note</a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl claims-table">
          <thead>
            <tr>
              <?php if ($tresorier): ?><th scope="col">Membre</th><?php endif; ?>
              <th scope="col">Dépense</th>
              <th scope="col">Date</th>
              <th scope="col">Montant</th>
              <th scope="col">Statut</th>
              <th scope="col">Examinée le</th>
              <?php if ($tresorier): ?><th scope="col">Décision</th><?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($notes as $note): ?>
              <?php
                $statuts = [
                    'en_attente' => ['En attente', 'warn'],
                    'validee' => ['Validée', 'ok'],
                    'refusee' => ['Refusée', 'danger'],
                ];
                [$libelleStatut, $tonStatut] = $statuts[$note['statut_notes_frais']] ?? ['Inconnu', 'neutral'];
              ?>
              <tr>
                <?php if ($tresorier): ?><td data-label="Membre"><?= echapperHtml($note['auteur']) ?></td><?php endif; ?>
                <td data-label="Dépense" class="claim-name">
                  <strong><?= echapperHtml($note['libelle_notes_frais']) ?></strong>
                  <span><?= nl2br(echapperHtml($note['description_notes_frais'])) ?></span>
                </td>
                <td data-label="Date"><?= echapperHtml(date('d/m/Y', strtotime($note['date_depense']))) ?></td>
                <td data-label="Montant" class="claim-amount">
                  <?php if ((int) $note['utilisateur_id'] === (int) $user['id'] && $note['statut_notes_frais'] === 'en_attente'): ?>
                    <form method="post" action="/notes-de-frais/<?= (int) $note['id_notes_frais'] ?>/montant">
                      <?= champCsrf() ?>
                      <input
                        type="number"
                        name="montant"
                        min="0.01"
                        max="99999999.99"
                        step="0.01"
                        value="<?= echapperHtml(number_format((float) $note['montant_notes_frais'], 2, '.', '')) ?>"
                        required
                      >
                      <button class="btn btn--ghost btn--sm" type="submit">Corriger</button>
                    </form>
                  <?php else: ?>
                    <?= echapperHtml(number_format((float) $note['montant_notes_frais'], 2, ',', ' ')) ?> €
                  <?php endif; ?>
                </td>
                <td data-label="Statut"><span class="badge badge--<?= echapperHtml($tonStatut) ?>"><?= echapperHtml($libelleStatut) ?></span></td>
                <td data-label="Examinée le">
                  <?= $note['examinee_le'] ? echapperHtml(date('d/m/Y', strtotime($note['examinee_le']))) : '—' ?>
                </td>
                <?php if ($tresorier): ?>
                  <td data-label="Décision">
                    <?php if ($note['statut_notes_frais'] === 'en_attente'): ?>
                      <div class="claim-actions">
                        <form method="post" action="/notes-de-frais/<?= (int) $note['id_notes_frais'] ?>/statut">
                          <?= champCsrf() ?>
                          <input type="hidden" name="statut" value="validee">
                          <button class="btn btn--primary btn--sm" type="submit">Valider</button>
                        </form>
                        <form method="post" action="/notes-de-frais/<?= (int) $note['id_notes_frais'] ?>/statut">
                          <?= champCsrf() ?>
                          <input type="hidden" name="statut" value="refusee">
                          <button class="btn btn--ghost btn--sm" type="submit">Refuser</button>
                        </form>
                      </div>
                    <?php else: ?>
                      <span class="claim-reviewer"><?= echapperHtml($note['examinateur'] ?: 'Décision enregistrée') ?></span>
                    <?php endif; ?>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>
