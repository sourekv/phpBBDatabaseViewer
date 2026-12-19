"""Makes README screenshots of the query page and the table page from a test board.

Usage: python -I tests/screenshot.py <board dir> <port> <php arguments file> <password file> <msedge.exe> <language>
Run tests/forum_test.py first, it installs the extension on the board.
"""
import subprocess
import sys
import tempfile
import time
from pathlib import Path

PROJECT = Path(__file__).resolve().parent.parent
source = (PROJECT / 'tests' / 'forum_test.py').read_text(encoding='utf-8')
# only the helpers, not the test run
helpers = {'__file__': str(PROJECT / 'tests' / 'forum_test.py')}
exec(source[:source.index("target = BOARD / 'ext'")], helpers)

port, edge, lang = sys.argv[2], sys.argv[5], sys.argv[6]
sid = helpers['log_in']()
pages = {}

page = helpers['fetch'](helpers['module'](sid, 'query'))
fields = helpers['inputs'](page)
time.sleep(2)
pages['query'] = helpers['fetch'](helpers['module'](sid, 'query'), {
    **fields, 'run': 'run',
    'sql': 'SELECT user_id, username, user_lang, user_posts\nFROM phpbb_users\nWHERE user_type <> 2\nORDER BY user_id'})
pages['table'] = helpers['fetch'](helpers['module'](sid, 'tables', '&table=phpbb_ranks'))

(PROJECT / 'screenshots').mkdir(exist_ok=True)
with tempfile.TemporaryDirectory(ignore_cleanup_errors=True) as tmp:
    for name, page in pages.items():
        file = Path(tmp) / f'{name}.html'
        file.write_text(page.replace('<head>', f'<head><base href="http://localhost:{port}/adm/">', 1), encoding='utf-8')
        out = PROJECT / 'screenshots' / f'acp_{name}_{lang}.png'
        out.unlink(missing_ok=True)
        subprocess.run([edge, '--headless', '--disable-gpu', '--hide-scrollbars', f'--user-data-dir={tmp}/profile_{name}',
                        '--window-size=1100,850', f'--screenshot={out}', file.as_uri()], check=True, capture_output=True, timeout=120)
        # Edge may return before the picture is written
        for _ in range(60):
            if out.exists():
                break
            time.sleep(1)
        time.sleep(1)
        assert out.exists(), out
        print(out.relative_to(PROJECT))
