/**
 * 前台JavaScript批量导入365天名人数据
 * 在WordPress网站前台按F12打开控制台，粘贴此代码执行
 */

class Celebrity365Importer {
    constructor() {
        this.imported = 0;
        this.skipped = 0;
        this.errors = 0;
        this.startTime = Date.now();
        this.totalDays = 365;
    }

    async importAllDays() {
        console.log('🎭 开始365天名人数据批量导入...');
        console.log('=' + '='.repeat(50));
        console.log(`📅 总共需要导入 ${this.totalDays} 天的数据`);
        console.log('');

        // 生成所有日期
        const allDates = this.generateAllDates();
        
        let processed = 0;
        const batchSize = 5; // 每批处理5天，避免请求过快
        
        for (let i = 0; i < allDates.length; i += batchSize) {
            const batch = allDates.slice(i, i + batchSize);
            
            // 并发处理一批
            const promises = batch.map(({mm, dd}) => this.importSingleDay(mm, dd));
            
            try {
                await Promise.all(promises);
            } catch (error) {
                console.error(`❌ 批次 ${Math.floor(i/batchSize) + 1} 处理失败:`, error);
            }
            
            processed += batch.length;
            const progress = (processed / allDates.length) * 100;
            const elapsed = (Date.now() - this.startTime) / 1000;
            
            console.log(`📊 进度: ${progress.toFixed(1)}% (${processed}/${allDates.length}) - 用时: ${elapsed.toFixed(1)}s`);
            
            // 批次间暂停，避免服务器压力
            if (i + batchSize < allDates.length) {
                await this.sleep(500); // 暂停500ms
            }
        }

        this.showFinalStats();
    }

    generateAllDates() {
        const dates = [];
        const daysInMonth = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        
        for (let month = 1; month <= 12; month++) {
            for (let day = 1; day <= daysInMonth[month - 1]; day++) {
                dates.push({
                    mm: month.toString().padStart(2, '0'),
                    dd: day.toString().padStart(2, '0')
                });
            }
        }
        
        return dates;
    }

    async importSingleDay(mm, dd) {
        try {
            const response = await fetch(happybirthday_ajax.ajax_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    action: 'import_celebrities_by_mmdd',
                    mm: mm,
                    dd: dd,
                    nonce: happybirthday_ajax.nonce
                })
            });

            const result = await response.json();
            
            if (result.success) {
                const imported = result.data.imported || 0;
                const skipped = result.data.skipped || 0;
                
                this.imported += imported;
                this.skipped += skipped;
                
                if (imported > 0) {
                    console.log(`✅ ${mm}-${dd}: 导入 ${imported} 位名人${skipped > 0 ? `, 跳过 ${skipped} 位` : ''}`);
                } else if (skipped > 0) {
                    console.log(`⏭️  ${mm}-${dd}: 跳过 ${skipped} 位重复名人`);
                } else {
                    console.log(`📭 ${mm}-${dd}: 无数据`);
                }
            } else {
                this.errors++;
                console.log(`❌ ${mm}-${dd}: ${result.data || '导入失败'}`);
            }
            
        } catch (error) {
            this.errors++;
            console.log(`❌ ${mm}-${dd}: 请求失败 - ${error.message}`);
        }
    }

    showFinalStats() {
        const totalTime = (Date.now() - this.startTime) / 1000;
        
        console.log('\n' + '='.repeat(60));
        console.log('🎉 365天名人数据导入完成！');
        console.log('='.repeat(60));
        console.log(`✅ 成功导入: ${this.imported} 位名人`);
        console.log(`⏭️  跳过重复: ${this.skipped} 位名人`);
        console.log(`❌ 导入错误: ${this.errors} 天`);
        console.log(`⏱️  总用时: ${totalTime.toFixed(1)} 秒`);
        console.log(`🚀 平均速度: ${(this.totalDays / totalTime).toFixed(1)} 天/秒`);
        
        // 验证导入结果
        this.verifyImportResults();
    }

    async verifyImportResults() {
        console.log('\n🔍 验证导入结果...');
        
        try {
            // 获取今日名人验证
            const response = await fetch(happybirthday_ajax.ajax_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    action: 'get_today_celebrities',
                    nonce: happybirthday_ajax.nonce
                })
            });

            const result = await response.json();
            
            if (result.success && result.data.length > 0) {
                console.log(`✅ 验证成功: 今日有 ${result.data.length} 位名人`);
                console.log('📋 今日名人预览:');
                
                result.data.slice(0, 3).forEach(celeb => {
                    const featured = celeb.is_featured ? '⭐' : '  ';
                    console.log(`   ${featured} ${celeb.name} (${celeb.name_en || ''})`);
                    console.log(`      ${celeb.profession} | ${celeb.nationality} | ${celeb.zodiac_sign}`);
                });
                
                if (result.data.length > 3) {
                    console.log(`   ... 还有 ${result.data.length - 3} 位名人`);
                }
            } else {
                console.log('⚠️  今日暂无名人数据，但这可能是正常的');
            }
            
        } catch (error) {
            console.log('❌ 验证失败:', error.message);
        }
        
        console.log('\n🎊 导入完成！现在可以在网站上看到全年的名人生日了。');
        console.log('💡 提示: 刷新页面查看星空中的新名人星星！');
    }

    sleep(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }
}

// 检查环境
if (typeof happybirthday_ajax === 'undefined') {
    console.error('❌ 错误: 请在HappyBirthday主题的网站前台运行此脚本');
    console.log('💡 使用方法:');
    console.log('   1. 打开你的生日祝福网站');
    console.log('   2. 按F12打开开发者工具');
    console.log('   3. 切换到Console标签');
    console.log('   4. 粘贴并执行此脚本');
} else {
    console.log('🎭 365天名人数据导入器已准备就绪！');
    console.log('💡 执行以下命令开始导入:');
    console.log('');
    console.log('const importer = new Celebrity365Importer();');
    console.log('importer.importAllDays();');
    console.log('');
    console.log('⚠️  注意: 导入过程可能需要几分钟，请耐心等待');
}

// 如果直接执行，自动开始导入
if (typeof window !== 'undefined' && window.confirm && 
    window.confirm('🎭 是否立即开始365天名人数据导入？\n\n⚠️ 此过程可能需要几分钟时间')) {
    
    const importer = new Celebrity365Importer();
    importer.importAllDays();
}
