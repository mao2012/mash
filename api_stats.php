<?php
// 答题统计接口：需要管理员登录
session_start();
header("Content-Type: application/json; charset=utf-8");
ob_clean();
include "config.php";

if (!isset($_SESSION['admin']) || !$_SESSION['admin']) {
    echo json_encode(["code" => 0, "msg" => "未登录"], JSON_UNESCAPED_UNICODE);
    exit;
}

// 支持 action=reset 重置统计（同时解除锁定）
$action = $_GET['action'] ?? '';
if ($action === 'reset') {
    mysqli_query($conn, "TRUNCATE TABLE answer_stats");
    echo json_encode(["code" => 1, "msg" => "统计已重置，锁定已解除"], JSON_UNESCAPED_UNICODE);
    exit;
}

// 读取每题最大错误次数设置
$maxErr = [0, 0, 0, 0, 0, 0];
$stdRes = mysqli_query($conn, "SELECT max_err1,max_err2,max_err3,max_err4,max_err5,max_err6 FROM standard_answer WHERE id=1");
if ($stdRes && ($stdRow = mysqli_fetch_assoc($stdRes))) {
    for ($i = 1; $i <= 6; $i++) {
        $maxErr[$i - 1] = (int)$stdRow["max_err$i"];
    }
}

// 按题号汇总：总提交数、正确数、错误数、跳过数、错误率
$sql = "SELECT
            question,
            COUNT(*) AS total,
            SUM(is_correct) AS correct,
            SUM(CASE WHEN is_correct=0 AND is_skip=0 THEN 1 ELSE 0 END) AS wrong,
            SUM(is_skip) AS skipped
        FROM answer_stats
        GROUP BY question
        ORDER BY question";
$result = mysqli_query($conn, $sql);

$stats = [];
for ($i = 1; $i <= 6; $i++) {
    $wrong = 0;
    $stats[$i] = [
        'question' => $i,
        'total'    => 0,
        'correct'  => 0,
        'wrong'    => 0,
        'skipped'  => 0,
        'rate'     => 0,
        'max_err'  => $maxErr[$i - 1],
        'locked'   => false,
    ];
}

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $q = (int)$row['question'];
        $total = (int)$row['total'];
        $wrong = (int)$row['wrong'];
        $me = $maxErr[$q - 1];
        $stats[$q] = [
            'question' => $q,
            'total'    => $total,
            'correct'  => (int)$row['correct'],
            'wrong'    => $wrong,
            'skipped'  => (int)$row['skipped'],
            'rate'     => $total > 0 ? round($wrong / $total * 100, 1) : 0,
            'max_err'  => $me,
            'locked'   => ($me > 0 && $wrong >= $me),
        ];
    }
}

// 总计
$grandTotal = 0;
$grandWrong = 0;
$lockedCount = 0;
foreach ($stats as $s) {
    $grandTotal += $s['total'];
    $grandWrong += $s['wrong'];
    if ($s['locked']) $lockedCount++;
}

echo json_encode([
    "code" => 1,
    "data" => [
        'questions' => array_values($stats),
        'summary'   => [
            'total'  => $grandTotal,
            'wrong'  => $grandWrong,
            'rate'   => $grandTotal > 0 ? round($grandWrong / $grandTotal * 100, 1) : 0,
            'locked' => $lockedCount,
        ],
    ],
], JSON_UNESCAPED_UNICODE);
?>
