<?php
/** Đăng nhập, chặn tài khoản bị khóa và hỗ trợ ghi nhớ trong 30 ngày. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

function loginUserSession(array $account): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int)$account['ma_tk'],
        'username' => $account['ten_dang_nhap'],
        'name' => $account['ho_ten'],
        'role' => $account['vai_tro'],
        'customer_id' => $account['ma_kh'] ? (int)$account['ma_kh'] : null,
        'employee_id' => $account['ma_nv'] ? (int)$account['ma_nv'] : null,
    ];
}

function clearRememberCookie(): void
{
    $basePath = rtrim((string)BASE_URL, '/');
    $paths = array_unique(array_filter([
        '/',
        $basePath,
        $basePath . '/',
        $basePath . '/auth',
        $basePath . '/auth/',
    ]));
    foreach ($paths as $path) {
        setcookie('laundry_remember', '', [
            'expires' => time() - 3600,
            'path' => $path,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    unset($_COOKIE['laundry_remember']);
}

function setRememberCookie(array $account): void
{
    $expires = time() + (30 * 24 * 60 * 60);
    $payload = (int)$account['ma_tk'] . '|' . $expires;
    $signature = hash_hmac('sha256', $payload, $account['mat_khau']);
    setcookie('laundry_remember', $payload . '|' . $signature, [
        'expires' => $expires,
        'path' => BASE_URL !== '' ? BASE_URL . '/' : '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function findAccountById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT tk.ma_tk, tk.ten_dang_nhap, tk.mat_khau, tk.vai_tro, tk.trang_thai,
                tk.ma_kh, tk.ma_nv, COALESCE(kh.ho_ten, nv.ho_ten, tk.ten_dang_nhap) AS ho_ten
         FROM TAI_KHOAN tk
         LEFT JOIN KHACH_HANG kh ON kh.ma_kh = tk.ma_kh
         LEFT JOIN NHAN_VIEN nv ON nv.ma_nv = tk.ma_nv
         WHERE tk.ma_tk = :id LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $account = $stmt->fetch();
    return $account ?: null;
}

/** Chỉ khôi phục phiên khi cookie còn hạn, chữ ký đúng và tài khoản còn hoạt động. */
function findRememberedAccount(PDO $pdo): ?array
{
    $parts = explode('|', (string)($_COOKIE['laundry_remember'] ?? ''));
    if (count($parts) !== 3 || !ctype_digit($parts[0]) || !ctype_digit($parts[1])) return null;
    [$idText, $expiresText, $signature] = $parts;
    $id = (int)$idText;
    $expires = (int)$expiresText;
    if ($id < 1 || $expires < time() || $expires > time() + 31 * 24 * 60 * 60) return null;
    $account = findAccountById($pdo, $id);
    if (!$account || (int)$account['trang_thai'] !== 1) return null;
    $expected = hash_hmac('sha256', $idText . '|' . $expiresText, $account['mat_khau']);
    return hash_equals($expected, $signature) ? $account : null;
}

if (isLoggedIn()) redirect(roleHome((string)currentUser()['role']));
$error = '';
$username = '';
$remember = false;

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !empty($_COOKIE['laundry_remember'])) {
        $remembered = findRememberedAccount(getPDO());
        if ($remembered) {
            loginUserSession($remembered);
            redirect(roleHome($remembered['vai_tro']));
        }
        clearRememberCookie();
    }
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    $error = 'Chưa kết nối được cơ sở dữ liệu. Hãy kiểm tra cấu hình MySQL.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['ten_dang_nhap'] ?? ''));
    $password = (string)($_POST['mat_khau'] ?? '');
    $remember = isset($_POST['ghi_nho_dang_nhap']);
    if (!verifyCsrfToken()) {
        $error = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
    } elseif ($username === '' || $password === '') {
        $error = 'Vui lòng nhập tên đăng nhập và mật khẩu.';
    } else {
        try {
            $stmt = getPDO()->prepare(
                'SELECT tk.ma_tk, tk.ten_dang_nhap, tk.mat_khau, tk.vai_tro, tk.trang_thai,
                        tk.ma_kh, tk.ma_nv, COALESCE(kh.ho_ten, nv.ho_ten, tk.ten_dang_nhap) AS ho_ten
                 FROM TAI_KHOAN tk
                 LEFT JOIN KHACH_HANG kh ON kh.ma_kh = tk.ma_kh
                 LEFT JOIN NHAN_VIEN nv ON nv.ma_nv = tk.ma_nv
                 WHERE tk.ten_dang_nhap = :username LIMIT 1'
            );
            $stmt->execute(['username' => $username]);
            $account = $stmt->fetch();
            if ($account && (int)$account['trang_thai'] === 1 && password_verify($password, $account['mat_khau'])) {
                loginUserSession($account);
                if ($remember) setRememberCookie($account); else clearRememberCookie();
                redirect(roleHome($account['vai_tro']));
            }
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng, hoặc tài khoản đã bị khóa.';
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Chưa kết nối được cơ sở dữ liệu. Hãy kiểm tra config/database.php và MySQL.';
        }
    }
}
$shop = getShopSettings();
?>
<!doctype html>
<html lang="vi"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập | <?= e($shop['ten_tiem'] ?? APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css?v=<?= (int)filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
</head><body class="auth-page">
<main class="auth-card">
    <div class="auth-logo"><i class="bi bi-droplet-half"></i></div><h1>Đăng nhập</h1>
    <p class="text-secondary">Quản lý tiệm giặt ủi dễ dàng hơn</p>
    <?php foreach (getFlashMessages() as $flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endforeach; ?>
    <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="needs-validation" novalidate>
        <?= csrfField() ?>
        <label class="form-label" for="ten_dang_nhap">Tên đăng nhập</label>
        <input class="form-control mb-3" id="ten_dang_nhap" name="ten_dang_nhap" value="<?= e($username) ?>" autocomplete="username" required>
        <label class="form-label" for="mat_khau">Mật khẩu</label>
        <input class="form-control mb-3" type="password" id="mat_khau" name="mat_khau" autocomplete="current-password" required>
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="ghi_nho_dang_nhap" name="ghi_nho_dang_nhap" value="1" <?= $remember ? 'checked' : '' ?>><label class="form-check-label" for="ghi_nho_dang_nhap">Ghi nhớ đăng nhập trong 30 ngày</label></div>
        <button class="btn btn-primary w-100" type="submit">Đăng nhập</button>
    </form>
    <div class="auth-links"><a href="<?= e(BASE_URL) ?>/auth/register.php">Đăng ký tài khoản khách hàng</a><a href="<?= e(BASE_URL) ?>/auth/forgot-password.php">Quên mật khẩu?</a></div>
</main><script src="<?= e(BASE_URL) ?>/assets/js/main.js"></script></body></html>
