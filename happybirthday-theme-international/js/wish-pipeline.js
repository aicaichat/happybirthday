/**
 * Wish Pipeline State Machine
 * 愿望提交后完整流程：IDLE → SUBMITTING → RITUAL → DRAW_LOT → ENERGY_ASSIGN → FLY_IN → LANDING → SLIP_MODAL → ON_WALL
 */

(function($) {
    'use strict';

    // State Machine States
    const STATES = {
        IDLE: 'idle',
        SUBMITTING: 'submitting',
        RITUAL: 'ritual',
        DRAW_LOT: 'draw_lot',
        ENERGY_ASSIGN: 'energy_assign',
        FLY_IN: 'fly_in',
        LANDING: 'landing',
        SLIP_MODAL: 'slip_modal',
        ON_WALL: 'on_wall',
        ERROR: 'error'
    };

    // Pipeline Configuration
    const CONFIG = {
        ritual: {
            textDissolve: 250,
            particlesRise: 600,
            auraBreath: 400,
            sigilStamp: 300,
            convergeOrb: 700,
            totalDuration: 3000
        },
        flight: {
            minDuration: 900,
            maxDuration: 1200,
            bezierCurve: [0.25, 0.46, 0.45, 0.94]
        },
        landing: {
            nodePulse: 250,
            shimmer: 300
        },
        retry: {
            maxAttempts: 3,
            backoffMs: [1000, 2000, 4000]
        }
    };

    // Guanyin Lot System (观音灵签)
    const GUANYIN_LOTS = {
        // 上签 (Superior) - 1-28
        superior: {
            range: [1, 28],
            grade: '上签',
            gradeEn: 'Superior',
            energyBase: [80, 100],
            categories: ['上吉', '大吉', '中吉']
        },
        // 中签 (Medium) - 29-72  
        medium: {
            range: [29, 72],
            grade: '中签',
            gradeEn: 'Medium',
            energyBase: [40, 79],
            categories: ['中平', '小吉', '平']
        },
        // 下签 (Inferior) - 73-100
        inferior: {
            range: [73, 100],
            grade: '下签',
            gradeEn: 'Inferior',
            energyBase: [1, 39],
            categories: ['下凶', '凶', '大凶']
        }
    };

    // Qimen Dunjia System (奇门遁甲)
    const QIMEN_SYSTEM = {
        // 九宫 (Nine Palaces)
        palaces: {
            1: { name: '坎宫', nameEn: 'Kan Palace', modifier: [0, 5], element: 'water' },
            2: { name: '坤宫', nameEn: 'Kun Palace', modifier: [-5, 0], element: 'earth' },
            3: { name: '震宫', nameEn: 'Zhen Palace', modifier: [5, 10], element: 'wood' },
            4: { name: '巽宫', nameEn: 'Xun Palace', modifier: [0, 8], element: 'wood' },
            5: { name: '中宫', nameEn: 'Center Palace', modifier: [10, 15], element: 'earth' },
            6: { name: '乾宫', nameEn: 'Qian Palace', modifier: [8, 12], element: 'metal' },
            7: { name: '兑宫', nameEn: 'Dui Palace', modifier: [-3, 5], element: 'metal' },
            8: { name: '艮宫', nameEn: 'Gen Palace', modifier: [0, 8], element: 'earth' },
            9: { name: '离宫', nameEn: 'Li Palace', modifier: [5, 15], element: 'fire' }
        },
        // 八门 (Eight Gates)
        gates: {
            '休门': { modifier: 0, type: 'neutral', nameEn: 'Rest Gate' },
            '生门': { modifier: 10, type: 'auspicious', nameEn: 'Life Gate' },
            '伤门': { modifier: -8, type: 'inauspicious', nameEn: 'Injury Gate' },
            '杜门': { modifier: -3, type: 'neutral', nameEn: 'Block Gate' },
            '景门': { modifier: 8, type: 'auspicious', nameEn: 'View Gate' },
            '死门': { modifier: -15, type: 'inauspicious', nameEn: 'Death Gate' },
            '惊门': { modifier: -5, type: 'inauspicious', nameEn: 'Shock Gate' },
            '开门': { modifier: 12, type: 'auspicious', nameEn: 'Open Gate' }
        },
        // 九星 (Nine Stars)
        stars: {
            '天蓬': { modifier: -5, type: 'negative', nameEn: 'Canopy' },
            '天芮': { modifier: -8, type: 'negative', nameEn: 'Soft' },
            '天冲': { modifier: 3, type: 'neutral', nameEn: 'Impulse' },
            '天辅': { modifier: 8, type: 'positive', nameEn: 'Auxiliary' },
            '天禽': { modifier: 5, type: 'neutral', nameEn: 'Bird' },
            '天心': { modifier: 10, type: 'positive', nameEn: 'Heart' },
            '天柱': { modifier: 0, type: 'neutral', nameEn: 'Pillar' },
            '天任': { modifier: 6, type: 'positive', nameEn: 'Duty' },
            '天英': { modifier: 12, type: 'positive', nameEn: 'Hero' }
        }
    };

    // Wish Pipeline Class
    class WishPipeline {
        constructor() {
            this.state = STATES.IDLE;
            this.currentWish = null;
            this.retryCount = 0;
            this.animations = [];
            this.canvas = null;
            this.ctx = null;
            this.wallStars = [];
            
            this.init();
        }

        init() {
            this.setupCanvas();
            this.setupEventListeners();
            this.loadWallStars();
            
            console.log('🎯 Wish Pipeline initialized');
        }

        setupCanvas() {
            // Create canvas for wall rendering
            const wallContainer = $('#starryWishWall');
            if (wallContainer.length) {
                this.canvas = $('<canvas>').attr({
                    id: 'wishWallCanvas',
                    width: wallContainer.width(),
                    height: wallContainer.height()
                }).css({
                    position: 'absolute',
                    top: 0,
                    left: 0,
                    'pointer-events': 'none',
                    'z-index': 1
                });
                
                wallContainer.css('position', 'relative').prepend(this.canvas);
                this.ctx = this.canvas[0].getContext('2d');
                
                // Setup resize handler
                $(window).on('resize', () => this.resizeCanvas());
            }
        }

        setupEventListeners() {
            // Override existing form submission
            $(document).off('submit', '#wishForm').on('submit', '#wishForm', (e) => {
                e.preventDefault();
                console.log('🎯 Form submitted, starting pipeline...');
                this.startPipeline(e.target);
            });

            // Countdown auto-submit integration
            $(document).on('countdownComplete', () => {
                if (this.state === STATES.IDLE) {
                    const form = $('#wishForm')[0];
                    if (form && this.validateForm(form)) {
                        console.log('🎯 Countdown complete, starting pipeline...');
                        this.startPipeline(form);
                    }
                }
            });

            // Debug: Add test button
            if (window.location.search.includes('debug=1')) {
                const $testBtn = $('<button>').text('🧪 Test Pipeline').css({
                    position: 'fixed',
                    top: '10px',
                    right: '10px',
                    zIndex: 9999,
                    padding: '10px',
                    background: '#ff0000',
                    color: '#fff',
                    border: 'none',
                    borderRadius: '5px'
                }).on('click', () => {
                    // Create test form data
                    const testForm = {
                        wish: '这是一个测试愿望',
                        name: '测试用户'
                    };
                    console.log('🧪 Starting test pipeline...');
                    this.startPipeline({ 
                        querySelector: () => ({ value: testForm.wish }),
                        find: () => ({ val: () => testForm.name })
                    });
                });
                $('body').append($testBtn);
            }
        }

        // State Machine Methods
        setState(newState, data = {}) {
            const oldState = this.state;
            this.state = newState;
            
            console.log(`🔄 State: ${oldState} → ${newState}`, data);
            
            // Emit telemetry
            this.trackEvent(`state_${newState}`, {
                previous_state: oldState,
                wish_id: this.currentWish?.id,
                timestamp: Date.now(),
                ...data
            });

            // Update UI
            this.updateUI(newState, data);
            
            // Announce to screen readers
            this.announceState(newState, data);
        }

        async startPipeline(form) {
            if (this.state !== STATES.IDLE) {
                console.warn('Pipeline already running, current state:', this.state);
                return;
            }

            console.log('🚀 Starting wish pipeline...');
            this.pipelineStartTime = Date.now();

            try {
                // Extract form data
                const formData = this.extractFormData(form);
                console.log('📝 Form data extracted:', formData);
                
                // Start submission
                this.setState(STATES.SUBMITTING, { formData });
                console.log('📤 Submitting wish...');
                
                // Submit wish
                const wishResponse = await this.submitWish(formData);
                this.currentWish = wishResponse.data;
                console.log('✅ Wish submitted:', this.currentWish);
                
                // Start ritual animation
                this.setState(STATES.RITUAL);
                console.log('🎭 Starting ritual...');
                await this.performRitual();
                console.log('✅ Ritual completed');
                
                // Draw lot
                this.setState(STATES.DRAW_LOT);
                console.log('🎋 Drawing lot...');
                const lotResponse = await this.drawLot();
                console.log('✅ Lot drawn:', lotResponse.data);
                
                // Assign energy
                this.setState(STATES.ENERGY_ASSIGN);
                console.log('⚡ Assigning energy...');
                const energyResponse = await this.assignEnergy(lotResponse.data);
                console.log('✅ Energy assigned:', energyResponse.data);
                
                // Fly to wall
                this.setState(STATES.FLY_IN);
                console.log('🚀 Flying to wall...');
                await this.safeExecute(() => this.flyToWall(energyResponse.data), 'flight');
                console.log('✅ Flight completed');
                
                // Landing
                this.setState(STATES.LANDING);
                console.log('🎯 Landing...');
                await this.safeExecute(() => this.landOnWall(energyResponse.data), 'landing');
                console.log('✅ Landing completed');
                
                // Close wish modal first
                this.closeWishModal();
                
                // Show slip modal (user needs to see their fortune)
                this.setState(STATES.SLIP_MODAL, { 
                    lot: lotResponse.data, 
                    energy: energyResponse.data 
                });
                console.log('📜 Showing slip modal...');
                await this.showSlipModal(lotResponse.data, energyResponse.data);
                
                // Add to wall
                this.setState(STATES.ON_WALL);
                console.log('⭐ Adding to wall...');
                this.addToWall(energyResponse.data);
                
                console.log('🎉 Pipeline completed successfully!');
                
                // Show final success and scroll to wall
                this.showFinalSuccess();
                
            } catch (error) {
                console.error('🚨 Pipeline error at state:', this.state, error);
                this.handleError(error);
            }
        }

        // API Methods
        async submitWish(formData) {
            console.log('📡 Calling submitWish API...', {
                url: happybirthday_ajax.ajax_url,
                formData: formData,
                nonce: happybirthday_ajax.nonce ? 'present' : 'missing'
            });

            try {
                const response = await $.ajax({
                    url: happybirthday_ajax.ajax_url,
                    method: 'POST',
                    data: {
                        action: 'hba_submit_wish',
                        wish_text: formData.wish,
                        lang: happybirthday_ajax.locale || 'zh_CN',
                        name: formData.name || '',
                        birthday: formData.birthday || '',
                        country: formData.country || '',
                        nonce: happybirthday_ajax.nonce
                    },
                    timeout: 10000
                });

                console.log('📡 submitWish response:', response);

                if (!response.success) {
                    throw new Error(response.data?.message || 'Submission failed');
                }

                this.trackEvent('wish_submit', { wish_id: response.data.id });
                return response;

            } catch (error) {
                console.error('📡 submitWish error:', error);
                
                // Handle different error types
                if (error.status === 0) {
                    throw new Error('网络连接失败，请检查网络连接');
                } else if (error.status === 403) {
                    throw new Error('权限验证失败，请刷新页面重试');
                } else if (error.status >= 500) {
                    throw new Error('服务器错误，请稍后重试');
                } else if (error.responseJSON?.data?.message) {
                    throw new Error(error.responseJSON.data.message);
                } else {
                    throw new Error('提交失败: ' + (error.statusText || error.message || '未知错误'));
                }
            }
        }

        async drawLot() {
            console.log('📡 Calling drawLot API...', { wish_id: this.currentWish.id });

            try {
                const response = await $.ajax({
                    url: happybirthday_ajax.ajax_url,
                    method: 'POST',
                    data: {
                        action: 'hba_draw_lot',
                        wish_id: this.currentWish.id,
                        nonce: happybirthday_ajax.nonce
                    },
                    timeout: 5000
                });

                console.log('📡 drawLot response:', response);

                if (!response.success) {
                    throw new Error(response.data?.message || 'Lot drawing failed');
                }

                this.trackEvent('lot_drawn', { 
                    wish_id: this.currentWish.id,
                    lot_no: response.data.lot_no,
                    grade: response.data.grade
                });
                
                return response;

            } catch (error) {
                console.error('📡 drawLot error:', error);
                throw new Error('抽签失败: ' + (error.responseJSON?.data?.message || error.message || '未知错误'));
            }
        }

        async assignEnergy(lotData) {
            console.log('📡 Calling assignEnergy API...', { 
                wish_id: this.currentWish.id, 
                lot_no: lotData.lot_no 
            });

            try {
                const response = await $.ajax({
                    url: happybirthday_ajax.ajax_url,
                    method: 'POST',
                    data: {
                        action: 'hba_assign_energy',
                        wish_id: this.currentWish.id,
                        lot_no: lotData.lot_no,
                        energy_hint: lotData.energy_hint,
                        nonce: happybirthday_ajax.nonce
                    },
                    timeout: 5000
                });

                console.log('📡 assignEnergy response:', response);

                if (!response.success) {
                    throw new Error(response.data?.message || 'Energy assignment failed');
                }

                this.trackEvent('energy_assigned', {
                    wish_id: this.currentWish.id,
                    palace: response.data.palace,
                    gate: response.data.gate,
                    star: response.data.star,
                    energy_value: response.data.energy_value
                });

                return response;

            } catch (error) {
                console.error('📡 assignEnergy error:', error);
                throw new Error('能量分配失败: ' + (error.responseJSON?.data?.message || error.message || '未知错误'));
            }
        }

        // Animation Methods
        async performRitual() {
            const $form = $('#wishForm');
            const $textarea = $form.find('textarea[name="wish"]');
            const text = $textarea.val();

            // Create ritual container
            const $ritual = $('<div>').attr('id', 'ritualContainer').css({
                position: 'fixed',
                top: 0,
                left: 0,
                width: '100vw',
                height: '100vh',
                'z-index': 9999,
                background: 'rgba(0, 0, 0, 0.8)',
                display: 'flex',
                'align-items': 'center',
                'justify-content': 'center',
                'pointer-events': 'none'
            });

            $('body').append($ritual);

            try {
                // Step 1: Text dissolve (250ms)
                await this.animateTextDissolve($ritual, text);
                
                // Step 2: Particles rise (600ms)
                await this.animateParticlesRise($ritual);
                
                // Step 3: Aura breath (400ms)
                await this.animateAuraBreath($ritual);
                
                // Step 4: Sigil stamp (300ms)
                await this.animateSigilStamp($ritual);
                
                // Step 5: Converge to orb & ascend (700ms)
                await this.animateConvergeOrb($ritual);

                this.trackEvent('ritual_done', { 
                    wish_id: this.currentWish.id,
                    t_ms: CONFIG.ritual.totalDuration
                });

            } finally {
                $ritual.remove();
            }
        }

        async animateTextDissolve($container, text) {
            const $textEl = $('<div>').css({
                color: '#ffd700',
                'font-size': '2rem',
                'font-weight': '600',
                'text-align': 'center',
                'max-width': '80%',
                opacity: 1,
                transform: 'scale(1)',
                transition: 'all 0.25s ease-out'
            }).text(text);

            $container.append($textEl);

            // Play chime sound
            this.playRitualSound('chime');

            return new Promise(resolve => {
                // Use CSS transitions instead of jQuery animate for transform
                setTimeout(() => {
                    $textEl.css({
                        opacity: 0,
                        transform: 'scale(0.8)'
                    });
                    setTimeout(resolve, CONFIG.ritual.textDissolve);
                }, 50);
            });
        }

        async animateParticlesRise($container) {
            // Create particle system
            const particles = [];
            const particleCount = 20;

            for (let i = 0; i < particleCount; i++) {
                const $particle = $('<div>').css({
                    position: 'absolute',
                    width: '4px',
                    height: '4px',
                    background: '#ffd700',
                    'border-radius': '50%',
                    left: `${45 + Math.random() * 10}%`,
                    top: '60%',
                    opacity: 0.8,
                    'box-shadow': '0 0 6px #ffd700'
                });

                $container.append($particle);
                particles.push($particle);
            }

            // Play bell sound
            this.playRitualSound('bell');

            return new Promise(resolve => {
                particles.forEach(($particle, i) => {
                    setTimeout(() => {
                        $particle.animate({
                            top: '20%',
                            opacity: 0,
                            left: `${40 + Math.random() * 20}%`
                        }, CONFIG.ritual.particlesRise, i === particles.length - 1 ? resolve : null);
                    }, i * 30);
                });
            });
        }

        async animateAuraBreath($container) {
            const $aura = $('<div>').css({
                position: 'absolute',
                width: '200px',
                height: '200px',
                'border-radius': '50%',
                background: 'radial-gradient(circle, rgba(255, 215, 0, 0.3) 0%, rgba(255, 215, 0, 0) 70%)',
                left: '50%',
                top: '50%',
                transform: 'translate(-50%, -50%) scale(0.5)',
                opacity: 0,
                transition: 'all 0.2s ease-in-out'
            });

            $container.append($aura);

            return new Promise(resolve => {
                // Phase 1: Fade in
                setTimeout(() => {
                    $aura.css({ opacity: 1 });
                }, 50);
                
                // Phase 2: Expand
                setTimeout(() => {
                    $aura.css({ 
                        transform: 'translate(-50%, -50%) scale(1.2)',
                        opacity: 0.8
                    });
                }, 150);
                
                // Phase 3: Contract and fade
                setTimeout(() => {
                    $aura.css({ 
                        transform: 'translate(-50%, -50%) scale(0.8)',
                        opacity: 0.4
                    });
                    setTimeout(resolve, CONFIG.ritual.auraBreath / 2);
                }, 150 + CONFIG.ritual.auraBreath / 2);
            });
        }

        async animateSigilStamp($container) {
            const $sigil = $('<div>').css({
                position: 'absolute',
                width: '80px',
                height: '80px',
                left: '50%',
                top: '50%',
                transform: 'translate(-50%, -50%) scale(0)',
                background: 'radial-gradient(circle, #ffd700 30%, transparent 30%)',
                'border-radius': '50%',
                'box-shadow': '0 0 20px #ffd700',
                transition: 'all 0.15s ease-out'
            }).html('✨');

            $container.append($sigil);

            // Play stamp sound
            this.playRitualSound('stamp');

            return new Promise(resolve => {
                // Phase 1: Expand
                setTimeout(() => {
                    $sigil.css({
                        transform: 'translate(-50%, -50%) scale(1.5)'
                    });
                }, 50);
                
                // Phase 2: Contract and set final state
                setTimeout(() => {
                    $sigil.css({
                        transform: 'translate(-50%, -50%) scale(1)',
                        opacity: 0.9
                    });
                    setTimeout(resolve, CONFIG.ritual.sigilStamp / 2);
                }, 50 + CONFIG.ritual.sigilStamp / 2);
            });
        }

        async animateConvergeOrb($container) {
            const $orb = $('<div>').css({
                position: 'absolute',
                width: '40px',
                height: '40px',
                'border-radius': '50%',
                background: 'radial-gradient(circle, #ffd700 0%, #ffed4e 50%, #ffd700 100%)',
                'box-shadow': '0 0 30px #ffd700, inset 0 0 20px rgba(255, 255, 255, 0.3)',
                left: '50%',
                top: '50%',
                transform: 'translate(-50%, -50%) scale(0.5)',
                opacity: 0,
                transition: 'all 0.3s ease-out'
            });

            $container.append($orb);

            // Play whoosh sound
            this.playRitualSound('whoosh');

            return new Promise(resolve => {
                // Phase 1: Appear and grow
                setTimeout(() => {
                    $orb.css({ 
                        opacity: 1,
                        transform: 'translate(-50%, -50%) scale(1)'
                    });
                }, 50);
                
                // Phase 2: Ascend and shrink
                setTimeout(() => {
                    $orb.css({
                        top: '10%',
                        transform: 'translate(-50%, -50%) scale(0.3)',
                        opacity: 0
                    });
                    setTimeout(resolve, (CONFIG.ritual.convergeOrb * 2) / 3);
                }, 50 + CONFIG.ritual.convergeOrb / 3);
            });
        }

        // Utility Methods
        extractFormData(form) {
            const $form = $(form);
            return {
                name: $form.find('input[name="name"]').val() || '',
                wish: $form.find('textarea[name="wish"]').val(),
                birthday: $form.find('input[name="birthday"]').val() || '',
                country: $form.find('input[name="country"]').val() || ''
            };
        }

        validateForm(form) {
            const formData = this.extractFormData(form);
            return formData.wish && formData.wish.trim().length >= 2;
        }

        playRitualSound(type) {
            // Integration with existing sound system
            if (typeof playTone === 'function') {
                const frequencies = {
                    chime: 528,    // Love frequency
                    bell: 741,     // Awakening frequency  
                    stamp: 852,    // Intuition frequency
                    whoosh: 396    // Liberation frequency
                };
                
                playTone(frequencies[type] || 528, 0.3, 200);
            }
        }

        trackEvent(eventName, data = {}) {
            // Integration with existing analytics
            if (typeof trackEvent === 'function') {
                trackEvent(eventName, {
                    pipeline_version: '1.0.0',
                    timestamp: new Date().toISOString(),
                    ...data
                });
            }
            
            console.log(`📊 Event: ${eventName}`, data);
        }

        updateUI(state, data) {
            // Update UI based on state
            const $body = $('body');
            $body.removeClass('pipeline-idle pipeline-submitting pipeline-ritual pipeline-processing pipeline-complete')
                 .addClass(`pipeline-${state.replace('_', '-')}`);

            // Update progress indicators if they exist
            const $progress = $('.pipeline-progress');
            if ($progress.length) {
                const stateIndex = Object.values(STATES).indexOf(state);
                const progress = (stateIndex / (Object.keys(STATES).length - 1)) * 100;
                $progress.css('width', `${progress}%`);
            }
        }

        announceState(state, data) {
            // Screen reader announcements
            const messages = {
                [STATES.SUBMITTING]: '正在提交愿望...',
                [STATES.RITUAL]: '愿望仪式开始...',
                [STATES.DRAW_LOT]: '正在抽取灵签...',
                [STATES.ENERGY_ASSIGN]: '正在分配能量...',
                [STATES.FLY_IN]: '愿望正在飞向星空...',
                [STATES.LANDING]: `愿望已落入${data.palace || ''}宫`,
                [STATES.SLIP_MODAL]: '灵签解读已准备就绪',
                [STATES.ON_WALL]: '愿望已成功上墙'
            };

            const message = messages[state];
            if (message) {
                this.announce(message);
            }
        }

        announce(message) {
            // Create or update aria-live region
            let $announcer = $('#pipeline-announcer');
            if (!$announcer.length) {
                $announcer = $('<div>').attr({
                    id: 'pipeline-announcer',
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

        async safeExecute(operation, operationName) {
            try {
                return await operation();
            } catch (error) {
                console.error(`Safe execute error in ${operationName}:`, error);
                
                // For non-critical operations, continue
                if (operationName === 'flight' || operationName === 'landing') {
                    console.warn(`${operationName} failed, continuing pipeline`);
                    return;
                }
                
                // For critical operations, throw error
                throw error;
            }
        }

        handleError(error) {
            console.error('🚨 Pipeline Error:', error);
            
            this.setState(STATES.ERROR, { error: error.message });
            
            this.trackEvent('error', {
                stage: this.state,
                code: error.code || 'unknown',
                message: error.message,
                wish_id: this.currentWish?.id
            });

            // Show user-friendly error
            this.showErrorModal(error);
            
            // Reset to idle after delay
            setTimeout(() => {
                this.setState(STATES.IDLE);
                this.retryCount = 0;
            }, 3000);
        }

        showErrorModal(error) {
            // Create error modal
            const $modal = $('<div>').attr('id', 'pipelineErrorModal').addClass('fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50').html(`
                <div class="bg-white rounded-lg p-6 max-w-md mx-4">
                    <div class="text-center">
                        <div class="text-red-500 text-4xl mb-4">⚠️</div>
                        <h3 class="text-lg font-semibold mb-2">愿望提交遇到问题</h3>
                        <p class="text-gray-600 mb-4">${error.message || '请稍后重试'}</p>
                        <button class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600" onclick="$('#pipelineErrorModal').remove()">
                            确定
                        </button>
                    </div>
                </div>
            `);

            $('body').append($modal);
            
            // Auto-remove after 5 seconds
            setTimeout(() => $modal.remove(), 5000);
        }

        // Wall rendering methods
        async flyToWall(energyData) {
            try {
                if (window.flightSystem && window.flightSystem.isInitialized) {
                    const startTime = performance.now();
                    await window.flightSystem.flyToWall(energyData);
                    const duration = performance.now() - startTime;
                    
                    this.trackEvent('fly_landing', {
                        wish_id: this.currentWish.id,
                        palace: energyData.palace,
                        t_ms: Math.round(duration)
                    });
                } else {
                    console.warn('Flight system not available, using fallback');
                    // Fallback: simple delay with visual feedback
                    await this.fallbackFlightAnimation();
                }
            } catch (error) {
                console.error('Flight error, using fallback:', error);
                await this.fallbackFlightAnimation();
            }
        }

        async fallbackFlightAnimation() {
            // Enhanced visual feedback
            const $feedback = $('<div class="flight-visual-effect">').css({
                position: 'fixed',
                top: '30%',
                left: '50%',
                transform: 'translate(-50%, -50%)',
                background: 'linear-gradient(135deg, rgba(255, 215, 0, 0.95) 0%, rgba(255, 237, 78, 0.9) 100%)',
                color: '#8b4513',
                padding: '24px 32px',
                borderRadius: '20px',
                zIndex: 10000,
                fontSize: '20px',
                fontWeight: 'bold',
                textAlign: 'center',
                boxShadow: '0 10px 30px rgba(255, 215, 0, 0.5), 0 0 0 1px rgba(255, 215, 0, 0.3)',
                animation: 'flightFeedbackPulse 0.5s ease-out'
            }).html('🚀 愿望正在飞向星空...<br/><small style="font-size: 14px; opacity: 0.8;">请观看魔法发生</small>');

            $('body').append($feedback);

            // 创建飞行轨迹视觉效果
            this.createFlightTrailEffect();

            // Animate and remove
            await new Promise(resolve => {
                setTimeout(() => {
                    $feedback.css({
                        animation: 'flightFeedbackFadeOut 0.8s ease-in forwards'
                    });
                    setTimeout(() => {
                        $feedback.remove();
                        resolve();
                    }, 800);
                }, 2500); // 延长显示时间
            });
        }

        createFlightTrailEffect() {
            // 创建简单的飞行轨迹效果
            const $wall = $('#starryWishWall');
            if (!$wall.length) return;

            const wallOffset = $wall.offset();
            const startX = window.innerWidth / 2;
            const startY = window.innerHeight * 0.3;
            const endX = wallOffset.left + $wall.width() / 2;
            const endY = wallOffset.top + $wall.height() / 2;

            // 创建多个轨迹点
            for (let i = 0; i < 8; i++) {
                setTimeout(() => {
                    const progress = i / 7;
                    const currentX = startX + (endX - startX) * progress;
                    const currentY = startY + (endY - startY) * progress;

                    const $trailPoint = $('<div class="flight-trail-point">✨</div>');
                    $trailPoint.css({
                        position: 'fixed',
                        left: currentX + 'px',
                        top: currentY + 'px',
                        transform: 'translate(-50%, -50%)',
                        fontSize: '16px',
                        color: '#ffd700',
                        zIndex: 9999,
                        animation: 'trailPointFade 1s ease-out forwards',
                        textShadow: '0 0 10px #ffd700',
                        pointerEvents: 'none'
                    });

                    $('body').append($trailPoint);

                    setTimeout(() => {
                        $trailPoint.remove();
                    }, 1000);
                }, i * 200);
            }
        }

        async landOnWall(energyData) {
            try {
                if (window.flightSystem && window.flightSystem.isInitialized) {
                    await window.flightSystem.landOnWall(energyData);
                } else {
                    console.warn('Flight system not available for landing');
                }
                
                // Play success sound
                this.playRitualSound('success');
                
                // Optional vibration
                if ('vibrate' in navigator) {
                    navigator.vibrate(100);
                }
            } catch (error) {
                console.error('Landing error:', error);
                // Continue anyway - landing is not critical
            }
        }

        async showSlipModal(lotData, energyData) {
            return new Promise((resolve) => {
                if (window.slipModal) {
                    // Add wish_id to energy data for modal
                    energyData.wish_id = this.currentWish.id;
                    
                    // Show the slip modal
                    window.slipModal.showModal(lotData, energyData);
                    
                    // Listen for modal close to continue pipeline
                    const checkModalClosed = () => {
                        if (!window.slipModal.isOpen) {
                            resolve();
                        } else {
                            setTimeout(checkModalClosed, 500);
                        }
                    };
                    
                    // Start checking after a short delay
                    setTimeout(checkModalClosed, 1000);
                    
                } else {
                    console.warn('Slip modal not available, showing fallback');
                    this.showFallbackModal(lotData, energyData);
                    setTimeout(resolve, 3000); // Auto-resolve after 3 seconds
                }
            });
        }

        closeWishModal() {
            const $wishModal = $('#wishModal');
            if ($wishModal.length) {
                $wishModal.addClass('hidden').removeClass('flex');
                console.log('📱 Wish modal closed');
            }
        }

        showFallbackModal(lotData, energyData) {
            // Simple fallback modal
            const message = `🎋 第${lotData.lot_no}签 - ${lotData.grade}\n\n${lotData.title}\n\n${lotData.poem}\n\n能量值: ${energyData.energy_value}\n宫位: ${energyData.palace_name}`;
            alert(message);
        }

        addToWall(energyData) {
            // Add star to wall
            const wishId = this.currentWish?.id;
            if (!wishId) {
                console.error('Cannot add to wall: no current wish ID');
                return;
            }
            
            // 立即创建星星元素，不等待服务器刷新
            this.createImmediateWishStar(wishId, energyData);
            
            this.wallStars.push({
                id: wishId,
                x: energyData.target?.x || 0.5,
                y: energyData.target?.y || 0.5,
                energy: energyData.energy_value || 50,
                palace: energyData.palace || 5,
                timestamp: Date.now()
            });
            
            // 也刷新unified sky作为备用
            if (typeof loadUnifiedSky === 'function') {
                setTimeout(() => {
                    console.log('🔄 Refreshing unified sky to show new wish:', wishId);
                    loadUnifiedSky();
                }, 2000);
            }
        }

        createImmediateWishStar(wishId, energyData) {
            const $wall = $('#starryWishWall');
            if (!$wall.length) return;

            console.log('⭐ Creating immediate star for wish:', wishId);

            // 创建星星元素
            const $star = $('<div class="star-wish new-wish-immediate"></div>');
            $star.attr('data-wish-id', wishId);
            $star.data('wish', {
                id: wishId,
                wish: '您的愿望',
                name: this.currentWish?.name || 'Anonymous',
                likes: 0,
                blessings: 0,
                views: 0
            });

            // 计算位置
            const wallWidth = $wall.width() || 800;
            const wallHeight = $wall.height() || 600;
            const targetX = (energyData.target?.x || 0.5) * wallWidth;
            const targetY = (energyData.target?.y || 0.5) * wallHeight;

            $star.css({
                position: 'absolute',
                left: targetX + 'px',
                top: targetY + 'px',
                fontSize: '24px',
                color: '#ffd700',
                textShadow: '0 0 10px #ffd700',
                zIndex: 100,
                opacity: 0,
                transform: 'scale(0)',
                transition: 'all 0.8s ease-out'
            }).text('⭐');

            // 添加点击事件
            $star.on('click', function() {
                console.log('New star clicked:', wishId);
                alert(`您的愿望 (ID: ${wishId}) 已成功上墙！\n能量值: ${energyData.energy_value}\n宫位: ${energyData.palace_name}`);
            });

            $wall.append($star);

            // 延迟显示动画
            setTimeout(() => {
                $star.css({
                    opacity: 1,
                    transform: 'scale(1.2)',
                    animation: 'newWishPulse 2s ease-in-out 3'
                });

                console.log('✨ New wish star should now be visible at:', { targetX, targetY });
            }, 500);

            // 6秒后恢复正常状态
            setTimeout(() => {
                $star.css({
                    transform: 'scale(1)',
                    animation: 'none'
                }).removeClass('new-wish-immediate');
            }, 6000);
        }

        showFinalSuccess() {
            console.log('🎊 Showing final success celebration');
            
            // Show success modal
            const $successModal = $('#successModal');
            if ($successModal.length) {
                $successModal.removeClass('hidden').addClass('flex');
                
                // Auto-close success modal after 3 seconds (shorter time)
                setTimeout(() => {
                    $successModal.addClass('hidden').removeClass('flex');
                    
                    // Scroll to wish wall to show the new star
                    this.scrollToWishWall();
                    
                }, 3000);
            } else {
                // Fallback: simple alert then scroll
                alert('🎉 愿望提交成功！您的愿望已加入全球祝福墙！');
                setTimeout(() => {
                    this.scrollToWishWall();
                }, 1000);
            }
            
            // Play success sound
            this.playRitualSound('success');
            
            // Create confetti effect
            this.createConfettiEffect();
            
            // Track completion
            const completedWishId = this.currentWish?.id;
            this.trackEvent('pipeline_completed', {
                wish_id: completedWishId,
                total_duration: Date.now() - this.pipelineStartTime
            });
            
            // Reset pipeline state (but keep wish data for highlighting)
            this.setState(STATES.IDLE);
            
            // Store wish ID for highlighting, then clear current wish after longer delay
            this.completedWishId = completedWishId;
            setTimeout(() => {
                this.currentWish = null;
                this.completedWishId = null;
            }, 10000); // Longer delay to ensure highlighting works
        }

        scrollToWishWall() {
            console.log('📜 Scrolling to wish wall');
            
            const $wishWall = $('#starryWishWall');
            if ($wishWall.length && $wishWall.offset()) {
                $('html, body').animate({
                    scrollTop: $wishWall.offset().top - 100
                }, 1000, () => {
                    console.log('✅ Scrolled to wish wall successfully');
                    
                    // Refresh the unified sky to show new wish
                    if (typeof loadUnifiedSky === 'function') {
                        setTimeout(() => {
                            loadUnifiedSky();
                            console.log('🔄 Refreshed unified sky display');
                        }, 500);
                    }
                    
                    // Highlight the new wish if possible
                    this.highlightNewWish();
                });
            } else {
                console.warn('Wish wall not found for scrolling');
            }
        }

        highlightNewWish() {
            const wishId = this.currentWish?.id || this.completedWishId;
            if (!wishId) {
                console.warn('No wish ID available for highlighting');
                return;
            }
            
            // Try to find and highlight the new wish star
            setTimeout(() => {
                const $newStar = $(`.star-wish[data-wish-id="${wishId}"]`);
                if ($newStar.length) {
                    // Add special highlight effect
                    $newStar.addClass('new-wish-highlight');
                    
                    // Create pulsing effect
                    $newStar.css({
                        'animation': 'newWishPulse 2s ease-in-out 3',
                        'transform': 'scale(1.2)',
                        'box-shadow': '0 0 20px rgba(255, 215, 0, 0.8)'
                    });
                    
                    // Remove highlight after 6 seconds
                    setTimeout(() => {
                        $newStar.removeClass('new-wish-highlight').css({
                            'animation': '',
                            'transform': '',
                            'box-shadow': ''
                        });
                    }, 6000);
                    
                    console.log('✨ Highlighted new wish star:', wishId);
                } else {
                    console.warn('Could not find star element for wish:', wishId);
                }
            }, 1000);
        }

        createConfettiEffect() {
            // Simple confetti effect
            const colors = ['#ffd700', '#ff6b6b', '#4ecdc4', '#45b7d1', '#96ceb4'];
            
            for (let i = 0; i < 50; i++) {
                setTimeout(() => {
                    const $confetti = $('<div>').css({
                        position: 'fixed',
                        left: Math.random() * window.innerWidth + 'px',
                        top: -10 + 'px',
                        width: '10px',
                        height: '10px',
                        background: colors[Math.floor(Math.random() * colors.length)],
                        borderRadius: '50%',
                        zIndex: 9999,
                        pointerEvents: 'none'
                    });
                    
                    $('body').append($confetti);
                    
                    // Animate falling
                    $confetti.animate({
                        top: window.innerHeight + 'px',
                        left: '+=' + (Math.random() * 200 - 100) + 'px'
                    }, 3000, function() {
                        $(this).remove();
                    });
                }, i * 50);
            }
        }

        loadWallStars() {
            // Load existing stars from server
        }

        extractFormData(form) {
            const $form = $(form);
            
            // Get wish text from textarea
            const wishText = $form.find('textarea[name="wish_text"], textarea[name="wish"], #wishText').val() || '';
            
            // Get optional fields
            const userName = $form.find('input[name="user_name"], input[name="name"], #userName').val() || '';
            const birthday = $form.find('input[name="birthday"]').val() || '';
            const country = $form.find('input[name="country"]').val() || '';
            
            console.log('📝 Extracted form data:', {
                wish: wishText,
                name: userName,
                birthday: birthday,
                country: country
            });
            
            // Validate required fields
            if (!wishText || wishText.trim().length < 2) {
                throw new Error('请输入您的愿望内容（至少2个字符）');
            }
            
            if (wishText.trim().length > 280) {
                throw new Error('愿望内容不能超过280个字符');
            }
            
            return {
                wish: wishText.trim(),
                name: userName.trim(),
                birthday: birthday,
                country: country
            };
        }

        validateForm(form) {
            try {
                this.extractFormData(form);
                return true;
            } catch (error) {
                console.warn('Form validation failed:', error.message);
                return false;
            }
        }

        resizeCanvas() {
            if (this.canvas && this.canvas.length) {
                const container = this.canvas.parent();
                this.canvas.attr({
                    width: container.width(),
                    height: container.height()
                });
            }
        }
    }

    // Initialize pipeline when document is ready
    $(document).ready(function() {
        window.wishPipeline = new WishPipeline();
        console.log('🎯 Wish Pipeline ready');
    });

})(jQuery);
