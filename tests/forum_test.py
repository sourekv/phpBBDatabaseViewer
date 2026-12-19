"""Runs the extension on a freshly installed local phpBB 3.3 board with SQLite.

Usage: python -I tests/forum_test.py <board dir> <port> <php arguments file> <password file>
The board must be a throw-away one and PHP's built-in server must be serving it on 127.0.0.1:<port>, installed with server name localhost.
"""
import html
import http.cookiejar
import re
import shutil
import sqlite3
import subprocess
import sys
import time
import urllib.parse
import urllib.request
from pathlib import Path

PROJECT = Path(__file__).resolve().parent.parent
BOARD = Path(sys.argv[1]).resolve()
BASE = f'http://localhost:{int(sys.argv[2])}/'
PHP_ARGS = Path(sys.argv[3]).read_text().split()
PASSWORD = Path(sys.argv[4]).read_text().strip()
DB = re.search(r"\$dbhost = '([^']*)'", (BOARD / 'config.php').read_text()).group(1)
failed = 0


def check(name, ok, info=''):
    global failed
    print(('ok    ' if ok else 'FAIL  ') + name + ('' if ok else f'  {info}'))
    failed += 0 if ok else 1


def cli(*cmd):
    r = subprocess.run(['php', *PHP_ARGS, 'bin/phpbbcli.php', *cmd], cwd=BOARD,
                       capture_output=True, text=True, encoding='utf-8', errors='replace')
    return r.returncode, r.stdout + r.stderr


def scalar(query):
    con = sqlite3.connect(DB)
    value = con.execute(query).fetchone()[0]
    con.close()
    return value


jar = http.cookiejar.CookieJar()
opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))


def fetch(path, data=None):
    body = urllib.parse.urlencode(data).encode() if data else None
    # PHP's built-in server on Windows sometimes resets the connection on large pages, so reading is retried
    for attempt in range(10):
        try:
            with opener.open(BASE + path, body, timeout=60) as response:
                return response.read().decode('utf-8', 'replace')
        except ConnectionError:
            error = sys.exc_info()[1]
    raise error


def inputs(page):
    """Hidden fields of a page."""
    return {n: html.unescape(v) for n, v in re.findall(r'<input type="hidden" name="([^"]+)" value="([^"]*)"', page)}


def php_messages(page):
    return re.findall(r'\[phpBB Debug\][^\n]*|(?:Fatal error|Warning|Notice|Deprecated)</b>:[^\n]*', page)


def session_id():
    return next(c.value for c in jar if c.name.endswith('_sid'))


def log_in():
    page = fetch('ucp.php?mode=login')
    time.sleep(2)  # phpBB refuses forms sent too fast
    fetch('ucp.php?mode=login', {**inputs(page), 'username': 'admin', 'password': PASSWORD, 'login': 'Login'})
    page = fetch('adm/index.php?sid=' + session_id())
    fields = inputs(page)
    time.sleep(2)
    fetch('adm/index.php?sid=' + session_id(), {**fields, 'username': 'admin', 'password_' + fields['credential']: PASSWORD, 'login': 'Login'})
    return session_id()


def module(sid, mode, extra=''):
    return f'adm/index.php?sid={sid}&i=-sourekv-databaseviewer-acp-main_module&mode={mode}{extra}'


def run_query(sid, sql, token=True):
    page = fetch(module(sid, 'query'))
    fields = inputs(page) if token else {}
    time.sleep(2)
    return fetch(module(sid, 'query'), {**fields, 'sql': sql, 'run': 'Run query'})


def text(page):
    body = page.split('id="main"', 1)[-1]
    return ' '.join(html.unescape(re.sub(r'<[^>]+>', ' ', body)).split())


target = BOARD / 'ext' / 'sourekv' / 'databaseviewer'
if target.exists():
    cli('extension:purge', 'sourekv/databaseviewer')
    shutil.rmtree(target)
shutil.copytree(PROJECT, target, ignore=shutil.ignore_patterns('.git', 'tests', 'screenshots', 'release-notes', '*.zip', 'HANDOFF.md'))
cli('cache:purge')
code, out = cli('extension:enable', 'sourekv/databaseviewer')
check('extension enables', code == 0 and not php_messages(out), out)
cli('config:set', 'load_tplcompile', '1')
cli('cache:purge')

sid = log_in()
pages = []

page = fetch(module(sid, 'tables'))
pages.append(page)
check('table list shows the users table', 'table=phpbb_users' in page, text(page)[:300])
users = scalar('SELECT COUNT(*) FROM phpbb_users')
check('row count of users', re.search(rf'>phpbb_users</a></td>\s*<td>{users}</td>', page))

