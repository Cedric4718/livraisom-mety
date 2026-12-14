<?php if (!empty($error)): ?><p style="color:#b00;font-weight:bold;"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<form method="post" action="/pannes">
  <label>Moto
    <select name="moto_id" required>
      <?php foreach ($motos as $m): ?>
        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['immatriculation'].' - '.$m['marque']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Date début <input type="date" name="date_debut" required></label>
  <label>Date fin (laisser vide si en cours) <input type="date" name="date_fin"></label>
  <label>Motif <input type="text" name="motif" maxlength="255"></label>
  <p><button type="submit">Enregistrer</button> <a href="/pannes">Annuler</a></p>
</form>
