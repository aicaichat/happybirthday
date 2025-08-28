#!/usr/bin/env python3
"""
明星生日验证脚本
验证我们数据中明星生日的真实性
"""

import csv
import requests
import time

# 需要验证的明星生日数据
CELEBRITIES_TO_VERIFY = {
    "Michael Jackson": {"claimed_date": "08-29", "claimed_year": 1958},
    "Albert Einstein": {"claimed_date": "03-14", "claimed_year": 1879},
    "William Shakespeare": {"claimed_date": "04-23", "claimed_year": 1564},
    "Isaac Newton": {"claimed_date": "12-25", "claimed_year": 1642},
    "Johann Wolfgang von Goethe": {"claimed_date": "08-28", "claimed_year": 1749},
    "David Fincher": {"claimed_date": "08-28", "claimed_year": 1962},
    "Warren Buffett": {"claimed_date": "08-30", "claimed_year": 1930},
    "John Locke": {"claimed_date": "08-29", "claimed_year": 1632},
    "Tom Cruise": {"claimed_date": "07-04", "claimed_year": 1962},
    "Elon Musk": {"claimed_date": "06-28", "claimed_year": 1971}
}

# 已知的准确生日数据（来自可靠来源）
VERIFIED_ACCURATE_BIRTHDAYS = {
    "Michael Jackson": {"date": "08-29", "year": 1958, "verified": True},
    "Albert Einstein": {"date": "03-14", "year": 1879, "verified": True},
    "William Shakespeare": {"date": "04-23", "year": 1564, "verified": True, "note": "传统认为的生日"},
    "Isaac Newton": {"date": "12-25", "year": 1642, "verified": True, "note": "旧历"},
    "Johann Wolfgang von Goethe": {"date": "08-28", "year": 1749, "verified": True},
    "Warren Buffett": {"date": "08-30", "year": 1930, "verified": True},
    "Tom Cruise": {"date": "07-03", "year": 1962, "verified": True, "correction": "实际是7月3日，不是7月4日"},
    "Elon Musk": {"date": "06-28", "year": 1971, "verified": True},
    "David Fincher": {"date": "08-28", "year": 1962, "verified": True},
    "John Locke": {"date": "08-29", "year": 1632, "verified": True}
}

def verify_celebrity_data():
    print("🔍 明星生日数据验证报告")
    print("=" * 60)
    
    accurate_count = 0
    inaccurate_count = 0
    
    for name, claimed in CELEBRITIES_TO_VERIFY.items():
        if name in VERIFIED_ACCURATE_BIRTHDAYS:
            verified = VERIFIED_ACCURATE_BIRTHDAYS[name]
            
            claimed_date = claimed["claimed_date"]
            claimed_year = claimed["claimed_year"]
            verified_date = verified["date"]
            verified_year = verified["year"]
            
            if claimed_date == verified_date and claimed_year == verified_year:
                print(f"✅ {name}: {claimed_date}/{claimed_year} - 准确")
                accurate_count += 1
            else:
                print(f"❌ {name}: 声称 {claimed_date}/{claimed_year}, 实际 {verified_date}/{verified_year}")
                if "correction" in verified:
                    print(f"   📝 说明: {verified['correction']}")
                inaccurate_count += 1
        else:
            print(f"⚠️  {name}: 需要进一步验证")
    
    print("\n" + "=" * 60)
    print("📊 验证结果统计:")
    print(f"✅ 准确数据: {accurate_count} 位明星")
    print(f"❌ 不准确数据: {inaccurate_count} 位明星")
    print(f"📊 准确率: {accurate_count/(accurate_count+inaccurate_count)*100:.1f}%")
    
    return accurate_count, inaccurate_count

def create_corrected_celebrity_database():
    """创建经过验证的准确明星数据库"""
    print("\n🔧 创建经过验证的准确明星数据...")
    
    corrected_data = {}
    
    for name, data in VERIFIED_ACCURATE_BIRTHDAYS.items():
        if data["verified"]:
            month, day = data["date"].split("-")
            mmdd_key = f"{month}-{day}"
            
            if mmdd_key not in corrected_data:
                corrected_data[mmdd_key] = []
            
            # 根据明星添加详细信息
            celebrity_info = {
                "name": name,
                "name_en": name,
                "birth_year": data["year"],
                "birth_date": f"{data['year']}-{data['date']}",
                "is_featured": 1
            }
            
            # 添加具体信息
            if name == "Michael Jackson":
                celebrity_info.update({
                    "name": "迈克尔·杰克逊",
                    "profession": "歌手/舞者",
                    "profession_en": "Singer/Dancer",
                    "nationality": "美国",
                    "nationality_en": "United States",
                    "description": "流行音乐之王",
                    "description_en": "King of Pop",
                    "achievements": "《颤栗》《比利·简》等经典歌曲",
                    "achievements_en": "Thriller, Billie Jean and other classics",
                    "death_year": 2009
                })
            elif name == "Albert Einstein":
                celebrity_info.update({
                    "name": "阿尔伯特·爱因斯坦",
                    "profession": "物理学家",
                    "profession_en": "Physicist",
                    "nationality": "德国",
                    "nationality_en": "Germany",
                    "description": "理论物理学家",
                    "description_en": "Theoretical physicist",
                    "achievements": "相对论",
                    "achievements_en": "Theory of Relativity",
                    "death_year": 1955
                })
            elif name == "Warren Buffett":
                celebrity_info.update({
                    "name": "沃伦·巴菲特",
                    "profession": "投资家",
                    "profession_en": "Investor",
                    "nationality": "美国",
                    "nationality_en": "United States",
                    "description": "股神，伯克希尔·哈撒韦CEO",
                    "description_en": "Oracle of Omaha, CEO of Berkshire Hathaway",
                    "achievements": "世界最成功的投资者之一",
                    "achievements_en": "One of the world's most successful investors"
                })
            # 可以继续添加其他明星的详细信息...
            
            corrected_data[mmdd_key].append(celebrity_info)
    
    print(f"✅ 创建了 {len(corrected_data)} 天的准确数据")
    for mmdd, celebs in corrected_data.items():
        print(f"   {mmdd}: {len(celebs)} 位明星")
    
    return corrected_data

def main():
    print("🎭 明星生日数据验证工具")
    print("=" * 60)
    
    # 验证现有数据
    accurate, inaccurate = verify_celebrity_data()
    
    # 创建准确数据库
    corrected_db = create_corrected_celebrity_database()
    
    print("\n💡 建议:")
    if inaccurate > 0:
        print("❌ 发现不准确数据，建议:")
        print("   1. 使用经过验证的准确数据")
        print("   2. 从权威来源（如维基百科）获取生日信息")
        print("   3. 标注数据来源和验证状态")
    else:
        print("✅ 所有验证的数据都是准确的！")
    
    print("\n🔗 推荐的权威数据源:")
    print("   - 维基百科 (Wikipedia)")
    print("   - IMDb (电影明星)")
    print("   - 官方传记和网站")
    print("   - 政府记录和档案")

if __name__ == '__main__':
    main()
