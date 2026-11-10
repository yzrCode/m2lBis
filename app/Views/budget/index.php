<header class="page-head budget-head">
  <div>
    <p class="budget-eyebrow">Pilotage prévisionnel · Enveloppes annuelles</p>
    <div class="page-head__row"><h1>Budget</h1></div>
    <p class="page-head__lead">Suivez les dépenses réalisées par rapport aux enveloppes prévues pour chaque catégorie.</p>
  </div>
  <?php if ($saisons !== []): ?>
    <form class="budget-season" method="get" action="/budget">
      <label for="budget-season">Saison</label>
      <select id="budget-season" name="saison">
        <?php foreach ($saisons as $optionSaison): ?>
          <option
            value="<?= (int) $optionSaison['id_saisons'] ?>"
            <?= $saison !== null && (int) $saison['id_saisons'] === (int) $optionSaison['id_saisons'] ? 'selected' : '' ?>
          >
            <?= echapperHtml($optionSaison['libelle_saisons']) ?><?= (int) $optionSaison['en_cours'] === 1 ? ' · En cours' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn--primary" type="submit">Afficher</button>
    </form>
  <?php endif; ?>
</header>

<?php if ($saison === null): ?>
  <section class="card budget-empty-season" aria-labelledby="budget-empty-title">
    <div class="card__body">
      <h2 id="budget-empty-title">Aucune saison enregistrée</h2>
      <p>Crée une saison dans le suivi des cotisations pour commencer à établir un budget.</p>
    </div>
  </section>
