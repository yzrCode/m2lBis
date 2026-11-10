<header class="page-head report-head">
  <div>
    <p class="report-eyebrow">Synthèse comptable consolidée</p>
    <div class="page-head__row"><h1>Rapport financier</h1></div>
    <p class="page-head__lead">Rassemble les recettes et dépenses réellement enregistrées dans les différents modules.</p>
  </div>
  <form class="report-filter" method="get" action="/rapports">
    <label for="report-year">Année civile</label>
    <select id="report-year" name="annee">
      <?php for ($optionAnnee = (int) date('Y'); $optionAnnee >= 2000; $optionAnnee--): ?>
        <option value="<?= $optionAnnee ?>"<?= $optionAnnee === $annee ? ' selected' : '' ?>><?= $optionAnnee ?></option>
      <?php endfor; ?>
    </select>
    <button class="btn btn--primary" type="submit">Afficher</button>
  </form>
</header>

<section class="report-hero" aria-label="Solde financier pour <?= $annee ?>">
  <div class="report-hero__main">
    <p class="report-hero__eyebrow">Solde net · <?= $annee ?></p>
    <p class="report-hero__amount"><?= echapperHtml(number_format((float) $bilan['solde'], 2, ',', ' ')) ?><span> €</span></p>
    <p class="report-hero__caption">Total des recettes moins le total des dépenses retenues.</p>
  </div>
  <div class="report-hero__metrics">
    <div><span>Recettes</span><strong><?= echapperHtml(number_format((float) $bilan['recettes'], 2, ',', ' ')) ?> €</strong></div>
    <div><span>Dépenses</span><strong><?= echapperHtml(number_format((float) $bilan['depenses'], 2, ',', ' ')) ?> €</strong></div>
  </div>
</section>

<section class="card report-sources" aria-labelledby="report-sources-title">
  <div class="card__head report-sources__head">
    <div>
      <h2 class="card__title" id="report-sources-title">Détail par source</h2>
      <p class="card__sub">Montants de l’année civile <?= $annee ?> · seules les recettes et dépenses retenues sont agrégées.</p>
    </div>
    <a class="btn btn--ghost" href="/rapports/export.csv?annee=<?= $annee ?>">Télécharger le CSV</a>
  </div>
  <div class="card__body">
    <div class="table-wrap">
      <table class="tbl report-table">
        <thead>
          <tr>
            <th scope="col">Source</th>
            <th scope="col">Nature</th>
            <th scope="col">Montant</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bilan['lignes'] as $ligne): ?>
            <tr>
              <td data-label="Source" class="report-source-name"><?= echapperHtml($ligne['source']) ?></td>
              <td data-label="Nature">
                <span class="badge badge--<?= $ligne['type'] === 'recette' ? 'ok' : 'danger' ?>">
                  <?= $ligne['type'] === 'recette' ? 'Recette' : 'Dépense' ?>
                </span>
              </td>
              <td data-label="Montant" class="report-amount report-amount--<?= $ligne['type'] ?>">
                <?= echapperHtml(number_format((float) $ligne['total'], 2, ',', ' ')) ?> €
              </td>
            </tr>
          <?php endforeach; ?>
          <tr class="report-table__total">
            <td data-label="Total" class="report-source-name">Solde net</td>
            <td data-label="Calcul">Recettes − dépenses</td>
            <td class="report-amount"><?= echapperHtml(number_format((float) $bilan['solde'], 2, ',', ' ')) ?> €</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

<aside class="report-caveat">
  La base ne conserve pas la date d’encaissement des cotisations ni la date de paiement des achats : les premières sont rattachées à l’année de début de leur saison, les seconds à leur date de commande. Le registre Opérations est indépendant des autres modules ; saisir manuellement le même montant dans plusieurs modules peut donc le compter plusieurs fois.
</aside>
