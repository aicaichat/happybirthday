#!/usr/bin/env python3
"""
自动化名人数据获取器
支持从多个数据源自动获取名人生日信息并生成双语CSV
"""

import requests
import json
import csv
import sys
import time
import random
from datetime import datetime, timedelta
import urllib.parse

class CelebrityFetcher:
    def __init__(self):
        self.session = requests.Session()
        self.session.headers.update({
            'User-Agent': 'HappyBirthdayTheme/1.0 (+https://happybirthday.art)'
        })
        
    def get_zodiac_sign(self, month, day):
        """获取星座信息"""
        zodiac_map = {
            (3, 21, 4, 19): ("白羊座", "Aries"),
            (4, 20, 5, 20): ("金牛座", "Taurus"), 
            (5, 21, 6, 20): ("双子座", "Gemini"),
            (6, 21, 7, 22): ("巨蟹座", "Cancer"),
            (7, 23, 8, 22): ("狮子座", "Leo"),
            (8, 23, 9, 22): ("处女座", "Virgo"),
            (9, 23, 10, 22): ("天秤座", "Libra"),
            (10, 23, 11, 21): ("天蝎座", "Scorpio"),
            (11, 22, 12, 21): ("射手座", "Sagittarius"),
            (12, 22, 1, 19): ("摩羯座", "Capricorn"),
            (1, 20, 2, 18): ("水瓶座", "Aquarius"),
            (2, 19, 3, 20): ("双鱼座", "Pisces")
        }
        
        for (sm, sd, em, ed), (zh, en) in zodiac_map.items():
            if (month == sm and day >= sd) or (month == em and day <= ed) or \
               (sm > em and (month >= sm or month <= em)):
                return zh, en
        return "未知", "Unknown"

    def fetch_from_wikidata(self, month, day, limit=20):
        """从Wikidata获取名人数据"""
        endpoint = 'https://query.wikidata.org/sparql'
        
        sparql = f"""
        SELECT DISTINCT ?person ?personLabel ?birthDate ?countryLabel ?image ?occupationLabel ?enLabel WHERE {{
          ?person wdt:P31 wd:Q5; wdt:P569 ?birthDate.
          FILTER (MONTH(?birthDate) = {month} && DAY(?birthDate) = {day})
          OPTIONAL {{ ?person wdt:P27 ?country. }}
          OPTIONAL {{ ?person wdt:P18 ?image. }}
          OPTIONAL {{ ?person wdt:P106 ?occupation. }}
          SERVICE wikibase:label {{ 
            bd:serviceParam wikibase:language "zh,en". 
            ?person rdfs:label ?enLabel filter (lang(?enLabel) = "en"). 
          }}
        }}
        ORDER BY DESC(?birthDate)
        LIMIT {limit}
        """
        
        try:
            response = self.session.post(endpoint, 
                data={'query': sparql, 'format': 'json'},
                headers={'Accept': 'application/sparql-results+json'},
                timeout=30)
            
            if response.status_code == 200:
                data = response.json()
                return self.parse_wikidata_response(data, month, day)
            else:
                print(f"❌ Wikidata请求失败: {response.status_code}")
                return []
                
        except Exception as e:
            print(f"❌ Wikidata获取错误: {e}")
            return []

    def parse_wikidata_response(self, data, month, day):
        """解析Wikidata响应"""
        celebrities = []
        zodiac_zh, zodiac_en = self.get_zodiac_sign(month, day)
        
        for item in data.get('results', {}).get('bindings', []):
            try:
                # 基本信息
                name_zh = item.get('personLabel', {}).get('value', '')
                name_en = item.get('enLabel', {}).get('value', '')
                birth_date = item.get('birthDate', {}).get('value', '')[:10]
                
                if not name_zh and not name_en:
                    continue
                    
                # 使用中文名优先，否则使用英文名
                display_name = name_zh if name_zh else name_en
                
                # 提取年份
                birth_year = int(birth_date[:4]) if birth_date else None
                
                # 职业信息
                profession = item.get('occupationLabel', {}).get('value', '')
                profession_en = profession  # 简化处理，实际可以做翻译
                
                # 国籍信息
                nationality = item.get('countryLabel', {}).get('value', '')
                nationality_en = nationality
                
                # 头像URL
                avatar_url = ''
                if item.get('image', {}).get('value'):
                    image_url = item['image']['value']
                    filename = image_url.split('/')[-1]
                    avatar_url = f"https://commons.wikimedia.org/wiki/Special:FilePath/{urllib.parse.quote(filename)}"
                
                celebrity = {
                    'name': display_name,
                    'name_en': name_en,
                    'profession': profession,
                    'profession_en': profession_en,
                    'birth_date': birth_date,
                    'birth_year': birth_year,
                    'death_year': '',
                    'nationality': nationality,
                    'nationality_en': nationality_en,
                    'avatar_url': avatar_url,
                    'description': f"著名{profession}" if profession else "",
                    'description_en': f"Famous {profession_en.lower()}" if profession_en else "",
                    'achievements': '',
                    'achievements_en': '',
                    'zodiac_sign': zodiac_zh,
                    'zodiac_sign_en': zodiac_en,
                    'is_featured': 1 if birth_year and birth_year < 1980 else 0  # 老一辈更容易成为特色
                }
                
                celebrities.append(celebrity)
                
            except Exception as e:
                print(f"⚠️  解析单条记录失败: {e}")
                continue
                
        return celebrities

    def enhance_celebrity_data(self, celebrities):
        """增强名人数据（添加描述、成就等）"""
        # 这里可以添加更多的数据增强逻辑
        # 比如从其他API获取更详细的信息
        
        for celebrity in celebrities:
            # 根据职业添加通用描述
            profession = celebrity.get('profession', '')
            if '演员' in profession or 'Actor' in profession:
                celebrity['achievements'] = celebrity['achievements'] or '多部影视作品'
                celebrity['achievements_en'] = celebrity['achievements_en'] or 'Multiple film and TV works'
            elif '歌手' in profession or 'Singer' in profession:
                celebrity['achievements'] = celebrity['achievements'] or '多张专辑和热门歌曲'
                celebrity['achievements_en'] = celebrity['achievements_en'] or 'Multiple albums and hit songs'
            elif '作家' in profession or 'Writer' in profession:
                celebrity['achievements'] = celebrity['achievements'] or '多部文学作品'
                celebrity['achievements_en'] = celebrity['achievements_en'] or 'Multiple literary works'
                
        return celebrities

    def save_to_csv(self, celebrities, filename):
        """保存到CSV文件"""
        if not celebrities:
            print(f"⚠️  没有数据可保存到 {filename}")
            return False
            
        headers = [
            'name', 'name_en', 'profession', 'profession_en', 'birth_date',
            'birth_year', 'death_year', 'nationality', 'nationality_en',
            'avatar_url', 'description', 'description_en', 'achievements',
            'achievements_en', 'zodiac_sign', 'zodiac_sign_en', 'is_featured'
        ]
        
        try:
            with open(filename, 'w', encoding='utf-8', newline='') as f:
                writer = csv.DictWriter(f, fieldnames=headers)
                writer.writeheader()
                
                for celebrity in celebrities:
                    # 确保所有字段都存在
                    row = {header: celebrity.get(header, '') for header in headers}
                    writer.writerow(row)
            
            print(f"✅ 已保存 {len(celebrities)} 位名人到 {filename}")
            return True
            
        except Exception as e:
            print(f"❌ 保存文件失败: {e}")
            return False

    def fetch_celebrities_for_date(self, month, day, sources=['wikidata']):
        """获取指定日期的名人数据"""
        print(f"🔍 正在获取 {month:02d}-{day:02d} 的名人数据...")
        
        all_celebrities = []
        
        if 'wikidata' in sources:
            print("  📡 从Wikidata获取...")
            wikidata_celebs = self.fetch_from_wikidata(month, day)
            all_celebrities.extend(wikidata_celebs)
            time.sleep(1)  # 避免请求过快
        
        # 去重（基于姓名）
        seen_names = set()
        unique_celebrities = []
        
        for celeb in all_celebrities:
            name_key = celeb['name'].lower()
            if name_key not in seen_names:
                seen_names.add(name_key)
                unique_celebrities.append(celeb)
        
        # 数据增强
        enhanced_celebrities = self.enhance_celebrity_data(unique_celebrities)
        
        print(f"  ✅ 获取到 {len(enhanced_celebrities)} 位名人")
        return enhanced_celebrities

    def batch_fetch(self, start_date, end_date):
        """批量获取日期范围内的名人数据"""
        start = datetime.strptime(start_date, "%m-%d")
        end = datetime.strptime(end_date, "%m-%d")
        
        if end < start:
            end = end.replace(year=start.year + 1)
        
        current = start
        generated_files = []
        
        while current <= end:
            month, day = current.month, current.day
            
            celebrities = self.fetch_celebrities_for_date(month, day)
            
            if celebrities:
                filename = f"celebs_{month:02d}{day:02d}_auto.csv"
                if self.save_to_csv(celebrities, filename):
                    generated_files.append(filename)
            
            current += timedelta(days=1)
            time.sleep(2)  # 避免请求过快
        
        return generated_files

