<?php
session_start();
// 数据库配置
$db_host = 'localhost';
$db_user = 'math';
$db_pwd  = 'math_verify';
$db_name = 'math';
$conn = mysqli_connect($db_host, $db_user, $db_pwd, $db_name);
if (!$conn) {
    die("数据库连接失败：" . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");
// 全局密钥配置
define('ADMIN_PASSWORD', 'admin123');
define('SKIP_PASSWORD', 'admin888');   // 万能放行密码，不返回调试
define('DEBUG_PASSWORD', 'admin1');    // 仅调试，不放行
define('SITE_URL', 'http://47.109.206.142:8889');
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=utf-8");
?>