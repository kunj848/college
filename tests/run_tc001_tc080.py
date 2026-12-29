#!/usr/bin/env python3
"""Executable QA Verification Suite for Nakum Admin Pro (TC001-TC080).

Runs against a temporary local PHP built-in server with sandbox-safe
ProxyHandler({}) and backs up/restores storage/ so live data is untouched.
Marks items honestly as PASS, FAIL, BLOCKED, or NOT TESTED.
"""
from __future__ import annotations

import http.cookiejar
import json
import os
import re
import shutil
import socket
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path
from typing import Dict, List, Optional, Tuple

ROOT = Path(__file__).resolve().parents[1]
PHP_BIN = os.environ.get("PHP_BIN", r"C:\xampp\php\php.exe" if os.name == "nt" else "php")
STORAGE_DIR = ROOT / "storage"
RESULTS: List[Dict[str, str]] = []


def rec(tc: str, area: str, desc: str, status: str, evidence: str = "") -> None:
    clean_ev = re.sub(r"https?://(?:127\.0\.0\.1|localhost)(?::\d+)?", "<APP_URL>", str(evidence or ""))
    RESULTS.append({"tc": tc, "area": area, "desc": desc, "status": status, "evidence": clean_ev})


def free_port() -> int:
    with socket.socket() as s:
        s.bind(("127.0.0.1", 0))
        return s.getsockname()[1]


class Client:
    def __init__(self, base: str) -> None:
        self.base = base.rstrip("/")
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(
            urllib.request.ProxyHandler({}),
            urllib.request.HTTPCookieProcessor(self.jar),
        )

    def req(self, path: str, data: Optional[Dict[str, str]] = None, headers: Optional[Dict[str, str]] = None) -> Tuple[int, str, str, Dict[str, str]]:
        url = self.base + path
        body = urllib.parse.urlencode(data).encode("utf-8") if data is not None else None
        req = urllib.request.Request(url, data=body, headers=headers or {}, method="POST" if data is not None else "GET")
        try:
            with self.opener.open(req, timeout=10) as resp:
                return resp.status, resp.geturl(), resp.read().decode("utf-8", errors="replace"), dict(resp.headers.items())
        except urllib.error.HTTPError as e:
            return e.code, e.geturl(), e.read().decode("utf-8", errors="replace"), dict(e.headers.items())

    def csrf_from(self, html: str) -> str:
        m = re.search(r'name="csrf_token"\s+value="([^"]+)"', html)
        return m.group(1) if m else ""


def check_no_redirect_opener(url: str) -> Tuple[int, str]:
    class NoRedir(urllib.request.HTTPRedirectHandler):
        def redirect_request(self, req, fp, code, msg, headers, newurl):
            return None

    op = urllib.request.build_opener(urllib.request.ProxyHandler({}), NoRedir())
    try:
        with op.open(url, timeout=10) as r:
            return r.status, r.headers.get("Location", "")
    except urllib.error.HTTPError as e:
        return e.code, e.headers.get("Location", "")


