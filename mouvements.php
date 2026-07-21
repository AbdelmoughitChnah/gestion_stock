<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$canEdit = has_role(['admin', 'gestionnaire', 'employe']);
$errors = [];

if (is_post()) {
    if (!$canEdit) {
        http_response_code(403);
        exit('Action non autorisee.');
    }

    verify_csrf();

    $produitId = (int) ($_POST['produit_id'] ?? 0);
    $type = (string) ($_POST['type_mouvement'] ?? '');
    $quantite = (float) ($_POST['quantite'] ?? 0);
    $prixUnitaire = trim((string) ($_POST['prix_unitaire'] ?? ''));
    $referenceDoc = trim((string) ($_POST['reference_doc'] ?? ''));
    $commentaire = trim((string) ($_POST['commentaire'] ?? ''));

    if ($produitId <= 0) {
        $errors[] = 'Produit invalide.';
    }
    if (!in_array($type, ['entree', 'sortie', 'ajustement'], true)) {
        $errors[] = 'Type de mouvement invalide.';
    }
    if ($quantite <= 0) {
        $errors[] = 'La quantite doit etre superieure a 0.';
    }
    if ($prixUnitaire !== '' && !is_numeric($prixUnitaire)) {
        $errors[] = 'Prix unitaire invalide.';
    }

    if (count($errors) === 0) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id, quantite_stock FROM produits WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $produitId]);
            $produit = $stmt->fetch();

            if (!$produit) {
                throw new RuntimeException('Produit introuvable.');
            }

            $stockActuel = (float) $produit['quantite_stock'];
            $nouveauStock = $stockActuel;

            if ($type === 'entree') {
                $nouveauStock = $stockActuel + $quantite;
            } elseif ($type === 'sortie') {
                if ($stockActuel < $quantite) {
                    throw new RuntimeException('Stock insuffisant pour la sortie.');
                }
                $nouveauStock = $stockActuel - $quantite;
            } elseif ($type === 'ajustement') {
                $nouveauStock = $quantite;
            }

            $stmt = $pdo->prepare('UPDATE produits SET quantite_stock = :q WHERE id = :id');
            $stmt->execute(['q' => $nouveauStock, 'id' => $produitId]);

            $stmt = $pdo->prepare('INSERT INTO mouvements_stock (produit_id, utilisateur_id, type_mouvement, quantite, prix_unitaire, reference_doc, commentaire, date_mouvement)
                                   VALUES (:produit_id, :utilisateur_id, :type_mouvement, :quantite, :prix_unitaire, :reference_doc, :commentaire, NOW())');
            $stmt->execute([
                'produit_id' => $produitId,
                'utilisateur_id' => current_user()['id'],
                'type_mouvement' => $type,
                'quantite' => $quantite,
                'prix_unitaire' => $prixUnitaire !== '' ? (float) $prixUnitaire : null,
                'reference_doc' => $referenceDoc !== '' ? $referenceDoc : null,
                'commentaire' => $commentaire !== '' ? $commentaire : null,
            ]);

            $pdo->commit();
            set_flash('success', 'Mouvement enregistre.');
            redirect('mouvements.php');
        } catch (Throwable $exception) {
            $pdo->rollBack();
            $errors[] = $exception->getMessage();
        }
    }
}

$startDate = trim((string) ($_GET['start_date'] ?? ''));
$endDate = trim((string) ($_GET['end_date'] ?? ''));
$typeFilter = trim((string) ($_GET['type'] ?? ''));

$stmt = $pdo->prepare('SELECT id, nom, sku, quantite_stock FROM produits WHERE actif = 1 ORDER BY nom ASC');
$stmt->execute();
$products = $stmt->fetchAll();

$sql = 'SELECT m.*, p.nom AS produit_nom, p.sku, u.nom AS utilisateur_nom
        FROM mouvements_stock m
        INNER JOIN produits p ON p.id = m.produit_id
        INNER JOIN utilisateurs u ON u.id = m.utilisateur_id
        WHERE 1 = 1';
$params = [];

if ($startDate !== '') {
    $sql .= ' AND DATE(m.date_mouvement) >= :start_date';
    $params['start_date'] = $startDate;
}
if ($endDate !== '') {
    $sql .= ' AND DATE(m.date_mouvement) <= :end_date';
    $params['end_date'] = $endDate;
}
if ($typeFilter !== '' && in_array($typeFilter, ['entree', 'sortie', 'ajustement'], true)) {
    $sql .= ' AND m.type_mouvement = :type_mouvement';
    $params['type_mouvement'] = $typeFilter;
}

$sql .= ' ORDER BY m.date_mouvement DESC LIMIT 250';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$mouvements = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <h1>Mouvements de stock</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert error"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <form method="post" class="grid-form two-cols">
        <?= csrf_input() ?>
        <label>Produit
            <select name="produit_id" required>
                <option value="">Selectionner</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= e((string) $product['id']) ?>"><?= e($product['nom'] . ' (' . $product['sku'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Type
            <select name="type_mouvement" required>
                <option value="entree">Entree</option>
                <option value="sortie">Sortie</option>
                <option value="ajustement">Ajustement inventaire</option>
            </select>
        </label>
        <label>Quantite<input type="number" step="0.01" name="quantite" required></label>
        <label>Prix unitaire (optionnel)<input type="number" step="0.01" name="prix_unitaire"></label>
        <label>Reference document<input type="text" name="reference_doc"></label>
        <label>Commentaire<input type="text" name="commentaire"></label>
        <button class="btn" type="submit">Enregistrer mouvement</button>
    </form>
</section>

<section class="panel">
    <form method="get" class="grid-form two-cols">
        <label>Date debut<input type="date" name="start_date" value="<?= e($startDate) ?>"></label>
        <label>Date fin<input type="date" name="end_date" value="<?= e($endDate) ?>"></label>
        <label>Type
            <select name="type">
                <option value="">Tous</option>
                <option value="entree" <?= $typeFilter === 'entree' ? 'selected' : '' ?>>Entree</option>
                <option value="sortie" <?= $typeFilter === 'sortie' ? 'selected' : '' ?>>Sortie</option>
                <option value="ajustement" <?= $typeFilter === 'ajustement' ? 'selected' : '' ?>>Ajustement</option>
            </select>
        </label>
        <button class="btn" type="submit">Filtrer</button>
    </form>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Produit</th><th>Type</th><th>Quantite</th><th>Prix unitaire</th><th>Reference</th><th>Utilisateur</th><th>Commentaire</th></tr></thead>
            <tbody>
            <?php foreach ($mouvements as $m): ?>
                <tr>
                    <td><?= e($m['date_mouvement']) ?></td>
                    <td><?= e($m['produit_nom']) ?></td>
                    <td><?= e($m['type_mouvement']) ?></td>
                    <td><?= e((string) $m['quantite']) ?></td>
                    <td><?= e($m['prix_unitaire'] !== null ? format_money((float) $m['prix_unitaire']) : '-') ?></td>
                    <td><?= e((string) $m['reference_doc']) ?></td>
                    <td><?= e($m['utilisateur_nom']) ?></td>
                    <td><?= e((string) $m['commentaire']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
