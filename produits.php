<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$canEdit = has_role(['admin', 'gestionnaire']);
$errors = [];

function upload_product_image(array $file): ?string
{
    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        return null;
    }

    $ext = $allowed[$mime];
    $name = 'prod_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $targetRel = 'assets/images/produits/' . $name;
    $targetAbs = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $targetRel);

    if (move_uploaded_file($file['tmp_name'], $targetAbs)) {
        return $targetRel;
    }

    return null;
}

if (is_post()) {
    if (!$canEdit) {
        http_response_code(403);
        exit('Action non autorisee.');
    }

    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $nom = trim((string) ($_POST['nom'] ?? ''));
        $sku = trim((string) ($_POST['sku'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $prixAchat = trim((string) ($_POST['prix_achat'] ?? '0'));
        $prixVente = trim((string) ($_POST['prix_vente'] ?? '0'));
        $unite = trim((string) ($_POST['unite'] ?? 'piece'));
        $categorieId = (int) ($_POST['categorie_id'] ?? 0);
        $fournisseurId = (int) ($_POST['fournisseur_id'] ?? 0);
        $quantiteStock = trim((string) ($_POST['quantite_stock'] ?? '0'));
        $seuilAlerte = trim((string) ($_POST['seuil_alerte'] ?? '0'));
        $actif = isset($_POST['actif']) ? 1 : 0;

        $errors = validate_required(
            ['nom' => $nom, 'sku' => $sku, 'prix_achat' => $prixAchat, 'prix_vente' => $prixVente],
            ['nom' => 'nom', 'sku' => 'SKU', 'prix_achat' => 'prix achat', 'prix_vente' => 'prix vente']
        );

        foreach ([
            ['value' => $prixAchat, 'label' => 'prix achat'],
            ['value' => $prixVente, 'label' => 'prix vente'],
            ['value' => $quantiteStock, 'label' => 'quantite stock'],
            ['value' => $seuilAlerte, 'label' => 'seuil alerte'],
        ] as $item) {
            $error = validate_decimal($item['value'], $item['label']);
            if ($error) {
                $errors[] = $error;
            }
        }

        $imagePath = null;
        if (!empty($_FILES['image']['name'])) {
            $imagePath = upload_product_image($_FILES['image']);
            if ($imagePath === null) {
                $errors[] = 'Image invalide. Formats autorises: JPG, PNG, WEBP.';
            }
        }

        if (count($errors) === 0) {
            $params = [
                'categorie_id' => $categorieId > 0 ? $categorieId : null,
                'fournisseur_id' => $fournisseurId > 0 ? $fournisseurId : null,
                'nom' => $nom,
                'sku' => $sku,
                'description' => $description !== '' ? $description : null,
                'prix_achat' => (float) $prixAchat,
                'prix_vente' => (float) $prixVente,
                'unite' => $unite,
                'quantite_stock' => (float) $quantiteStock,
                'seuil_alerte' => (float) $seuilAlerte,
                'actif' => $actif,
            ];

            if ($action === 'create') {
                $sql = 'INSERT INTO produits (categorie_id, fournisseur_id, nom, sku, description, prix_achat, prix_vente, unite, image_path, quantite_stock, seuil_alerte, actif)
                        VALUES (:categorie_id, :fournisseur_id, :nom, :sku, :description, :prix_achat, :prix_vente, :unite, :image_path, :quantite_stock, :seuil_alerte, :actif)';
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params + ['image_path' => $imagePath]);
                set_flash('success', 'Produit ajoute.');
            } else {
                $id = (int) ($_POST['id'] ?? 0);
                $params['id'] = $id;

                if ($imagePath !== null) {
                    $sql = 'UPDATE produits SET categorie_id = :categorie_id, fournisseur_id = :fournisseur_id, nom = :nom, sku = :sku,
                            description = :description, prix_achat = :prix_achat, prix_vente = :prix_vente, unite = :unite,
                            image_path = :image_path, quantite_stock = :quantite_stock, seuil_alerte = :seuil_alerte, actif = :actif
                            WHERE id = :id';
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params + ['image_path' => $imagePath]);
                } else {
                    $sql = 'UPDATE produits SET categorie_id = :categorie_id, fournisseur_id = :fournisseur_id, nom = :nom, sku = :sku,
                            description = :description, prix_achat = :prix_achat, prix_vente = :prix_vente, unite = :unite,
                            quantite_stock = :quantite_stock, seuil_alerte = :seuil_alerte, actif = :actif
                            WHERE id = :id';
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                }
                set_flash('success', 'Produit mis a jour.');
            }
            redirect('produits.php');
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM produits WHERE id = :id');
        $stmt->execute(['id' => $id]);
        set_flash('success', 'Produit supprime.');
        redirect('produits.php');
    }
}

$stmt = $pdo->prepare('SELECT id, nom FROM categories ORDER BY nom ASC');
$stmt->execute();
$categories = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT id, nom FROM fournisseurs ORDER BY nom ASC');
$stmt->execute();
$fournisseurs = $stmt->fetchAll();

$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'sku' => trim((string) ($_GET['sku'] ?? '')),
    'categorie_id' => (int) ($_GET['categorie_id'] ?? 0),
    'fournisseur_id' => (int) ($_GET['fournisseur_id'] ?? 0),
    'stock_status' => trim((string) ($_GET['stock_status'] ?? 'all')),
];

