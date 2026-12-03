#!/usr/bin/env python3
"""FullCalendar for nuBuilder Next: python3 -I dev/fullcalendar_build.py <npm fullcalendar package dir> <out dir>

FullCalendar 7 brings no CSS in its JavaScript any more (version 6 put it into a <style> element, which the strict CSP blocks):
the skeleton and the theme are style sheets. This script joins them for the "classic" theme into fullcalendar.css
(skeleton.css + themes/classic/theme.css + themes/classic/palette.css), all/global.js + themes/classic/global.js into
fullcalendar.min.js (minified with npx terser), and copies locales-all/global.js and the licence. FullCalendar 7 uses the
browser's Temporal and brings its own fallback – no polyfill file is needed."""
import json
import shutil
import subprocess
import sys
from pathlib import Path


def read(path: Path) -> str:
    with open(path, encoding='utf-8') as fh:  # skipcq: PTC-W6004 – files of the folders the developer names on the command line
        return fh.read()


def write(path: Path, text: str) -> None:
    with open(path, 'w', encoding='utf-8') as fh:  # skipcq: PTC-W6004 – files of the folders the developer names on the command line
        fh.write(text)


def main() -> None:
    src, out = Path(sys.argv[1]), Path(sys.argv[2])
    out.mkdir(parents=True, exist_ok=True)
    version = json.loads(read(src / 'package.json'))['version']
    if not version.startswith('7.'):
        sys.exit('FullCalendar 7 expected, got ' + version)
    theme = src / 'themes' / 'classic'
    css = [read(src / 'skeleton.css'), read(theme / 'theme.css'), read(theme / 'palette.css')]
    write(out / 'fullcalendar.css', '/* FullCalendar ' + version + ' (MIT) – skeleton + classic theme + palette */\n' + '\n'.join(css) + '\n')
    joined = read(src / 'all' / 'global.js') + ';\n' + read(theme / 'global.js')
    tmp = out / '_fc.js'
    write(tmp, joined)
    npx = shutil.which('npx')
    if npx is None:
        sys.exit('npx not found (Node.js is needed to minify)')
    res = subprocess.run([npx, '--yes', 'terser@5', str(tmp), '-c', '-m', '--comments', '/^!/'], capture_output=True, text=True, check=True)
    write(out / 'fullcalendar.min.js', res.stdout)
    tmp.unlink()
    loc = subprocess.run([npx, '--yes', 'terser@5', str(src / 'locales-all' / 'global.js'), '-c', '-m', '--comments', '/^!/'],
                         capture_output=True, text=True, check=True)
    write(out / 'locales-all.min.js', loc.stdout)
    shutil.copy(src / 'LICENSE.md', out / 'LICENSE.md')
    print('ok', out)


if __name__ == '__main__':
    main()
