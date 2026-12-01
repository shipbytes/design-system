#!/bin/sh
# Re-records the blocks fixture into a temporary copy and prints the lines
# that differ from the committed one (the committed fixture is left alone).
#   sh tests/Fixtures/diff-blocks.sh
set -e
cd "$(dirname "$0")/../.."
cp tests/Fixtures/blocks-before-30d.html.gz "${TMPDIR:-/tmp}/blocks-before.gz"
DS_RECORD=1 vendor/bin/phpunit --filter BlocksUnchangedTest >/dev/null 2>&1 || true
cp tests/Fixtures/blocks-before-30d.html.gz "${TMPDIR:-/tmp}/blocks-now.gz"
cp "${TMPDIR:-/tmp}/blocks-before.gz" tests/Fixtures/blocks-before-30d.html.gz
python3 - "${TMPDIR:-/tmp}/blocks-before.gz" "${TMPDIR:-/tmp}/blocks-now.gz" <<'PY'
import gzip, re, sys
from collections import Counter
a = re.sub(r'>\s*<', '>\n<', gzip.open(sys.argv[1], 'rt').read()).split('\n')
b = re.sub(r'>\s*<', '>\n<', gzip.open(sys.argv[2], 'rt').read()).split('\n')
ca, cb = Counter(a), Counter(b)
for line, n in (ca - cb).items(): print(f'- ({n}x) {line[:300]}')
for line, n in (cb - ca).items(): print(f'+ ({n}x) {line[:300]}')
PY
