<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo = db();

$stmt = $pdo->prepare('SELECT p.id, p.nom, p.sku, p.quantite_stock, p.seuil_alerte, p.unite, c.nom AS categorie_nom,
                              (p.quantite_stock * p.prix_achat) AS valeur
                       FROM produits p
                       LEFT JOIN categories c ON c.id = p.categorie_id
                       WHERE p.actif = 1
                       ORDER BY p.nom ASC');
$stmt->execute();
$stocks = $stmt->fetchAll();

$alertes = array_values(array_filter($stocks, static fn(array $item): bool => (float) $item['quantite_stock'] <= (float) $item['seuil_alerte']));

require_once __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <h1>Etat du stock</h1>
    <p><?= e((string) count($alertes)) ?> produit(s) en alerte de stock bas.</p>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Produit</th><th>SKU</th><th>Categorie</th><th>Stock</th><th>Seuil</th><th>Etat</th><th>Valeur</th></tr></thead>
            <tbody>
            <?php foreach ($stocks as $row): ?>
                <?php $low = (float) $row['quantite_stock'] <= (float) $row['seuil_alerte']; ?>
                <tr>
                    <td><?= e($row['nom']) ?></td>
                    <td><?= e($row['sku']) ?></td>
                    <td><?= e((string) $row['categorie_nom']) ?></td>
                    <td><?= e((string) $row['quantite_stock']) ?> <?= e($row['unite']) ?></td>
                    <td><?= e((string) $row['seuil_alerte']) ?></td>
                    <td><span class="badge <?= $low ? 'danger' : '' ?>"><?= $low ? 'Stock bas' : 'OK' ?></span></td>
                    <td><?= e(format_money((float) $row['valeur'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
