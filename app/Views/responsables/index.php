<?php
$afficherChamps = static function (array $valeurs) use ($definition, $options): string {
    ob_start();
    foreach ($definition['fields'] as $champ):
        $nom = $champ['name'];
        $cleValeur = $champ['value_key'] ?? $nom;
        $valeur = $valeurs[$cleValeur] ?? '';
        $choix = $champ['choices'] ?? ($options[$champ['options'] ?? ''] ?? []);
        ?>
        <label class="responsable-field">
          <span><?= echapperHtml($champ['label']) ?><?= !empty($champ['required']) ? ' *' : '' ?></span>
          <?php if ($champ['type'] === 'textarea'): ?>
            <textarea name="<?= echapperHtml($nom) ?>" maxlength="<?= (int) ($champ['max'] ?? 3000) ?>"<?= !empty($champ['required']) ? ' required' : '' ?>><?= echapperHtml((string) $valeur) ?></textarea>
          <?php elseif ($champ['type'] === 'select'): ?>
            <select name="<?= echapperHtml($nom) ?>"<?= !empty($champ['required']) ? ' required' : '' ?>>
              <option value=""><?= !empty($champ['nullable']) ? 'Aucune affectation' : 'Choisir…' ?></option>
              <?php foreach ($choix as $option): ?>
                <option value="<?= echapperHtml((string) $option['value']) ?>"<?= (string) $valeur === (string) $option['value'] ? ' selected' : '' ?>>
                  <?= echapperHtml($option['label']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          <?php else: ?>
            <input
              type="<?= echapperHtml($champ['type']) ?>"
              name="<?= echapperHtml($nom) ?>"
              value="<?= echapperHtml((string) $valeur) ?>"
              <?= isset($champ['max']) && $champ['type'] === 'text' ? 'maxlength="' . (int) $champ['max'] . '"' : '' ?>
              <?= $champ['type'] === 'number' ? 'min="0" max="' . echapperHtml((string) $champ['max']) . '" step="0.01"' : '' ?>
              <?= !empty($champ['required']) ? 'required' : '' ?>
            >
          <?php endif; ?>
        </label>
    <?php endforeach;
    return (string) ob_get_clean();
};

$libellesStatuts = [
    'en_attente' => 'En attente',
    'approuvee' => 'Approuvée',
    'refusee' => 'Refusée',
    'commandee' => 'Commandée',
    'paye' => 'Payée',
    'annulee' => 'Annulée',
    'preparation' => 'Préparation',
    'ouvert' => 'Inscriptions ouvertes',
    'termine' => 'Terminé',
    'annule' => 'Annulé',
];
?>

<header class="page-head">
  <div>
    <div class="page-head__row"><h1><?= echapperHtml($definition['title']) ?></h1></div>
    <p class="page-head__lead"><?= echapperHtml($definition['intro']) ?></p>
  </div>
</header>

<?php if ($section === 'presences-ecole'): ?>
  <section class="card responsible-card" aria-labelledby="school-attendance-title">
    <div class="card__head"><h2 class="card__title" id="school-attendance-title">Choisir un plateau</h2></div>
    <div class="card__body">
      <?php if ($lignes === []): ?>
        <p class="empty">Créez un plateau avant de renseigner les présences.</p>
        <a class="btn btn--primary" href="/plateaux/nouveau">Planifier un plateau</a>
      <?php else: ?>
        <form class="responsable-inline-form" method="get" action="/presences-ecole">
          <label class="responsable-field" for="school-plateau">
            <span>Plateau</span>
            <select id="school-plateau" name="plateau">
              <?php foreach ($options['plateaux'] as $plateau): ?>
                <option value="<?= (int) $plateau['value'] ?>"<?= (int) $plateau['value'] === (int) $plateauSelectionne['id'] ? ' selected' : '' ?>><?= echapperHtml($plateau['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <button class="btn btn--ghost" type="submit">Afficher l’effectif</button>
        </form>

        <div class="responsible-event-summary">
          <div><span>Groupe</span><strong><?= echapperHtml($plateauSelectionne['groupe']) ?></strong></div>
          <div><span>Rencontre</span><strong><?= echapperHtml($plateauSelectionne['titre']) ?></strong></div>
          <div><span>Quand et où</span><strong><?= echapperHtml((new DateTimeImmutable($plateauSelectionne['date_heure']))->format('d/m/Y à H:i')) ?> · <?= echapperHtml($plateauSelectionne['lieu']) ?></strong></div>
        </div>

        <?php if ($joueurs === []): ?>
          <p class="empty">Aucun joueur actif n’est lié à l’équipe de ce groupe. Rattachez une équipe dans Groupes.</p>
        <?php else: ?>
          <form method="post" action="/presences-ecole">
            <?= champCsrf() ?>
            <input type="hidden" name="operation" value="presences">
            <input type="hidden" name="plateau_id" value="<?= (int) $plateauSelectionne['id'] ?>">
            <div class="table-wrap">
              <table class="tbl responsible-table">
                <thead><tr><th scope="col">Joueur</th><th scope="col">Statut</th></tr></thead>
                <tbody>
                  <?php foreach ($joueurs as $joueur): ?>
                    <tr>
                      <th scope="row"><?= echapperHtml($joueur['prenom'] . ' ' . $joueur['nom']) ?></th>
                      <td>
                        <label class="sr-only" for="presence-<?= (int) $joueur['id'] ?>">Statut de <?= echapperHtml($joueur['prenom'] . ' ' . $joueur['nom']) ?></label>
                        <select id="presence-<?= (int) $joueur['id'] ?>" name="presences[<?= (int) $joueur['id'] ?>]" required>
                          <option value="">Choisir un statut…</option>
                          <?php foreach (['present' => 'Présent', 'absent' => 'Absent', 'retard' => 'En retard', 'excuse' => 'Excusé'] as $statut => $libelle): ?>
                            <option value="<?= echapperHtml($statut) ?>"<?= $joueur['statut'] === $statut ? ' selected' : '' ?>><?= echapperHtml($libelle) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div class="responsable-form__footer"><span>Les présences sont enregistrées par plateau et par joueur.</span><button class="btn btn--primary" type="submit">Enregistrer les présences</button></div>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </section>
<?php else: ?>
  <?php if (empty($definition['editOnly']) && empty($definition['hideCreate'])): ?>
    <section class="card responsible-card" aria-labelledby="responsable-form-title">
      <div class="card__head">
        <div>
          <p class="responsible-eyebrow">Nouvelle entrée</p>
          <h2 class="card__title" id="responsable-form-title"><?= echapperHtml($definition['newTitle']) ?></h2>
        </div>
      </div>
      <div class="card__body">
        <form class="responsable-form" method="post" action="<?= echapperHtml($formAction) ?>">
          <?= champCsrf() ?>
          <div class="responsable-form__grid"><?= $afficherChamps([]) ?></div>
          <div class="responsable-form__footer">
            <span>Les champs marqués d’un astérisque sont obligatoires.</span>
            <button class="btn btn--primary" type="submit">Ajouter</button>
          </div>
        </form>
      </div>
    </section>
  <?php else: ?>
    <section class="card responsible-card" aria-labelledby="responsable-form-title">
      <div class="card__head"><h2 class="card__title" id="responsable-form-title"><?= echapperHtml($definition['newTitle']) ?></h2></div>
      <div class="card__body">
        <form class="responsable-form" method="post" action="<?= echapperHtml($formAction) ?>">
          <?= champCsrf() ?>
          <div class="responsable-form__grid"><?= $afficherChamps([]) ?></div>
          <div class="responsable-form__footer">
            <span>La demande sera transmise avec le statut « en attente ».</span>
            <button class="btn btn--primary" type="submit">Envoyer la demande</button>
          </div>
        </form>
      </div>
    </section>
  <?php endif; ?>

  <section class="card responsible-card" aria-labelledby="responsable-list-title">
    <div class="card__head">
      <div>
        <p class="responsible-eyebrow">Suivi</p>
        <h2 class="card__title" id="responsable-list-title"><?= echapperHtml($definition['title']) ?></h2>
      </div>
      <span class="responsable-count"><?= count($lignes) ?> élément<?= count($lignes) === 1 ? '' : 's' ?></span>
    </div>
    <div class="card__body">
      <?php if ($lignes === []): ?>
        <p class="empty">Aucun élément enregistré pour le moment.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="tbl responsible-table">
            <thead>
              <tr>
                <?php foreach ($definition['columns'] as $libelle): ?><th scope="col"><?= echapperHtml($libelle) ?></th><?php endforeach; ?>
                <th scope="col"><span class="sr-only">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($lignes as $ligne): ?>
                <tr>
                  <?php foreach ($definition['columns'] as $cle => $libelle): ?>
                    <td data-label="<?= echapperHtml($libelle) ?>">
                      <?php if ($cle === 'statut'): ?>
                        <span class="badge badge--<?= in_array($ligne[$cle], ['paye', 'termine', 'approuvee'], true) ? 'ok' : (in_array($ligne[$cle], ['annule', 'annulee', 'refusee'], true) ? 'danger' : 'warn') ?>">
                          <?= echapperHtml($libellesStatuts[$ligne[$cle]] ?? $ligne[$cle]) ?>
                        </span>
                      <?php elseif ($cle === 'actif'): ?>
                        <span class="badge badge--<?= (int) $ligne[$cle] === 1 ? 'ok' : 'neutral' ?>"><?= (int) $ligne[$cle] === 1 ? 'Actif' : 'Inactif' ?></span>
                      <?php elseif ($cle === 'inscriptions_ouvertes'): ?>
                        <span class="badge badge--<?= (int) $ligne[$cle] === 1 ? 'ok' : 'neutral' ?>"><?= (int) $ligne[$cle] === 1 ? 'Ouvertes' : 'Fermées' ?></span>
                      <?php elseif (in_array($cle, ['date', 'date_debut', 'date_fin', 'debut', 'fin', 'date_heure'], true) && !empty($ligne[$cle])): ?>
                        <?php $dateAffichee = new DateTimeImmutable($ligne[$cle]); ?>
                        <?= echapperHtml($dateAffichee->format(str_contains($ligne[$cle], 'T') || str_contains($ligne[$cle], ':') ? 'd/m/Y H:i' : 'd/m/Y')) ?>
                      <?php elseif (in_array($cle, ['montant', 'prevu', 'reel', 'contribution'], true) && $ligne[$cle] !== null): ?>
                        <?= echapperHtml(number_format((float) $ligne[$cle], 2, ',', ' ')) ?>
                      <?php else: ?>
                        <?= echapperHtml((string) ($ligne[$cle] ?? '—') ?: '—') ?>
                      <?php endif; ?>
                    </td>
                  <?php endforeach; ?>
                  <td data-label="Actions">
                    <div class="responsable-row-actions">
                      <?php if (empty($definition['createOnly'])): ?>
                        <details class="responsable-edit">
                          <summary>Modifier</summary>
                          <form class="responsable-form" method="post" action="<?= echapperHtml($formAction) ?>">
                            <?= champCsrf() ?>
                            <input type="hidden" name="id" value="<?= (int) $ligne['id'] ?>">
                            <div class="responsable-form__grid"><?= $afficherChamps($ligne) ?></div>
                            <button class="btn btn--ghost btn--sm" type="submit">Enregistrer</button>
                          </form>
                        </details>
                      <?php endif; ?>
                      <?php if (!empty($definition['statusOptions']) && ($section !== 'demandes' || $ligne['statut'] === 'en_attente')): ?>
                        <form class="responsable-status" method="post" action="<?= echapperHtml($formAction) ?>">
                          <?= champCsrf() ?>
                          <input type="hidden" name="operation" value="statut">
                          <input type="hidden" name="id" value="<?= (int) $ligne['id'] ?>">
                          <label class="sr-only" for="status-<?= echapperHtml($section) ?>-<?= (int) $ligne['id'] ?>">Modifier le statut</label>
                          <select id="status-<?= echapperHtml($section) ?>-<?= (int) $ligne['id'] ?>" name="statut">
                            <?php foreach ($definition['statusOptions'] as $statut): ?>
                              <option value="<?= echapperHtml($statut['value']) ?>"<?= $ligne['statut'] === $statut['value'] ? ' selected' : '' ?>><?= echapperHtml($statut['label']) ?></option>
                            <?php endforeach; ?>
                          </select>
                          <button class="btn btn--ghost btn--sm" type="submit">Mettre à jour</button>
                        </form>
                      <?php endif; ?>
                      <?php if (!empty($definition['allowDelete'])): ?>
                        <form method="post" action="<?= echapperHtml($formAction) ?>">
                          <?= champCsrf() ?>
                          <input type="hidden" name="operation" value="supprimer">
                          <input type="hidden" name="id" value="<?= (int) $ligne['id'] ?>">
                          <button class="btn btn--ghost btn--sm responsable-delete" type="submit">Supprimer</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>
