<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo = db();

$startDate = trim((string) ($_GET['start_date'] ?? date('Y-m-01')));
$endDate = trim((string) ($_GET['end_date'] ?? date('Y-m-d')));

$stmt = $pdo->prepare('SELECT type_mouvement, COUNT(*) AS total_lignes, COALESCE(SUM(quantite), 0) AS total_quantite
                       FROM mouvements_stock
                       WHERE DATE(date_mouvement) BETWEEN :start_date AND :end_date
                       GROUP BY type_mouvement');
$stmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
$rapportMouvements = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT p.nom, p.sku, COUNT(m.id) AS nb_mouvements, COALESCE(SUM(m.quantite), 0) AS quantite_totale
                       FROM mouvements_stock m
                       INNER JOIN produits p ON p.id = m.produit_id
                       WHERE DATE(m.date_mouvement) BETWEEN :start_date AND :end_date
                       GROUP BY p.id, p.nom, p.sku
                       ORDER BY nb_mouvements DESC
                       LIMIT 10');
$stmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
$topProduits = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(quantite_stock * prix_achat), 0) AS valeur_actuelle FROM produits WHERE actif = 1');
$stmt->execute();
$valeurActuelle = (float) $stmt->fetchColumn();

$stmt = $pdo->prepare('INSERT INTO stock_snapshots (date_snapshot, valeur_totale)
                       VALUES (CURDATE(), :valeur)
                       ON DUPLICATE KEY UPDATE valeur_totale = VALUES(valeur_totale)');
$stmt->execute(['valeur' => $valeurActuelle]);

$stmt = $pdo->prepare('SELECT date_snapshot, valeur_totale FROM stock_snapshots ORDER BY date_snapshot DESC LIMIT 30');
$stmt->execute();
$snapshots = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <h1>Rapports</h1>
    <form method="get" class="grid-form two-cols">
        <label>Date debut<input type="date" name="start_date" value="<?= e($startDate) ?>"></label>
        <label>Date fin<input type="date" name="end_date" value="<?= e($endDate) ?>"></label>
        <button class="btn" type="submit">Generer</button>
    </form>
</section>

<section class="panel">
    <h2>Mouvements par periode</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Type</th><th>Nombre de lignes</th><th>Quantite totale</th></tr></thead>
            <tbody>
            <?php foreach ($rapportMouvements as $row): ?>
                <tr><td><?= e($row['type_mouvement']) ?></td><td><?= e((string) $row['total_lignes']) ?></td><td><?= e((string) $row['total_quantite']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>Produits les plus mouvementes</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Produit</th><th>SKU</th><th>Nb mouvements</th><th>Quantite totale</th></tr></thead>
            <tbody>
            <?php foreach ($topProduits as $row): ?>
                <tr><td><?= e($row['nom']) ?></td><td><?= e($row['sku']) ?></td><td><?= e((string) $row['nb_mouvements']) ?></td><td><?= e((string) $row['quantite_totale']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>Valeur du stock dans le temps</h2>
    <p>Valeur actuelle: <strong><?= e(format_money($valeurActuelle)) ?></strong></p>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Valeur</th></tr></thead>
            <tbody>
            <?php foreach ($snapshots as $s): ?>
                <tr><td><?= e($s['date_snapshot']) ?></td><td><?= e(format_money((float) $s['valeur_totale'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
