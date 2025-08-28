#!/usr/bin/env python3
"""
名人生日数据批量生成器
支持生成任意日期的名人数据，包含中英文双语信息
"""

import csv
import json
import os
import sys
from datetime import datetime, timedelta
import random

# 预定义的名人数据库（示例数据，实际使用时可扩展）
CELEBRITY_DATABASE = {
    # 8月份示例数据
    "08-28": [
        {
            "name": "歌德", "name_en": "Johann Wolfgang von Goethe",
            "profession": "作家/诗人", "profession_en": "Writer/Poet",
            "birth_year": 1749, "death_year": 1832,
            "nationality": "德国", "nationality_en": "Germany",
            "description": "德国著名作家、诗人、哲学家",
            "description_en": "German writer, poet and philosopher",
            "achievements": "《浮士德》《少年维特的烦恼》等经典作品",
            "achievements_en": "Faust, The Sorrows of Young Werther and other classics",
            "is_featured": 1
        },
        {
            "name": "大卫·芬奇", "name_en": "David Fincher",
            "profession": "导演", "profession_en": "Director",
            "birth_year": 1962,
            "nationality": "美国", "nationality_en": "United States",
            "description": "好莱坞知名导演",
            "description_en": "Renowned Hollywood director",
            "achievements": "《搏击俱乐部》《社交网络》《七宗罪》",
            "achievements_en": "Fight Club, The Social Network, Seven",
            "is_featured": 1
        }
    ],
    "08-29": [
        {
            "name": "迈克尔·杰克逊", "name_en": "Michael Jackson",
            "profession": "歌手/舞者", "profession_en": "Singer/Dancer",
            "birth_year": 1958, "death_year": 2009,
            "nationality": "美国", "nationality_en": "United States",
            "description": "流行音乐之王",
            "description_en": "King of Pop",
            "achievements": "《颤栗》《比利·简》等经典歌曲",
            "achievements_en": "Thriller, Billie Jean and other classics",
            "is_featured": 1
        },
        {
            "name": "查理·帕克", "name_en": "Charlie Parker",
            "profession": "爵士音乐家", "profession_en": "Jazz Musician",
            "birth_year": 1920, "death_year": 1955,
            "nationality": "美国", "nationality_en": "United States",
            "description": "爵士乐传奇萨克斯手",
            "description_en": "Legendary jazz saxophonist",
            "achievements": "比波普爵士乐先驱",
            "achievements_en": "Bebop jazz pioneer",
            "is_featured": 1
        }
    ],
    "08-30": [
        {
            "name": "沃伦·巴菲特", "name_en": "Warren Buffett",
            "profession": "投资家", "profession_en": "Investor",
            "birth_year": 1930,
            "nationality": "美国", "nationality_en": "United States",
            "description": "股神，伯克希尔·哈撒韦CEO",
            "description_en": "Oracle of Omaha, CEO of Berkshire Hathaway",
            "achievements": "世界最成功的投资者之一",
            "achievements_en": "One of the world's most successful investors",
            "is_featured": 1
        },
        {
            "name": "卡梅隆·迪亚兹", "name_en": "Cameron Diaz",
            "profession": "演员", "profession_en": "Actress",
            "birth_year": 1972,
            "nationality": "美国", "nationality_en": "United States",
            "description": "好莱坞女演员",
            "description_en": "Hollywood actress",
            "achievements": "《面具》《查理的天使》等电影",
            "achievements_en": "The Mask, Charlie's Angels and other films",
            "is_featured": 1
        }
    ]
}