def main():
    fetcher = CelebrityFetcher()
    
    if len(sys.argv) < 2:
        print("🎭 自动化名人数据获取器")
        print("用法:")
        print("  python auto_celebrity_fetcher.py 08-28              # 获取单个日期")
        print("  python auto_celebrity_fetcher.py 08-28 08-30       # 获取日期范围")
        print("  python auto_celebrity_fetcher.py --today           # 获取今天")
        return
    
    if sys.argv[1] == '--today':
        # 获取今天的数据
        today = datetime.now()
        celebrities = fetcher.fetch_celebrities_for_date(today.month, today.day)
        filename = f"celebs_{today.month:02d}{today.day:02d}_auto.csv"
        fetcher.save_to_csv(celebrities, filename)
        
    elif len(sys.argv) == 2:
        # 单个日期
        month, day = map(int, sys.argv[1].split('-'))
        celebrities = fetcher.fetch_celebrities_for_date(month, day)
        filename = f"celebs_{month:02d}{day:02d}_auto.csv"
        fetcher.save_to_csv(celebrities, filename)
        
    elif len(sys.argv) == 3:
        # 日期范围
        start_date = sys.argv[1]
        end_date = sys.argv[2]
        files = fetcher.batch_fetch(start_date, end_date)
        print(f"\n🎉 批量获取完成！共生成 {len(files)} 个文件")

if __name__ == '__main__':
    main()
