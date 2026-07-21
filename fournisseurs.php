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
        $contact = trim((string) ($_POST['contact'] ?? ''));
        $telephone = trim((string) ($_POST['telephone'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $adresse = trim((string) ($_POST['adresse'] ?? ''));

        $errors = validate_required(['nom' => $nom], ['nom' => 'nom']);
        $emailError = validate_email_if_present($email, 'email');
        if ($emailError) {
            $errors[] = $emailError;
        }

        if (count($errors) === 0) {
            $params = [
                'nom' => $nom,
                'contact' => $contact !== '' ? $contact : null,
                'telephone' => $telephone !== '' ? $telephone : null,
                'email' => $email !== '' ? $email : null,
                'adresse' => $adresse !== '' ? $adresse : null,
            ];

            if ($action === 'create') {
                $stmt = $pdo->prepare('INSERT INTO fournisseurs (nom, contact, telephone, email, adresse) VALUES (:nom, :contact, :telephone, :email, :adresse)');
                $stmt->execute($params);
                set_flash('success', 'Fournisseur ajoute.');
            } else {
                $id = (int) ($_POST['id'] ?? 0);
                $params['id'] = $id;
                $stmt = $pdo->prepare('UPDATE fournisseurs SET nom = :nom, contact = :contact, telephone = :telephone, email = :email, adresse = :adresse WHERE id = :id');
                $stmt->execute($params);
                set_flash('success', 'Fournisseur mis a jour.');
            }
            redirect('fournisseurs.php');
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM fournisseurs WHERE id = :id');
        $stmt->execute(['id' => $id]);
        set_flash('success', 'Fournisseur supprime.');
        redirect('fournisseurs.php');
    }
}

$stmt = $pdo->prepare('SELECT * FROM fournisseurs ORDER BY nom ASC');
$stmt->execute();
$fournisseurs = $stmt->fetchAll();

$editId = (int) ($_GET['edit'] ?? 0);
$editItem = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM fournisseurs WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $editId]);
    $editItem = $stmt->fetch() ?: null;
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <h1>Fournisseurs</h1>
    <?php if (!empty($errors)): ?>
        <div class="alert error"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <?php if ($canEdit): ?>
    <form method="post" class="grid-form two-cols">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
        <?php if ($editItem): ?><input type="hidden" name="id" value="<?= e((string) $editItem['id']) ?>"><?php endif; ?>
        <label>Nom<input type="text" name="nom" required value="<?= e($editItem['nom'] ?? '') ?>"></label>
        <label>Contact<input type="text" name="contact" value="<?= e($editItem['contact'] ?? '') ?>"></label>
        <label>Telephone<input type="text" name="telephone" value="<?= e($editItem['telephone'] ?? '') ?>"></label>
        <label>Email<input type="email" name="email" value="<?= e($editItem['email'] ?? '') ?>"></label>
        <label class="full">Adresse<textarea name="adresse" rows="2"><?= e($editItem['adresse'] ?? '') ?></textarea></label>
        <button class="btn" type="submit"><?= $editItem ? 'Mettre a jour' : 'Ajouter' ?></button>
        <?php if ($editItem): ?><a class="btn secondary" href="<?= e(base_url('fournisseurs.php')) ?>">Annuler</a><?php endif; ?>
    </form>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nom</th><th>Contact</th><th>Telephone</th><th>Email</th><th>Adresse</th><?php if ($canEdit): ?><th>Actions</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($fournisseurs as $f): ?>
                <tr>
                    <td><?= e($f['nom']) ?></td>
                    <td><?= e((string) $f['contact']) ?></td>
                    <td><?= e((string) $f['telephone']) ?></td>
                    <td><?= e((string) $f['email']) ?></td>
                    <td><?= e((string) $f['adresse']) ?></td>
                    <?php if ($canEdit): ?>
                    <td class="actions">
                        <a class="btn tiny" href="<?= e(base_url('fournisseurs.php?edit=' . $f['id'])) ?>">Editer</a>
                        <form method="post" onsubmit="return confirm('Supprimer ce fournisseur ?');">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= e((string) $f['id']) ?>">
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