$sql = 'SELECT p.*, c.nom AS categorie_nom, f.nom AS fournisseur_nom
        FROM produits p
        LEFT JOIN categories c ON c.id = p.categorie_id
        LEFT JOIN fournisseurs f ON f.id = p.fournisseur_id
        WHERE 1 = 1';
$params = [];

if ($filters['q'] !== '') {
    $sql .= ' AND p.nom LIKE :q';
    $params['q'] = '%' . $filters['q'] . '%';
}
if ($filters['sku'] !== '') {
    $sql .= ' AND p.sku LIKE :sku';
    $params['sku'] = '%' . $filters['sku'] . '%';
}
if ($filters['categorie_id'] > 0) {
    $sql .= ' AND p.categorie_id = :categorie_id';
    $params['categorie_id'] = $filters['categorie_id'];
}
if ($filters['fournisseur_id'] > 0) {
    $sql .= ' AND p.fournisseur_id = :fournisseur_id';
    $params['fournisseur_id'] = $filters['fournisseur_id'];
}
if ($filters['stock_status'] === 'low') {
    $sql .= ' AND p.quantite_stock <= p.seuil_alerte';
}
if ($filters['stock_status'] === 'ok') {
    $sql .= ' AND p.quantite_stock > p.seuil_alerte';
}

$sql .= ' ORDER BY p.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produits = $stmt->fetchAll();

