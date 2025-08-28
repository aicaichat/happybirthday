#!/usr/bin/env python3
import sys
import re
import csv
import urllib.request

MONTH_NAMES = ['January','February','March','April','May','June','July','August','September','October','November','December']

def fetch_html(url: str) -> str:
    req = urllib.request.Request(url, headers={
        'User-Agent': 'HappyBirthdayTheme/1.0 (+https://happybirthday.art)'
    })
    with urllib.request.urlopen(req, timeout=30) as resp:
        return resp.read().decode('utf-8', errors='ignore')

def parse_births(html: str):
    # Find '== Births ==' section
    m = re.search(r'<span class="mw-headline" id="Births">Births</span>', html)
    if not m:
        return []
    start = html.rfind('<h2', 0, m.start())
    if start == -1:
        start = m.start()
    # Find next h2 after the headline
    m2 = re.search(r'<h2[^>]*>', html[m.end():])
    end = m.end() + (m2.start() if m2 else 0)
    block = html[start:end]
    # Extract list items in this section
    lis = re.findall(r'<li>([\s\S]*?)</li>', block)
    out = []
    for li in lis:
        t = re.sub(r'<[^>]+>', '', li)
        t = re.sub(r'\[[^\]]*\]', '', t)
        t = re.sub(r'\s+', ' ', t).strip()
        if t:
            out.append(t)
    return out

def write_csv(mm: int, dd: int, items: list):
    out = f'celebs_{mm:02d}{dd:02d}_enwiki.csv'
    rows = [[
        'name','name_en','profession','birth_date','birth_year','death_year',
        'nationality','avatar_url','description','achievements','zodiac_sign','is_featured'
    ]]
    for it in items:
        # Typical pattern: 1910 – Mother Teresa, Albanian-Indian Roman Catholic nun and missionary (d. 1997)
        year = ''
        m = re.match(r'^(\d{3,4})\s[\u2013\-\–\—]\s', it)
        if m:
            year = m.group(1)
        # Name is after the dash, before the first comma
        parts = re.split(r'[\u2013\-\–\—]\s', it, maxsplit=1)
        rest = parts[1] if len(parts) > 1 else parts[0]
        name = rest.split(',')[0].strip()
        # Profession/nationality heuristic: after first comma
        after = rest.split(',', 1)[1].strip() if ',' in rest else ''
        profession = after
        birth_date = f'{year or "1900"}-{mm:02d}-{dd:02d}'
        rows.append([name, name, profession, birth_date, year, '', '', '', '', '', '', '0'])
    with open(out, 'w', encoding='utf-8', newline='') as f:
        csv.writer(f).writerows(rows)
    print(f'CSV saved: {out} (rows: {len(rows)-1})')
    print('Preview:')
    for r in rows[1:11]:
        print('-', r[0], r[2], r[4])

def main():
    if len(sys.argv) < 2:
        print('Usage: fetch_enwiki_births_by_mmdd.py 08-27 [08-28 ...]')
        sys.exit(1)
    for arg in sys.argv[1:]:
        if '-' in arg:
            mm, dd = arg.split('-', 1)
        else:
            mm, dd = arg[:2], arg[2:]
        mm, dd = int(mm), int(dd)
        title = f'{MONTH_NAMES[mm-1]}_{dd}'
        url = f'https://en.wikipedia.org/wiki/{title}'
        print('Fetching', url)
        html = fetch_html(url)
        items = parse_births(html)
        write_csv(mm, dd, items)

if __name__ == '__main__':
    main()


