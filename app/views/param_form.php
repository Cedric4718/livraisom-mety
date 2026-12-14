<?php if (isset($_GET['err'])): ?><p style="color:#b00;font-weight:bold;">Paramètres invalides.</p><?php endif; ?>
<h3>Pourcentages de commission (historisés)</h3>
<p class="note">Ajouter une ligne crée un nouvel historique : les salaires des jours antérieurs restent calculés avec les anciens pourcentages.</p>
<form method="post" action="/parametres" class="inline">
  <label>Date d'effet <input type="date" name="date_effet" value="<?= date('Y-m-d') ?>" required></label>
  <label>% si versement &lt; minimum <input type="number" step="0.01" name="pct_min" value="8" required></label>
  <label>% si versement &gt;= minimum <input type="number" step="0.01" name="pct_normal" value="25" required></label>
  <button type="submit">Enregistrer</button>
</form>
<?= ReportController_renderTable($params, ['date_effet','pct_min','pct_normal']) ?>

<h3>Versement minimum par moto</h3>
<table>
  <thead><tr><th>Moto</th><th>Marque</th><th>Versement min (Ar)</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($motos as $m): ?>
    <tr>
      <td><?= htmlspecialchars($m['immatriculation']) ?></td>
      <td><?= htmlspecialchars($m['marque']) ?></td>
      <td>
        <form method="post" action="/parametres/moto-min" class="inline" style="margin:0">
          <input type="hidden" name="moto_id" value="<?= $m['id'] ?>">
          <input type="number" step="0.01" name="versement_min" value="<?= htmlspecialchars((string)$m['versement_min']) ?>">
          <button type="submit">OK</button>
        </form>
      </td>
      <td></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
