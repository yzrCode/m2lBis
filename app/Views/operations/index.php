<header class="page-head operations-head">
  <div>
    <p class="operations-eyebrow">Journal comptable · Saisie réelle</p>
    <div class="page-head__row">
      <h1><?= $formulaireVisible ? 'Nouvelle opération' : 'Opérations' ?></h1>
    </div>
    <p class="page-head__lead">
      <?= $formulaireVisible
        ? 'Enregistrez une recette ou une dépense dans le registre comptable du club.'
        : 'Consultez les recettes et dépenses saisies dans le registre comptable.' ?>
    </p>
  </div>
  <div class="page-head__side operations-head__actions">
    <?php if ($formulaireVisible): ?>
      <a class="btn btn--ghost" href="/operations">← Retour aux opérations</a>
    <?php else: ?>
      <a class="btn btn--primary" href="/operations/nouvelle">+ Saisir une opération</a>
    <?php endif; ?>
  </div>
</header>

<?php if ($formulaireVisible): ?>
  <section class="card operations-form-card" aria-labelledby="operation-form-title">
    <div class="card__head">
      <h2 class="card__title" id="operation-form-title">Détails de l’opération</h2>
    </div>
    <div class="card__body">
      <?php if ($categories === []): ?>
        <p class="empty">Aucune catégorie active n’est disponible. Vérifie que la migration comptable a été appliquée.</p>
      <?php else: ?>
        <form class="operation-form" method="post" action="/operations/nouvelle">
          <?= champCsrf() ?>
          <label class="field-block">
            <span>Libellé</span>
            <input
              type="text"
              name="libelle"
              maxlength="160"
              value="<?= echapperHtml($ancienneSaisie['libelle'] ?? '') ?>"
              placeholder="Ex. Achat de ballons"
              required
            >
          </label>
          <div class="operation-form__grid">
            <label class="field-block">
              <span>Type d’opération</span>
              <select name="type" required>
                <option value="">Choisir un type</option>
                <option value="recette"<?= ($ancienneSaisie['type'] ?? '') === 'recette' ? ' selected' : '' ?>>Recette</option>
                <option value="depense"<?= ($ancienneSaisie['type'] ?? '') === 'depense' ? ' selected' : '' ?>>Dépense</option>
              </select>
            </label>
            <label class="field-block">
              <span>Catégorie</span>
              <select name="categorie_id" required>
                <option value="">Choisir une catégorie</option>
                <?php foreach (['recette' => 'Recettes', 'depense' => 'Dépenses'] as $typeCategorie => $libelleType): ?>
                  <optgroup label="<?= echapperHtml($libelleType) ?>">
                    <?php foreach ($categories as $categorie): ?>
                      <?php if ($categorie['type_operations'] === $typeCategorie): ?>
                        <option
                          value="<?= (int) $categorie['id_categories_operations'] ?>"
                          <?= (string) ($ancienneSaisie['categorie_id'] ?? '') === (string) $categorie['id_categories_operations'] ? 'selected' : '' ?>
                        >
                          <?= echapperHtml($categorie['libelle_categories_operations']) ?>
                        </option>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  </optgroup>
                <?php endforeach; ?>
              </select>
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
            <label class="field-block">
              <span>Date de l’opération</span>
              <input
                type="date"
                name="date_operation"
                value="<?= echapperHtml($ancienneSaisie['date_operation'] ?? date('Y-m-d')) ?>"
                required
              >
            </label>
          </div>
          <div class="operation-form__actions">
            <button class="btn btn--primary" type="submit">Enregistrer l’opération</button>
            <a class="btn btn--ghost" href="/operations">Annuler</a>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>

<section class="operations-summary" aria-label="Bilan des opérations">
  <article class="operation-summary operation-summary--income">
    <span class="operation-summary__icon" aria-hidden="true">+</span>
    <div>
      <p class="operation-summary__label">Total des recettes</p>
      <p class="operation-summary__value"><?= echapperHtml(number_format((float) $indicateurs['recettes'], 2, ',', ' ')) ?> €</p>
    </div>
  </article>
  <article class="operation-summary operation-summary--expense">
    <span class="operation-summary__icon" aria-hidden="true">−</span>
    <div>
      <p class="operation-summary__label">Total des dépenses</p>
      <p class="operation-summary__value"><?= echapperHtml(number_format((float) $indicateurs['depenses'], 2, ',', ' ')) ?> €</p>
    </div>
  </article>
  <article class="operation-summary operation-summary--balance">
    <span class="operation-summary__icon" aria-hidden="true">=</span>
    <div>
      <p class="operation-summary__label">Solde du registre</p>
      <p class="operation-summary__value"><?= echapperHtml(number_format((float) $indicateurs['solde'], 2, ',', ' ')) ?> €</p>
    </div>
  </article>
</section>

<section class="card operations-list-card" aria-labelledby="operations-list-title">
  <div class="card__head operations-list-head">
    <div>
      <h2 class="card__title" id="operations-list-title">Historique des opérations</h2>
      <p class="card__sub">Écritures comptabilisées · <?= (int) $indicateurs['nombre_operations'] ?> opération<?= (int) $indicateurs['nombre_operations'] > 1 ? 's' : '' ?></p>
    </div>
  </div>
  <div class="card__body">
    <?php if ($operations === []): ?>
      <div class="operations-empty">
        <span class="operations-empty__icon" aria-hidden="true">€</span>
        <p class="operations-empty__title">Le registre est encore vide</p>
        <p>La première recette ou dépense saisie apparaîtra ici.</p>
        <?php if (!$formulaireVisible): ?>
          <a class="btn btn--primary" href="/operations/nouvelle">Saisir une opération</a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl operations-table">
          <thead>
            <tr>
              <th scope="col">Opération</th>
              <th scope="col">Catégorie</th>
              <th scope="col">Date</th>
              <th scope="col">Saisi par</th>
              <th scope="col">Type</th>
              <th scope="col">Montant</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($operations as $operation): ?>
              <?php $estRecette = $operation['type_operations'] === 'recette'; ?>
              <tr>
                <td data-label="Opération" class="operation-name"><?= echapperHtml($operation['libelle_operations']) ?></td>
                <td data-label="Catégorie"><?= echapperHtml($operation['libelle_categories_operations']) ?></td>
                <td data-label="Date"><?= echapperHtml(date('d/m/Y', strtotime($operation['date_operation']))) ?></td>
                <td data-label="Saisi par"><?= echapperHtml($operation['auteur'] ?: 'Compte supprimé') ?></td>
                <td data-label="Type">
                  <span class="badge badge--<?= $estRecette ? 'ok' : 'danger' ?>">
                    <?= $estRecette ? 'Recette' : 'Dépense' ?>
                  </span>
                </td>
                <td data-label="Montant" class="operation-amount operation-amount--<?= $estRecette ? 'income' : 'expense' ?>">
                  <?= $estRecette ? '+' : '−' ?><?= echapperHtml(number_format((float) $operation['montant_operations'], 2, ',', ' ')) ?> €
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>

<p class="operations-note">Ce registre est distinct des cotisations et des achats fournisseurs de l’onglet Finances. Les montants ne sont pas additionnés entre les deux fonctionnalités.</p>
