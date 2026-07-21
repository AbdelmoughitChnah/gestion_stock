<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo = db();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM produits WHERE actif = 1');
$stmt->execute();
$totalProduits = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(quantite_stock * prix_achat), 0) FROM produits WHERE actif = 1');
$stmt->execute();
$valeurStock = (float) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM produits WHERE actif = 1 AND quantite_stock <= seuil_alerte');
$stmt->execute();
$totalAlertes = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT m.date_mouvement, m.type_mouvement, m.quantite, p.nom AS produit, u.nom AS utilisateur
                       FROM mouvements_stock m
                       INNER JOIN produits p ON p.id = m.produit_id
                       INNER JOIN utilisateurs u ON u.id = m.utilisateur_id
                       ORDER BY m.date_mouvement DESC
                       LIMIT 8');
$stmt->execute();
$derniersMouvements = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT id, nom, sku, quantite_stock, seuil_alerte FROM produits WHERE actif = 1 AND quantite_stock <= seuil_alerte ORDER BY quantite_stock ASC LIMIT 10');
$stmt->execute();
$lowStock = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="kpi-grid">
    <article class="kpi-card">
        <h3>Produits actifs</h3>
        <strong><?= e((string) $totalProduits) ?></strong>
    </article>
    <article class="kpi-card">
        <h3>Valeur du stock</h3>
        <strong><?= e(format_money($valeurStock)) ?></strong>
    </article>
    <article class="kpi-card">
        <h3>Alertes stock bas</h3>
        <strong><?= e((string) $totalAlertes) ?></strong>
    </article>
</section>

<section class="panel">
    <h2>Produits en alerte</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nom</th><th>SKU</th><th>Stock</th><th>Seuil</th></tr></thead>
            <tbody>
            <?php if (empty($lowStock)): ?>
                <tr><td colspan="4">Aucune alerte.</td></tr>
            <?php else: ?>
                <?php foreach ($lowStock as $item): ?>
                    <tr>
                        <td><?= e($item['nom']) ?></td>
                        <td><?= e($item['sku']) ?></td>
                        <td><?= e((string) $item['quantite_stock']) ?></td>
                        <td><?= e((string) $item['seuil_alerte']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>Derniers mouvements</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Type</th><th>Produit</th><th>Quantite</th><th>Utilisateur</th></tr></thead>
            <tbody>
            <?php if (empty($derniersMouvements)): ?>
                <tr><td colspan="5">Aucun mouvement.</td></tr>
            <?php else: ?>
                <?php foreach ($derniersMouvements as $m): ?>
                    <tr>
                        <td><?= e($m['date_mouvement']) ?></td>
                        <td><?= e($m['type_mouvement']) ?></td>
                        <td><?= e($m['produit']) ?></td>
                        <td><?= e((string) $m['quantite']) ?></td>
                        <td><?= e($m['utilisateur']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