$editId = (int) ($_GET['edit'] ?? 0);
$editItem = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM produits WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $editId]);
    $editItem = $stmt->fetch() ?: null;
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <h1>Produits</h1>
    <form method="get" class="grid-form two-cols">
        <label>Nom<input type="text" name="q" value="<?= e($filters['q']) ?>"></label>
        <label>SKU<input type="text" name="sku" value="<?= e($filters['sku']) ?>"></label>
        <label>Categorie
            <select name="categorie_id">
                <option value="0">Toutes</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= e((string) $c['id']) ?>" <?= $filters['categorie_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Fournisseur
            <select name="fournisseur_id">
                <option value="0">Tous</option>
                <?php foreach ($fournisseurs as $f): ?>
                    <option value="<?= e((string) $f['id']) ?>" <?= $filters['fournisseur_id'] === (int) $f['id'] ? 'selected' : '' ?>><?= e($f['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Statut stock
            <select name="stock_status">
                <option value="all" <?= $filters['stock_status'] === 'all' ? 'selected' : '' ?>>Tous</option>
                <option value="low" <?= $filters['stock_status'] === 'low' ? 'selected' : '' ?>>Stock bas</option>
                <option value="ok" <?= $filters['stock_status'] === 'ok' ? 'selected' : '' ?>>Stock normal</option>
            </select>
        </label>
        <button class="btn" type="submit">Filtrer</button>
    </form>

    <?php if (!empty($errors)): ?>
        <div class="alert error"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <?php if ($canEdit): ?>
    <form method="post" enctype="multipart/form-data" class="grid-form two-cols">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
        <?php if ($editItem): ?><input type="hidden" name="id" value="<?= e((string) $editItem['id']) ?>"><?php endif; ?>

        <label>Nom<input type="text" name="nom" required value="<?= e($editItem['nom'] ?? '') ?>"></label>
        <label>SKU<input type="text" name="sku" required value="<?= e($editItem['sku'] ?? '') ?>"></label>
        <label class="full">Description<textarea name="description" rows="2"><?= e($editItem['description'] ?? '') ?></textarea></label>
        <label>Prix achat<input type="number" step="0.01" name="prix_achat" required value="<?= e((string) ($editItem['prix_achat'] ?? '0')) ?>"></label>
        <label>Prix vente<input type="number" step="0.01" name="prix_vente" required value="<?= e((string) ($editItem['prix_vente'] ?? '0')) ?>"></label>
        <label>Unite<input type="text" name="unite" value="<?= e($editItem['unite'] ?? 'piece') ?>"></label>
        <label>Quantite stock<input type="number" step="0.01" name="quantite_stock" value="<?= e((string) ($editItem['quantite_stock'] ?? '0')) ?>"></label>
        <label>Seuil alerte<input type="number" step="0.01" name="seuil_alerte" value="<?= e((string) ($editItem['seuil_alerte'] ?? '0')) ?>"></label>
        <label>Categorie
            <select name="categorie_id">
                <option value="0">Aucune</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= e((string) $c['id']) ?>" <?= (int) ($editItem['categorie_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Fournisseur
            <select name="fournisseur_id">
                <option value="0">Aucun</option>
                <?php foreach ($fournisseurs as $f): ?>
                    <option value="<?= e((string) $f['id']) ?>" <?= (int) ($editItem['fournisseur_id'] ?? 0) === (int) $f['id'] ? 'selected' : '' ?>><?= e($f['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Image produit<input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label>
        <label><input type="checkbox" name="actif" <?= (int) ($editItem['actif'] ?? 1) === 1 ? 'checked' : '' ?>> Produit actif</label>
        <button class="btn" type="submit"><?= $editItem ? 'Mettre a jour' : 'Ajouter' ?></button>
        <?php if ($editItem): ?><a class="btn secondary" href="<?= e(base_url('produits.php')) ?>">Annuler</a><?php endif; ?>
    </form>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Nom</th><th>SKU</th><th>Categorie</th><th>Fournisseur</th><th>Stock</th><th>Seuil</th><th>Prix achat</th><th>Prix vente</th><th>Statut</th><?php if ($canEdit): ?><th>Actions</th><?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($produits as $p): ?>
                <tr>
                    <td><?= e($p['nom']) ?></td>
                    <td><?= e($p['sku']) ?></td>
                    <td><?= e((string) $p['categorie_nom']) ?></td>
                    <td><?= e((string) $p['fournisseur_nom']) ?></td>
                    <td><?= e((string) $p['quantite_stock']) ?> <?= e($p['unite']) ?></td>
                    <td><?= e((string) $p['seuil_alerte']) ?></td>
                    <td><?= e(format_money((float) $p['prix_achat'])) ?></td>
                    <td><?= e(format_money((float) $p['prix_vente'])) ?></td>
                    <td><?= (float) $p['quantite_stock'] <= (float) $p['seuil_alerte'] ? 'Stock bas' : 'OK' ?></td>
                    <?php if ($canEdit): ?>
                    <td class="actions">
                        <a class="btn tiny" href="<?= e(base_url('produits.php?edit=' . $p['id'])) ?>">Editer</a>
                        <form method="post" onsubmit="return confirm('Supprimer ce produit ?');">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= e((string) $p['id']) ?>">
                            <button class="btn danger tiny" type="submit">Supprimer</button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
