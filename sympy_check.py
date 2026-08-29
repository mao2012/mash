import re
import os
import signal
from flask import Flask, request, jsonify
from sympy import parse_expr, simplify
from sympy.parsing.sympy_parser import standard_transformations, implicit_multiplication_application

app = Flask(__name__)
transformations = standard_transformations + (implicit_multiplication_application,)

# 生产环境关闭 DEBUG 打印：设置环境变量 MCP_DEBUG=0 或默认关闭
DEBUG_MODE = os.environ.get("MCP_DEBUG", "0") == "1"
# SymPy 解析超时（秒）
PARSE_TIMEOUT = float(os.environ.get("MCP_PARSE_TIMEOUT", "5"))


def _debug_print(*args, **kwargs):
    if DEBUG_MODE:
        print(*args, **kwargs)


def clean_math_expr(raw_str: str) -> str:
    if not isinstance(raw_str, str):
        return ""
    s = raw_str.strip()

    # 希腊π转换为英文pi
    s = s.replace("π", "pi")

    # 替换Unicode数学乘号 ∗ × → *
    s = re.sub(r'[\u2217\u00d7]', '*', s)

    # 清除零宽/不可见字符（扩充范围）
    s = re.sub(
        r'[\u2000-\u200F\u2028\u2029\u2060\uFEFF\u00A0\u0300-\u036F\u180E\u200B-\u200D\u2060-\u206F]',
        '',
        s,
    )

    # 保护内置数学函数，防止函数名后括号被错误插入*（扩充列表）
    funcs = [
        "sqrt", "sin", "cos", "tan", "cot", "log", "ln", "exp", "abs",
        "asin", "acos", "atan", "arcsin", "arccos", "arctan",
        "sinh", "cosh", "tanh", "coth",
        "log2", "log10", "cbrt", "sec", "csc",
        "sign", "floor", "ceiling", "round",
    ]
    for f in funcs:
        s = s.replace(f + "(", f + "§(")

    # 右括号后接字母/数字补乘号
    s = re.sub(r'\)\s*([a-zA-Z])', r')*\1', s)
    s = re.sub(r'\)\s*(\d)', r')*\1', s)

    # 数字后接字母补乘号：无论前面是否有 * 或 **，数字与字母之间都需要乘号
    # 例如 2x→2*x, 2*3x→2*3*x, 2**3x→2**3*x
    s = re.sub(r'(\d)([a-zA-Z])', r'\1*\2', s)

    # 普通变量字母后面跟括号 a( → a*(
    s = re.sub(r'([a-zA-Z])(\()', r'\1*\2', s)
    # 数字后面跟括号：3( → 3*(
    s = re.sub(r'(\d)(\()', r'\1*\2', s)

    # 还原保护标记
    s = s.replace("§(", "(")

    # ASCII ^(0x5E)、全角＾替换成**
    s = re.sub(r'[\u005E\uFF3E]', '**', s)

    # 扩充上标字符映射
    sup_map = {
        "¹": "**1", "²": "**2", "³": "**3", "⁴": "**4",
        "⁵": "**5", "⁶": "**6", "⁷": "**7", "⁸": "**8",
        "⁹": "**9", "⁰": "**0",
    }
    for old, new in sup_map.items():
        s = s.replace(old, new)

    return s


def _match_braces(s: str, start: int) -> int:
    """从 start 位置的 '{' 开始，找到匹配的 '}' 索引，支持嵌套。返回 -1 表示未找到。"""
    depth = 0
    i = start
    while i < len(s):
        if s[i] == '{':
            depth += 1
        elif s[i] == '}':
            depth -= 1
            if depth == 0:
                return i
        i += 1
    return -1


def preprocess(s: str) -> str:
    if not isinstance(s, str):
        return ""
    s = s.replace("sqrt3", "sqrt(3)")
    s = s.replace("sqrt2", "sqrt(2)")
    s = s.replace("imaginaryI", "I")

    # 修复 \frac 反斜杠残留 + 嵌套解析：用栈匹配括号
    # 先统一去掉 \frac 前缀的反斜杠
    s = s.replace("\\frac{", "frac{")

    while "frac{" in s:
        start = s.find("frac{")
        if start == -1:
            break
        # frac{ 后的第一个 { 位置就是 start+4
        brace1 = _match_braces(s, start + 4)
        if brace1 == -1:
            break
        # 分子后的下一个字符应该是 {
        if brace1 + 1 >= len(s) or s[brace1 + 1] != '{':
            # 格式异常，跳过这个 frac 避免死循环
            s = s[:start] + s[start + 4:]
            continue
        brace2 = _match_braces(s, brace1 + 1)
        if brace2 == -1:
            break
        numer = s[start + 5: brace1]
        denom = s[brace1 + 2: brace2]
        s = s[:start] + f"({numer})/({denom})" + s[brace2 + 1:]

    s = s.replace(r"\left", "")
    s = s.replace(r"\right", "")
    return s


class _TimeoutError(Exception):
    pass


def _timeout_handler(signum, frame):
    raise _TimeoutError("SymPy parse timeout")


def math_equal(expr_user: str, expr_std: str):
    try:
        _debug_print(f"[DEBUG] user raw repr: {repr(expr_user)}")
        _debug_print(f"[DEBUG] std raw repr: {repr(expr_std)}")

        expr_user = expr_user.strip()
        expr_std = expr_std.strip()
        if not expr_user or not expr_std:
            return {
                "ok": True,
                "equal": False,
                "note": "空输入",
                "user_raw": expr_user,
                "std_raw": expr_std,
            }

        u_step1 = clean_math_expr(expr_user)
        u_final = preprocess(u_step1)
        t_step1 = clean_math_expr(expr_std)
        t_final = preprocess(t_step1)

        _debug_print(f"[DEBUG] user final parse text: {u_final}")
        _debug_print(f"[DEBUG] std final parse text: {t_final}")

        # 设置解析超时（仅 POSIX 支持 SIGALRM）
        old_handler = None
        try:
            old_handler = signal.signal(signal.SIGALRM, _timeout_handler)
            signal.alarm(int(PARSE_TIMEOUT))
        except (AttributeError, ValueError):
            pass  # Windows 或非主线程，跳过超时

        try:
            eu = parse_expr(u_final, transformations=transformations)
            et = parse_expr(t_final, transformations=transformations)
        finally:
            try:
                signal.alarm(0)
                if old_handler is not None:
                    signal.signal(signal.SIGALRM, old_handler)
            except (AttributeError, ValueError):
                pass

        is_equal = eu.equals(et)
        diff_expr = simplify(eu - et)

        return {
            "ok": True,
            "equal": is_equal,
            "user_raw": expr_user,
            "user_cleaned": u_step1,
            "user_parsed": str(eu),
            "std_raw": expr_std,
            "std_cleaned": t_step1,
            "std_parsed": str(et),
            "diff_simplified": str(diff_expr),
        }
    except _TimeoutError as e:
        return {"ok": False, "err": f"解析超时（>{PARSE_TIMEOUT}s）: {e}"}
    except Exception as e:
        return {"ok": False, "err": repr(e)}


@app.route("/check", methods=["POST"])
def check():
    if not request.is_json:
        return jsonify({"ok": False, "err": "Request must be application/json"}), 400
    body = request.get_json()
    user_expr = str(body.get("user", "")).strip()
    std_expr = str(body.get("std", "")).strip()
    result = math_equal(user_expr, std_expr)
    return jsonify(result)


if __name__ == "__main__":
    # 仅监听本地回环，避免公网暴露
    app.run(host="127.0.0.1", port=8880, debug=False)
