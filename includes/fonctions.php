<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function base_url(string $path = ''): string
{
    return APP_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . base_url($path));
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flash_messages(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', (string) $token)) {
        http_response_code(419);
        exit('Jeton CSRF invalide.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role(array $roles): bool
{
    $user = current_user();
    return $user !== null && in_array($user['role_nom'], $roles, true);
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Veuillez vous connecter.');
        redirect('login.php');
    }

    $lastActivity = $_SESSION['last_activity'] ?? time();
    if ((time() - (int) $lastActivity) > SESSION_LIFETIME) {
        session_unset();
        session_destroy();
        session_start();
        set_flash('error', 'Session expirée.');
        redirect('login.php');
    }

    $_SESSION['last_activity'] = time();
}

function require_role(array $roles): void
{
    require_login();
    if (!has_role($roles)) {
        http_response_code(403);
        exit('Accès refusé.');
    }
}

function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

function validate_required(array $data, array $fields): array
{
    $errors = [];
    foreach ($fields as $field => $label) {
        if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
            $errors[] = 'Le champ ' . $label . ' est obligatoire.';
        }
    }
    return $errors;
}

function validate_decimal(string $value, string $label): ?string
{
    if (!is_numeric($value)) {
        return 'Le champ ' . $label . ' doit etre numerique.';
    }
    return null;
}

function validate_email_if_present(?string $value, string $label): ?string
{
    if ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
        return 'Le champ ' . $label . ' doit contenir un email valide.';
    }
    return null;
}

function role_badge_class(string $role): string
{
    return match ($role) {
        'admin' => 'badge danger',
        'gestionnaire' => 'badge warning',
        default => 'badge',
    };
}

function format_money(float $amount): string
{
    return number_format($amount, 2, ',', ' ') . ' FCFA';
}
