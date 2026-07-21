<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_role(['admin']);

$pdo = db();
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $nom = trim((string) ($_POST['nom'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['mot_de_passe'] ?? '');
        $roleId = (int) ($_POST['role_id'] ?? 0);

        $errors = validate_required(
            ['nom' => $nom, 'email' => $email, 'mot_de_passe' => $password],
            ['nom' => 'nom', 'email' => 'email', 'mot_de_passe' => 'mot de passe']
        );

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Email invalide.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caracteres.';
        }

        if (count($errors) === 0) {
            $stmt = $pdo->prepare('INSERT INTO utilisateurs (role_id, nom, email, mot_de_passe_hash, actif) VALUES (:role_id, :nom, :email, :hash, 1)');
            $stmt->execute([
                'role_id' => $roleId,
                'nom' => $nom,
                'email' => $email,
                'hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            set_flash('success', 'Utilisateur cree.');
            redirect('utilisateurs.php');
        }
    }

    if ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE utilisateurs SET actif = IF(actif = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $id]);
        set_flash('success', 'Statut utilisateur mis a jour.');
        redirect('utilisateurs.php');
    }
}

$stmt = $pdo->prepare('SELECT id, nom FROM roles ORDER BY id ASC');
$stmt->execute();
$roles = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT u.id, u.nom, u.email, u.actif, r.nom AS role_nom, u.created_at
                       FROM utilisateurs u
                       INNER JOIN roles r ON r.id = u.role_id
                       ORDER BY u.created_at DESC');
$stmt->execute();
$users = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <h1>Utilisateurs</h1>
    <?php if (!empty($errors)): ?>
        <div class="alert error"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <form method="post" class="grid-form two-cols">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="create">
        <label>Nom<input type="text" name="nom" required></label>
        <label>Email<input type="email" name="email" required></label>
        <label>Mot de passe<input type="password" name="mot_de_passe" required></label>
        <label>Role
            <select name="role_id" required>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= e((string) $role['id']) ?>"><?= e($role['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="btn" type="submit">Ajouter utilisateur</button>
    </form>
</section>

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nom</th><th>Email</th><th>Role</th><th>Actif</th><th>Date</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['nom']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="<?= e(role_badge_class($u['role_nom'])) ?>"><?= e($u['role_nom']) ?></span></td>
                    <td><?= (int) $u['actif'] === 1 ? 'Oui' : 'Non' ?></td>
                    <td><?= e($u['created_at']) ?></td>
                    <td>
                        <form method="post">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= e((string) $u['id']) ?>">
                            <button class="btn tiny" type="submit">Activer / Desactiver</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
