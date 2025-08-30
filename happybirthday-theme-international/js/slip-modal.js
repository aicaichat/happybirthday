/**
 * Slip Modal System
 * 灵签弹窗系统：签号/等级/摘要/行动建议
 */

(function($) {
    'use strict';

    class SlipModal {
        constructor() {
            this.currentModal = null;
            this.isOpen = false;
            this.shareCardUrl = null;
            this.currentLotData = null;
            this.currentEnergyData = null;
            
            this.init();
        }

        init() {
            this.createModalTemplate();
            this.setupEventListeners();
            
            console.log('🎋 Slip Modal System initialized');
        }

        createModalTemplate() {
            // Create modal HTML template
            const modalHtml = `
                <div id="slipModal" class="slip-modal hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-75" role="dialog" aria-labelledby="slipModalTitle" aria-modal="true">
                    <div class="slip-modal-content bg-gradient-to-br from-yellow-50 to-orange-50 rounded-2xl shadow-2xl max-w-md w-full mx-4 transform transition-all duration-300 scale-95 opacity-0">
                        <!-- Header -->
                        <div class="slip-modal-header relative p-6 text-center border-b border-yellow-200">
                            <button class="slip-modal-close absolute top-4 right-4 w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 hover:bg-gray-200 transition-colors" aria-label="关闭">
                                <span class="text-gray-500">✕</span>
                            </button>
                            
                            <div class="slip-number text-3xl font-bold text-yellow-700 mb-2">
                                第<span class="lot-number">1</span>签
                            </div>
                            
                            <div class="slip-grade inline-block px-4 py-1 rounded-full text-sm font-semibold">
                                <span class="grade-text">上签</span>
                            </div>
                        </div>

                        <!-- Content -->
                        <div class="slip-modal-body p-6 space-y-4">
                            <!-- Title -->
                            <div class="slip-title text-center">
                                <h3 id="slipModalTitle" class="text-xl font-bold text-gray-800 mb-2">
                                    <span class="title-text">大吉大利</span>
                                </h3>
                            </div>

                            <!-- Poem -->
                            <div class="slip-poem bg-yellow-50 rounded-lg p-4 border-l-4 border-yellow-400">
                                <div class="poem-text text-gray-700 italic text-center leading-relaxed">
                                    春风得意马蹄疾，一日看尽长安花
                                </div>
                            </div>

                            <!-- Exegesis -->
                            <div class="slip-exegesis">
                                <h4 class="font-semibold text-gray-800 mb-2 flex items-center">
                                    <span class="mr-2">📜</span>
                                    <span data-i18n="lot_interpretation">签文解读</span>
                                </h4>
                                <p class="exegesis-text text-gray-600 leading-relaxed">
                                    此签大吉，预示着心想事成，万事如意。
                                </p>
                            </div>

                            <!-- Actions -->
                            <div class="slip-actions">
                                <h4 class="font-semibold text-gray-800 mb-2 flex items-center">
                                    <span class="mr-2">💡</span>
                                    <span data-i18n="action_suggestions">行动建议</span>
                                </h4>
                                <ul class="actions-list space-y-1">
                                    <!-- Actions will be populated dynamically -->
                                </ul>
                            </div>

                            <!-- Energy Info -->
                            <div class="slip-energy bg-gradient-to-r from-blue-50 to-purple-50 rounded-lg p-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="text-sm text-gray-600" data-i18n="energy_value">能量值</div>
                                        <div class="energy-value text-2xl font-bold text-purple-600">85</div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm text-gray-600" data-i18n="palace_position">宫位</div>
                                        <div class="palace-info text-lg font-semibold text-blue-600">
                                            <span class="palace-name">中宫</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Qimen Details (Expandable) -->
                            <div class="slip-qimen">
                                <button class="qimen-toggle w-full text-left p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors flex items-center justify-between">
                                    <span class="font-medium text-gray-700" data-i18n="qimen_details">奇门遁甲详情</span>
                                    <span class="qimen-arrow transform transition-transform">▼</span>
                                </button>
                                <div class="qimen-content hidden mt-2 p-3 bg-gray-50 rounded-lg text-sm">
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <span class="text-gray-600" data-i18n="gate">门：</span>
                                            <span class="gate-name font-medium">生门</span>
                                        </div>
                                        <div>
                                            <span class="text-gray-600" data-i18n="star">星：</span>
                                            <span class="star-name font-medium">天心</span>
                                        </div>
                                        <div>
                                            <span class="text-gray-600" data-i18n="stems">干支：</span>
                                            <span class="stems-info font-medium">乙丙</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="slip-modal-footer p-6 border-t border-yellow-200 space-y-3">
                            <!-- Share Card -->
                            <div class="share-card-section">
                                <button class="generate-share-card w-full bg-gradient-to-r from-pink-500 to-purple-600 text-white py-3 px-4 rounded-lg font-semibold hover:from-pink-600 hover:to-purple-700 transition-all duration-200 flex items-center justify-center">
                                    <span class="mr-2">🎨</span>
                                    <span data-i18n="generate_share_card">生成分享卡片</span>
                                    <div class="share-loading hidden ml-2">
                                        <div class="animate-spin rounded-full h-4 w-4 border-2 border-white border-t-transparent"></div>
                                    </div>
                                </button>
                                <div class="share-card-preview hidden mt-3 text-center">
                                    <img class="share-card-image mx-auto rounded-lg shadow-md max-w-full" alt="分享卡片">
                                    <div class="mt-2 space-x-2">
                                        <button class="download-card bg-green-500 text-white px-3 py-1 rounded text-sm hover:bg-green-600">
                                            <span data-i18n="download">下载</span>
                                        </button>
                                        <button class="copy-card bg-blue-500 text-white px-3 py-1 rounded text-sm hover:bg-blue-600">
                                            <span data-i18n="copy_link">复制链接</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="flex space-x-3">
                                <button class="bless-wish flex-1 bg-yellow-500 text-white py-2 px-4 rounded-lg font-semibold hover:bg-yellow-600 transition-colors flex items-center justify-center">
                                    <span class="mr-1">🙏</span>
                                    <span data-i18n="bless_wish">祝福愿望</span>
                                </button>
                                <button class="view-wall flex-1 bg-blue-500 text-white py-2 px-4 rounded-lg font-semibold hover:bg-blue-600 transition-colors flex items-center justify-center">
                                    <span class="mr-1">⭐</span>
                                    <span data-i18n="view_wall">查看愿望墙</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            $('body').append(modalHtml);
            this.currentModal = $('#slipModal');
        }

        setupEventListeners() {
            const $modal = this.currentModal;

            // Close modal
            $modal.on('click', '.slip-modal-close, .slip-modal', (e) => {
                if (e.target === e.currentTarget || $(e.target).hasClass('slip-modal-close')) {
                    this.closeModal();
                }
            });

            // Prevent modal content clicks from closing modal
            $modal.on('click', '.slip-modal-content', (e) => {
                e.stopPropagation();
            });

            // Qimen details toggle
            $modal.on('click', '.qimen-toggle', () => {
                const $content = $modal.find('.qimen-content');
                const $arrow = $modal.find('.qimen-arrow');
                
                $content.slideToggle(200);
                $arrow.toggleClass('rotate-180');
            });

            // Generate share card
            $modal.on('click', '.generate-share-card', () => {
                this.generateShareCard();
            });

            // Download card
            $modal.on('click', '.download-card', () => {
                this.downloadShareCard();
            });

            // Copy link
            $modal.on('click', '.copy-card', () => {
                this.copyShareLink();
            });

            // Bless wish
            $modal.on('click', '.bless-wish', () => {
                this.blessWish();
            });

            // View wall
            $modal.on('click', '.view-wall', () => {
                this.closeModal();
                this.scrollToWall();
            });

            // Keyboard navigation
            $(document).on('keydown', (e) => {
                if (this.isOpen) {
                    if (e.key === 'Escape') {
                        this.closeModal();
                    } else if (e.key === 'Tab') {
                        this.handleTabNavigation(e);
                    }
                }
            });
        }

        /**
         * Show slip modal with lot and energy data
         */
        showModal(lotData, energyData) {
            const $modal = this.currentModal;
            
            // Store current data for later use
            this.currentLotData = lotData;
            this.currentEnergyData = energyData;
            
            // Populate modal with data
            this.populateModalData(lotData, energyData);
            
            // Show modal with animation
            $modal.removeClass('hidden');
            $('body').css('overflow', 'hidden');
            
            // Trigger entrance animation
            requestAnimationFrame(() => {
                $modal.find('.slip-modal-content').removeClass('scale-95 opacity-0').addClass('scale-100 opacity-100');
            });
            
            this.isOpen = true;
            
            // Focus management
            $modal.find('.slip-modal-close').focus();
            
            // Track modal open
            this.trackEvent('slip_open', {
                wish_id: energyData.wish_id,
                lot_no: lotData.lot_no
            });
            
            console.log('📜 Slip modal should now be visible');
            console.log('Modal element:', $modal[0]);
            console.log('Modal classes:', $modal.attr('class'));
            console.log('Modal display:', $modal.css('display'));
            
            // 移除任何可能的自动关闭定时器
            if (this.autoCloseTimer) {
                clearTimeout(this.autoCloseTimer);
                this.autoCloseTimer = null;
            }

            // Announce to screen readers
            this.announce(`灵签弹窗已打开，第${lotData.lot_no}签，${lotData.grade}`);
        }

        populateModalData(lotData, energyData) {
            const $modal = this.currentModal;
            const isEnglish = happybirthday_ajax.is_english;

            // Basic lot info
            $modal.find('.lot-number').text(lotData.lot_no);
            $modal.find('.grade-text').text(isEnglish ? lotData.grade_en : lotData.grade);
            $modal.find('.title-text').text(lotData.title);
            $modal.find('.poem-text').text(lotData.poem);
            $modal.find('.exegesis-text').text(lotData.exegesis);

            // Grade styling
            const $gradeEl = $modal.find('.slip-grade');
            $gradeEl.removeClass('bg-green-100 text-green-800 bg-yellow-100 text-yellow-800 bg-red-100 text-red-800');
            
            if (lotData.category === 'superior') {
                $gradeEl.addClass('bg-green-100 text-green-800');
            } else if (lotData.category === 'medium') {
                $gradeEl.addClass('bg-yellow-100 text-yellow-800');
            } else {
                $gradeEl.addClass('bg-red-100 text-red-800');
            }

            // Actions
            const $actionsList = $modal.find('.actions-list');
            $actionsList.empty();
            
            if (lotData.actions && lotData.actions.length > 0) {
                lotData.actions.forEach(action => {
                    $actionsList.append(`
                        <li class="flex items-center text-gray-600">
                            <span class="mr-2 text-yellow-500">•</span>
                            <span>${action}</span>
                        </li>
                    `);
                });
            }

            // Energy and palace info
            $modal.find('.energy-value').text(energyData.energy_value);
            $modal.find('.palace-name').text(isEnglish ? energyData.palace_name_en : energyData.palace_name);

            // Qimen details
            $modal.find('.gate-name').text(`${energyData.gate} ${isEnglish ? `(${energyData.gate_en})` : ''}`);
            $modal.find('.star-name').text(`${energyData.star} ${isEnglish ? `(${energyData.star_en})` : ''}`);
            $modal.find('.stems-info').text(`${energyData.stems.sanqi}${energyData.stems.liuyi}`);

            // Store data for later use
            this.currentLotData = lotData;
            this.currentEnergyData = energyData;
        }

        closeModal() {
            if (!this.isOpen) return;

            const $modal = this.currentModal;
            
            // Exit animation
            $modal.find('.slip-modal-content').removeClass('scale-100 opacity-100').addClass('scale-95 opacity-0');
            
            setTimeout(() => {
                $modal.addClass('hidden');
                $('body').css('overflow', 'auto');
                this.isOpen = false;
                
                // Reset share card state
                this.resetShareCard();
            }, 300);

            // Track modal close
            this.trackEvent('slip_close', {
                wish_id: this.currentEnergyData?.wish_id,
                lot_no: this.currentLotData?.lot_no
            });
        }

        async generateShareCard() {
            const $button = this.currentModal.find('.generate-share-card');
            const $loading = $button.find('.share-loading');
            const $preview = this.currentModal.find('.share-card-preview');

            try {
                // Show loading state
                $button.prop('disabled', true);
                $loading.removeClass('hidden');

                // Call API to generate share card
                const response = await $.ajax({
                    url: happybirthday_ajax.ajax_url,
                    method: 'POST',
                    data: {
                        action: 'hba_generate_share_card',
                        wish_id: this.currentEnergyData.wish_id,
                        lot_data: JSON.stringify(this.currentLotData),
                        energy_data: JSON.stringify(this.currentEnergyData),
                        nonce: happybirthday_ajax.nonce
                    }
                });

                if (response.success) {
                    this.shareCardUrl = response.data.card_url;
                    
                    // Show preview
                    $preview.find('.share-card-image').attr('src', this.shareCardUrl);
                    $preview.removeClass('hidden');
                    
                    this.trackEvent('share_card_generated', {
                        wish_id: this.currentEnergyData.wish_id,
                        card_url: this.shareCardUrl
                    });
                } else {
                    throw new Error(response.data?.message || 'Share card generation failed');
                }

            } catch (error) {
                console.error('Share card generation error:', error);
                this.showToast('分享卡片生成失败，请稍后重试', 'error');
                
                this.trackEvent('share_card_error', {
                    wish_id: this.currentEnergyData?.wish_id,
                    error: error.message
                });

            } finally {
                $button.prop('disabled', false);
                $loading.addClass('hidden');
            }
        }

        downloadShareCard() {
            if (!this.shareCardUrl) return;

            // Create download link
            const link = document.createElement('a');
            link.href = this.shareCardUrl;
            link.download = `wish-${this.currentEnergyData.wish_id}-lot-${this.currentLotData.lot_no}.jpg`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);

            this.trackEvent('share_card_downloaded', {
                wish_id: this.currentEnergyData.wish_id
            });

            this.showToast('分享卡片已下载', 'success');
        }

        copyShareLink() {
            if (!this.shareCardUrl) return;

            // Copy to clipboard
            if (navigator.clipboard) {
                navigator.clipboard.writeText(this.shareCardUrl).then(() => {
                    this.showToast('链接已复制到剪贴板', 'success');
                }).catch(() => {
                    this.fallbackCopyText(this.shareCardUrl);
                });
            } else {
                this.fallbackCopyText(this.shareCardUrl);
            }

            this.trackEvent('share_link_copied', {
                wish_id: this.currentEnergyData.wish_id
            });
        }

        fallbackCopyText(text) {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            document.body.appendChild(textArea);
            textArea.select();
            
            try {
                document.execCommand('copy');
                this.showToast('链接已复制到剪贴板', 'success');
            } catch (err) {
                this.showToast('复制失败，请手动复制链接', 'error');
            }
            
            document.body.removeChild(textArea);
        }

        async blessWish() {
            try {
                const response = await $.ajax({
                    url: happybirthday_ajax.ajax_url,
                    method: 'POST',
                    data: {
                        action: 'bless_wish',
                        wish_id: this.currentEnergyData.wish_id,
                        nonce: happybirthday_ajax.nonce
                    }
                });

                if (response.success) {
                    this.showToast('祝福已送达 🙏', 'success');
                    
                    // Update energy value display
                    const newEnergy = response.data.new_energy_value;
                    this.currentModal.find('.energy-value').text(newEnergy);
                    
                    // Animate energy increase
                    this.animateEnergyIncrease();
                    
                    this.trackEvent('bless_click', {
                        wish_id: this.currentEnergyData.wish_id,
                        delta: 1,
                        new_energy: newEnergy
                    });
                } else {
                    throw new Error(response.data?.message || 'Blessing failed');
                }

            } catch (error) {
                console.error('Blessing error:', error);
                this.showToast('祝福失败，请稍后重试', 'error');
                
                // 重要：不要因为blessing失败就关闭模态框
                // 用户仍然需要看到签文内容
            }
        }

        animateEnergyIncrease() {
            const $energyValue = this.currentModal.find('.energy-value');
            
            // Create +1 animation
            const $plus = $('<div>').text('+1').css({
                position: 'absolute',
                color: '#10b981',
                'font-weight': 'bold',
                'font-size': '14px',
                opacity: 1,
                transform: 'translateY(0)'
            });

            $energyValue.css('position', 'relative').append($plus);

            $plus.animate({
                opacity: 0,
                transform: 'translateY(-20px)'
            }, 1000, function() {
                $(this).remove();
            });

            // Pulse effect on energy value
            $energyValue.addClass('animate-pulse');
            setTimeout(() => $energyValue.removeClass('animate-pulse'), 1000);
        }

        scrollToWall() {
            const $wall = $('#starryWishWall');
            if ($wall.length) {
                $('html, body').animate({
                    scrollTop: $wall.offset().top - 100
                }, 800);
            }
        }

        resetShareCard() {
            const $modal = this.currentModal;
            $modal.find('.share-card-preview').addClass('hidden');
            $modal.find('.generate-share-card').prop('disabled', false);
            $modal.find('.share-loading').addClass('hidden');
            this.shareCardUrl = null;
        }

        handleTabNavigation(e) {
            const $modal = this.currentModal;
            const focusableElements = $modal.find('button, [tabindex="0"]').filter(':visible');
            const firstElement = focusableElements.first();
            const lastElement = focusableElements.last();

            if (e.shiftKey && document.activeElement === firstElement[0]) {
                e.preventDefault();
                lastElement.focus();
            } else if (!e.shiftKey && document.activeElement === lastElement[0]) {
                e.preventDefault();
                firstElement.focus();
            }
        }

        showToast(message, type = 'info') {
            const bgColor = type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-blue-500';
            
            const $toast = $(`
                <div class="slip-toast fixed top-4 right-4 ${bgColor} text-white px-4 py-2 rounded-lg shadow-lg z-50 transform translate-x-full transition-transform duration-300">
                    ${message}
                </div>
            `);

            $('body').append($toast);

            // Slide in
            requestAnimationFrame(() => {
                $toast.removeClass('translate-x-full');
            });

            // Auto remove
            setTimeout(() => {
                $toast.addClass('translate-x-full');
                setTimeout(() => $toast.remove(), 300);
            }, 3000);
        }

        announce(message) {
            // Create or update aria-live region
            let $announcer = $('#slip-announcer');
            if (!$announcer.length) {
                $announcer = $('<div>').attr({
                    id: 'slip-announcer',
                    'aria-live': 'polite',
                    'aria-atomic': 'true'
                }).css({
                    position: 'absolute',
                    left: '-10000px',
                    width: '1px',
                    height: '1px',
                    overflow: 'hidden'
                });
                $('body').append($announcer);
            }
            
            $announcer.text(message);
        }

        /**
         * Close the slip modal
         */
        closeModal() {
            const $modal = this.currentModal;
            if (!$modal || !this.isOpen) return;
            
            console.log('🎋 Closing slip modal');
            console.trace('Close modal called from:'); // 添加堆栈跟踪
            
            // Trigger exit animation
            $modal.find('.slip-modal-content').removeClass('scale-100 opacity-100').addClass('scale-95 opacity-0');
            
            // Hide modal after animation
            setTimeout(() => {
                $modal.addClass('hidden');
                $('body').css('overflow', '');
                this.isOpen = false;
                
                // Reset data
                this.currentLotData = null;
                this.currentEnergyData = null;
                this.resetShareCard();
                
                // Track close event
                this.trackEvent('modal_closed');
                
                console.log('✅ Slip modal closed');
            }, 300);
        }

        trackEvent(eventName, data = {}) {
            // Integration with existing analytics
            if (typeof trackEvent === 'function') {
                trackEvent(eventName, {
                    component: 'slip_modal',
                    timestamp: new Date().toISOString(),
                    ...data
                });
            }
            
            console.log(`📊 Slip Modal Event: ${eventName}`, data);
        }
    }

    // Initialize slip modal when document is ready
    $(document).ready(function() {
        window.slipModal = new SlipModal();
        console.log('🎋 Slip Modal ready');
    });

})(jQuery);
