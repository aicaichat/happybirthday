#!/usr/bin/env python3
import urllib.request
import urllib.parse
import datetime
import re
import csv

def get_today_mmdd():
    now = datetime.datetime.now()
    return now.month, now.day

def fetch_html(url: str) -> str:
    req = urllib.request.Request(url, headers={
        'User-Agent': 'HappyBirthdayTheme/1.0 (+https://happybirthday.art)'
    })
    with urllib.request.urlopen(req, timeout=30) as resp:
        return resp.read().decode('utf-8', errors='ignore')

def extract_birth_list(html: str) -> list:
    # Locate 出生 section
    m = re.search(r'<span[^>]*id=["\']出生["\'][^>]*>.*?</span>', html)
    if not m:
        return []
    start = m.end()
    # Find next h2
    m2 = re.search(r'<h2[^>]*>', html[start:])
    end = start + m2.start() if m2 else len(html)
    block = html[start:end]
    # Extract list items
    lis = re.findall(r'<li>(.*?)</li>', block, flags=re.S)
    cleaned = []
    for item in lis:
        # Remove refs and tags
        t = re.sub(r'<[^>]+>', '', item)
        t = re.sub(r'\[[^\]]*\]', '', t)
        t = re.sub(r'\s+', ' ', t).strip()
        if t:
            cleaned.append(t)
    return cleaned

def to_csv_rows(mm: int, dd: int, items: list) -> list:
    header = ['name','name_en','profession','birth_date','birth_year','death_year','nationality','avatar_url','description','achievements','zodiac_sign','is_featured']
    rows = [header]
    for it in items:
        # Try to parse: "YYYY年 … — 姓名，职业，国籍 …"
        year = ''
        m = re.match(r'^(\d{3,4})年', it)
        if m:
            year = m.group(1)
        # Split on dash-like separators
        parts = re.split(r'—+|–+|－+|—', it)
        if len(parts) < 2:
            parts = re.split(r'[，,：:]', it)
        name = parts[1].split('，')[0].split(',')[0].strip() if len(parts) > 1 else parts[0].strip()
        # Basic heuristic for profession and nationality
        prof_match = re.search(r'(演员|歌手|导演|作家|画家|政治家|科学家|企业家|运动员|主持人|模特|编剧|教师|诗人|词作家|制片人|主持)', it)
        nat_match = re.search(r'(中国|美国|英国|法国|日本|韩国|德国|意大利|俄罗斯|西班牙|印度|加拿大|澳大利亚|荷兰|比利时|瑞典|挪威|丹麦|芬兰|瑞士|奥地利|巴西|墨西哥|阿根廷|南非|新西兰)', it)
        birth_date = f"{year or '1900'}-{mm:02d}-{dd:02d}"
        rows.append([
            name,
            '',
            prof_match.group(1) if prof_match else '',
            birth_date,
            year,
            '',
            nat_match.group(1) if nat_match else '',
            '', '', '', '', '0'
        ])
    return rows

def main():
    mm, dd = get_today_mmdd()
    url = f'https://zh.wikipedia.org/wiki/{mm}%E6%9C%88{dd}%E6%97%A5'
    html = fetch_html(url)
    items = extract_birth_list(html)
    rows = to_csv_rows(mm, dd, items)
    out = f'celebs_{datetime.datetime.now().strftime("%Y%m%d")}_wiki.csv'
    with open(out, 'w', encoding='utf-8', newline='') as f:
        csv.writer(f).writerows(rows)
    print(f'CSV saved: {out}')
    print(f'Total rows (excluding header): {len(rows)-1}')
    print('Preview:')
    for r in rows[1:11]:
        print('-', r[0], r[2], r[3])

if __name__ == '__main__':
    main()