# 星座映射
ZODIAC_SIGNS = {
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

def get_zodiac_sign(month, day):
    """根据月日获取星座"""
    for (start_month, start_day, end_month, end_day), (zh, en) in ZODIAC_SIGNS.items():
        if (month == start_month and day >= start_day) or \
           (month == end_month and day <= end_day) or \
           (start_month > end_month and (month >= start_month or month <= end_month)):
            return zh, en
    return "未知", "Unknown"

def generate_celebrity_data(mm, dd, count=10):
    """生成指定日期的名人数据"""
    mmdd_key = f"{mm:02d}-{dd:02d}"
    
    # 如果有预定义数据，使用预定义数据
    if mmdd_key in CELEBRITY_DATABASE:
        celebrities = CELEBRITY_DATABASE[mmdd_key].copy()
    else:
        # 生成模拟数据（实际使用时应该从真实数据源获取）
        celebrities = generate_mock_celebrities(mm, dd, count)
    
    # 补充完整信息
    zodiac_zh, zodiac_en = get_zodiac_sign(mm, dd)
    
    for celebrity in celebrities:
        celebrity.update({
            "birth_date": f"{celebrity.get('birth_year', 1900)}-{mm:02d}-{dd:02d}",
            "zodiac_sign": zodiac_zh,
            "zodiac_sign_en": zodiac_en,
            "avatar_url": "",  # 可以后续添加头像URL
            "death_year": celebrity.get("death_year", None)
        })
    
    return celebrities

def generate_mock_celebrities(mm, dd, count):
    """生成模拟名人数据（当没有真实数据时）"""
    mock_names = [
        ("张伟", "Zhang Wei", "演员", "Actor"),
        ("李娜", "Li Na", "歌手", "Singer"),
        ("王强", "Wang Qiang", "导演", "Director"),
        ("刘敏", "Liu Min", "作家", "Writer"),
        ("陈杰", "Chen Jie", "音乐家", "Musician"),
    ]
    
    celebrities = []
    for i in range(min(count, len(mock_names))):
        name_zh, name_en, prof_zh, prof_en = mock_names[i]
        birth_year = random.randint(1920, 2000)
        
        celebrities.append({
            "name": f"{name_zh}{i+1}",
            "name_en": f"{name_en} {i+1}",
            "profession": prof_zh,
            "profession_en": prof_en,
            "birth_year": birth_year,
            "nationality": "中国",
            "nationality_en": "China",
            "description": f"著名{prof_zh}",
            "description_en": f"Famous {prof_en.lower()}",
            "achievements": "多项重要作品",
            "achievements_en": "Multiple important works",
            "is_featured": 1 if i < 3 else 0
        })
    
    return celebrities

def write_csv(celebrities, filename):
    """写入CSV文件"""
    headers = [
        'name', 'name_en', 'profession', 'profession_en', 'birth_date', 
        'birth_year', 'death_year', 'nationality', 'nationality_en', 
        'avatar_url', 'description', 'description_en', 'achievements', 
        'achievements_en', 'zodiac_sign', 'zodiac_sign_en', 'is_featured'
    ]
    
    with open(filename, 'w', encoding='utf-8', newline='') as f:
        writer = csv.DictWriter(f, fieldnames=headers)
        writer.writeheader()
        
        for celebrity in celebrities:
            # 确保所有字段都存在
            row = {header: celebrity.get(header, '') for header in headers}
            writer.writerow(row)
    
    print(f"✅ CSV文件已生成: {filename}")
    print(f"   包含 {len(celebrities)} 位名人")

def generate_batch_dates(start_date, end_date):
    """批量生成日期范围内的名人数据"""
    current = datetime.strptime(start_date, "%m-%d")
    end = datetime.strptime(end_date, "%m-%d")
    
    # 处理跨年情况
    if end < current:
        end = end.replace(year=current.year + 1)
    
    generated_files = []
    
    while current <= end:
        mm, dd = current.month, current.day
        celebrities = generate_celebrity_data(mm, dd)
        
        if celebrities:
            filename = f"celebs_{mm:02d}{dd:02d}_bilingual.csv"
            write_csv(celebrities, filename)
            generated_files.append(filename)
        
        current += timedelta(days=1)
    
    return generated_files

def main():
    if len(sys.argv) < 2:
        print("名人数据生成器")
        print("用法:")
        print("  python celebrity_data_generator.py 08-28              # 生成单个日期")
        print("  python celebrity_data_generator.py 08-28 08-30       # 生成日期范围")
        print("  python celebrity_data_generator.py --month 08         # 生成整月")
        print("  python celebrity_data_generator.py --year 2024        # 生成全年")
        return
    
    if sys.argv[1] == '--month':
        # 生成整月数据
        month = int(sys.argv[2])
        days_in_month = [31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31]
        
        for day in range(1, days_in_month[month-1] + 1):
            celebrities = generate_celebrity_data(month, day)
            if celebrities:
                filename = f"celebs_{month:02d}{day:02d}_bilingual.csv"
                write_csv(celebrities, filename)
        
    elif sys.argv[1] == '--year':
        # 生成全年数据（示例：只生成有数据的日期）
        year = int(sys.argv[2])
        print(f"生成 {year} 年全年名人数据...")
        
        for mmdd_key in CELEBRITY_DATABASE.keys():
            mm, dd = map(int, mmdd_key.split('-'))
            celebrities = generate_celebrity_data(mm, dd)
            filename = f"celebs_{mm:02d}{dd:02d}_bilingual.csv"
            write_csv(celebrities, filename)
            
    elif len(sys.argv) == 2:
        # 生成单个日期
        mm, dd = map(int, sys.argv[1].split('-'))
        celebrities = generate_celebrity_data(mm, dd)
        filename = f"celebs_{mm:02d}{dd:02d}_bilingual.csv"
        write_csv(celebrities, filename)
        
    elif len(sys.argv) == 3:
        # 生成日期范围
        start_date = sys.argv[1]
        end_date = sys.argv[2]
        files = generate_batch_dates(start_date, end_date)
        print(f"\n🎉 批量生成完成！共生成 {len(files)} 个文件")

if __name__ == '__main__':
    main()
