<?php
include "config.php";
$res = ["code" => 0, "msg" => ""];

$post = json_decode(file_get_contents('php://input'), true);

// 退出登录
if (isset($post['logout']) && $post['logout']) {
    $_SESSION = [];
    session_destroy();
    $res["code"] = 1;
    $res["msg"] = "已退出";
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

$pwd = trim($post['password'] ?? '');

// 修复：登录限流，防止暴力破解
$maxAttempts = 5;
$lockoutSeconds = 300; // 锁定5分钟

if (!isset($_SESSION['login_fail_count'])) {
    $_SESSION['login_fail_count'] = 0;
    $_SESSION['login_lock_until'] = 0;
}

// 检查是否被锁定
if ($_SESSION['login_lock_until'] > time()) {
    $remain = $_SESSION['login_lock_until'] - time();
    $res["msg"] = "尝试次数过多，请 {$remain} 秒后再试";
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($pwd === ADMIN_PASSWORD) {
    // 修复：登录成功后重新生成 session id，防止 session 固定攻击
    session_regenerate_id(true);
    $_SESSION['admin'] = true;
    $_SESSION['login_fail_count'] = 0;
    $_SESSION['login_lock_until'] = 0;
    $res["code"] = 1;
    $res["msg"] = "登录成功";
} else {
    $_SESSION['login_fail_count']++;
    if ($_SESSION['login_fail_count'] >= $maxAttempts) {
        $_SESSION['login_lock_until'] = time() + $lockoutSeconds;
        $_SESSION['login_fail_count'] = 0;
        $res["msg"] = "密码错误次数过多，已锁定 {$lockoutSeconds} 秒";
    } else {
        $remain = $maxAttempts - $_SESSION['login_fail_count'];
        $res["msg"] = "密码错误，剩余尝试次数：{$remain}";
    }
}

echo json_encode($res, JSON_UNESCAPED_UNICODE);
?>
