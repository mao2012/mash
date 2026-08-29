<?php
include "config.php";

function latexNormalize($str){
    $str = $str ?? '';
    $s = trim($str);
    $s = preg_replace('/\s+/', '', $s);
    $s = preg_replace('/\\\\(displaystyle|textstyle|scriptstyle|scriptscriptstyle)/','',$s);
    $s = preg_replace('/\\\\mathrm\{([^{}]*)\}/','$1',$s);
    $s = preg_replace('/\\\\mathit\{([^{}]*)\}/','$1',$s);
    $s = preg_replace('/\\\\mathbf\{([^{}]*)\}/','$1',$s);
    $s = preg_replace('/\\\\mathbb\{([^{}]*)\}/','$1',$s);
    $s = str_replace('\\Alpha','A',$s);
    $s = str_replace('√','\\sqrt',$s);
    $s = str_replace('³','^3',$s);
    $s = str_replace(['\\Pi'],'\\pi',$s);
    $s = preg_replace('/\\\\frac(\d)(\d)/','\\frac{$1}{$2}',$s);
    $s = preg_replace('/\\\\sqrt([0-9a-zA-Z])/','\\sqrt{$1}',$s);
    $s = preg_replace('/\{(\d+(\.\d+)?)\}/','$1',$s);
    $s = preg_replace('/^\((.+)\)$/','$1',$s);
    $s = preg_replace('/\{([a-zA-Z0-9])\}/','$1',$s);
    if(preg_match('/^\{(.+)\}$/',$s,$m)){
        $s = $m[1];
    }
    return $s;
}

$sql = "SELECT q1,q2,q3,q4,q5,q6 FROM standard_answer WHERE id=1";
$row = mysqli_fetch_assoc(mysqli_query($conn,$sql));
echo "<pre>数据库原始：\n";
print_r($row);
echo "\n标准化后：\n";
foreach($row as $k=>$v){
    echo "$k => ".latexNormalize($v)."\n";
}
echo "</pre>";
?>