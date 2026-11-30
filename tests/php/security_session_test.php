<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/security.php';

session_save_path(sys_get_temp_dir());
$_SERVER['HTTPS'] = 'on';
session_id(bin2hex(random_bytes(16)));
$originalSessionId = session_id();

ensure_session();

if (!session_get_cookie_params()['secure']) {
    throw new RuntimeException('HTTPS session cookies must be Secure.');
}

$_SESSION['user_id'] = 1;
$_SESSION['last_activity_at'] = time() - 1801;
ensure_session();

if (isset($_SESSION['user_id'])) {
    throw new RuntimeException('Idle authenticated sessions must expire.');
}

$rotatedSessionId = session_id();
session_write_close();

foreach ([$originalSessionId, $rotatedSessionId] as $sessionId) {
    $sessionFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sess_' . $sessionId;

    if (is_file($sessionFile)) {
        unlink($sessionFile);
    }
}

echo "Session security tests passed.\n";
