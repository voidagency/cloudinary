#!/usr/bin/env python3
"""Reports the phpcs findings on the lines changed since a base commit.

The code that predates the CI does not follow the coding standards yet (and
the stream wrapper methods keep the names PHP imposes): only the lines added
or modified by a pull request are checked.

Usage: phpcs-changed-lines.py <base-sha> <phpcs> [phpcs arguments...]
"""

import re
import subprocess
import sys

EXTENSIONS = ('.php', '.module', '.inc', '.install', '.theme', '.yml')


def changed_lines(base):
    """Returns {path: set(line numbers)} of the lines added since base."""
    diff = subprocess.run(
        ['git', 'diff', '-U0', '--diff-filter=ACMR', base, 'HEAD', '--', '.', ':!.github'],
        check=True, capture_output=True, text=True).stdout
    lines, path = {}, None
    for row in diff.splitlines():
        if row.startswith('+++ '):
            path = row[6:] if row.startswith('+++ b/') else None
            if path and not path.endswith(EXTENSIONS):
                path = None
        elif path and row.startswith('@@'):
            match = re.match(r'@@ -\S+ \+(\d+)(?:,(\d+))? @@', row)
            start, count = int(match.group(1)), int(match.group(2) or 1)
            lines.setdefault(path, set()).update(range(start, start + count))
    return {p: s for p, s in lines.items() if s}


def main():
    base, phpcs = sys.argv[1], sys.argv[2:]
    lines = changed_lines(base)
    if not lines:
        print('No changed PHP or YAML line.')
        return 0
    result = subprocess.run(phpcs + ['--report=emacs', '-q'] + sorted(lines),
                            capture_output=True, text=True)
    findings = []
    for row in result.stdout.splitlines():
        match = re.match(r'(.+?):(\d+):\d+: ', row)
        if not match:
            continue
        path = match.group(1)
        for changed in lines:
            if path.endswith('/' + changed) or path == changed:
                if int(match.group(2)) in lines[changed]:
                    findings.append(row)
                break
    if result.returncode not in (0, 1, 2) or (result.returncode and not result.stdout):
        print(result.stdout + result.stderr)
        return result.returncode
    print('\n'.join(findings) or 'No finding on the changed lines.')
    return 1 if findings else 0


if __name__ == '__main__':
    sys.exit(main())
