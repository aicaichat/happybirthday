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

// Translation strings
const translations = {
    zh: {
        // Wish form
        'make_wish': '许愿',
        'your_name': '您的姓名',
        'your_wish': '您的愿望',
        'submit_wish': '提交愿望',
        'submitting': '提交中...',
        
        // Success messages
        'wish_submitted': '愿望提交成功！',
        'wish_success_message': '您的生日愿望已经添加到星空中！',
        'close': '关闭',
        
        // Wish wall
        'celestial_constellation': '星愿星座',
        'wish_wall_description': '每颗星星代表一个生日愿望或著名人物，在宇宙庆典中闪耀',
        'click_star_instruction': '点击任意星星阅读愿望或了解明星，并送上祝福',
        'add_your_star': '将您的星星添加到天空',
        
        // Stats
        'stars': '颗星星',
        'likes': '个赞',
        'blessings': '个祝福',
        'views': '次查看',
        
        // Wish details
        'wish_by': '来自',
        'like_this_wish': '喜欢这个愿望',
        'bless_this_wish': '祝福这个愿望',
        'liked': '已赞',
        'blessed': '已祝福',
        
        // Celebrity details
        'celebrity_info': '名人信息',
        'profession': '职业',
        'nationality': '国籍',
        'achievements': '成就',
        'zodiac_sign': '星座',
        'bless_celebrity': '为TA送祝福',
        'birth_year': '出生年份',
        
        // Error messages
        'error_occurred': '发生错误',
        'please_try_again': '请稍后重试',
        'name_required': '请输入您的姓名',
        'wish_required': '请输入您的愿望',
        
        // Loading states
        'loading': '加载中...',
        'no_stars_yet': '天空中还没有星星。成为第一个许愿的人！',
        'failed_to_load': '加载失败，请重试'
    },
    
    en: {
        // Wish form
        'make_wish': 'Make a Wish',
        'your_name': 'Your Name',
        'your_wish': 'Your Wish',
        'submit_wish': 'Submit Wish',
        'submitting': 'Submitting...',
        
        // Success messages
        'wish_submitted': 'Wish Submitted Successfully!',
        'wish_success_message': 'Your birthday wish has been added to the starry sky!',
        'close': 'Close',
        
        // Wish wall
        'celestial_constellation': 'Celestial Constellation of Wishes & Stars',
        'wish_wall_description': 'Each star represents a birthday wish or a celebrated luminary floating in the cosmic celebration',
        'click_star_instruction': 'Click any star to read the wish or learn about the star, and send blessings',
        'add_your_star': 'Add Your Star to the Sky',
        
        // Stats
        'stars': 'stars',
        'likes': 'likes',
        'blessings': 'blessings',
        'views': 'views',
        
        // Wish details
        'wish_by': 'by',
        'like_this_wish': 'Like this wish',
        'bless_this_wish': 'Bless this wish',
        'liked': 'Liked',
        'blessed': 'Blessed',
        
        // Celebrity details
        'celebrity_info': 'Celebrity Information',
        'profession': 'Profession',
        'nationality': 'Nationality',
        'achievements': 'Achievements',
        'zodiac_sign': 'Zodiac Sign',
        'bless_celebrity': 'Send Blessings',
        'birth_year': 'Birth Year',
        
        // Error messages
        'error_occurred': 'An error occurred',
        'please_try_again': 'Please try again later',
        'name_required': 'Please enter your name',
        'wish_required': 'Please enter your wish',
        
        // Loading states
        'loading': 'Loading...',
        'no_stars_yet': 'No stars in the sky yet. Be the first to make a wish!',
        'failed_to_load': 'Failed to load. Please try again.'
    }
};

// Current language
const currentLanguage = getLanguage();

// Translation function
window.__ = function(key, fallback = key) {
    return translations[currentLanguage] && translations[currentLanguage][key] 
        ? translations[currentLanguage][key] 
        : (fallback || key);
};

// Get celebrity name based on language
window.getCelebrityName = function(celebrity) {
    if (currentLanguage === 'en' && celebrity.name_en) {
        return celebrity.name_en;
    }
    return celebrity.name || celebrity.name_en || 'Unknown';
};

// Get celebrity profession based on language
window.getCelebrityProfession = function(celebrity) {
    if (currentLanguage === 'en' && celebrity.profession_en) {
        return celebrity.profession_en;
    }
    return celebrity.profession || celebrity.profession_en || '';
};

// Get celebrity nationality based on language
window.getCelebrityNationality = function(celebrity) {
    if (currentLanguage === 'en' && celebrity.nationality_en) {
        return celebrity.nationality_en;
    }
    return celebrity.nationality || celebrity.nationality_en || '';
};

// Get celebrity achievements based on language
window.getCelebrityAchievements = function(celebrity) {
    if (currentLanguage === 'en' && celebrity.achievements_en) {
        return celebrity.achievements_en;
    }
    return celebrity.achievements || celebrity.achievements_en || '';
};

// Get celebrity description based on language
window.getCelebrityDescription = function(celebrity) {
    if (currentLanguage === 'en' && celebrity.description_en) {
        return celebrity.description_en;
    }
    return celebrity.description || celebrity.description_en || '';
};

// Get zodiac sign based on language
window.getZodiacSign = function(celebrity) {
    if (currentLanguage === 'en' && celebrity.zodiac_sign_en) {
        return celebrity.zodiac_sign_en;
    }
    return celebrity.zodiac_sign || celebrity.zodiac_sign_en || '';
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
