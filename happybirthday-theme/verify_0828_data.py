#!/usr/bin/env python3
import csv
import sys

def verify_csv(filename):
    print(f"验证文件: {filename}")
    print("=" * 50)
    
    try:
        with open(filename, 'r', encoding='utf-8') as f:
            reader = csv.DictReader(f)
            rows = list(reader)
            
        print(f"总记录数: {len(rows)}")
        print(f"字段: {list(rows[0].keys()) if rows else '无'}")
        print()
        
        # 验证必填字段
        required_fields = ['name', 'birth_date', 'birth_year']
        valid_count = 0
        
        for i, row in enumerate(rows, 1):
            missing = [field for field in required_fields if not row.get(field, '').strip()]
            if missing:
                print(f"行 {i}: 缺少字段 {missing}")
            else:
                valid_count += 1
                
        print(f"有效记录: {valid_count}/{len(rows)}")
        print()
        
        # 显示前5条记录
        print("前5条记录预览:")
        print("-" * 80)
        for i, row in enumerate(rows[:5], 1):
            print(f"{i}. {row['name']} ({row['name_en']})")
            print(f"   职业: {row['profession']}")
            print(f"   生日: {row['birth_date']} ({row['birth_year']}年)")
            print(f"   国籍: {row['nationality']}")
            print(f"   星座: {row['zodiac_sign']}")
            print(f"   特色: {'是' if row['is_featured'] == '1' else '否'}")
            print()
            
        return len(rows), valid_count
        
    except Exception as e:
        print(f"错误: {e}")
        return 0, 0

if __name__ == '__main__':
    filename = sys.argv[1] if len(sys.argv) > 1 else 'celebs_0828_manual.csv'
    total, valid = verify_csv(filename)
    
    if valid > 0:
        print(f"✅ 数据验证完成！共 {valid} 条有效记录可以导入。")
    else:
        print("❌ 没有找到有效记录。")
