(function($) {
    /**
     * Internationalization support for HappyBirthday Theme
     */

    // Detect language from WordPress or browser
    const getLanguage = () => {
        // Check if WordPress provides language info
        if (typeof happybirthday_ajax !== 'undefined' && happybirthday_ajax.locale) {
            return happybirthday_ajax.locale.startsWith('en') ? 'en' : 'zh';
        }
        
        // Check HTML lang attribute
        const htmlLang = document.documentElement.lang;
        if (htmlLang) {
            return htmlLang.startsWith('en') ? 'en' : 'zh';
        }
        
        // Check browser language
        const browserLang = navigator.language || navigator.userLanguage;
        return browserLang.startsWith('en') ? 'en' : 'zh';
    };

    const currentLanguage = getLanguage();

    // Translation dictionaries
    const translations = {
        'zh': {
            // Navigation and basic
            'home': '首页',
            'about': '关于',
            'contact': '联系',
            'language': '语言',
            
            // Wish form
            'your_wish': '你的生日愿望是什么？✨',
            'your_name': '你的姓名',
            'submit_wish': '许愿',
            'wish_submitted': '愿望已提交！',
            'wish_error': '提交失败，请重试',
            
            // Stats
            'total_wishes': '总愿望数',
            'wishes_today': '今日愿望',
            'happy_birthdays': '生日快乐',
            
            // Wish wall
            'wish_wall': '愿望墙',
            'recent_wishes': '最新愿望',
            'popular_wishes': '热门愿望',
            'my_wishes': '我的愿望',
            
            // Wish details
            'wish_detail': '愿望详情',
            'made_by': '许愿人',
            'made_on': '许愿时间',
            'likes': '点赞',
            'views': '查看',
            'bless': '祝福',
            'like': '点赞',
            'share': '分享',
            'close': '关闭',
            
            // Time
            'just_now': '刚刚',
            'minutes_ago': '分钟前',
            'hours_ago': '小时前',
            'days_ago': '天前',
            'anonymous': '匿名',
            
            // Error messages
            'error_occurred': '发生错误',
            'please_try_again': '请稍后重试',
            'name_required': '请输入您的姓名',
            'wish_required': '请输入您的愿望',
            'wish_too_short': '愿望至少需要5个字符',
            'wish_too_long': '愿望太长了（最多280字符）',
            
            // Form fields
            'add_optional_info': '添加姓名（可选）',
            'hide_optional_info': '隐藏可选信息',
            'make_my_wish': '许下我的愿望',
            'sending': '发送中...',
            
            // 10s Countdown
            'make_wish_before_time_ends': '在时间结束前许愿',
            'ten_seconds_to_wish': '你有10秒时间许愿...',
            'seconds': '秒',
            'make_your_wish_now': '✨ 现在许愿吧！ ✨',
            'time_running_out': '⏰ 时间不多了！ ⏰',
            'hurry_up': '🔥 快点！ 🔥',
            'last_seconds': '只剩几秒了！',
            'time_up': '时间到！',
            'cycle_complete': '周期完成 - 重新开始...',
            'new_chance_coming': '✨ 新机会来了！ ✨',
            
            // Optimized UI
            'make_your_birthday_wish': '许下你的生日愿望',
            'make_my_wish_now': '立即许愿',
            'free_takes_1_minute_join': '免费 • 只需1分钟 • 加入',
            'wishers_worldwide': '全球许愿者',
            'see_wishes_below': '查看下方愿望',
            'live_birthday_wishes': '实时生日愿望',
            'click_any_star_to_send_blessings': '点击任意星星发送祝福',
            'make_your_wish': '许下愿望',
            
            // Loading states
            'loading': '加载中...',
            'no_stars_yet': '天空中还没有星星。成为第一个许愿的人！',
            'failed_to_load': '加载失败，请重试'
        },
        
        'en': {
            // Navigation and basic
            'home': 'Home',
            'about': 'About',
            'contact': 'Contact',
            'language': 'Language',
            
            // Wish form
            'your_wish': 'What\'s your birthday wish? ✨',
            'your_name': 'Your name',
            'submit_wish': 'Make Wish',
            'wish_submitted': 'Wish submitted!',
            'wish_error': 'Submission failed, please try again',
            
            // Stats
            'total_wishes': 'Total Wishes',
            'wishes_today': 'Wishes Today',
            'happy_birthdays': 'Happy Birthdays',
            
            // Wish wall
            'wish_wall': 'Wish Wall',
            'recent_wishes': 'Recent Wishes',
            'popular_wishes': 'Popular Wishes',
            'my_wishes': 'My Wishes',
            
            // Wish details
            'wish_detail': 'Wish Details',
            'made_by': 'Made by',
            'made_on': 'Made on',
            'likes': 'Likes',
            'views': 'Views',
            'bless': 'Bless',
            'like': 'Like',
            'share': 'Share',
            'close': 'Close',
            
            // Time
            'just_now': 'Just now',
            'minutes_ago': 'minutes ago',
            'hours_ago': 'hours ago',
            'days_ago': 'days ago',
            'anonymous': 'Anonymous',
            
            // Error messages
            'error_occurred': 'An error occurred',
            'please_try_again': 'Please try again later',
            'name_required': 'Please enter your name',
            'wish_required': 'Please enter your wish',
            'wish_too_short': 'Your wish should be at least 5 characters',
            'wish_too_long': 'Your wish is too long (max 280 characters)',
            
            // Form fields
            'add_optional_info': 'Add name (optional)',
            'hide_optional_info': 'Hide optional info',
            'make_my_wish': 'Make My Wish',
            'sending': 'Sending...',
            
            // 10s Countdown
            'make_wish_before_time_ends': 'Make a Wish Before Time Ends',
            'ten_seconds_to_wish': 'You have 10 seconds to make your wish...',
            'seconds': 'seconds',
            'make_your_wish_now': '✨ Make your wish now! ✨',
            'time_running_out': '⏰ Time is running out! ⏰',
            'hurry_up': '🔥 Hurry up! 🔥',
            'last_seconds': 'Only seconds left!',
            'time_up': 'Time\'s Up!',
            'cycle_complete': 'Cycle complete - restarting...',
            'new_chance_coming': '✨ New chance coming! ✨',
            
            // Loading states
            'loading': 'Loading...',
            'no_stars_yet': 'No stars in the sky yet. Be the first to make a wish!',
            'failed_to_load': 'Failed to load. Please try again.'
        }
    };

    // Translation function
    window.__ = function(key, fallback = '') {
        const lang = translations[currentLanguage] || translations['zh'];
        return lang[key] || fallback || key;
    };

    // Update page elements with translations
    window.updatePageTranslations = function() {
        // Update static text elements
        $('[data-i18n]').each(function() {
            const key = $(this).data('i18n');
            $(this).text(__(key));
        });
        
        // Update placeholder texts
        $('[data-i18n-placeholder]').each(function() {
            const key = $(this).data('i18n-placeholder');
            $(this).attr('placeholder', __(key));
        });
        
        // Update button texts
        $('[data-i18n-value]').each(function() {
            const key = $(this).data('i18n-value');
            $(this).val(__(key));
        });
    };

    // Initialize translations when DOM is ready
    $(document).ready(function() {
        updatePageTranslations();
    });

    // Export current language for other scripts
    window.HAPPYBIRTHDAY_LANG = currentLanguage;

})(jQuery);