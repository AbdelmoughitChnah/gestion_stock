<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/fonctions.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

if (is_post()) {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['mot_de_passe'] ?? '');

    $errors = validate_required(
        ['email' => $email, 'mot_de_passe' => $password],
        ['email' => 'email', 'mot_de_passe' => 'mot de passe']
    );

    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'Email invalide.';
    }

    if (count($errors) === 0) {
        $sql = 'SELECT u.id, u.nom, u.email, u.mot_de_passe_hash, u.actif, r.nom AS role_nom
                FROM utilisateurs u
                INNER JOIN roles r ON r.id = u.role_id
                WHERE u.email = :email
                LIMIT 1';
        $stmt = db()->prepare($sql);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && (int) $user['actif'] === 1 && password_verify($password, $user['mot_de_passe_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'nom' => $user['nom'],
                'email' => $user['email'],
                'role_nom' => $user['role_nom'],
            ];
            $_SESSION['last_activity'] = time();
            set_flash('success', 'Connexion reussie.');
            redirect('dashboard.php');
        }

        $errors[] = 'Identifiants invalides.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="auth-card">
    <h1>Connexion</h1>
    <p>Accedez a votre espace de gestion de stock.</p>

    <?php if (!empty($errors ?? [])): ?>
        <div class="alert error">
            <?php foreach ($errors as $error): ?>
                <div><?= e($error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" class="grid-form">
        <?= csrf_input() ?>
        <label>Email
            <input type="email" name="email" value="<?= old('email') ?>" required>
        </label>
        <label>Mot de passe
            <input type="password" name="mot_de_passe" required>
        </label>
        <button class="btn" type="submit">Se connecter</button>
    </form>
    <small>Compte demo: admin@stock.local / Admin123!</small>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
