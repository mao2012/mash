"""
数学公式清洗与比对的回归测试集合。
直接复用 sympy_check.py 中的 clean_math_expr / preprocess / math_equal，
确保测试逻辑与线上完全一致。

用法：
    python3 test-clean.py
"""
import sys
import os

# 确保能导入同目录下的 sympy_check
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

from sympy_check import clean_math_expr, preprocess, math_equal  # noqa: E402


def test_clean():
    """清洗逻辑测试用例"""
    cases = [
        # (输入, 期望清洗后)
        ("9sqrt(13)pi", "9*sqrt(13)*pi"),
        ("sqrt(13)pi", "sqrt(13)*pi"),
        ("2(3+4)", "2*(3+4)"),
        ("x( y )", "x*( y )"),
        ("2**3x", "2**3*x"),          # 修复点：幂次后数字+字母补星
        ("2^3", "2**3"),
        ("π", "pi"),
        ("3×2", "3*2"),
        ("x²", "x**2"),
        ("x³", "x**3"),
        ("sqrt2", "sqrt2"),           # preprocess 阶段才转 sqrt(2)
        ("9*99^2*sqrt(13)pi", "9*99**2*sqrt(13)*pi"),
    ]
    passed = 0
    for raw, expected in cases:
        got = clean_math_expr(raw)
        ok = got == expected
        status = "✅" if ok else "❌"
        print(f"{status} clean({raw!r}) = {got!r}" + ("" if ok else f"  (期望 {expected!r})"))
        if ok:
            passed += 1
    print(f"\n清洗测试：{passed}/{len(cases)} 通过\n")
    return passed == len(cases)


def test_preprocess():
    """LaTeX 预处理测试用例"""
    cases = [
        ("sqrt2", "sqrt(2)"),
        ("sqrt3", "sqrt(3)"),
        ("\\frac{1}{2}", "(1)/(2)"),
        ("\\frac{a+b}{c-d}", "(a+b)/(c-d)"),
        ("\\frac{1}{\\frac{2}{3}}", "(1)/((2)/(3))"),  # 嵌套 frac
    ]
    passed = 0
    for raw, expected in cases:
        # preprocess 输入是 clean_math_expr 后的结果
        cleaned = clean_math_expr(raw)
        got = preprocess(cleaned)
        ok = got == expected
        status = "✅" if ok else "❌"
        print(f"{status} preprocess({raw!r}) = {got!r}" + ("" if ok else f"  (期望 {expected!r})"))
        if ok:
            passed += 1
    print(f"\n预处理测试：{passed}/{len(cases)} 通过\n")
    return passed == len(cases)


def test_math_equal():
    """数学等价性比对测试用例"""
    cases = [
        # (用户答案, 标准答案, 期望是否相等)
        ("x+x", "2x", True),
        ("2*x", "x+x", True),
        ("(x+1)^2", "x^2+2x+1", True),
        ("sqrt(4)", "2", True),
        ("1/2", "0.5", True),
        ("x", "y", False),
        ("2x", "3x", False),
        ("x^2", "x^3", False),
        ("9*99^2*sqrt(13)pi", "99^2*9sqrt(13)pi", True),  # 乘法交换律
    ]
    passed = 0
    for user, std, expected in cases:
        result = math_equal(user, std)
        got = result.get("equal", False)
        ok = got == expected
        status = "✅" if ok else "❌"
        detail = ""
        if not ok:
            detail = f"  (got equal={got}, err={result.get('err','')})"
        print(f"{status} equal({user!r}, {std!r}) = {got}{detail}")
        if ok:
            passed += 1
    print(f"\n比对测试：{passed}/{len(cases)} 通过\n")
    return passed == len(cases)


def test_edge_cases():
    """边界情况测试"""
    cases = [
        ("", "x", False),    # 空输入
        ("x", "", False),
        ("   ", "x", False),
    ]
    passed = 0
    for user, std, expected in cases:
        result = math_equal(user, std)
        got = result.get("equal", False)
        ok = got == expected
        status = "✅" if ok else "❌"
        print(f"{status} equal({user!r}, {std!r}) = {got} (note={result.get('note','')})")
        if ok:
            passed += 1
    print(f"\n边界测试：{passed}/{len(cases)} 通过\n")
    return passed == len(cases)


if __name__ == "__main__":
    print("=" * 60)
    print("数学公式系统回归测试")
    print("=" * 60 + "\n")

    r1 = test_clean()
    r2 = test_preprocess()
    r3 = test_math_equal()
    r4 = test_edge_cases()

    all_pass = r1 and r2 and r3 and r4
    print("=" * 60)
    if all_pass:
        print("🎉 全部测试通过！")
    else:
        print("⚠️  存在失败用例，请检查！")
        sys.exit(1)
