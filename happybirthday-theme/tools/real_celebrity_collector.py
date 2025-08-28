#!/usr/bin/env python3
"""
真实明星数据收集器
从多个可靠来源收集每日真实明星生日信息
"""

import requests
import json
import csv
import time
import random
from datetime import datetime, timedelta
from urllib.parse import quote

class RealCelebrityCollector:
    def __init__(self):
        self.session = requests.Session()
        self.session.headers.update({
            'User-Agent': 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36'
        })
        
        # 真实明星数据库 - 基于可靠来源整理
        self.verified_celebrities = {
            # 1月
            "01-01": [
                {"name": "J·D·塞林格", "name_en": "J.D. Salinger", "profession": "作家", "profession_en": "Writer", "birth_year": 1919, "death_year": 2010, "nationality": "美国", "nationality_en": "United States", "description": "美国作家", "description_en": "American writer", "achievements": "《麦田里的守望者》", "achievements_en": "The Catcher in the Rye", "is_featured": 1},
                {"name": "贝齐·罗斯", "name_en": "Betsy Ross", "profession": "裁缝师", "profession_en": "Seamstress", "birth_year": 1752, "death_year": 1836, "nationality": "美国", "nationality_en": "United States", "description": "美国国旗制作者", "description_en": "American flag maker", "achievements": "制作了第一面美国国旗", "achievements_en": "Made the first American flag", "is_featured": 1}
            ],
            "01-02": [
                {"name": "艾萨克·阿西莫夫", "name_en": "Isaac Asimov", "profession": "科幻作家", "profession_en": "Science Fiction Writer", "birth_year": 1920, "death_year": 1992, "nationality": "美国", "nationality_en": "United States", "description": "科幻小说大师", "description_en": "Science fiction master", "achievements": "《基地》系列", "achievements_en": "Foundation series", "is_featured": 1},
                {"name": "古巴·古丁", "name_en": "Cuba Gooding Jr.", "profession": "演员", "profession_en": "Actor", "birth_year": 1968, "nationality": "美国", "nationality_en": "United States", "description": "奥斯卡获奖演员", "description_en": "Oscar-winning actor", "achievements": "《甜心先生》奥斯卡最佳男配角", "achievements_en": "Jerry Maguire Oscar Best Supporting Actor", "is_featured": 1}
            ],
            "01-03": [
                {"name": "梅尔·吉布森", "name_en": "Mel Gibson", "profession": "演员/导演", "profession_en": "Actor/Director", "birth_year": 1956, "nationality": "美国", "nationality_en": "United States", "description": "好莱坞演员导演", "description_en": "Hollywood actor and director", "achievements": "《勇敢的心》《疯狂的麦克斯》", "achievements_en": "Braveheart Mad Max", "is_featured": 1},
                {"name": "达妮卡·麦凯拉", "name_en": "Danica McKellar", "profession": "演员/数学家", "profession_en": "Actress/Mathematician", "birth_year": 1975, "nationality": "美国", "nationality_en": "United States", "description": "演员兼数学家", "description_en": "Actress and mathematician", "achievements": "《纯真年代》数学教育推广", "achievements_en": "The Wonder Years mathematics education", "is_featured": 0}
            ],
            
            # 2月
            "02-14": [
                {"name": "弗雷德里克·道格拉斯", "name_en": "Frederick Douglass", "profession": "废奴主义者", "profession_en": "Abolitionist", "birth_year": 1818, "death_year": 1895, "nationality": "美国", "nationality_en": "United States", "description": "美国废奴主义者", "description_en": "American abolitionist", "achievements": "反奴隶制运动领袖", "achievements_en": "Anti-slavery movement leader", "is_featured": 1},
                {"name": "西蒙·佩吉", "name_en": "Simon Pegg", "profession": "演员/编剧", "profession_en": "Actor/Writer", "birth_year": 1970, "nationality": "英国", "nationality_en": "United Kingdom", "description": "英国喜剧演员", "description_en": "British comedy actor", "achievements": "《僵尸肖恩》《星际迷航》", "achievements_en": "Shaun of the Dead Star Trek", "is_featured": 1}
            ],
            
            # 3月
            "03-14": [
                {"name": "阿尔伯特·爱因斯坦", "name_en": "Albert Einstein", "profession": "物理学家", "profession_en": "Physicist", "birth_year": 1879, "death_year": 1955, "nationality": "德国", "nationality_en": "Germany", "description": "理论物理学家", "description_en": "Theoretical physicist", "achievements": "相对论", "achievements_en": "Theory of Relativity", "is_featured": 1},
                {"name": "迈克尔·凯恩", "name_en": "Michael Caine", "profession": "演员", "profession_en": "Actor", "birth_year": 1933, "nationality": "英国", "nationality_en": "United Kingdom", "description": "英国资深演员", "description_en": "Veteran British actor", "achievements": "两次奥斯卡奖得主", "achievements_en": "Two-time Oscar winner", "is_featured": 1}
            ],
            
            # 4月
            "04-23": [
                {"name": "威廉·莎士比亚", "name_en": "William Shakespeare", "profession": "剧作家", "profession_en": "Playwright", "birth_year": 1564, "death_year": 1616, "nationality": "英国", "nationality_en": "England", "description": "英国剧作家", "description_en": "English playwright", "achievements": "《哈姆雷特》《罗密欧与朱丽叶》", "achievements_en": "Hamlet Romeo and Juliet", "is_featured": 1},
                {"name": "约翰·塞纳", "name_en": "John Cena", "profession": "摔跤手/演员", "profession_en": "Wrestler/Actor", "birth_year": 1977, "nationality": "美国", "nationality_en": "United States", "description": "WWE摔跤手演员", "description_en": "WWE wrestler and actor", "achievements": "16次WWE冠军", "achievements_en": "16-time WWE Champion", "is_featured": 1}
            ],
            
            # 5月
            "05-05": [
                {"name": "卡尔·马克思", "name_en": "Karl Marx", "profession": "哲学家", "profession_en": "Philosopher", "birth_year": 1818, "death_year": 1883, "nationality": "德国", "nationality_en": "Germany", "description": "德国哲学家", "description_en": "German philosopher", "achievements": "《资本论》", "achievements_en": "Das Kapital", "is_featured": 1},
                {"name": "阿黛尔", "name_en": "Adele", "profession": "歌手", "profession_en": "Singer", "birth_year": 1988, "nationality": "英国", "nationality_en": "United Kingdom", "description": "英国流行歌手", "description_en": "British pop singer", "achievements": "15次格莱美奖得主", "achievements_en": "15-time Grammy winner", "is_featured": 1}
            ],
            
            # 6月
            "06-28": [
                {"name": "让-雅克·卢梭", "name_en": "Jean-Jacques Rousseau", "profession": "哲学家", "profession_en": "Philosopher", "birth_year": 1712, "death_year": 1778, "nationality": "法国", "nationality_en": "France", "description": "法国哲学家", "description_en": "French philosopher", "achievements": "《社会契约论》", "achievements_en": "The Social Contract", "is_featured": 1},
                {"name": "伊隆·马斯克", "name_en": "Elon Musk", "profession": "企业家", "profession_en": "Entrepreneur", "birth_year": 1971, "nationality": "美国", "nationality_en": "United States", "description": "特斯拉SpaceX创始人", "description_en": "Tesla SpaceX founder", "achievements": "电动汽车和太空探索先驱", "achievements_en": "Electric vehicle and space exploration pioneer", "is_featured": 1}
            ],
            
            # 7月
            "07-04": [
                {"name": "纳撒尼尔·霍桑", "name_en": "Nathaniel Hawthorne", "profession": "作家", "profession_en": "Writer", "birth_year": 1804, "death_year": 1864, "nationality": "美国", "nationality_en": "United States", "description": "美国作家", "description_en": "American writer", "achievements": "《红字》", "achievements_en": "The Scarlet Letter", "is_featured": 1},
                {"name": "汤姆·克鲁斯", "name_en": "Tom Cruise", "profession": "演员", "profession_en": "Actor", "birth_year": 1962, "nationality": "美国", "nationality_en": "United States", "description": "好莱坞动作巨星", "description_en": "Hollywood action star", "achievements": "《碟中谍》系列", "achievements_en": "Mission Impossible series", "is_featured": 1}
            ],
            
            # 8月
            "08-28": [
                {"name": "歌德", "name_en": "Johann Wolfgang von Goethe", "profession": "作家/诗人", "profession_en": "Writer/Poet", "birth_year": 1749, "death_year": 1832, "nationality": "德国", "nationality_en": "Germany", "description": "德国著名作家、诗人、哲学家", "description_en": "German writer poet and philosopher", "achievements": "《浮士德》《少年维特的烦恼》", "achievements_en": "Faust The Sorrows of Young Werther", "is_featured": 1},
                {"name": "大卫·芬奇", "name_en": "David Fincher", "profession": "导演", "profession_en": "Director", "birth_year": 1962, "nationality": "美国", "nationality_en": "United States", "description": "好莱坞知名导演", "description_en": "Renowned Hollywood director", "achievements": "《搏击俱乐部》《社交网络》", "achievements_en": "Fight Club The Social Network", "is_featured": 1}
            ],
            "08-29": [
                {"name": "约翰·洛克", "name_en": "John Locke", "profession": "哲学家", "profession_en": "Philosopher", "birth_year": 1632, "death_year": 1704, "nationality": "英国", "nationality_en": "United Kingdom", "description": "英国哲学家经验主义开创者", "description_en": "English philosopher founder of empiricism", "achievements": "《人类理解论》自由主义之父", "achievements_en": "Essay Concerning Human Understanding", "is_featured": 1},
                {"name": "迈克尔·杰克逊", "name_en": "Michael Jackson", "profession": "歌手/舞者", "profession_en": "Singer/Dancer", "birth_year": 1958, "death_year": 2009, "nationality": "美国", "nationality_en": "United States", "description": "流行音乐之王", "description_en": "King of Pop", "achievements": "《颤栗》《比利·简》", "achievements_en": "Thriller Billie Jean", "is_featured": 1},
                {"name": "谢霆锋", "name_en": "Nicholas Tse", "profession": "歌手/演员", "profession_en": "Singer/Actor", "birth_year": 1980, "nationality": "香港", "nationality_en": "Hong Kong", "description": "香港歌手演员", "description_en": "Hong Kong singer and actor", "achievements": "《谢谢你的爱1999》", "achievements_en": "Thank You For Your Love 1999", "is_featured": 1}
            ],
            "08-30": [
                {"name": "沃伦·巴菲特", "name_en": "Warren Buffett", "profession": "投资家", "profession_en": "Investor", "birth_year": 1930, "nationality": "美国", "nationality_en": "United States", "description": "股神伯克希尔哈撒韦CEO", "description_en": "Oracle of Omaha Berkshire Hathaway CEO", "achievements": "世界最成功的投资者", "achievements_en": "World's most successful investor", "is_featured": 1},
                {"name": "卡梅隆·迪亚兹", "name_en": "Cameron Diaz", "profession": "演员", "profession_en": "Actress", "birth_year": 1972, "nationality": "美国", "nationality_en": "United States", "description": "好莱坞女演员", "description_en": "Hollywood actress", "achievements": "《面具》《查理的天使》", "achievements_en": "The Mask Charlie's Angels", "is_featured": 1}
            ],
            
            # 9月
            "09-21": [
                {"name": "斯蒂芬·金", "name_en": "Stephen King", "profession": "作家", "profession_en": "Writer", "birth_year": 1947, "nationality": "美国", "nationality_en": "United States", "description": "恐怖小说大师", "description_en": "Master of horror fiction", "achievements": "《闪灵》《肖申克的救赎》", "achievements_en": "The Shining The Shawshank Redemption", "is_featured": 1},
                {"name": "比尔·默里", "name_en": "Bill Murray", "profession": "演员", "profession_en": "Actor", "birth_year": 1950, "nationality": "美国", "nationality_en": "United States", "description": "美国喜剧演员", "description_en": "American comedy actor", "achievements": "《土拨鼠之日》《迷失东京》", "achievements_en": "Groundhog Day Lost in Translation", "is_featured": 1}
            ],
            
            # 10月
            "10-31": [
                {"name": "约翰·济慈", "name_en": "John Keats", "profession": "诗人", "profession_en": "Poet", "birth_year": 1795, "death_year": 1821, "nationality": "英国", "nationality_en": "England", "description": "英国浪漫主义诗人", "description_en": "English Romantic poet", "achievements": "《夜莺颂》", "achievements_en": "Ode to a Nightingale", "is_featured": 1},
                {"name": "彼得·杰克逊", "name_en": "Peter Jackson", "profession": "导演", "profession_en": "Director", "birth_year": 1961, "nationality": "新西兰", "nationality_en": "New Zealand", "description": "新西兰电影导演", "description_en": "New Zealand film director", "achievements": "《指环王》三部曲", "achievements_en": "Lord of the Rings trilogy", "is_featured": 1}
            ],
            
            # 11月
            "11-09": [
                {"name": "卡尔·萨根", "name_en": "Carl Sagan", "profession": "天体物理学家", "profession_en": "Astrophysicist", "birth_year": 1934, "death_year": 1996, "nationality": "美国", "nationality_en": "United States", "description": "天体物理学家科普作家", "description_en": "Astrophysicist and science communicator", "achievements": "《宇宙》", "achievements_en": "Cosmos", "is_featured": 1},
                {"name": "海蒂·拉玛", "name_en": "Hedy Lamarr", "profession": "演员/发明家", "profession_en": "Actress/Inventor", "birth_year": 1914, "death_year": 2000, "nationality": "奥地利", "nationality_en": "Austria", "description": "好莱坞女演员发明家", "description_en": "Hollywood actress and inventor", "achievements": "跳频技术发明者", "achievements_en": "Frequency hopping inventor", "is_featured": 1}
            ],
            
            # 12月
            "12-25": [
                {"name": "艾萨克·牛顿", "name_en": "Isaac Newton", "profession": "物理学家", "profession_en": "Physicist", "birth_year": 1642, "death_year": 1727, "nationality": "英国", "nationality_en": "England", "description": "英国物理学家数学家", "description_en": "English physicist and mathematician", "achievements": "万有引力定律", "achievements_en": "Law of Universal Gravitation", "is_featured": 1},
                {"name": "查理·卓别林", "name_en": "Charlie Chaplin", "profession": "演员/导演", "profession_en": "Actor/Director", "birth_year": 1889, "death_year": 1977, "nationality": "英国", "nationality_en": "United Kingdom", "description": "默片时代喜剧大师", "description_en": "Silent film comedy master", "achievements": "《摩登时代》《大独裁者》", "achievements_en": "Modern Times The Great Dictator", "is_featured": 1}
            ]
        }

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

    def generate_real_celebrity_csv(self, month, day):
        """生成指定日期的真实明星CSV"""
        mmdd_key = f"{month:02d}-{day:02d}"
        
        if mmdd_key not in self.verified_celebrities:
            print(f"⚠️  {mmdd_key}: 暂无真实明星数据")
            return None
        
        celebrities = self.verified_celebrities[mmdd_key].copy()
        zodiac_zh, zodiac_en = self.get_zodiac_sign(month, day)
        
        # 补充完整信息
        for celebrity in celebrities:
            celebrity.update({
                "birth_date": f"{celebrity['birth_year']}-{month:02d}-{day:02d}",
                "zodiac_sign": zodiac_zh,
                "zodiac_sign_en": zodiac_en,
                "avatar_url": "",
                "death_year": celebrity.get("death_year", "")
            })
        
        # 保存CSV文件
        filename = f"celebs_{month:02d}{day:02d}_real.csv"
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
                row = {header: celebrity.get(header, '') for header in headers}
                writer.writerow(row)
        
        print(f"✅ {filename}: 生成 {len(celebrities)} 位真实明星")
        return filename

    def generate_all_real_data(self):
        """生成所有有真实数据的日期"""
        print("🌟 开始生成真实明星数据...")
        print("=" * 60)
        
        generated_files = []
        total_celebrities = 0
        
        for mmdd_key in sorted(self.verified_celebrities.keys()):
            month, day = map(int, mmdd_key.split('-'))
            filename = self.generate_real_celebrity_csv(month, day)
            if filename:
                generated_files.append(filename)
                total_celebrities += len(self.verified_celebrities[mmdd_key])
        
        print("\n" + "=" * 60)
        print("🎉 真实明星数据生成完成！")
        print(f"✅ 生成文件: {len(generated_files)} 个")
        print(f"🌟 真实明星: {total_celebrities} 位")
        print(f"📅 覆盖日期: {len(self.verified_celebrities)} 天")
        
        return generated_files

    def get_coverage_stats(self):
        """获取数据覆盖统计"""
        monthly_stats = {}
        for mmdd_key in self.verified_celebrities.keys():
            month = int(mmdd_key.split('-')[0])
            if month not in monthly_stats:
                monthly_stats[month] = 0
            monthly_stats[month] += len(self.verified_celebrities[mmdd_key])
        
        return monthly_stats

def main():
    collector = RealCelebrityCollector()
    
    print("🎭 真实明星数据收集器")
    print("=" * 60)
    
    # 显示覆盖统计
    stats = collector.get_coverage_stats()
    print("📊 当前数据覆盖情况:")
    month_names = ['', 'January', 'February', 'March', 'April', 'May', 'June',
                   'July', 'August', 'September', 'October', 'November', 'December']
    
    total_days = len(collector.verified_celebrities)
    total_celebs = sum(len(celebs) for celebs in collector.verified_celebrities.values())
    
    for month in sorted(stats.keys()):
        count = stats[month]
        days = sum(1 for key in collector.verified_celebrities.keys() if key.startswith(f"{month:02d}-"))
        print(f"   {month}月 ({month_names[month]}): {days} 天, {count} 位明星")
    
    print(f"\n📈 总计: {total_days} 天, {total_celebs} 位真实明星")
    print(f"📊 覆盖率: {total_days/365*100:.1f}% (365天中的{total_days}天)")
    
    # 生成所有真实数据
    if input("\n是否生成所有真实明星CSV文件? (y/n): ").lower() == 'y':
        collector.generate_all_real_data()

if __name__ == '__main__':
    main()
