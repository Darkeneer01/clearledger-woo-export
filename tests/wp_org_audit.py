#!/usr/bin/env python3
"""Static WordPress.org Plugin Check & security audit for ClearLedger."""

from pathlib import Path
import re
import sys

ROOT = Path(__file__).resolve().parent.parent
PLUGIN_DIR = ROOT / "plugin" / "clearledger-accounting-export-for-woocommerce"

errors = []
checks = 0

def check(cond, msg):
    global checks
    checks += 1
    if not cond:
        errors.append(msg)

php_files = sorted(PLUGIN_DIR.rglob("*.php"))
check(len(php_files) == 7, f"Expected 7 PHP files, found {len(php_files)}")

FORBIDDEN_PATTERNS = [
    (r"\beval\s*\(", "Forbidden eval() usage"),
    (r"\bbase64_decode\s*\(", "Forbidden base64_decode() usage"),
    (r"\$wpdb->query\s*\(", "Raw SQL $wpdb->query() found (must be HPOS API only)"),
    (r"echo\s+\$_(GET|POST|REQUEST)", "Unescaped superglobal echo"),
    (r"wp_remote_(get|post)\s*\(", "Unexpected remote HTTP call in zero-telemetry Free MVP"),
]

for f in php_files:
    text = f.read_text(encoding="utf-8")
    rel = f.relative_to(PLUGIN_DIR)
    check(text.startswith("<?php"), f"{rel}: must start with <?php")

    if f.name == "uninstall.php":
        check("WP_UNINSTALL_PLUGIN" in text, f"{rel}: missing WP_UNINSTALL_PLUGIN guard")
    else:
        check("defined( 'ABSPATH' )" in text, f"{rel}: missing ABSPATH direct access guard")

    for pat, desc in FORBIDDEN_PATTERNS:
        check(not re.search(pat, text), f"{rel}: {desc}")

    # Single-pass tokenizer to strip strings and comments safely (preserves 'https://' & 'php://output').
    token_re = re.compile(r"'(?:\\.|[^'\\])*'|\"(?:\\.|[^\"\\])*\"|/\*.*?\*/|//[^\n]*", re.DOTALL)
    stripped = token_re.sub(" ", text)
    check(stripped.count("{") == stripped.count("}"), f"{rel}: unbalanced curly braces")
    check(stripped.count("(") == stripped.count(")"), f"{rel}: unbalanced parentheses")

# Check main plugin header & HPOS declaration
main_php = (PLUGIN_DIR / "clearledger-accounting-export-for-woocommerce.php").read_text(encoding="utf-8")
check("Requires Plugins:  woocommerce" in main_php, "Missing Requires Plugins: woocommerce header")
check("declare_compatibility( 'custom_order_tables'" in main_php, "Missing HPOS compatibility declaration")
check("declare_compatibility( 'cart_checkout_blocks'" in main_php, "Missing Checkout Blocks compatibility declaration")

# Check admin security
admin_php = (PLUGIN_DIR / "includes" / "class-admin-page.php").read_text(encoding="utf-8")
check(admin_php.count("check_admin_referer(") >= 2, "All export handlers must verify nonces")
check(admin_php.count("current_user_can( 'manage_woocommerce' )") >= 3, "Missing manage_woocommerce capability checks")

# Check readme.txt WP.org constraints
readme = (PLUGIN_DIR / "readme.txt").read_text(encoding="utf-8")
tags_match = re.search(r"^Tags:\s*(.+)$", readme, re.MULTILINE)
check(tags_match is not None, "readme.txt: missing Tags header")
if tags_match:
    tags = [t.strip() for t in tags_match.group(1).split(",") if t.strip()]
    check(1 <= len(tags) <= 5, f"readme.txt: WordPress.org allows max 5 tags, found {len(tags)}")

lines = readme.splitlines()
short_desc_idx = next((i for i, l in enumerate(lines) if l.startswith("License URI:")), None)
check(short_desc_idx is not None, "readme.txt: missing License URI")
if short_desc_idx is not None:
    short_desc = next((l for l in lines[short_desc_idx + 1 :] if l.strip()), "")
    check(len(short_desc) <= 150, f"readme.txt: short description is {len(short_desc)} chars (max 150)")

if errors:
    print("AUDIT FAILED:")
    for e in errors:
        print("  -", e)
    sys.exit(1)

print(f"WP.ORG STATIC SECURITY & COMPLIANCE AUDIT PASSED ({checks} checks across {len(php_files)} PHP files).")
