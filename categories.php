<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$canEdit = has_role(['admin', 'gestionnaire']);
$pdo = db();
$errors = [];

if (is_post()) {
    if (!$canEdit) {
        http_response_code(403);
        exit('Action non autorisee.');
    }

    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $nom = trim((string) ($_POST['nom'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $errors = validate_required(['nom' => $nom], ['nom' => 'nom']);

        if (count($errors) === 0) {
            if ($action === 'create') {
                $stmt = $pdo->prepare('INSERT INTO categories (nom, description) VALUES (:nom, :description)');
                $stmt->execute(['nom' => $nom, 'description' => $description !== '' ? $description : null]);
                set_flash('success', 'Categorie ajoutee.');
            } else {
                $id = (int) ($_POST['id'] ?? 0);
                $stmt = $pdo->prepare('UPDATE categories SET nom = :nom, description = :description WHERE id = :id');
                $stmt->execute(['nom' => $nom, 'description' => $description !== '' ? $description : null, 'id' => $id]);
                set_flash('success', 'Categorie mise a jour.');
            }
            redirect('categories.php');
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
        set_flash('success', 'Categorie supprimee.');
        redirect('categories.php');
    }
}

$stmt = $pdo->prepare('SELECT id, nom, description, created_at FROM categories ORDER BY nom ASC');
$stmt->execute();
$categories = $stmt->fetchAll();

$editId = (int) ($_GET['edit'] ?? 0);
$editItem = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT id, nom, description FROM categories WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $editId]);
    $editItem = $stmt->fetch() ?: null;
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <h1>Categories</h1>
    <?php if (!empty($errors)): ?>
        <div class="alert error"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <?php if ($canEdit): ?>
    <form method="post" class="grid-form">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
        <?php if ($editItem): ?><input type="hidden" name="id" value="<?= e((string) $editItem['id']) ?>"><?php endif; ?>
        <label>Nom
            <input type="text" name="nom" required value="<?= e($editItem['nom'] ?? ($_POST['nom'] ?? '')) ?>">
        </label>
        <label>Description
            <textarea name="description" rows="2"><?= e($editItem['description'] ?? ($_POST['description'] ?? '')) ?></textarea>
        </label>
        <button class="btn" type="submit"><?= $editItem ? 'Mettre a jour' : 'Ajouter' ?></button>
        <?php if ($editItem): ?><a class="btn secondary" href="<?= e(base_url('categories.php')) ?>">Annuler</a><?php endif; ?>
    </form>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nom</th><th>Description</th><th>Date</th><?php if ($canEdit): ?><th>Actions</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><?= e($cat['nom']) ?></td>
                    <td><?= e((string) $cat['description']) ?></td>
                    <td><?= e($cat['created_at']) ?></td>
                    <?php if ($canEdit): ?>
                    <td class="actions">
                        <a class="btn tiny" href="<?= e(base_url('categories.php?edit=' . $cat['id'])) ?>">Editer</a>
                        <form method="post" onsubmit="return confirm('Supprimer cette categorie ?');">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= e((string) $cat['id']) ?>">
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