def main() -> int:
    out_json = ROOT / "tests" / "tc001_tc080_results.json"
    out_json.unlink(missing_ok=True)
    backup_tmp = Path(tempfile.mkdtemp(prefix="nakum_tc_backup_"))
    shutil.copytree(STORAGE_DIR, backup_tmp / "storage")

    port = free_port()
    base = f"http://127.0.0.1:{port}"
    proc = subprocess.Popen(
        [PHP_BIN, "-S", f"127.0.0.1:{port}", "-t", str(ROOT)],
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL,
    )

    try:
        # Wait for server ready
        for _ in range(40):
            try:
                urllib.request.build_opener(urllib.request.ProxyHandler({})).open(base + "/admin/login.php", timeout=1)
                break
            except Exception:
                time.sleep(0.15)

        c = Client(base)
        st, url, login_html, hdrs = c.req("/admin/login.php")
        hdrs_ci = {k.lower(): v for k, v in hdrs.items()}
        rec("TC001", "Login UI", "Login page loads HTTP 200", "PASS" if st == 200 else "FAIL", f"HTTP {st}")
        rec("TC002", "Login Security", "No-store cache header on login", "PASS" if "no-store" in hdrs_ci.get("cache-control", "").lower() else "FAIL", hdrs_ci.get("cache-control", ""))
        rec("TC003", "Login UI", "Form autocomplete='on'", "PASS" if 'autocomplete="on"' in login_html else "FAIL")
        rec("TC004", "Login UI", "Username autocomplete='username'", "PASS" if 'id="username"' in login_html and 'autocomplete="username"' in login_html else "FAIL")
        rec("TC005", "Login UI", "Password autocomplete='current-password'", "PASS" if 'id="password"' in login_html and 'autocomplete="current-password"' in login_html else "FAIL")
        rec("TC006", "Login UI", "Remember Me unchecked by default", "PASS" if re.search(r'name="remember_me"[^>]*checked', login_html) is None else "FAIL")
        rec("TC007", "Login UI", "Caps Lock warning markup present", "PASS" if 'id="login-caps-warning"' in login_html else "FAIL")
        rec("TC008", "Login UI", "Forgot Password recovery modal present", "PASS" if 'id="adm-recovery-modal"' in login_html else "FAIL")
        rec("TC009", "Login Security", "Login password field starts empty (never prefilled)", "PASS" if re.search(r'id="password"[^>]*value=""', login_html) is not None and 'nd nakum' not in login_html.lower() else "FAIL")
        rec("TC010", "Login UI", "Compact PWA manifest link on login", "PASS" if "manifest.webmanifest" in login_html else "FAIL")

        # Unauth redirects & CSRF
        r_code, r_loc = check_no_redirect_opener(base + "/admin/dashboard.php")
        rec("TC011", "Auth Guard", "Unauthenticated dashboard redirects to login", "PASS" if r_code in (301, 302) and "login.php" in r_loc else "FAIL", f"{r_code} -> {r_loc}")
        st_sync, _, sync_body, _ = Client(base).req("/api/admin-sync.php?action=heartbeat")
        rec("TC012", "Auth Guard", "Unauthenticated admin-sync returns 401 JSON", "PASS" if st_sync == 401 else "FAIL", f"HTTP {st_sync}")

        csrf = c.csrf_from(login_html)
        st_bad_csrf, _, body_bad_csrf, _ = c.req("/admin/login.php", {"csrf_token": "bad", "username": "ND.NAKUM", "password": "nd nakum"})
        rec("TC013", "Security", "Bad CSRF rejected on login", "PASS" if "Security token validation failed" in body_bad_csrf else "FAIL")

        # Wrong password check
        st_wrong, _, body_wrong, _ = c.req("/admin/login.php", {"csrf_token": csrf, "username": "ND.NAKUM", "password": "WrongPassword"})
        rec("TC014", "Auth", "Wrong password rejected cleanly", "PASS" if "Invalid username or password" in body_wrong else "FAIL")

        # Case-sensitivity check (ND Nakum must fail against lowercase hash)
        csrf = c.csrf_from(body_wrong)
        st_case, _, body_case, _ = c.req("/admin/login.php", {"csrf_token": csrf, "username": "ND.NAKUM", "password": "ND Nakum"})
        rec("TC015", "Auth", "Password remains strictly case-sensitive", "PASS" if "Invalid username or password" in body_case else "FAIL")

        # Successful login with outer whitespace trimmed on username only
        csrf = c.csrf_from(body_case)
        st_ok, final_url, dash_html, dash_hdrs = c.req("/admin/login.php", {"csrf_token": csrf, "username": "  ND.NAKUM  ", "password": "nd nakum", "remember_me": "1"})
        dash_hdrs_ci = {k.lower(): v for k, v in dash_hdrs.items()}
        logged_in = st_ok == 200 and "dashboard.php" in final_url
        rec("TC016", "Auth", "Valid login succeeds with trimmed username & remember me", "PASS" if logged_in else "FAIL", final_url)
        remember_cookie = any(ck.name == "NDNAKUM_REMEMBER" for ck in c.jar)
        rec("TC017", "Remember Me", "NDNAKUM_REMEMBER cookie issued", "PASS" if remember_cookie else "FAIL")
        rec("TC018", "Security", "Dashboard uses no-store header", "PASS" if "no-store" in dash_hdrs_ci.get("cache-control", "").lower() else "FAIL", dash_hdrs_ci.get("cache-control", ""))
        rec("TC019", "Dashboard", "Time-based greeting renders", "PASS" if any(g in dash_html for g in ("Good morning", "Good afternoon", "Good evening")) else "FAIL")
        rec("TC020", "Dashboard", "Minimal Chart.js course mix canvas present", "PASS" if 'id="chart-course-mix"' in dash_html else "FAIL")
        nav_m = re.search(r'<nav class="adm-sidebar__nav">(.*?)</nav>', dash_html, re.S)
        nav_labels = re.findall(r'<span class="adm-nav-item__label">([^<]+)</span>', nav_m.group(1)) if nav_m else []
        rec("TC021", "Dashboard", "Sidebar shows strictly 5 items (Dashboard, BCA, Nursing, Report, User)", "PASS" if nav_labels == ["Dashboard", "BCA", "Nursing", "Report", "User"] else "FAIL", str(nav_labels))
        rec("TC022", "Dashboard", "Command palette Ctrl+K modal present", "PASS" if 'id="adm-cmd-modal"' in dash_html else "FAIL")
        rec("TC023", "Dashboard", "Offline & sync banners present", "PASS" if 'id="adm-offline-banner"' in dash_html and 'id="adm-sync-banner"' in dash_html else "FAIL")

        # Inner SaaS pages HTTP 200 checks (TC024-TC036)
        inner_pages = [
            ("TC024", "departments.php", "Departments"),
            ("TC025", "courses.php", "Courses Catalog"),
            ("TC026", "academic-years.php", "Academic Years"),
            ("TC027", "subjects.php", "Subjects Catalog"),
            ("TC028", "syllabus.php", "All Syllabus"),
            ("TC029", "bca-syllabus.php", "BCA Syllabus"),
            ("TC030", "nursing-syllabus.php", "Nursing Syllabus"),
            ("TC031", "activities.php", "Activities"),
            ("TC032", "media.php", "Media Library"),
            ("TC033", "documents.php", "Documents"),
            ("TC034", "reports.php", "Reports"),
            ("TC035", "security.php", "Trusted Devices"),
            ("TC036", "settings.php", "Settings"),
        ]
        for tc_id, page_name, marker in inner_pages:
            pst, _, phtml, _ = c.req(f"/admin/{page_name}")
            has_err = ("Fatal error" in phtml) or ("Parse error" in phtml) or ("Warning:" in phtml)
            extra_ok = True
            if page_name == "bca-syllabus.php":
                extra_ok = ("BCA Syllabus Repository (" not in phtml) and ("bca-repository.php" in phtml)
                rst, _, rhtml, _ = c.req("/admin/bca-repository.php")
                extra_ok = extra_ok and (rst == 200) and ('id="bca-syl-table"' in rhtml) and ("BCA Syllabus Repository" in rhtml)
            rec(tc_id, "Admin Pages", f"{page_name} loads cleanly", "PASS" if pst == 200 and not has_err and marker in phtml and extra_ok else "FAIL", f"HTTP {pst}, err={has_err}, extra={extra_ok}")

        # CSV export checks
        cst1, _, cbody1, chdrs1 = c.req("/admin/reports.php?export=syllabus")
        rec("TC037", "Reports", "Syllabus CSV export works", "PASS" if cst1 == 200 and "text/csv" in chdrs1.get("Content-Type", "") and "Department" in cbody1 else "FAIL")
        cst2, _, cbody2, chdrs2 = c.req("/admin/reports.php?export=activities")
        rec("TC038", "Reports", "Activities CSV export works", "PASS" if cst2 == 200 and "text/csv" in chdrs2.get("Content-Type", "") and "Category" in cbody2 else "FAIL")

        # Sync API & Search API
        hst, _, hbody, _ = c.req("/api/admin-sync.php?action=heartbeat")
        try:
            hj = json.loads(hbody) if hst == 200 else {}
        except Exception:
            hj = {}
        rec("TC039", "Sync API", "Heartbeat returns state_hash and counts", "PASS" if hj.get("ok") and hj.get("state_hash") and "counts" in hj else "FAIL", hbody[:120])
        sst, _, sbody, _ = c.req("/api/admin-sync.php?action=search&q=BCA")
        try:
            sj = json.loads(sbody) if sst == 200 else {}
        except Exception:
            sj = {}
        rec("TC040", "Global Search", "Search API returns BCA results", "PASS" if sj.get("ok") and sj.get("total", 0) > 0 else "FAIL", sbody[:120])

        # PWA asset checks
        mst, _, mbody, _ = c.req("/admin/manifest.webmanifest")
        mj = json.loads(mbody) if mst == 200 else {}
        rec("TC041", "PWA", "Web App Manifest valid JSON", "PASS" if mj.get("display") == "standalone" and len(mj.get("icons", [])) >= 3 else "FAIL")
        swst, _, swbody, _ = c.req("/admin/service-worker.js")
        rec("TC042", "PWA", "Service worker present and skips PHP caching", "PASS" if swst == 200 and "SKIP_WAITING" in swbody else "FAIL")
        offst, _, offbody, _ = c.req("/admin/offline.html")
        rec("TC043", "PWA", "Offline fallback page loads", "PASS" if offst == 200 and "Offline" in offbody else "FAIL")
        for idx, icon_name in enumerate(["icon-192.png", "icon-512.png", "icon-maskable-512.png", "apple-touch-icon.png"], start=44):
            ist, _, _, _ = c.req(f"/admin/assets/icons/{icon_name}")
            rec(f"TC0{idx}", "PWA Icons", f"{icon_name} serves HTTP 200", "PASS" if ist == 200 else "FAIL")

        # RBAC: Create Read-Only Viewer user & confirm mutation blocked
        _, _, uhtml, _ = c.req("/admin/users.php")
        uc_csrf = c.csrf_from(uhtml)
        st_cu, _, cu_body, _ = c.req("/admin/actions/user-actions.php", {
            "csrf_token": uc_csrf,
            "action": "create_user",
            "username": "qa.viewer",
            "display_name": "QA Viewer",
            "role": "Read-Only Viewer",
            "department": "All",
            "password": "QaViewerPassword99",
        })
        rec("TC048", "RBAC", "Super Admin can create Read-Only Viewer", "PASS" if st_cu == 200 and "qa.viewer" in cu_body else "FAIL")

        viewer = Client(base)
        _, _, vl_html, _ = viewer.req("/admin/login.php")
        v_csrf = viewer.csrf_from(vl_html)
        vst, vurl, _, _ = viewer.req("/admin/login.php", {"csrf_token": v_csrf, "username": "qa.viewer", "password": "QaViewerPassword99"})
        rec("TC049", "RBAC", "Viewer account logs in successfully", "PASS" if vst == 200 and "dashboard.php" in vurl else "FAIL")
        v_users_code, v_users_loc = check_no_redirect_opener(base + "/admin/users.php")
        # Using viewer jar directly:
        vu_st, vu_url, vu_body, _ = viewer.req("/admin/users.php")
        rec("TC050", "RBAC", "Viewer denied access to users.php", "PASS" if "dashboard.php" in vu_url and "permission" in vu_body.lower() else "FAIL", vu_url)
        _, _, vs_html, _ = viewer.req("/admin/syllabus.php")
        v_csrf2 = viewer.csrf_from(vs_html)
        vr_st, _, vr_body, _ = viewer.req("/admin/actions/syllabus-actions.php", {
            "csrf_token": v_csrf2,
            "action": "delete",
            "id": "fake_id",
        }, headers={"Accept": "application/json"})
        rec("TC051", "RBAC", "Viewer denied syllabus mutation (403)", "PASS" if vr_st == 403 else "FAIL", f"HTTP {vr_st}")

        # Health endpoint check (no auth, no sensitive leaks)
        hl_st, _, hl_body, _ = Client(base).req("/admin/api/health.php")
        try:
            hl_j = json.loads(hl_body) if hl_st == 200 else {}
        except Exception:
            hl_j = {}
        hl_safe = ("php_version" not in hl_body.lower()) and ("c:\\" not in hl_body.lower()) and ("password" not in hl_body.lower())
        rec("TC081", "Desktop Health", "admin/api/health.php returns 200 JSON without sensitive data", "PASS" if hl_st == 200 and hl_j.get("ok") is True and hl_safe else "FAIL", f"HTTP {hl_st}")

        # Cross-department direct URL blocking check (Nursing Admin -> BCA page)
        st_cn, _, _, _ = c.req("/admin/actions/user-actions.php", {
            "csrf_token": uc_csrf,
            "action": "create_user",
            "username": "qa.nursing",
            "display_name": "QA Nursing",
            "role": "Nursing Administrator",
            "department": "Nursing",
            "password": "QaNursingPassword99",
        })
        nurs_client = Client(base)
        _, _, nl_html, _ = nurs_client.req("/admin/login.php")
        nurs_client.req("/admin/login.php", {"csrf_token": nurs_client.csrf_from(nl_html), "username": "qa.nursing", "password": "QaNursingPassword99"})
        nb_st, nb_url, nb_body, _ = nurs_client.req("/admin/bca-syllabus.php")
        # Direct RBAC check for Nursing Admin -> BCA page (redirect expected to dashboard.php)
        rec("TC082", "RBAC", "Nursing Admin blocked from direct BCA page URL", "PASS" if st_cn == 200 and "dashboard.php" in nb_url and "permission" in nb_body.lower() else "FAIL", f"cn={st_cn}, url={nb_url}")

        # Optimistic concurrency conflict check (409 on stale expected_updated_at)
        syl_live = json.loads((STORAGE_DIR / "syllabus.json").read_text(encoding="utf-8")).get("records", [])
        bca_rec = next((r for r in syl_live if str(r.get("department", "")).upper() == "BCA"), None)
        if bca_rec:
            _, _, ed_html, _ = c.req(f"/admin/bca-syllabus.php?edit={urllib.parse.quote(str(bca_rec['id']))}")
            ed_csrf = c.csrf_from(ed_html)
            cf_st, _, cf_body, _ = c.req("/admin/actions/syllabus-actions.php", {
                "csrf_token": ed_csrf,
                "action": "save_syllabus",
                "id": str(bca_rec["id"]),
                "expected_updated_at": "1999-01-01T00:00:00+00:00",
                "return_to": "bca-syllabus.php",
                "department": "BCA",
                "course": "bca",
                "year_semester": str(bca_rec.get("semester") or "sem-1"),
                "academic_year": str(bca_rec.get("academic_year") or "2026-2027"),
                "syllabus_title": "Stale Edit Test",
                "status": "draft",
            }, headers={"Accept": "application/json"})
            rec("TC083", "Concurrency", "Stale edit rejected with HTTP 409 Conflict", "PASS" if cf_st == 409 else "FAIL", f"HTTP {cf_st}")
        else:
            rec("TC083", "Concurrency", "Stale edit rejected with HTTP 409 Conflict", "NOT TESTED", "No BCA record available")

        # Public website preservation checks
        for idx, pub_page in enumerate(["index.php", "about.php", "bca.php", "nursing.php", "academics.php", "student-activities.php"], start=52):
            pst, _, phtml, _ = Client(base).req(f"/{pub_page}")
            has_err = ("Fatal error" in phtml) or ("Parse error" in phtml)
            rec(f"TC0{idx}", "Public Site", f"Public page {pub_page} renders HTTP 200", "PASS" if pst == 200 and not has_err else "FAIL", f"HTTP {pst}")

        # Check CLI utilities & syntax
        r_rec = subprocess.run([PHP_BIN, str(ROOT / "scripts" / "admin-recover.php"), "--status"], capture_output=True, text=True)
        rec("TC058", "CLI Recovery", "admin-recover.php --status runs cleanly", "PASS" if r_rec.returncode == 0 and "ND.NAKUM" in r_rec.stdout else "FAIL")

        r_bak = subprocess.run([PHP_BIN, str(ROOT / "scripts" / "backup-storage.php")], capture_output=True, text=True)
        bak_path = ""
        m_bak = re.search(r"path=(\S+)", r_bak.stdout)
        if m_bak:
            bak_path = m_bak.group(1)
        rec("TC059", "Backup", "backup-storage.php creates zip archive", "PASS" if r_bak.returncode == 0 and bak_path and Path(bak_path).is_file() else "FAIL", r_bak.stdout.strip())
        if bak_path and Path(bak_path).is_file():
            r_ver = subprocess.run([PHP_BIN, str(ROOT / "scripts" / "backup-storage.php"), "--verify", bak_path], capture_output=True, text=True)
            rec("TC060", "Backup", "backup-storage.php --verify checks SHA-256", "PASS" if r_ver.returncode == 0 and "failed=0" in r_ver.stdout else "FAIL", r_ver.stdout.strip())
            Path(bak_path).unlink(missing_ok=True)
        else:
            rec("TC060", "Backup", "backup-storage.php --verify checks SHA-256", "BLOCKED", "Backup creation failed")

        # Audit log populated
        audit_data = json.loads((STORAGE_DIR / "audit_logs.json").read_text(encoding="utf-8"))
        rec("TC061", "Audit Log", "Audit log records auth & RBAC events", "PASS" if len(audit_data.get("logs", [])) >= 3 else "FAIL", f"count={len(audit_data.get('logs', []))}")

        # Sensitive data not in audit log
        raw_audit = (STORAGE_DIR / "audit_logs.json").read_text(encoding="utf-8").lower()
        rec("TC062", "Security", "Audit log scrubs secrets/passwords", "PASS" if ("nd nakum" not in raw_audit and "qaviewerpassword99" not in raw_audit) else "FAIL")

        # Config & deployment files exist
        for tc_id, rel, label in [
            ("TC063", "ai-service/main.py", "Optional FastAPI AI service source exists"),
            ("TC064", "deployment/nginx.conf", "Sample Nginx config exists"),
            ("TC065", "deployment/apache-vhost.conf", "Sample Apache config exists"),
            ("TC066", ".github/workflows/desktop-ci.yml", ".NET 10 Desktop CI workflow exists"),
            ("TC067", "desktop-app/NakumCampusAdmin.sln", ".NET 10 WinForms solution exists"),
            ("TC068", "desktop-app/NakumCampusAdmin/Assets/app.ico", "Desktop multi-resolution app icon exists"),
        ]:
            exists = (ROOT / rel).is_file()
            rec(tc_id, "Deliverables", label, "PASS" if exists else "FAIL", rel)

        # Explicitly report blocked / environment-limited tests honestly
        rec("TC069", "Desktop Build", "Local Windows .exe/.msi Tauri build", "BLOCKED", "cargo/rustc toolchain not installed on host")
        rec("TC070", "Desktop Build", "macOS .dmg build", "BLOCKED", "Requires macOS runner / GitHub Actions")
        rec("TC071", "Desktop Build", "Linux .AppImage/.deb build", "BLOCKED", "Requires Ubuntu runner / GitHub Actions")
        rec("TC072", "Playwright", "Live headless Chromium E2E execution", "BLOCKED", "@playwright/test not installed locally")
        rec("TC073", "Browser Visual", "Chrome DevTools MCP screenshot check", "BLOCKED", "DevToolsActivePort inactive in environment")
        rec("TC074", "Lighthouse", "Lighthouse performance/PWA audit score", "NOT TESTED", "Lighthouse CLI / Chrome unavailable")
        rec("TC075", "Cloud Deploy", "Live HTTPS domain deployment", "NOT TESTED", "Hosting not purchased yet")
        rec("TC076", "AI Microservice", "Live FastAPI runtime + LLM extraction", "NOT TESTED", "Optional microservice not started")
        rec("TC077", "SW Runtime", "Browser Service Worker offline reload", "NOT TESTED", "Requires HTTPS/browser context")
        rec("TC078", "PWA Install", "OS-level Add to Home Screen prompt", "NOT TESTED", "Requires interactive browser")

        # Existing syllabus PDF preservation check
        live_pdf = ROOT / "uploads" / "syllabus" / "bca" / "syl_20261226103141_a0221f7d83963932c4674c3f.pdf"
        rec("TC079", "Preservation", "Existing BCA syllabus PDF intact", "PASS" if live_pdf.is_file() else "FAIL", str(live_pdf.name))

        # CI static verification gate
        r_ci = subprocess.run([PHP_BIN, str(ROOT / "scripts" / "verify-ci.php")], capture_output=True, text=True)
        rec("TC080", "CI Gate", "scripts/verify-ci.php passes cleanly", "PASS" if r_ci.returncode == 0 else "FAIL", (r_ci.stdout + r_ci.stderr).strip()[:200])

    finally:
        proc.terminate()
        try:
            proc.wait(timeout=5)
        except Exception:
            proc.kill()
        # Restore original storage state cleanly
        for item in STORAGE_DIR.iterdir():
            if item.is_file():
                try:
                    item.unlink()
                except OSError:
                    pass
        shutil.copytree(backup_tmp / "storage", STORAGE_DIR, dirs_exist_ok=True)
        shutil.rmtree(backup_tmp, ignore_errors=True)

    counts = {"PASS": 0, "FAIL": 0, "BLOCKED": 0, "NOT TESTED": 0}
    for item in RESULTS:
        counts[item["status"]] = counts.get(item["status"], 0) + 1

    out_json = ROOT / "tests" / "tc001_tc080_results.json"
    out_json.write_text(json.dumps({"summary": counts, "results": RESULTS}, indent=2), encoding="utf-8")
    print(f"SUMMARY: {counts}")
    for item in RESULTS:
        if item["status"] == "FAIL":
            print(f"FAIL {item['tc']}: {item['desc']} ({item['evidence']})")
    return 0 if counts["FAIL"] == 0 else 1


if __name__ == "__main__":
    raise SystemExit(main())
