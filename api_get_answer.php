<?php
include "config.php";
$res = ["code"=>0,"msg"=>"","data"=>[]];
if(!isset($_SESSION['admin']) || !$_SESSION['admin']){
    $res["msg"] = "未登录";
    echo json_encode($res,JSON_UNESCAPED_UNICODE);
    exit;
}
$sql = "SELECT q1,q2,q3,q4,q5,q6,max_err1,max_err2,max_err3,max_err4,max_err5,max_err6 FROM standard_answer WHERE id=1";
$data = mysqli_fetch_assoc(mysqli_query($conn,$sql));
$res["code"] = 1;
$res["data"] = $data;
echo json_encode($res,JSON_UNESCAPED_UNICODE);
?>
