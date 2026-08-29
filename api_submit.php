<?php
// session_start 必须在任何输出之前
session_start();
header("Content-Type: application/json; charset=utf-8");
ob_clean();
include "config.php";

$res = ["code" => 0, "msg" => "", "data" => []];

try {
    $post = json_decode(file_get_contents('php://input'), true);
    $user = [
        trim($post['q1'] ?? ''),
        trim($post['q2'] ?? ''),
        trim($post['q3'] ?? ''),
        trim($post['q4'] ?? ''),
        trim($post['q5'] ?? ''),
        trim($post['q6'] ?? ''),
    ];
    $userSkipPwd = trim($post['q7'] ?? '');
    $isSkip = ($userSkipPwd === SKIP_PASSWORD);
    $isDebug = ($userSkipPwd === DEBUG_PASSWORD);

    // 万能放行密码：直接通过，不做比对，不记录统计
    if ($isSkip) {
        $res["code"] = 1;
        $res["msg"] = "验证通过";
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $sql = "SELECT q1,q2,q3,q4,q5,q6,max_err1,max_err2,max_err3,max_err4,max_err5,max_err6 FROM standard_answer WHERE id=1";
    $query = mysqli_query($conn, $sql);

    // 修复：查询失败时 $row 为 null，需做空检查
    if (!$query || !($row = mysqli_fetch_assoc($query))) {
        $res["code"] = -1;
        $res["msg"] = "系统繁忙：无法读取标准答案，请稍后重试";
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $std = [
        $row['q1'] ?? '',
        $row['q2'] ?? '',
        $row['q3'] ?? '',
        $row['q4'] ?? '',
        $row['q5'] ?? '',
        $row['q6'] ?? '',
    ];
    $maxErr = [
        (int)($row['max_err1'] ?? 0),
        (int)($row['max_err2'] ?? 0),
        (int)($row['max_err3'] ?? 0),
        (int)($row['max_err4'] ?? 0),
        (int)($row['max_err5'] ?? 0),
        (int)($row['max_err6'] ?? 0),
    ];

    // 查询每道题当前错误次数（仅统计非跳过的错误）
    $errCount = [0, 0, 0, 0, 0, 0];
    $statSql = "SELECT question, COUNT(*) AS cnt FROM answer_stats WHERE is_correct=0 AND is_skip=0 GROUP BY question";
    $statResult = mysqli_query($conn, $statSql);
    if ($statResult) {
        while ($srow = mysqli_fetch_assoc($statResult)) {
            $qidx = (int)$srow['question'] - 1;
            if ($qidx >= 0 && $qidx < 6) {
                $errCount[$qidx] = (int)$srow['cnt'];
            }
        }
    }

    // 检查是否有题目错误次数已达上限，禁止作答
    $lockedList = [];
    for ($i = 0; $i < 6; $i++) {
        if ($maxErr[$i] > 0 && $errCount[$i] >= $maxErr[$i]) {
            $lockedList[] = "(" . ($i + 1) . ")";
        }
    }
    if (!empty($lockedList)) {
        $res["code"] = 2;
        $res["msg"] = "题目 " . implode('、', $lockedList) . " 错误次数已达上限，已禁止作答，请联系管理员重置";
        $res["data"]["locked"] = $lockedList;
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    function cleanText($str) {
        $str = $str ?? '';
        return preg_replace('/\s+/', '', trim($str));
    }

    /** 调用本地 sympy 8880 端口接口（传原始值，由 Python 端统一做完整清洗） */
    function sympyCompare($userStr, $stdStr) {
        $payload = json_encode(["user" => $userStr, "std" => $stdStr]);
        $ctx = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => 'Content-Type: application/json',
                'content' => $payload,
                'timeout' => 8,
            ],
        ]);
        $resp = @file_get_contents("http://127.0.0.1:8880/check", false, $ctx);
        if (!$resp) {
            return ["ok" => false, "err" => "无法连接sympy服务"];
        }
        return json_decode($resp, true);
    }

    $pass = true;
    $errList = [];
    $parseFailList = [];
    $debugList = [];
    $statsRows = []; // [question, is_correct, is_skip]

    for ($i = 0; $i < 6; $i++) {
        $idx = $i + 1;
        $uRaw = $user[$i];
        $sRaw = $std[$i];
        $uClean = cleanText($uRaw);
        $sClean = cleanText($sRaw);
        $isSkipItem = ($sRaw === '');
        $isOk = false;
        $isParseFail = false;
        $sympyInfo = null;

        if (!$isSkipItem) {
            // 传原始值，由 Python 端统一清洗
            $sympyInfo = sympyCompare($uRaw, $sRaw);
            if (isset($sympyInfo['ok']) && !$sympyInfo['ok']) {
                // 修复：SymPy 解析失败 ≠ 答案错误，单独标记
                $isParseFail = true;
                $pass = false;
                $parseFailList[] = "($idx)";
            } else {
                $isOk = isset($sympyInfo['equal']) && $sympyInfo['equal'];
                if (!$isOk) {
                    $pass = false;
                    $errList[] = "($idx)";
                }
            }
        }

        // 记录统计：跳过的题目 is_skip=1，不计入正确/错误
        $statsRows[] = [$idx, $isOk ? 1 : 0, $isSkipItem ? 1 : 0];

        $debugList[] = [
            'question'    => $idx,
            'skip'        => $isSkipItem,
            'user_raw'    => $uRaw,
            'user_clean'  => $uClean,
            'std_raw'     => $sRaw,
            'std_clean'   => $sClean,
            'match'       => $isOk,
            'parse_fail'  => $isParseFail,
            'sympy'       => $sympyInfo,
        ];
    }

    // 批量写入答题统计（预处理语句，防注入）
    $stmt = mysqli_prepare($conn, "INSERT INTO answer_stats (question, is_correct, is_skip) VALUES (?, ?, ?)");
    if ($stmt) {
        foreach ($statsRows as $r) {
            mysqli_stmt_bind_param($stmt, "iii", $r[0], $r[1], $r[2]);
            mysqli_stmt_execute($stmt);
        }
        mysqli_stmt_close($stmt);
    }

    // 本次提交后，检查是否触发了新的锁定
    $newLocked = [];
    for ($i = 0; $i < 6; $i++) {
        if ($maxErr[$i] > 0 && ($errCount[$i] + (!$std[$i] || $debugList[$i]['skip'] || $debugList[$i]['match'] ? 0 : 1)) >= $maxErr[$i]) {
            // 题目之前未锁定，但本次答错后达到上限
            if (!in_array("(" . ($i + 1) . ")", $lockedList) && !$debugList[$i]['skip'] && !$debugList[$i]['match']) {
                $newLocked[] = "(" . ($i + 1) . ")";
            }
        }
    }

    if ($pass) {
        $res["code"] = 1;
        $res["msg"] = "验证通过";
    } else {
        $parts = [];
        if (!empty($errList)) {
            $parts[] = "答案错误：" . implode('、', $errList);
        }
        if (!empty($parseFailList)) {
            $parts[] = "系统解析失败（请检查公式格式）：" . implode('、', $parseFailList);
        }
        if (!empty($newLocked)) {
            $parts[] = "题目 " . implode('、', $newLocked) . " 已达错误上限，后续将禁止作答";
        }
        $res["msg"] = implode('；', $parts);
    }

    if ($isDebug) {
        $res['data']['debug'] = $debugList;
    }
} catch (Throwable $e) {
    $res["code"] = -1;
    $res["msg"] = "服务异常：" . $e->getMessage();
    // 修复：日期格式用标准 ASCII 连字符；按日期切割日志
    $logFile = 'submit_error_' . date('Y-m-d') . '.log';
    @file_put_contents($logFile, date('Y-m-d H:i:s') . ' ' . $e->getMessage() . "\r\n", FILE_APPEND);
}

echo json_encode($res, JSON_UNESCAPED_UNICODE);
?>