page = fetch(module(sid, 'tables', '&table=phpbb_users'))
pages.append(page)
check('structure lists columns', '>user_password</td>' in page)
check('rows are paged by 50', page.count('<tr>') > 50 and f'Rows: {users}' in text(page))

page = fetch(module(sid, 'tables', '&table=phpbb_users'), {'column': 'username', 'search': 'ADMIN', 'sk': 'user_id', 'sd': 'd'})
pages.append(page)
check('search ignores case', 'Rows: 1 ' in text(page), text(page)[-400:])
page = fetch(module(sid, 'tables', '&table=phpbb_users'), {'column': 'username', 'search': "a'\"<x>%_", 'sk': 'user_id'})
pages.append(page)
check('search with special characters', 'Rows: 0 ' in text(page) and '<x>' not in page, text(page)[-400:])
page = fetch(module(sid, 'tables', '&table=nothing%22%3B--'))
check('unknown table is refused', 'There is no such table.' in page)

page = run_query(sid, 'SELECT username, user_type FROM phpbb_users WHERE user_type = 3;')
pages.append(page)
check('select returns rows', '>admin</td>' in page and 'Rows: 1 ' in text(page), text(page)[-400:])
page = run_query(sid, "SELECT '<script>alert(1)</script>' AS \"<b>\", NULL AS n")
pages.append(page)
check('values and names are escaped', '<script>alert' not in page and '<th><b></th>' not in page and '&lt;script&gt;' in page)
check('NULL is marked', '<em>NULL</em>' in page)
page = run_query(sid, 'SELECT a.user_id FROM phpbb_users a, phpbb_users b')
pages.append(page)
check('long results are cut at 500', 'Rows: 500 ' in text(page) and 'Only the first 500 rows are shown.' in page)
page = run_query(sid, "SELECT X'FF00' AS bin")
pages.append(page)
check('binary values are shown in hexadecimal', '<td' in page and '0xff00' in page)
page = run_query(sid, "SELECT '" + 'x' * 320 + "END' AS long_text")
pages.append(page)
check('a shortened cell keeps the whole value for copying', 'id="dbv-copy"' in page and 'x' * 320 + 'END"' in page)
page = run_query(sid, 'SELECT nonsense FROM phpbb_users')
pages.append(page)
check('database error is shown', 'The database refused the query' in page and 'nonsense' in page, text(page)[-400:])
page = run_query(sid, 'DELETE FROM phpbb_users')
pages.append(page)
check('writing is refused', 'Only reading queries are allowed.' in page and scalar('SELECT COUNT(*) FROM phpbb_users') == users)
page = run_query(sid, 'SELECT 1', token=False)
check('query without the form token is refused', 'Rows: 1 ' not in text(page))
check('queries are logged', scalar("SELECT COUNT(*) FROM phpbb_log WHERE log_operation = 'LOG_DBV_QUERY'") >= 4)
page = fetch(f'adm/index.php?sid={sid}&i=acp_logs&mode=admin')
pages.append(page)
check('log entry is readable', 'Ran an SQL query' in page)

# Czech strings, without the Czech language pack of phpBB itself
if not (BOARD / 'language' / 'cs').exists():
    shutil.copytree(BOARD / 'language' / 'en', BOARD / 'language' / 'cs')
    shutil.copytree(PROJECT / 'language' / 'cs', target / 'language' / 'cs', dirs_exist_ok=True)
con = sqlite3.connect(DB)
with con:
    con.execute("INSERT INTO phpbb_lang (lang_iso, lang_dir, lang_english_name, lang_local_name, lang_author) "
                "SELECT 'cs', 'cs', 'Czech', 'Čeština', '' WHERE NOT EXISTS (SELECT 1 FROM phpbb_lang WHERE lang_iso = 'cs')")
    con.execute("UPDATE phpbb_users SET user_lang = 'cs' WHERE username = 'admin'")
con.close()
cli('cache:purge')
page = fetch(module(sid, 'query'))
pages.append(page)
check('Czech page', 'Spustit dotaz' in page)

messages = sorted({m for p in pages for m in php_messages(p)})
check('no PHP messages', not messages, messages[:5])
con = sqlite3.connect(DB)
with con:
    con.execute("UPDATE phpbb_users SET user_lang = 'en' WHERE username = 'admin'")
con.close()
print(f'{failed} failed')
sys.exit(1 if failed else 0)
