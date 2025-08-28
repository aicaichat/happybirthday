#!/usr/bin/env python3
import urllib.parse
import urllib.request
import json
import csv
import datetime
import os

def fetch_today_from_wikidata(limit=25):
    endpoint = 'https://query.wikidata.org/sparql'
    sparql = (
        "SELECT ?person ?personLabel ?birthDate ?countryLabel ?image ?occupationLabel ?enLabel WHERE {\n"
        "  ?person wdt:P31 wd:Q5; wdt:P569 ?birthDate.\n"
        "  FILTER (MONTH(?birthDate) = MONTH(NOW()) && DAY(?birthDate) = DAY(NOW()))\n"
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
    for attempt in range(3):
        try:
            req = urllib.request.Request(endpoint, data=data, headers=headers, method='POST')
            with urllib.request.urlopen(req, timeout=45) as resp:
                body = resp.read().decode('utf-8')
            jd = json.loads(body)
            return jd.get('results', {}).get('bindings', [])
        except Exception as e:
            last_err = e
    raise RuntimeError(f'Wikidata request failed: {last_err}')

def val(row, key):
    return row.get(key, {}).get('value', '')

def commons_url(u: str) -> str:
    if not u:
        return ''
    file_name = os.path.basename(u)
    return 'https://commons.wikimedia.org/wiki/Special:FilePath/' + urllib.parse.quote(file_name)

def main():
    today = datetime.datetime.now().strftime('%Y%m%d')
    out_csv = f'celebs_{today}.csv'
    rows = [[
        'name','name_en','profession','birth_date','birth_year','death_year',
        'nationality','avatar_url','description','achievements','zodiac_sign','is_featured'
    ]]

    bindings = fetch_today_from_wikidata(limit=50)
    names_preview = []
    for r in bindings:
        name = val(r, 'personLabel') or val(r, 'enLabel')
        birth = val(r, 'birthDate')[:10]
        if not name or not birth:
            continue
        row = [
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
        ]
        rows.append(row)
        if len(names_preview) < 15:
            names_preview.append(name)

    with open(out_csv, 'w', encoding='utf-8', newline='') as f:
        writer = csv.writer(f)
        writer.writerows(rows)

    print(f'CSV saved: {out_csv}')
    print(f'Total rows (excluding header): {len(rows)-1}')
    print('Preview:')
    for n in names_preview:
        print('-', n)

if __name__ == '__main__':
    main()


