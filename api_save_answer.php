<?php
include "config.php";
$res = ["code" => 0, "msg" => ""];

if (!isset($_SESSION['admin']) || !$_SESSION['admin']) {
    $res["msg"] = "未登录";
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

$post = json_decode(file_get_contents('php://input'), true);
$q1 = $post['q1'] ?? '';
$q2 = $post['q2'] ?? '';
$q3 = $post['q3'] ?? '';
$q4 = $post['q4'] ?? '';
$q5 = $post['q5'] ?? '';
$q6 = $post['q6'] ?? '';

// 最大错误次数：0 表示不限制，正整数表示上限
$maxErr = [];
for ($i = 1; $i <= 6; $i++) {
    $v = (int)($post["max_err$i"] ?? 0);
    $maxErr[$i] = max(0, $v);
}

// 使用 mysqli 预处理语句，杜绝 SQL 注入
$stmt = mysqli_prepare($conn, "UPDATE standard_answer SET q1=?, q2=?, q3=?, q4=?, q5=?, q6=?, max_err1=?, max_err2=?, max_err3=?, max_err4=?, max_err5=?, max_err6=? WHERE id=1");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "ssssssiiiiii",
        $q1, $q2, $q3, $q4, $q5, $q6,
        $maxErr[1], $maxErr[2], $maxErr[3], $maxErr[4], $maxErr[5], $maxErr[6]
    );
    if (mysqli_stmt_execute($stmt)) {
        $res["code"] = 1;
        $res["msg"] = "保存成功";
    } else {
        $res["msg"] = "保存失败：" . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
} else {
    $res["msg"] = "保存失败：" . mysqli_error($conn);
}

echo json_encode($res, JSON_UNESCAPED_UNICODE);
?>
