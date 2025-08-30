/**
 * Flight and Landing System
 * 飞行和着陆系统：贝塞尔曲线路径 → 宫位节点脉冲
 */

(function($) {
    'use strict';

    class FlightSystem {
        constructor() {
            this.activeFlights = new Map();
            this.palaceNodes = new Map();
            this.canvas = null;
            this.ctx = null;
            this.animationFrame = null;
            
            this.init();
        }

        init() {
            this.setupCanvas();
            this.createPalaceNodes();
            this.startRenderLoop();
            
            console.log('🚀 Flight System initialized');
        }

        setupCanvas() {
            const $wallContainer = $('#starryWishWall');
            if (!$wallContainer.length) return;

            // Get container dimensions with fallbacks
            const containerWidth = $wallContainer.width() || 800;
            const containerHeight = $wallContainer.height() || 600;

            // Create flight canvas overlay
            this.canvas = $('<canvas>').attr({
                id: 'flightCanvas',
                width: containerWidth,
                height: containerHeight
            }).css({
                position: 'absolute',
                top: 0,
                left: 0,
                'pointer-events': 'none',
                'z-index': 1000, // 增加z-index确保可见
                width: containerWidth + 'px',
                height: containerHeight + 'px'
            });

            $wallContainer.css('position', 'relative').append(this.canvas);
            this.ctx = this.canvas[0].getContext('2d');

            // Ensure canvas has correct dimensions
            this.canvas[0].width = containerWidth;
            this.canvas[0].height = containerHeight;

            console.log('Flight canvas initialized:', {
                width: this.canvas[0].width,
                height: this.canvas[0].height
            });

            // Handle resize
            $(window).on('resize', () => this.resizeCanvas());
        }

        createPalaceNodes() {
            const $wallContainer = $('#starryWishWall');
            if (!$wallContainer.length) return;

            const containerWidth = $wallContainer.width();
            const containerHeight = $wallContainer.height();

            // Nine Palace positions (Luoshu square layout)
            const palacePositions = {
                1: { x: 0.2, y: 0.8, name: '坎宫', nameEn: 'Kan Palace' },
                2: { x: 0.5, y: 0.8, name: '坤宫', nameEn: 'Kun Palace' },
                3: { x: 0.8, y: 0.8, name: '震宫', nameEn: 'Zhen Palace' },
                4: { x: 0.2, y: 0.5, name: '巽宫', nameEn: 'Xun Palace' },
                5: { x: 0.5, y: 0.5, name: '中宫', nameEn: 'Center Palace' },
                6: { x: 0.8, y: 0.5, name: '乾宫', nameEn: 'Qian Palace' },
                7: { x: 0.2, y: 0.2, name: '兑宫', nameEn: 'Dui Palace' },
                8: { x: 0.5, y: 0.2, name: '艮宫', nameEn: 'Gen Palace' },
                9: { x: 0.8, y: 0.2, name: '离宫', nameEn: 'Li Palace' }
            };

            // Create visual palace nodes
            Object.keys(palacePositions).forEach(palaceId => {
                const palace = palacePositions[palaceId];
                const x = palace.x * containerWidth;
                const y = palace.y * containerHeight;

                // Create palace node element
                const $node = $('<div>').addClass('palace-node').attr({
                    'data-palace': palaceId,
                    'data-palace-name': palace.name,
                    'data-palace-name-en': palace.nameEn
                }).css({
                    position: 'absolute',
                    left: x - 20,
                    top: y - 20,
                    width: '40px',
                    height: '40px',
                    'border-radius': '50%',
                    background: 'radial-gradient(circle, rgba(255, 215, 0, 0.3) 0%, rgba(255, 215, 0, 0.1) 70%, transparent 100%)',
                    border: '2px solid rgba(255, 215, 0, 0.5)',
                    'box-shadow': '0 0 10px rgba(255, 215, 0, 0.3)',
                    'z-index': 5,
                    'pointer-events': 'none',
                    transform: 'scale(0.8)',
                    opacity: 0.6
                });

                // Add palace label
                const $label = $('<div>').addClass('palace-label').css({
                    position: 'absolute',
                    top: '45px',
                    left: '50%',
                    transform: 'translateX(-50%)',
                    'font-size': '12px',
                    color: '#ffd700',
                    'text-shadow': '0 0 5px rgba(255, 215, 0, 0.5)',
                    'white-space': 'nowrap',
                    'pointer-events': 'none'
                }).text(palace.name);

                $node.append($label);
                $wallContainer.append($node);

                // Store node reference
                this.palaceNodes.set(parseInt(palaceId), {
                    element: $node,
                    x: x,
                    y: y,
                    palace: palace,
                    isActive: false,
                    pulseAnimation: null
                });
            });
        }

        /**
         * Start flight animation from ritual position to target palace
         */
        async flyToWall(energyData) {
            const flightId = `flight_${Date.now()}_${Math.random()}`;
            const startTime = performance.now();

            // Flight configuration
            const config = {
                duration: this.calculateFlightDuration(energyData.energy_value),
                startPos: this.getRitualEndPosition(),
                endPos: this.getPalacePosition(energyData.palace, energyData.target),
                palace: energyData.palace,
                energy: energyData.energy_value,
                bezierCurve: [0.25, 0.46, 0.45, 0.94] // Smooth easing
            };

            // Create flight object
            const flight = {
                id: flightId,
                config: config,
                startTime: startTime,
                progress: 0,
                isComplete: false,
                orb: this.createFlightOrb(config.startPos, energyData.energy_value)
            };

            this.activeFlights.set(flightId, flight);

            // Return promise that resolves when flight completes
            return new Promise((resolve) => {
                flight.onComplete = resolve;
            });
        }

        /**
         * Handle landing at palace node
         */
        async landOnWall(energyData) {
            const palace = energyData.palace;
            const node = this.palaceNodes.get(palace);

            if (!node) {
                console.warn(`Palace node ${palace} not found`);
                return;
            }

            // Trigger landing effects
            await Promise.all([
                this.animateNodePulse(node),
                this.animateNodeShimmer(node),
                this.createLandingParticles(node),
                this.playLandingSound()
            ]);

            // Mark node as active
            node.isActive = true;
            this.updateNodeAppearance(node, energyData.energy_value);
        }

        // Animation Methods

        createFlightOrb(startPos, energy) {
            const size = this.calculateOrbSize(energy);
            const glow = this.calculateOrbGlow(energy);

            return {
                x: startPos.x,
                y: startPos.y,
                size: size,
                glow: glow,
                opacity: 1,
                trail: []
            };
        }

        updateFlight(flight, currentTime) {
            const elapsed = currentTime - flight.startTime;
            const rawProgress = elapsed / flight.config.duration;
            
            // Apply bezier easing
            flight.progress = this.applyBezierEasing(rawProgress, flight.config.bezierCurve);

            if (flight.progress >= 1) {
                flight.progress = 1;
                flight.isComplete = true;
            }

            // Calculate current position using bezier curve
            const currentPos = this.calculateBezierPosition(
                flight.config.startPos,
                flight.config.endPos,
                flight.progress
            );

            // Validate and update orb position
            if (this.isValidNumber(currentPos.x) && this.isValidNumber(currentPos.y)) {
                flight.orb.x = currentPos.x;
                flight.orb.y = currentPos.y;

                // Add to trail
                flight.orb.trail.push({ 
                    x: currentPos.x, 
                    y: currentPos.y, 
                    opacity: 1 
                });
                if (flight.orb.trail.length > 10) {
                    flight.orb.trail.shift();
                }

                // Fade trail
                flight.orb.trail.forEach((point, index) => {
                    point.opacity = Math.max(0, Math.min(1, (index + 1) / flight.orb.trail.length * 0.5));
                });
            } else {
                console.warn('Invalid position calculated for flight orb:', currentPos);
            }

            return flight.isComplete;
        }

        renderFlight(flight) {
            const orb = flight.orb;

            // Validate orb properties to prevent Canvas errors
            if (!this.isValidNumber(orb.x) || !this.isValidNumber(orb.y) || 
                !this.isValidNumber(orb.size) || !this.isValidNumber(orb.glow) ||
                !this.isValidNumber(orb.opacity)) {
                console.warn('Invalid orb properties detected, skipping render:', orb);
                return;
            }

            // Draw trail
            orb.trail.forEach((point, index) => {
                if (index === 0) return;
                
                const prevPoint = orb.trail[index - 1];
                
                // Validate trail points
                if (!this.isValidNumber(point.x) || !this.isValidNumber(point.y) ||
                    !this.isValidNumber(prevPoint.x) || !this.isValidNumber(prevPoint.y) ||
                    !this.isValidNumber(point.opacity)) {
                    return;
                }
                
                this.ctx.save();
                this.ctx.globalAlpha = Math.max(0, Math.min(1, point.opacity));
                this.ctx.strokeStyle = '#ffd700';
                this.ctx.lineWidth = 2;
                this.ctx.beginPath();
                this.ctx.moveTo(prevPoint.x, prevPoint.y);
                this.ctx.lineTo(point.x, point.y);
                this.ctx.stroke();
                this.ctx.restore();
            });

            // Draw orb
            this.ctx.save();
            this.ctx.globalAlpha = Math.max(0, Math.min(1, orb.opacity)); // Clamp opacity

            // Outer glow - ensure positive radius
            const outerRadius = Math.max(1, orb.size + orb.glow);
            const gradient = this.ctx.createRadialGradient(
                orb.x, orb.y, 0,
                orb.x, orb.y, outerRadius
            );
            gradient.addColorStop(0, 'rgba(255, 215, 0, 0.8)');
            gradient.addColorStop(0.5, 'rgba(255, 215, 0, 0.4)');
            gradient.addColorStop(1, 'rgba(255, 215, 0, 0)');

            this.ctx.fillStyle = gradient;
            this.ctx.beginPath();
            this.ctx.arc(orb.x, orb.y, outerRadius, 0, Math.PI * 2);
            this.ctx.fill();

            // Inner orb - ensure positive radius
            const innerRadius = Math.max(1, orb.size);
            const orbGradient = this.ctx.createRadialGradient(
                orb.x - innerRadius * 0.3, orb.y - innerRadius * 0.3, 0,
                orb.x, orb.y, innerRadius
            );
            orbGradient.addColorStop(0, '#ffffff');
            orbGradient.addColorStop(0.3, '#ffd700');
            orbGradient.addColorStop(1, '#ffed4e');

            this.ctx.fillStyle = orbGradient;
            this.ctx.beginPath();
            this.ctx.arc(orb.x, orb.y, innerRadius, 0, Math.PI * 2);
            this.ctx.fill();

            this.ctx.restore();
        }

        async animateNodePulse(node) {
            const $element = node.element;
            
            return new Promise((resolve) => {
                $element.animate({
                    transform: 'scale(1.2)',
                    opacity: 1
                }, 250, 'easeOutQuad')
                .animate({
                    transform: 'scale(1)',
                    opacity: 0.8
                }, 250, 'easeInQuad', resolve);
            });
        }

        async animateNodeShimmer(node) {
            const $element = node.element;
            
            return new Promise((resolve) => {
                // Create shimmer effect
                const shimmerKeyframes = [
                    { 'box-shadow': '0 0 10px rgba(255, 215, 0, 0.3)' },
                    { 'box-shadow': '0 0 30px rgba(255, 215, 0, 0.8), 0 0 60px rgba(255, 215, 0, 0.4)' },
                    { 'box-shadow': '0 0 10px rgba(255, 215, 0, 0.3)' }
                ];

                $element[0].animate(shimmerKeyframes, {
                    duration: 300,
                    easing: 'ease-in-out'
                }).onfinish = resolve;
            });
        }

        async createLandingParticles(node) {
            const particleCount = 8;
            const particles = [];

            for (let i = 0; i < particleCount; i++) {
                const angle = (i / particleCount) * Math.PI * 2;
                const distance = 30 + Math.random() * 20;
                
                const $particle = $('<div>').css({
                    position: 'absolute',
                    left: node.x,
                    top: node.y,
                    width: '4px',
                    height: '4px',
                    background: '#ffd700',
                    'border-radius': '50%',
                    'box-shadow': '0 0 6px #ffd700',
                    'pointer-events': 'none',
                    'z-index': 15
                });

                $('#starryWishWall').append($particle);
                particles.push($particle);

                // Animate particle
                const endX = node.x + Math.cos(angle) * distance;
                const endY = node.y + Math.sin(angle) * distance;

                $particle.animate({
                    left: endX,
                    top: endY,
                    opacity: 0
                }, 600, 'easeOutQuad', function() {
                    $(this).remove();
                });
            }
        }

        playLandingSound() {
            // Integration with existing sound system
            if (typeof playTone === 'function') {
                playTone(852, 0.2, 150); // Intuition frequency, short ding
            }
        }

        // Utility Methods

        calculateFlightDuration(energy) {
            // Higher energy = faster flight
            const baseDuration = 1200; // 1.2 seconds
            const energyFactor = (100 - energy) / 100; // 0-1, lower energy = slower
            return baseDuration + (energyFactor * 600); // 1.2s - 1.8s range
        }

        calculateOrbSize(energy) {
            // Size based on energy: 8-24px
            return 8 + (energy / 100) * 16;
        }

        calculateOrbGlow(energy) {
            // Glow based on energy: 5-20px
            return 5 + (energy / 100) * 15;
        }

        createFlightOrb(startPos, energy) {
            // Ensure all values are valid numbers with defaults
            const safeEnergy = this.isValidNumber(energy) ? Math.max(0, Math.min(100, energy)) : 50;
            const canvasWidth = this.canvas && this.canvas.width ? this.canvas.width : 800;
            const canvasHeight = this.canvas && this.canvas.height ? this.canvas.height : 600;
            
            const safeX = this.isValidNumber(startPos?.x) ? startPos.x : canvasWidth / 2;
            const safeY = this.isValidNumber(startPos?.y) ? startPos.y : canvasHeight / 2;
            
            return {
                x: safeX,
                y: safeY,
                size: this.calculateOrbSize(safeEnergy),
                glow: this.calculateOrbGlow(safeEnergy),
                opacity: 1.0,
                trail: [{
                    x: safeX,
                    y: safeY,
                    opacity: 1.0
                }]
            };
        }

        getRitualEndPosition() {
            // Position where ritual orb ends (center-top of screen)
            let canvasWidth = 800;
            let canvasHeight = 600;
            
            try {
                if (this.canvas && this.canvas[0]) {
                    canvasWidth = this.canvas[0].width || this.canvas.width() || 800;
                    canvasHeight = this.canvas[0].height || this.canvas.height() || 600;
                }
            } catch (e) {
                console.warn('Error getting canvas dimensions, using defaults:', e);
            }
            
            const x = canvasWidth / 2;
            const y = canvasHeight * 0.1;
            
            // Validate result
            if (!this.isValidNumber(x) || !this.isValidNumber(y)) {
                console.warn('Invalid ritual end position calculated, using fallback');
                return { x: 400, y: 60 }; // Safe fallback
            }
            
            return { x, y };
        }

        getPalacePosition(palace, target) {
            const node = this.palaceNodes.get(palace);
            let canvasWidth = 800;
            let canvasHeight = 600;
            
            try {
                if (this.canvas && this.canvas[0]) {
                    canvasWidth = this.canvas[0].width || this.canvas.width() || 800;
                    canvasHeight = this.canvas[0].height || this.canvas.height() || 600;
                }
            } catch (e) {
                console.warn('Error getting canvas dimensions in getPalacePosition:', e);
            }
            
            if (!node) {
                console.warn(`Palace node ${palace} not found, using center position`);
                return { x: canvasWidth / 2, y: canvasHeight / 2 };
            }

            // Validate target coordinates
            const safeTarget = {
                x: this.isValidNumber(target?.x) ? Math.max(0, Math.min(1, target.x)) : 0.5,
                y: this.isValidNumber(target?.y) ? Math.max(0, Math.min(1, target.y)) : 0.5
            };

            // Add slight randomness based on target coordinates
            const offsetX = (safeTarget.x - 0.5) * 40; // ±20px variation
            const offsetY = (safeTarget.y - 0.5) * 40;

            // Validate node position
            const nodeX = this.isValidNumber(node.x) ? node.x : canvasWidth / 2;
            const nodeY = this.isValidNumber(node.y) ? node.y : canvasHeight / 2;

            const finalX = nodeX + offsetX;
            const finalY = nodeY + offsetY;

            // Final validation
            if (!this.isValidNumber(finalX) || !this.isValidNumber(finalY)) {
                console.warn('Invalid palace position calculated, using fallback');
                return { x: canvasWidth / 2, y: canvasHeight / 2 };
            }

            return { x: finalX, y: finalY };
        }

        calculateBezierPosition(start, end, progress) {
            // Validate input parameters
            if (!this.isValidNumber(start?.x) || !this.isValidNumber(start?.y) ||
                !this.isValidNumber(end?.x) || !this.isValidNumber(end?.y) ||
                !this.isValidNumber(progress)) {
                console.warn('Invalid parameters for bezier calculation:', { start, end, progress });
                // Return safe fallback position
                const canvasWidth = this.canvas && this.canvas.width ? this.canvas.width : 800;
                const canvasHeight = this.canvas && this.canvas.height ? this.canvas.height : 600;
                return {
                    x: canvasWidth / 2,
                    y: canvasHeight / 2
                };
            }

            // Clamp progress to valid range
            const safeProgress = Math.max(0, Math.min(1, progress));

            // Create smooth bezier curve path
            const controlPoint1 = {
                x: start.x + (end.x - start.x) * 0.3,
                y: start.y - 100 // Arc upward
            };
            const controlPoint2 = {
                x: start.x + (end.x - start.x) * 0.7,
                y: end.y - 50 // Gentle descent
            };

            return this.bezierPoint(start, controlPoint1, controlPoint2, end, safeProgress);
        }

        bezierPoint(p0, p1, p2, p3, t) {
            // Validate all points and parameter
            if (!this.isValidNumber(p0?.x) || !this.isValidNumber(p0?.y) ||
                !this.isValidNumber(p1?.x) || !this.isValidNumber(p1?.y) ||
                !this.isValidNumber(p2?.x) || !this.isValidNumber(p2?.y) ||
                !this.isValidNumber(p3?.x) || !this.isValidNumber(p3?.y) ||
                !this.isValidNumber(t)) {
                console.warn('Invalid bezier point parameters:', { p0, p1, p2, p3, t });
                // Return safe fallback (start point or center)
                const canvasWidth = this.canvas && this.canvas.width ? this.canvas.width : 800;
                const canvasHeight = this.canvas && this.canvas.height ? this.canvas.height : 600;
                return {
                    x: this.isValidNumber(p0?.x) ? p0.x : canvasWidth / 2,
                    y: this.isValidNumber(p0?.y) ? p0.y : canvasHeight / 2
                };
            }

            const u = 1 - t;
            const tt = t * t;
            const uu = u * u;
            const uuu = uu * u;
            const ttt = tt * t;

            const x = uuu * p0.x + 3 * uu * t * p1.x + 3 * u * tt * p2.x + ttt * p3.x;
            const y = uuu * p0.y + 3 * uu * t * p1.y + 3 * u * tt * p2.y + ttt * p3.y;

            // Validate result
            if (!this.isValidNumber(x) || !this.isValidNumber(y)) {
                console.warn('Bezier calculation produced invalid result:', { x, y });
                return {
                    x: this.isValidNumber(p0.x) ? p0.x : (this.canvas?.width || 800) / 2,
                    y: this.isValidNumber(p0.y) ? p0.y : (this.canvas?.height || 600) / 2
                };
            }

            return { x, y };
        }

        applyBezierEasing(t, curve) {
            // Apply cubic bezier easing curve
            const [x1, y1, x2, y2] = curve;
            
            // Simplified bezier easing (for more accuracy, use proper bezier solver)
            if (t <= 0) return 0;
            if (t >= 1) return 1;
            
            return t * t * (3 - 2 * t); // Smooth step approximation
        }

        updateNodeAppearance(node, energy) {
            const $element = node.element;
            
            // Update appearance based on energy level
            let scale, glow, opacity;
            
            if (energy >= 80) {
                scale = 1.2;
                glow = '0 0 20px rgba(255, 215, 0, 0.8), 0 0 40px rgba(255, 215, 0, 0.4)';
                opacity = 1;
            } else if (energy >= 60) {
                scale = 1.1;
                glow = '0 0 15px rgba(255, 215, 0, 0.6)';
                opacity = 0.9;
            } else if (energy >= 40) {
                scale = 1;
                glow = '0 0 10px rgba(255, 215, 0, 0.4)';
                opacity = 0.8;
            } else {
                scale = 0.9;
                glow = '0 0 5px rgba(255, 215, 0, 0.3)';
                opacity = 0.7;
            }

            $element.css({
                transform: `scale(${scale})`,
                'box-shadow': glow,
                opacity: opacity
            });
        }

        // Render Loop

        startRenderLoop() {
            const render = (currentTime) => {
                this.clearCanvas();
                
                // Update and render all active flights
                const completedFlights = [];
                
                this.activeFlights.forEach((flight, flightId) => {
                    const isComplete = this.updateFlight(flight, currentTime);
                    
                    if (isComplete) {
                        completedFlights.push(flightId);
                        if (flight.onComplete) {
                            flight.onComplete();
                        }
                    } else {
                        this.renderFlight(flight);
                    }
                });

                // Remove completed flights
                completedFlights.forEach(flightId => {
                    this.activeFlights.delete(flightId);
                });

                this.animationFrame = requestAnimationFrame(render);
            };

            this.animationFrame = requestAnimationFrame(render);
        }

        clearCanvas() {
            if (this.ctx) {
                this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
            }
        }

        resizeCanvas() {
            if (this.canvas && this.canvas.length) {
                const container = this.canvas.parent();
                const newWidth = container.width() || 800;
                const newHeight = container.height() || 600;
                
                this.canvas.attr({
                    width: newWidth,
                    height: newHeight
                }).css({
                    width: newWidth + 'px',
                    height: newHeight + 'px'
                });

                // Update canvas element dimensions
                this.canvas[0].width = newWidth;
                this.canvas[0].height = newHeight;

                console.log('Canvas resized:', { width: newWidth, height: newHeight });

                // Recreate palace nodes with new positions
                this.palaceNodes.clear();
                $('.palace-node').remove();
                this.createPalaceNodes();
            }
        }

        // Public API

        destroy() {
            if (this.animationFrame) {
                cancelAnimationFrame(this.animationFrame);
            }
            
            this.activeFlights.clear();
            this.palaceNodes.clear();
            
            if (this.canvas) {
                this.canvas.remove();
            }
            
            $('.palace-node').remove();
        }

        // Helper method to validate numbers for Canvas operations
        isValidNumber(value) {
            return typeof value === 'number' && isFinite(value) && !isNaN(value);
        }
    }

    // Initialize flight system when document is ready
    $(document).ready(function() {
        window.flightSystem = new FlightSystem();
        console.log('🚀 Flight System ready');
    });

})(jQuery);
