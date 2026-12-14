<?php if (!empty($error)): ?><p style="color:#b00;font-weight:bold;"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<form method="post" action="/tournees">
  <label>Affectation (jour / moto / livreur)
    <select name="moto_jour_id" required>
      <?php foreach ($motoJours as $mj): $sel = (($old['moto_jour_id'] ?? '') == $mj['id']) ? 'selected' : ''; ?>
        <option value="<?= $mj['id'] ?>" <?= $sel ?>>
          <?= htmlspecialchars($mj['date_jour'].' - '.$mj['immatriculation'].' - '.$mj['livreur']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Zone (départ dépôt, aller-retour)
    <select name="zone_id" required>
      <?php foreach ($zones as $z): $sel = (($old['zone_id'] ?? '') == $z['id']) ? 'selected' : ''; ?>
        <option value="<?= $z['id'] ?>" <?= $sel ?>>
          <?= htmlspecialchars($z['nom'].' ('.$z['depot'].', '.$z['distance_km'].' km A/R '.($z['distance_km']*2).' km)') ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Début <input type="datetime-local" name="debut" value="<?= htmlspecialchars($old['debut'] ?? '') ?>" required></label>
  <label>Fin <input type="datetime-local" name="fin" value="<?= htmlspecialchars($old['fin'] ?? '') ?>" required></label>
  <label>Recette (Ar) <input type="number" step="0.01" name="recette" value="<?= htmlspecialchars((string)($old['recette'] ?? '')) ?>" required></label>
  <label>Carburant (Ar) <input type="number" step="0.01" name="carburant" value="<?= htmlspecialchars((string)($old['carburant'] ?? '')) ?>" required></label>
  <p><button type="submit">Enregistrer</button> <a href="/tournees">Annuler</a></p>
</form>
<p class="note">La distance est déterminée par la zone (connu à l'avance). Une tournée = ALLER + RETOUR. Contrôle: fin &gt; début et aucun chevauchement pour le même livreur/moto (pas de changement de moto en cours de tournée).</p>
