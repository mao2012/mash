<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>后台 - 设置标准答案</title>
<!-- 修复：mathlive 本地化 -->
<script src="mathlive/mathlive.min.js"></script>
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:system-ui}
body{padding:20px;background:#f5f7fa}
.wrap{max-width:720px;margin:0 auto;background:#fff;padding:24px;border-radius:12px}
.item{margin-bottom:14px;display:flex;align-items:flex-start;gap:10px}
.item .q-label{min-width:32px;padding-top:10px;font-weight:500}
.item math-field{flex:1;padding:8px;font-size:18px;border:1px solid #ccc;border-radius:6px;min-width:0}
.item .err-limit{display:flex;flex-direction:column;align-items:center;min-width:90px}
.item .err-limit label{font-size:12px;color:#64748b;margin-bottom:2px;white-space:nowrap}
.item .err-limit input{width:70px;padding:8px;font-size:14px;border:1px solid #ccc;border-radius:6px;text-align:center}
.item .err-status{font-size:12px;margin-top:2px;white-space:nowrap}
.item .err-status.ok{color:#10b981}
.item .err-status.warn{color:#f59e0b}
.item .err-status.locked{color:#ef4444;font-weight:600}
button{padding:12px 24px;background:#2563eb;color:#fff;border:none;border-radius:8px;cursor:pointer;margin-top:10px}
button:disabled{background:#94a3b8;cursor:not-allowed}
.tip{margin-top:12px;min-height:20px}
.ok{color:#10b981}
.err{color:#ef4444}
.logout-btn{background:#64748b;margin-left:10px}
.stats-box{margin:16px 0;padding:16px;background:#f8fafc;border-radius:8px;border:1px solid #e2e8f0}
.stats-box h4{margin-bottom:12px;color:#334155}
.stats-table{width:100%;border-collapse:collapse;font-size:14px}
.stats-table th,.stats-table td{padding:8px 4px;text-align:center;border-bottom:1px solid #e2e8f0}
.stats-table th{color:#64748b;font-weight:500}
.stats-table .wrong{color:#ef4444;font-weight:600}
.stats-table .rate-high{color:#ef4444}
.stats-table .rate-mid{color:#f59e0b}
.stats-table .rate-low{color:#10b981}
.stats-table .locked-tag{color:#fff;background:#ef4444;padding:1px 6px;border-radius:4px;font-size:12px}
.stats-summary{margin-top:10px;font-size:14px;color:#475569}
.reset-btn{background:#ef4444;font-size:13px;padding:6px 14px;margin-top:8px}
.hint{font-size:12px;color:#94a3b8;margin-top:4px}
</style>
</head>
<body>
<div class="wrap" id="loginBox">
    <h3>管理员登录</h3>
    <input type="password" id="adminPwd" placeholder="输入管理员密码" onkeydown="if(event.key==='Enter')adminLogin()">
    <button onclick="adminLogin()">登录</button>
    <div class="tip" id="loginTip"></div>
</div>
<div class="wrap" id="editBox" style="display:none">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
        <h3>标准答案与错误限制</h3>
        <button class="logout-btn" onclick="logout()">退出</button>
    </div>

    <!-- 错误统计区域 -->
    <div class="stats-box">
        <h4>答题错误统计</h4>
        <table class="stats-table">
            <thead>
                <tr><th>题号</th><th>总提交</th><th>正确</th><th>错误</th><th>上限</th><th>错误率</th><th>状态</th></tr>
            </thead>
            <tbody id="statsBody">
                <tr><td colspan="7" style="color:#94a3b8">加载中...</td></tr>
            </tbody>
        </table>
        <div class="stats-summary" id="statsSummary"></div>
        <button class="reset-btn" onclick="resetStats()">重置统计并解除锁定</button>
    </div>

    <div class="item">
        <span class="q-label">(1)</span>
        <math-field id="aq1"></math-field>
        <div class="err-limit">
            <label>最大错误次数</label>
            <input type="number" id="max_err1" min="0" value="0" placeholder="0=不限">
            <div class="err-status" id="status1"></div>
        </div>
    </div>
    <div class="item">
        <span class="q-label">(2)</span>
        <math-field id="aq2"></math-field>
        <div class="err-limit">
            <label>最大错误次数</label>
            <input type="number" id="max_err2" min="0" value="0" placeholder="0=不限">
            <div class="err-status" id="status2"></div>
        </div>
    </div>
    <div class="item">
        <span class="q-label">(3)</span>
        <math-field id="aq3"></math-field>
        <div class="err-limit">
            <label>最大错误次数</label>
            <input type="number" id="max_err3" min="0" value="0" placeholder="0=不限">
            <div class="err-status" id="status3"></div>
        </div>
    </div>
    <div class="item">
        <span class="q-label">(4)</span>
        <math-field id="aq4"></math-field>
        <div class="err-limit">
            <label>最大错误次数</label>
            <input type="number" id="max_err4" min="0" value="0" placeholder="0=不限">
            <div class="err-status" id="status4"></div>
        </div>
    </div>
    <div class="item">
        <span class="q-label">(5)</span>
        <math-field id="aq5"></math-field>
        <div class="err-limit">
            <label>最大错误次数</label>
            <input type="number" id="max_err5" min="0" value="0" placeholder="0=不限">
            <div class="err-status" id="status5"></div>
        </div>
    </div>
    <div class="item">
        <span class="q-label">(6)</span>
        <math-field id="aq6"></math-field>
        <div class="err-limit">
            <label>最大错误次数</label>
            <input type="number" id="max_err6" min="0" value="0" placeholder="0=不限">
            <div class="err-status" id="status6"></div>
        </div>
    </div>
    <div class="hint">最大错误次数设为 0 表示不限制；设为正整数后，该题错误次数达到上限将禁止所有人作答，直到点击上方"重置统计并解除锁定"。</div>
    <button id="saveBtn" onclick="saveAnswer()">保存设置</button>
    <div class="tip" id="editTip"></div>
</div>
<script>
async function adminLogin(){
    const pwd = document.getElementById('adminPwd').value.trim();
    const tip = document.getElementById('loginTip');
    if (!pwd) { tip.innerText = "请输入密码"; return; }
    try {
        const res = await fetch('api_admin_login.php',{
            method:"POST",
            headers:{"Content-Type":"application/json"},
            body:JSON.stringify({password:pwd})
        });
        const json = await res.json();
        if(json.code===1){
            document.getElementById('loginBox').style.display="none";
            document.getElementById('editBox').style.display="block";
            loadAnswer();
            loadStats();
        }else{
            tip.innerText = json.msg;
        }
    } catch(e) {
        tip.innerText = "网络异常，请重试";
    }
}
function logout(){
    fetch('api_admin_login.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({logout:true})});
    document.getElementById('editBox').style.display="none";
    document.getElementById('loginBox').style.display="block";
    document.getElementById('adminPwd').value="";
    document.getElementById('loginTip').innerText="";
}
function setMathField(id, value){
    const el = document.getElementById(id);
    if (!el) return;
    if (typeof el.setValue === 'function') {
        el.setValue(value || '');
    } else {
        el.value = value || '';
    }
}
async function loadAnswer(){
    try {
        const res = await fetch('api_get_answer.php');
        const json = await res.json();
        if(json.code===1){
            setMathField('aq1', json.data.q1);
            setMathField('aq2', json.data.q2);
            setMathField('aq3', json.data.q3);
            setMathField('aq4', json.data.q4);
            setMathField('aq5', json.data.q5);
            setMathField('aq6', json.data.q6);
            for (let i=1;i<=6;i++){
                document.getElementById('max_err'+i).value = json.data['max_err'+i] || 0;
            }
        } else {
            document.getElementById('editTip').innerText = json.msg || "加载失败，请刷新重试";
        }
    } catch(e) {
        document.getElementById('editTip').innerText = "加载失败：网络异常";
    }
}
async function loadStats(){
    try {
        const res = await fetch('api_stats.php');
        const json = await res.json();
        if(json.code===1){
            const tbody = document.getElementById('statsBody');
            let html = '';
            json.data.questions.forEach(function(s){
                let rateClass = 'rate-low';
                if (s.rate >= 50) rateClass = 'rate-high';
                else if (s.rate >= 20) rateClass = 'rate-mid';
                var statusCell = s.locked
                    ? '<span class="locked-tag">已锁定</span>'
                    : (s.max_err > 0 ? s.wrong + '/' + s.max_err : '—');
                html += '<tr>'
                    + '<td>第' + s.question + '题</td>'
                    + '<td>' + s.total + '</td>'
                    + '<td>' + s.correct + '</td>'
                    + '<td class="wrong">' + s.wrong + '</td>'
                    + '<td>' + (s.max_err > 0 ? s.max_err : '不限') + '</td>'
                    + '<td class="' + rateClass + '">' + s.rate + '%</td>'
                    + '<td>' + statusCell + '</td>'
                    + '</tr>';
                // 更新每题旁边的状态
                var stEl = document.getElementById('status'+s.question);
                if (stEl) {
                    if (s.locked) {
                        stEl.className = 'err-status locked';
                        stEl.innerText = '已锁定(' + s.wrong + '/' + s.max_err + ')';
                    } else if (s.max_err > 0) {
                        stEl.className = 'err-status ' + (s.wrong > 0 ? 'warn' : 'ok');
                        stEl.innerText = '错误 ' + s.wrong + '/' + s.max_err;
                    } else {
                        stEl.className = 'err-status';
                        stEl.innerText = '';
                    }
                }
            });
            tbody.innerHTML = html;
            var sm = json.data.summary;
            var lockText = sm.locked > 0 ? '，<span style="color:#ef4444;font-weight:600">' + sm.locked + ' 题已锁定</span>' : '';
            document.getElementById('statsSummary').innerHTML =
                '合计：' + sm.total + ' 次提交，' + sm.wrong + ' 次错误，总错误率 ' + sm.rate + '%' + lockText;
        }
    } catch(e) {
        document.getElementById('statsBody').innerHTML =
            '<tr><td colspan="7" style="color:#ef4444">统计加载失败</td></tr>';
    }
}
async function resetStats(){
    if (!confirm('确定要清空所有答题统计并解除锁定吗？此操作不可恢复。')) return;
    try {
        const res = await fetch('api_stats.php?action=reset');
        const json = await res.json();
        if(json.code===1){
            loadStats();
        } else {
            alert(json.msg || '重置失败');
        }
    } catch(e) {
        alert('网络异常');
    }
}
async function saveAnswer(){
    const btn = document.getElementById('saveBtn');
    const tip = document.getElementById('editTip');
    btn.disabled = true;
    btn.innerText = "保存中...";
    const data = {
        q1: document.getElementById('aq1').getValue('ascii-math'),
        q2: document.getElementById('aq2').getValue('ascii-math'),
        q3: document.getElementById('aq3').getValue('ascii-math'),
        q4: document.getElementById('aq4').getValue('ascii-math'),
        q5: document.getElementById('aq5').getValue('ascii-math'),
        q6: document.getElementById('aq6').getValue('ascii-math'),
    };
    for (let i=1;i<=6;i++){
        data['max_err'+i] = parseInt(document.getElementById('max_err'+i).value) || 0;
    }
    try {
        const res = await fetch('api_save_answer.php',{
            method:"POST",
            headers:{"Content-Type":"application/json"},
            body:JSON.stringify(data)
        });
        const json = await res.json();
        tip.innerText = json.msg;
        tip.className = json.code === 1 ? "tip ok" : "tip err";
        if (json.code === 1) loadStats();
    } catch(e) {
        tip.innerText = "保存失败：网络异常";
        tip.className = "tip err";
    } finally {
        btn.disabled = false;
        btn.innerText = "保存设置";
    }
}
</script>
</body>
</html>
