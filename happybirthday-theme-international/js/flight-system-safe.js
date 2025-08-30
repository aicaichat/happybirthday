/**
 * Safe Flight System - 完全重写，防止NaN错误
 * 彻底修复所有数值计算问题
 */

(function($) {
    'use strict';

    class SafeFlightSystem {
        constructor() {
            this.activeFlights = new Map();
            this.palaceNodes = new Map();
            this.canvas = null;
            this.ctx = null;
            this.animationFrame = null;
            this.isInitialized = false;
            this.initRetryCount = 0;
            this.maxInitRetries = 5;
            
            // Safe defaults
            this.defaultWidth = 800;
            this.defaultHeight = 600;
            
            console.log('🚀 SafeFlightSystem constructor called');
            this.safeInit();
        }

        safeInit() {
            try {
                // Wait for DOM to be ready
                if (document.readyState === 'loading') {
                    $(document).ready(() => this.attemptInit());
                } else {
                    this.attemptInit();
                }
            } catch (error) {
                console.error('SafeFlightSystem init error:', error);
                this.fallbackInit();
            }
        }

        attemptInit() {
            const $wallContainer = $('#starryWishWall');
            
            if (!$wallContainer.length) {
                this.initRetryCount++;
                if (this.initRetryCount < this.maxInitRetries) {
                    console.log(`Wall container not found, retry ${this.initRetryCount}/${this.maxInitRetries}`);
                    setTimeout(() => this.attemptInit(), 500);
                    return;
                }
                console.warn('Wall container not found after retries, using fallback');
                this.fallbackInit();
                return;
            }

            try {
                this.setupCanvas($wallContainer);
                this.createPalaceNodes();
                this.startRenderLoop();
                this.isInitialized = true;
                console.log('🚀 SafeFlightSystem initialized successfully');
            } catch (error) {
                console.error('SafeFlightSystem setup error:', error);
                this.fallbackInit();
            }
        }

        fallbackInit() {
            // Minimal fallback initialization
            this.isInitialized = false;
            console.log('🚀 SafeFlightSystem fallback mode active');
        }

        setupCanvas($wallContainer) {
            if (!$wallContainer || !$wallContainer.length) {
                throw new Error('Wall container not available');
            }

            // Get safe dimensions
            const containerWidth = this.safeNumber($wallContainer.width(), this.defaultWidth);
            const containerHeight = this.safeNumber($wallContainer.height(), this.defaultHeight);

            console.log('Setting up canvas with dimensions:', { containerWidth, containerHeight });

            // Create canvas element
            this.canvas = $('<canvas>').attr({
                id: 'safeFlightCanvas',
                width: containerWidth,
                height: containerHeight
            }).css({
                position: 'absolute',
                top: 0,
                left: 0,
                'pointer-events': 'none',
                'z-index': 10,
                width: containerWidth + 'px',
                height: containerHeight + 'px'
            });

            // Ensure container is positioned
            if ($wallContainer.css('position') === 'static') {
                $wallContainer.css('position', 'relative');
            }

            $wallContainer.append(this.canvas);

            // Get context safely
            try {
                this.ctx = this.canvas[0].getContext('2d');
                if (!this.ctx) {
                    throw new Error('Could not get canvas context');
                }
            } catch (error) {
                console.error('Canvas context error:', error);
                throw error;
            }

            // Set canvas dimensions explicitly
            this.canvas[0].width = containerWidth;
            this.canvas[0].height = containerHeight;

            console.log('Canvas setup complete:', {
                width: this.canvas[0].width,
                height: this.canvas[0].height,
                hasContext: !!this.ctx
            });
        }

        createPalaceNodes() {
            if (!this.canvas) {
                console.warn('Canvas not available, skipping palace nodes');
                return;
            }

            const canvasWidth = this.safeNumber(this.canvas[0].width, this.defaultWidth);
            const canvasHeight = this.safeNumber(this.canvas[0].height, this.defaultHeight);

            // Nine Palace positions (3x3 grid)
            const palaces = [
                { id: 1, name: '乾宫', row: 0, col: 2 },
                { id: 2, name: '坤宫', row: 2, col: 0 },
                { id: 3, name: '震宫', row: 1, col: 0 },
                { id: 4, name: '巽宫', row: 1, col: 2 },
                { id: 5, name: '中宫', row: 1, col: 1 },
                { id: 6, name: '乾宫', row: 0, col: 1 },
                { id: 7, name: '兑宫', row: 0, col: 0 },
                { id: 8, name: '艮宫', row: 2, col: 2 },
                { id: 9, name: '离宫', row: 2, col: 1 }
            ];

            const gridWidth = canvasWidth / 3;
            const gridHeight = canvasHeight / 3;

            palaces.forEach(palace => {
                const x = this.safeNumber(palace.col * gridWidth + gridWidth / 2, canvasWidth / 2);
                const y = this.safeNumber(palace.row * gridHeight + gridHeight / 2, canvasHeight / 2);

                this.palaceNodes.set(palace.id, {
                    id: palace.id,
                    name: palace.name,
                    x: x,
                    y: y,
                    isActive: false
                });
            });

            console.log('Palace nodes created:', this.palaceNodes.size);
        }

        // Main API Methods

        async flyToWall(energyData) {
            if (!this.isInitialized) {
                console.warn('Flight system not initialized, using fallback');
                return this.fallbackFlight();
            }

            try {
                const flightId = `flight_${Date.now()}_${Math.random()}`;
                const startTime = performance.now();

                // Get safe positions
                const startPos = this.getSafeRitualEndPosition();
                const endPos = this.getSafePalacePosition(energyData.palace, energyData.target);
                const energy = this.safeNumber(energyData.energy_value, 50);

                console.log('Starting flight:', { flightId, startPos, endPos, energy });

                // Create flight object with safe values
                const flight = {
                    id: flightId,
                    startTime: startTime,
                    duration: this.calculateSafeFlightDuration(energy),
                    startPos: startPos,
                    endPos: endPos,
                    energy: energy,
                    progress: 0,
                    isComplete: false,
                    orb: this.createSafeOrb(startPos, energy)
                };

                this.activeFlights.set(flightId, flight);

                // Return promise that resolves when flight completes
                return new Promise((resolve) => {
                    flight.onComplete = resolve;
                    
                    // Safety timeout
                    setTimeout(() => {
                        if (!flight.isComplete) {
                            console.warn('Flight timeout, force completing');
                            flight.isComplete = true;
                            this.activeFlights.delete(flightId);
                            resolve();
                        }
                    }, flight.duration + 1000);
                });

            } catch (error) {
                console.error('Flight error:', error);
                return this.fallbackFlight();
            }
        }

        async landOnWall(energyData) {
            if (!this.isInitialized) {
                console.warn('Flight system not initialized for landing');
                return;
            }

            try {
                const palace = this.safeNumber(energyData.palace, 5);
                const node = this.palaceNodes.get(palace);

                if (node) {
                    node.isActive = true;
                    console.log('Landing complete at palace:', palace);
                }
            } catch (error) {
                console.error('Landing error:', error);
            }
        }

        // Safe calculation methods

        getSafeRitualEndPosition() {
            const width = this.canvas ? this.safeNumber(this.canvas[0].width, this.defaultWidth) : this.defaultWidth;
            const height = this.canvas ? this.safeNumber(this.canvas[0].height, this.defaultHeight) : this.defaultHeight;

            return {
                x: width / 2,
                y: height * 0.1
            };
        }

        getSafePalacePosition(palace, target) {
            const palaceId = this.safeNumber(palace, 5);
            const node = this.palaceNodes.get(palaceId);

            if (!node) {
                console.warn(`Palace ${palaceId} not found, using center`);
                const width = this.canvas ? this.safeNumber(this.canvas[0].width, this.defaultWidth) : this.defaultWidth;
                const height = this.canvas ? this.safeNumber(this.canvas[0].height, this.defaultHeight) : this.defaultHeight;
                return { x: width / 2, y: height / 2 };
            }

            // Add safe offset based on target
            const targetX = this.safeNumber(target?.x, 0.5);
            const targetY = this.safeNumber(target?.y, 0.5);
            
            const offsetX = (targetX - 0.5) * 40; // ±20px variation
            const offsetY = (targetY - 0.5) * 40;

            return {
                x: this.safeNumber(node.x + offsetX, node.x),
                y: this.safeNumber(node.y + offsetY, node.y)
            };
        }

        createSafeOrb(startPos, energy) {
            const safeEnergy = this.safeNumber(energy, 50);
            const size = 8 + (safeEnergy / 100) * 16; // 8-24px
            const glow = 5 + (safeEnergy / 100) * 15; // 5-20px

            return {
                x: this.safeNumber(startPos.x, this.defaultWidth / 2),
                y: this.safeNumber(startPos.y, this.defaultHeight / 2),
                size: this.safeNumber(size, 16),
                glow: this.safeNumber(glow, 10),
                opacity: 1.0,
                trail: []
            };
        }

        calculateSafeFlightDuration(energy) {
            const safeEnergy = this.safeNumber(energy, 50);
            const baseDuration = 1200;
            const energyFactor = (100 - safeEnergy) / 100;
            return this.safeNumber(baseDuration + (energyFactor * 600), baseDuration);
        }

        // Animation and rendering

        startRenderLoop() {
            if (!this.ctx) {
                console.warn('No canvas context, skipping render loop');
                return;
            }

            const render = () => {
                try {
                    this.clearCanvas();
                    this.updateAndRenderFlights();
                    this.animationFrame = requestAnimationFrame(render);
                } catch (error) {
                    console.error('Render loop error:', error);
                    // Continue rendering despite errors
                    this.animationFrame = requestAnimationFrame(render);
                }
            };

            this.animationFrame = requestAnimationFrame(render);
        }

        updateAndRenderFlights() {
            const currentTime = performance.now();
            const completedFlights = [];

            this.activeFlights.forEach((flight, flightId) => {
                try {
                    const elapsed = currentTime - flight.startTime;
                    flight.progress = Math.min(1, elapsed / flight.duration);

                    if (flight.progress >= 1) {
                        flight.isComplete = true;
                        completedFlights.push(flightId);
                        if (flight.onComplete) {
                            flight.onComplete();
                        }
                    } else {
                        this.updateFlightPosition(flight);
                        this.renderFlight(flight);
                    }
                } catch (error) {
                    console.error('Flight update error:', error);
                    // Remove problematic flight
                    completedFlights.push(flightId);
                }
            });

            // Clean up completed flights
            completedFlights.forEach(flightId => {
                this.activeFlights.delete(flightId);
            });
        }

        updateFlightPosition(flight) {
            try {
                // Simple linear interpolation (safer than bezier)
                const progress = this.safeNumber(flight.progress, 0);
                const startX = this.safeNumber(flight.startPos.x, this.defaultWidth / 2);
                const startY = this.safeNumber(flight.startPos.y, this.defaultHeight / 2);
                const endX = this.safeNumber(flight.endPos.x, this.defaultWidth / 2);
                const endY = this.safeNumber(flight.endPos.y, this.defaultHeight / 2);

                // Calculate current position
                const currentX = startX + (endX - startX) * progress;
                const currentY = startY + (endY - startY) * progress;

                // Validate and update orb position
                flight.orb.x = this.safeNumber(currentX, startX);
                flight.orb.y = this.safeNumber(currentY, startY);

                // Add to trail
                flight.orb.trail.push({
                    x: flight.orb.x,
                    y: flight.orb.y,
                    opacity: 1.0
                });

                // Limit trail length
                if (flight.orb.trail.length > 10) {
                    flight.orb.trail.shift();
                }

                // Update trail opacity
                flight.orb.trail.forEach((point, index) => {
                    point.opacity = this.safeNumber((index + 1) / flight.orb.trail.length * 0.5, 0.1);
                });

            } catch (error) {
                console.error('Position update error:', error);
            }
        }

        renderFlight(flight) {
            if (!this.ctx || !flight.orb) return;

            try {
                const orb = flight.orb;
                const x = this.safeNumber(orb.x, this.defaultWidth / 2);
                const y = this.safeNumber(orb.y, this.defaultHeight / 2);
                const size = this.safeNumber(orb.size, 16);
                const glow = this.safeNumber(orb.glow, 10);
                const opacity = this.safeNumber(orb.opacity, 1);

                // Render trail
                if (orb.trail && orb.trail.length > 1) {
                    this.ctx.strokeStyle = `rgba(255, 215, 0, ${opacity * 0.3})`;
                    this.ctx.lineWidth = 2;
                    this.ctx.beginPath();
                    
                    orb.trail.forEach((point, index) => {
                        const trailX = this.safeNumber(point.x, x);
                        const trailY = this.safeNumber(point.y, y);
                        
                        if (index === 0) {
                            this.ctx.moveTo(trailX, trailY);
                        } else {
                            this.ctx.lineTo(trailX, trailY);
                        }
                    });
                    
                    this.ctx.stroke();
                }

                // Render orb
                const radius = Math.max(1, size / 2);
                
                // Glow effect
                const gradient = this.ctx.createRadialGradient(x, y, 0, x, y, radius + glow);
                gradient.addColorStop(0, `rgba(255, 215, 0, ${opacity})`);
                gradient.addColorStop(0.7, `rgba(255, 215, 0, ${opacity * 0.5})`);
                gradient.addColorStop(1, `rgba(255, 215, 0, 0)`);

                this.ctx.fillStyle = gradient;
                this.ctx.beginPath();
                this.ctx.arc(x, y, radius + glow, 0, Math.PI * 2);
                this.ctx.fill();

                // Core orb
                this.ctx.fillStyle = `rgba(255, 215, 0, ${opacity})`;
                this.ctx.beginPath();
                this.ctx.arc(x, y, radius, 0, Math.PI * 2);
                this.ctx.fill();

            } catch (error) {
                console.error('Render error:', error);
            }
        }

        clearCanvas() {
            if (this.ctx && this.canvas) {
                const width = this.safeNumber(this.canvas[0].width, this.defaultWidth);
                const height = this.safeNumber(this.canvas[0].height, this.defaultHeight);
                this.ctx.clearRect(0, 0, width, height);
            }
        }

        // Fallback methods

        async fallbackFlight() {
            console.log('Using fallback flight animation');
            return new Promise(resolve => {
                setTimeout(resolve, 1200); // Simple delay
            });
        }

        // Utility methods

        safeNumber(value, fallback = 0) {
            if (typeof value === 'number' && isFinite(value) && !isNaN(value)) {
                return value;
            }
            return fallback;
        }

        // Cleanup

        destroy() {
            if (this.animationFrame) {
                cancelAnimationFrame(this.animationFrame);
            }
            
            this.activeFlights.clear();
            this.palaceNodes.clear();
            
            if (this.canvas) {
                this.canvas.remove();
            }
            
            this.isInitialized = false;
            console.log('SafeFlightSystem destroyed');
        }
    }

    // Initialize when document is ready
    $(document).ready(function() {
        // Replace existing flight system
        if (window.flightSystem) {
            try {
                window.flightSystem.destroy();
            } catch (e) {
                console.warn('Error destroying old flight system:', e);
            }
        }
        
        window.flightSystem = new SafeFlightSystem();
        console.log('🚀 SafeFlightSystem ready');
    });

})(jQuery);