<?php else: ?>
  <?php
    $pourcentageGlobal = $totalAlloue > 0
        ? (int) round($totalDepense / $totalAlloue * 100)
        : ($totalDepense > 0 ? 100 : 0);
    $progressionGlobale = min(100, $pourcentageGlobal);
  ?>
  <section class="budget-overview" aria-label="Résumé du budget pour la saison <?= echapperHtml($saison['libelle_saisons']) ?>">
    <div class="budget-overview__main">
      <p class="budget-overview__eyebrow">Reste disponible · Saison <?= echapperHtml($saison['libelle_saisons']) ?></p>
      <p class="budget-overview__amount"><?= echapperHtml(number_format($totalReste, 2, ',', ' ')) ?><span> €</span></p>
      <p class="budget-overview__caption">sur un budget prévisionnel de <?= echapperHtml(number_format($totalAlloue, 2, ',', ' ')) ?> €</p>
      <div class="budget-overview__progress-label">
        <span>Consommation globale</span>
        <strong><?= $pourcentageGlobal ?> %</strong>
      </div>
      <progress
        class="budget-overview__progress<?= $totalReste < 0 ? ' budget-overview__progress--over' : '' ?>"
        max="100"
        value="<?= $progressionGlobale ?>"
        aria-label="Budget global consommé : <?= $pourcentageGlobal ?> %"
      ><?= $pourcentageGlobal ?> %</progress>
    </div>
    <div class="budget-overview__side">
      <div class="budget-overview__metric">
        <span class="budget-overview__metric-label">Enveloppes prévues</span>
        <strong><?= echapperHtml(number_format($totalAlloue, 2, ',', ' ')) ?> €</strong>
      </div>
      <div class="budget-overview__metric">
        <span class="budget-overview__metric-label">Dépenses engagées</span>
        <strong><?= echapperHtml(number_format($totalDepense, 2, ',', ' ')) ?> €</strong>
      </div>
      <p class="budget-overview__note">Le suivi s’appuie sur les opérations de dépense enregistrées pour cette saison.</p>
    </div>
  </section>

  <section class="card budget-categories" aria-labelledby="budget-categories-title">
    <div class="card__head budget-categories__head">
      <div>
        <h2 class="card__title" id="budget-categories-title">Pilotage des enveloppes</h2>
        <p class="card__sub">Consommation et crédits disponibles · Saison <?= echapperHtml($saison['libelle_saisons']) ?></p>
      </div>
      <span class="budget-category-count"><?= count($categories) ?> catégorie<?= count($categories) > 1 ? 's' : '' ?></span>
    </div>
    <div class="card__body">
      <?php if ($categories === []): ?>
        <p class="empty">Aucune catégorie de dépense active n’est disponible.</p>
      <?php else: ?>
        <div class="budget-category-list">
          <?php foreach ($categories as $indexCategorie => $categorie): ?>
            <?php
              $depassement = $categorie['montant_depense'] > $categorie['montant_alloue'];
              $classeProgression = $depassement ? 'budget-progress--over' : 'budget-progress--normal';
              $pourcentageProgression = min(100, $categorie['pourcentage']);
            ?>
            <article class="budget-category">
              <div class="budget-category__main">
                <div class="budget-category__heading">
                  <span class="budget-category__index"><?= sprintf('%02d', $indexCategorie + 1) ?></span>
                  <h3><?= echapperHtml($categorie['libelle_categories_operations']) ?></h3>
                  <?php if ($depassement): ?>
                    <span class="badge badge--danger">Enveloppe dépassée</span>
                  <?php elseif ($categorie['montant_alloue'] > 0): ?>
                    <span class="badge badge--ok">Dans le budget</span>
                  <?php else: ?>
                    <span class="badge badge--neutral">À budgéter</span>
                  <?php endif; ?>
                </div>
                <div class="budget-category__numbers">
                    <span>Consommé <strong><?= echapperHtml(number_format($categorie['montant_depense'], 2, ',', ' ')) ?> €</strong></span>
                    <span>Enveloppe <strong><?= echapperHtml(number_format($categorie['montant_alloue'], 2, ',', ' ')) ?> €</strong></span>
                  <span class="<?= $categorie['reste'] < 0 ? 'budget-negative' : '' ?>">
                    <?= $categorie['reste'] < 0 ? 'Dépassement' : 'Disponible' ?>
                    <strong><?= echapperHtml(number_format(abs($categorie['reste']), 2, ',', ' ')) ?> €</strong>
                  </span>
                </div>
                <progress
                  class="budget-progress <?= $classeProgression ?>"
                  max="100"
                  value="<?= (int) $pourcentageProgression ?>"
                  aria-label="Budget consommé pour <?= echapperHtml($categorie['libelle_categories_operations']) ?>"
                >
                  <?= (int) $pourcentageProgression ?> %
                </progress>
                <p class="budget-category__percent">
                  <?= (int) $categorie['pourcentage'] ?> % utilisé
                  <?php if ($depassement): ?> · dépassement de <?= echapperHtml(number_format(abs($categorie['reste']), 2, ',', ' ')) ?> €<?php endif; ?>
                </p>
              </div>
              <form class="budget-allocation" method="post" action="/budget/enveloppes">
                <?= champCsrf() ?>
                <input type="hidden" name="saison_id" value="<?= (int) $saison['id_saisons'] ?>">
                <input type="hidden" name="categorie_id" value="<?= (int) $categorie['id_categories_operations'] ?>">
                <label>
                  <span>Enveloppe (€)</span>
                  <input
                    type="number"
                    name="montant_alloue"
                    min="0"
                    max="99999999.99"
                    step="0.01"
                    value="<?= echapperHtml(number_format($categorie['montant_alloue'], 2, '.', '')) ?>"
                    required
                  >
                </label>
                <button class="btn btn--ghost btn--sm" type="submit">
                  <?= $categorie['montant_alloue'] > 0 ? 'Mettre à jour' : 'Définir' ?>
                </button>
              </form>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>

<p class="budget-note">
  Les dépenses sont calculées à partir des opérations de type « dépense » dont la date tombe dans la saison sélectionnée. Les achats fournisseurs de la page Finances restent séparés du registre Opérations.
</p>
