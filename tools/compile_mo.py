"""Compile locales/*.po into the .mo files GLPI loads, without gettext installed.

    python3 tools/compile_mo.py

Handles what this plugin uses: msgid/msgstr pairs, multiline strings, comments.
No plural forms, no msgctxt. With gettext available, msgfmt gives the same result.
"""
import ast
import struct
import sys
from pathlib import Path

LOCALES = Path(__file__).resolve().parent.parent / 'locales'


def read_po(path):
    entries, msgid, msgstr, current = {}, None, None, None
    for number, line in enumerate(path.read_text(encoding='utf-8').splitlines(), 1):
        line = line.strip()
        if not line or line.startswith('#'):
            continue
        if line.startswith('msgid '):
            if msgid is not None:
                entries[msgid] = msgstr
            msgid, msgstr, current = parse(line[6:], path, number), '', 'id'
        elif line.startswith('msgstr '):
            msgstr, current = parse(line[7:], path, number), 'str'
        elif line.startswith('"') and current == 'id':
            msgid += parse(line, path, number)
        elif line.startswith('"') and current == 'str':
            msgstr += parse(line, path, number)
        else:
            sys.exit(f'{path}:{number}: unsupported line: {line}')
    if msgid is not None:
        entries[msgid] = msgstr
    # Untranslated strings stay out, GLPI then shows the msgid.
    return {k: v for k, v in entries.items() if v}


def parse(text, path, number):
    if not (text.startswith('"') and text.endswith('"')):
        sys.exit(f'{path}:{number}: expected a quoted string')
    return ast.literal_eval(text)


def write_mo(entries, path):
    keys = sorted(entries, key=lambda k: k.encode('utf-8'))
    ids = [k.encode('utf-8') for k in keys]
    strs = [entries[k].encode('utf-8') for k in keys]
    count = len(keys)
    start = 7 * 4 + count * 16
    id_table, str_table, data = [], [], b''
    for s in ids:
        id_table.append((len(s), start + len(data)))
        data += s + b'\0'
    for s in strs:
        str_table.append((len(s), start + len(data)))
        data += s + b'\0'
    header = struct.pack('<7I', 0x950412de, 0, count, 7 * 4, 7 * 4 + count * 8, 0, 0)
    tables = b''.join(struct.pack('<2I', *e) for e in id_table + str_table)
    path.write_bytes(header + tables + data)


for po in sorted(LOCALES.glob('*.po')):
    mo = po.with_suffix('.mo')
    write_mo(read_po(po), mo)
    print(f'{po.name} -> {mo.name}')
