<?php
class ReportController {
    public static function journalier() {
        $rows = ReportModel::journalier();
        Flight::render('layout', [
            'title' => 'Journalier: moto / livreur',
            'content' => self::table($rows, ['date_jour','immatriculation','marque','livreur','km','recette','carburant'])
        ]);
    }

    public static function beneficeMoto() {
        $rows = ReportModel::beneficeMoto();
        Flight::render('layout', [
            'title' => 'Bénéfice par moto',
            'content' => self::table($rows, ['immatriculation','marque','recette','carburant','benefice'])
        ]);
    }

    public static function beneficeJour() {
        $rows = ReportModel::beneficeJour();
        Flight::render('layout', [
            'title' => 'Bénéfice par jour',
            'content' => self::table($rows, ['date_jour','recette','carburant','benefice'])
        ]);
    }

    public static function rentables() {
        $rows = ReportModel::rentables();
        Flight::render('layout', [
            'title' => 'Tournées les plus rentables par jour',
            'content' => self::table($rows, ['date_jour','immatriculation','livreur','zone','debut','fin','km','recette','carburant','benefice'])
        ]);
    }

    public static function disponibles() {
        $date = Flight::request()->query['date'] ?? date('Y-m-d');
        $rows = ReportModel::motosDisponibles($date);
        $form = '<form method="get" class="inline"><label>Date: <input type="date" name="date" value="'.htmlspecialchars($date).'"></label> <button type="submit">Voir</button></form>';
        Flight::render('layout', [
            'title' => 'Motos disponibles à une date',
            'content' => $form . self::table($rows, ['immatriculation','marque'])
        ]);
    }

    public static function pannes() {
        $mois = Flight::request()->query['mois'] ?? date('Y-m');
        $rows = ReportModel::tauxPannes($mois);
        $form = '<form method="get" class="inline"><label>Mois: <input type="month" name="mois" value="'.htmlspecialchars($mois).'"></label> <button type="submit">Voir</button></form>';
        $note = '<p class="note">Base: 25 jours travaillés / mois. Taux = (jours de panne dans le mois / 25) * 100.</p>';
        Flight::render('layout', [
            'title' => 'Taux de pannes par mois (%)',
            'content' => $form . $note . self::table($rows, ['immatriculation','marque','jours_panne','taux'])
        ]);
    }

    public static function salaires() {
        $rows = ReportModel::salairesJournalier();
        $note = '<p class="note">Versement = total recettes de la moto pour la journée. Commission = 25% si versement &gt;= minimum, sinon 8%. Les % sont historisés (param_salaire) pour conserver les anciens calculs.</p>';
        Flight::render('layout', [
            'title' => 'Salaire journalier des livreurs',
            'content' => $note . self::table($rows, ['date_jour','livreur','immatriculation','versement','versement_min','pct_applique','salaire'])
        ]);
    }

    private static function table($rows, $cols) {
        if (!$rows) return '<p>Aucune donnée.</p>';
        $h = '<table><thead><tr>';
        foreach ($cols as $c) $h .= '<th>'.htmlspecialchars($c).'</th>';
        $h .= '</tr></thead><tbody>';
        foreach ($rows as $r) {
            $h .= '<tr>';
            foreach ($cols as $c) $h .= '<td>'.htmlspecialchars((string)($r[$c] ?? '')).'</td>';
            $h .= '</tr>';
        }
        $h .= '</tbody></table>';
        return $h;
    }
}
