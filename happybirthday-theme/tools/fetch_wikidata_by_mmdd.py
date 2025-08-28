#!/usr/bin/env python3
import sys
import time
import json
import csv
import os
import urllib.parse
import urllib.request

def fetch_by_mmdd(mm: int, dd: int, limit=50, attempts=3, pause=2.0):
    endpoint = 'https://query.wikidata.org/sparql'
    sparql = (
        "SELECT ?person ?personLabel ?birthDate ?countryLabel ?image ?occupationLabel ?enLabel WHERE {\n"
        "  ?person wdt:P31 wd:Q5; wdt:P569 ?birthDate.\n"
        f"  FILTER (MONTH(?birthDate) = {int(mm)} && DAY(?birthDate) = {int(dd)})\n"
        "  OPTIONAL { ?person wdt:P27 ?country. }\n"
        "  OPTIONAL { ?person wdt:P18 ?image. }\n"
        "  OPTIONAL { ?person wdt:P106 ?occupation. }\n"
        "  SERVICE wikibase:label { bd:serviceParam wikibase:language \"zh,en\". ?person rdfs:label ?enLabel filter (lang(?enLabel) = \"en\"). }\n"
        "}\n"
        f"LIMIT {int(limit)}"
    )
    data = urllib.parse.urlencode({'query': sparql, 'format': 'json'}).encode('utf-8')
    headers = {
        'Accept': 'application/sparql-results+json',
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        'User-Agent': 'HappyBirthdayTheme/1.0 (+https://happybirthday.art)'
    }
    last_err = None
    for i in range(attempts):
        try:
            req = urllib.request.Request(endpoint, data=data, headers=headers, method='POST')
            with urllib.request.urlopen(req, timeout=45) as resp:
                body = resp.read().decode('utf-8')
            jd = json.loads(body)
            return jd.get('results', {}).get('bindings', [])
        except Exception as e:
            last_err = e
            time.sleep(pause)
    raise RuntimeError(f'Wikidata request failed for {mm}-{dd}: {last_err}')

def val(row, key):
    return row.get(key, {}).get('value', '')

def commons_url(u: str) -> str:
    if not u:
        return ''
    file_name = os.path.basename(u)
    return 'https://commons.wikimedia.org/wiki/Special:FilePath/' + urllib.parse.quote(file_name)

def write_csv_for_mmdd(mm: int, dd: int, bindings):
    out = f'celebs_{mm:02d}{dd:02d}.csv'
    rows = [[
        'name','name_en','profession','birth_date','birth_year','death_year',
        'nationality','avatar_url','description','achievements','zodiac_sign','is_featured'
    ]]
    for r in bindings:
        name = val(r, 'personLabel') or val(r, 'enLabel')
        birth = val(r, 'birthDate')[:10]
        if not name or not birth:
            continue
        rows.append([
            name,
            val(r, 'enLabel'),
            val(r, 'occupationLabel'),
            birth,
            birth[:4] if len(birth) >= 4 else '',
            '',
            val(r, 'countryLabel'),
            commons_url(val(r, 'image')),
            '',
            '',
            '',
            '0'
        ])
    with open(out, 'w', encoding='utf-8', newline='') as f:
        csv.writer(f).writerows(rows)
    print(f'CSV saved: {out} (rows: {len(rows)-1})')
    print('Preview:')
    for r in rows[1:11]:
        print('-', r[0], r[2], r[3])

def parse_mmdd_arg(arg: str):
    # Accept formats: 8-27, 08-27, 8/27, 0827
    a = arg.replace('/', '-').replace('.', '-').strip()
    if '-' in a:
        mm, dd = a.split('-', 1)
    else:
        mm, dd = a[:2], a[2:]
    return int(mm), int(dd)

def main():
    if len(sys.argv) < 2:
        print('Usage: fetch_wikidata_by_mmdd.py 08-27 [08-28 08-29 ...]')
        sys.exit(1)
    for arg in sys.argv[1:]:
        mm, dd = parse_mmdd_arg(arg)
        print(f'Fetching {mm:02d}-{dd:02d} ...')
        bindings = fetch_by_mmdd(mm, dd, limit=50, attempts=5, pause=2.5)
        write_csv_for_mmdd(mm, dd, bindings)

if __name__ == '__main__':
    main()


