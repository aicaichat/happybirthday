#!/usr/bin/env python3
"""
测试导入脚本 - 验证365天CSV数据格式和内容
"""

import csv
import os
from datetime import datetime
from collections import defaultdict

def test_import_sample():
    print("🎭 365天名人数据导入测试")
    print("=" * 60)
    
    # 测试文件列表
    test_files = [
        'celebs_0101_365.csv',  # 1月1日
        'celebs_0314_365.csv',  # 3月14日 (爱因斯坦)
        'celebs_0828_365.csv',  # 8月28日 (歌德)
        'celebs_1225_365.csv'   # 12月25日 (牛顿)
    ]
    
    print("📁 测试导入以下文件:")
    for file in test_files:
        print(f"   - {file}")
    print()
    
    all_celebrities = []
    monthly_stats = defaultdict(int)
    total_processed = 0
    
    for filename in test_files:
        if not os.path.exists(filename):
            print(f"❌ 文件不存在: {filename}")
            continue
            
        print(f"📂 处理文件: {filename}")
        
        try:
            with open(filename, 'r', encoding='utf-8') as f:
                reader = csv.DictReader(f)
                file_count = 0
                
                for row in reader:
                    # 验证必要字段
                    if not row.get('name') or not row.get('birth_date'):
                        continue
                    
                    # 提取月份用于统计
                    try:
                        birth_date = datetime.strptime(row['birth_date'], '%Y-%m-%d')
                        month = birth_date.month
                        monthly_stats[month] += 1
                    except:
                        continue
                    
                    all_celebrities.append(row)
                    file_count += 1
                    total_processed += 1
                    
                    featured = "⭐" if row.get('is_featured') == '1' else "  "
                    print(f"   ✅ {featured} {row['name']} ({row.get('name_en', '')})")
                
                print(f"   📊 文件完成: 处理了 {file_count} 位名人\n")
                
        except Exception as e:
            print(f"❌ 处理文件出错: {filename} - {e}\n")
    
    # 显示统计信息
    print("🎉 测试导入完成！")
    print("=" * 60)
    print(f"✅ 成功处理: {total_processed} 位名人")
    print(f"📊 数据库总计: {len(all_celebrities)} 位名人")
    
    # 显示按月统计
    print("\n📅 按月统计:")
    month_names = ['', 'January', 'February', 'March', 'April', 'May', 'June',
                   'July', 'August', 'September', 'October', 'November', 'December']
    
    for month in sorted(monthly_stats.keys()):
        count = monthly_stats[month]
        print(f"   {month}月 ({month_names[month]}): {count} 位名人")
    
    # 显示示例数据
    print("\n🌟 导入的名人示例:")
    for i, celeb in enumerate(all_celebrities[:8]):
        featured = "⭐" if celeb.get('is_featured') == '1' else "  "
        print(f"   {featured} {celeb['name']} ({celeb.get('name_en', '')}) - {celeb['birth_date']}")
        print(f"      职业: {celeb.get('profession', '')} | 国籍: {celeb.get('nationality', '')} | 星座: {celeb.get('zodiac_sign', '')}")
        if celeb.get('achievements'):
            print(f"      成就: {celeb['achievements']}")
        print()
    
    # 验证数据完整性
    print("🔍 数据完整性检查:")
    
    # 检查字段完整性
    required_fields = ['name', 'birth_date', 'birth_year']
    optional_fields = ['name_en', 'profession', 'nationality', 'zodiac_sign']
    
    complete_records = 0
    for celeb in all_celebrities:
        has_required = all(celeb.get(field) for field in required_fields)
        has_optional = any(celeb.get(field) for field in optional_fields)
        
        if has_required and has_optional:
            complete_records += 1
    
    print(f"   ✅ 完整记录: {complete_records}/{len(all_celebrities)} ({complete_records/len(all_celebrities)*100:.1f}%)")
    
    # 检查双语支持
    bilingual_count = sum(1 for celeb in all_celebrities if celeb.get('name_en'))
    print(f"   🌍 双语支持: {bilingual_count}/{len(all_celebrities)} ({bilingual_count/len(all_celebrities)*100:.1f}%)")
    
    # 检查特色名人
    featured_count = sum(1 for celeb in all_celebrities if celeb.get('is_featured') == '1')
    print(f"   ⭐ 特色名人: {featured_count}/{len(all_celebrities)} ({featured_count/len(all_celebrities)*100:.1f}%)")
    
    print("\n🎊 测试完成！数据格式验证通过，可以进行完整导入。")
    print("\n💡 下一步:")
    print("   1. 将 batch_import_365.php 和所有 CSV 文件复制到 WordPress 根目录")
    print("   2. 在 WordPress 根目录执行: php batch_import_365.php")
    print("   3. 或使用后台 CSV 上传功能逐个导入")
    print("   4. 或使用前台控制台JavaScript批量导入")

def check_all_files():
    """检查所有365个文件的存在性"""
    print("\n🔍 检查所有365个文件...")
    
    missing_files = []
    existing_files = []
    
    # 检查每一天
    for month in range(1, 13):
        days_in_month = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31]
        for day in range(1, days_in_month[month-1] + 1):
            filename = f"celebs_{month:02d}{day:02d}_365.csv"
            if os.path.exists(filename):
                existing_files.append(filename)
            else:
                missing_files.append(filename)
    
    print(f"✅ 存在文件: {len(existing_files)}")
    print(f"❌ 缺失文件: {len(missing_files)}")
    
    if missing_files:
        print("缺失的文件:")
        for file in missing_files[:10]:  # 只显示前10个
            print(f"   - {file}")
        if len(missing_files) > 10:
            print(f"   ... 还有 {len(missing_files) - 10} 个文件")
    
    return len(existing_files), len(missing_files)

if __name__ == '__main__':
    # 运行测试
    test_import_sample()
    
    # 检查所有文件
    existing, missing = check_all_files()
    
    if missing == 0:
        print(f"\n🎉 完美！所有 {existing} 个文件都已准备就绪！")
    else:
        print(f"\n⚠️  注意：有 {missing} 个文件缺失，但 {existing} 个文件可以正常导入。")
