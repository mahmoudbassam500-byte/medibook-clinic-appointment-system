<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_URL', 'http://localhost:8080/medibook');

/**
 * حماية النصوص عند عرضها داخل HTML.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * الانتقال إلى صفحة أخرى داخل المشروع.
 */
function redirect(string $path): never
{
    $path = ltrim($path, '/');

    header('Location: ' . BASE_URL . '/' . $path);
    exit;
}

/**
 * التحقق من تسجيل دخول المستخدم.
 */
function isLoggedIn(): bool
{
    return isset(
        $_SESSION['user_id'],
        $_SESSION['user_name'],
        $_SESSION['user_role']
    );
}

/**
 * إرجاع بيانات المستخدم الحالي.
 */
function currentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    return [
        'id' => (int) $_SESSION['user_id'],
        'name' => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'] ?? '',
        'role' => $_SESSION['user_role'],
    ];
}

/**
 * منع دخول الزائر إلى الصفحات المحمية.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('error', 'Please log in to continue.');
        redirect('login.php');
    }
}

/**
 * السماح لصلاحيات محددة فقط.
 */
function requireRole(array|string $roles): void
{
    requireLogin();

    $roles = (array) $roles;
    $currentRole = $_SESSION['user_role'] ?? '';

    if (!in_array($currentRole, $roles, true)) {
        setFlash('error', 'You are not authorized to access this page.');
        redirect('index.php');
    }
}

/**
 * حفظ رسالة مؤقتة داخل الجلسة.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * قراءة الرسالة المؤقتة ثم حذفها.
 */
function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

/**
 * التحقق من أن الطلب من نوع POST.
 */
function isPostRequest(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * إعادة القيمة المدخلة في النموذج.
 */
function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

/**
 * تحويل اسم الحالة إلى شكل مناسب للعرض.
 */
function formatStatus(string $status): string
{
    return ucfirst(str_replace('_', ' ', $status));
}

/**
 * تسجيل خروج المستخدم بالكامل.
 */
function logoutUser(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}