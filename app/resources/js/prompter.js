const STORAGE_KEY = 'creatoros-prompter';

const DEFAULTS = {
    speed: 4,
    fontSize: 48,
    width: 70,
    mirror: false,
    countdown: true,
};

const LIMITS = {
    speed: [1, 12],
    fontSize: [24, 120],
    width: [40, 100],
};

function clamp(value, [min, max]) {
    return Math.min(max, Math.max(min, value));
}

function loadSettings() {
    try {
        return { ...DEFAULTS, ...JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}') };
    } catch {
        return { ...DEFAULTS };
    }
}

/**
 * Prompteur : défilement continu à vitesse réglable, miroir, taille du texte,
 * décompte, plein écran et maintien de l'écran allumé pendant la lecture.
 *
 * Raccourcis : Espace lecture/pause · ↑/↓ vitesse · +/− taille · ←/→ reculer/avancer
 * · M miroir · F plein écran · R recommencer.
 */
export function prompter() {
    return {
        ...loadSettings(),
        playing: false,
        countdownValue: 0,
        controlsVisible: true,
        progress: 0,
        elapsed: 0,
        position: 0,
        lastFrame: null,
        frame: null,
        countdownTimer: null,
        hideTimer: null,
        wakeLock: null,

        init() {
            ['speed', 'fontSize', 'width', 'mirror', 'countdown'].forEach((key) => {
                this.$watch(key, () => this.saveSettings());
            });

            this.$refs.scroller?.addEventListener('scroll', () => this.onScroll(), { passive: true });

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible' && this.playing) {
                    this.requestWakeLock();
                }
            });
        },

        destroy() {
            this.pause();
        },

        saveSettings() {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify({
                    speed: this.speed,
                    fontSize: this.fontSize,
                    width: this.width,
                    mirror: this.mirror,
                    countdown: this.countdown,
                }));
            } catch {
                // Stockage indisponible : les réglages valent pour cette page uniquement.
            }
        },

        /** Pixels parcourus par seconde : proportionnels à la vitesse et à la taille du texte. */
        get pixelsPerSecond() {
            return this.speed * this.fontSize * 0.22;
        },

        get elapsedLabel() {
            const seconds = Math.floor(this.elapsed);

            return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
        },

        toggle() {
            if (this.playing || this.countdownValue > 0) {
                this.pause();
            } else {
                this.play();
            }
        },

        play() {
            const scroller = this.$refs.scroller;

            if (this.position >= scroller.scrollHeight - scroller.clientHeight - 1) {
                this.restart();
            }

            if (this.countdown && this.position < 1) {
                this.startCountdown();

                return;
            }

            this.start();
        },

        startCountdown() {
            this.countdownValue = 3;
            this.countdownTimer = setInterval(() => {
                this.countdownValue--;

                if (this.countdownValue <= 0) {
                    clearInterval(this.countdownTimer);
                    this.countdownTimer = null;
                    this.start();
                }
            }, 1000);
        },

        start() {
            this.playing = true;
            this.lastFrame = null;
            this.position = this.$refs.scroller.scrollTop;
            this.frame = requestAnimationFrame((time) => this.tick(time));
            this.requestWakeLock();
            this.scheduleHideControls();
        },

        pause() {
            this.playing = false;
            this.countdownValue = 0;
            this.controlsVisible = true;

            if (this.countdownTimer) {
                clearInterval(this.countdownTimer);
                this.countdownTimer = null;
            }

            if (this.frame) {
                cancelAnimationFrame(this.frame);
                this.frame = null;
            }

            this.releaseWakeLock();
        },

        tick(time) {
            if (!this.playing) {
                return;
            }

            if (this.lastFrame !== null) {
                const delta = Math.min((time - this.lastFrame) / 1000, 0.1);
                const scroller = this.$refs.scroller;
                const end = scroller.scrollHeight - scroller.clientHeight;

                this.elapsed += delta;
                this.position = Math.min(end, this.position + this.pixelsPerSecond * delta);
                scroller.scrollTop = this.position;

                if (this.position >= end) {
                    this.pause();

                    return;
                }
            }

            this.lastFrame = time;
            this.frame = requestAnimationFrame((next) => this.tick(next));
        },

        /** Défilement manuel (doigt, molette) : on reprend à l'endroit choisi. */
        onScroll() {
            const scroller = this.$refs.scroller;

            if (Math.abs(scroller.scrollTop - this.position) > 2) {
                this.position = scroller.scrollTop;
            }

            const end = scroller.scrollHeight - scroller.clientHeight;
            this.progress = end > 0 ? Math.min(100, (scroller.scrollTop / end) * 100) : 0;
        },

        nudge(direction) {
            const scroller = this.$refs.scroller;
            this.position = clamp(this.position + direction * scroller.clientHeight * 0.25, [0, scroller.scrollHeight]);
            scroller.scrollTo({ top: this.position, behavior: this.playing ? 'auto' : 'smooth' });
        },

        restart() {
            this.pause();
            this.position = 0;
            this.elapsed = 0;
            this.$refs.scroller.scrollTop = 0;
        },

        adjust(key, step) {
            this[key] = clamp(this[key] + step, LIMITS[key]);
        },

        async toggleFullscreen() {
            try {
                if (document.fullscreenElement) {
                    await document.exitFullscreen();
                } else {
                    await document.documentElement.requestFullscreen();
                }
            } catch {
                // Plein écran refusé ou non pris en charge (iPhone) : la page reste utilisable.
            }
        },

        async requestWakeLock() {
            try {
                this.wakeLock = await navigator.wakeLock?.request('screen');
            } catch {
                this.wakeLock = null;
            }
        },

        releaseWakeLock() {
            this.wakeLock?.release().catch(() => {});
            this.wakeLock = null;
        },

        showControls() {
            this.controlsVisible = true;
            this.scheduleHideControls();
        },

        scheduleHideControls() {
            clearTimeout(this.hideTimer);
            this.hideTimer = setTimeout(() => {
                if (this.playing) {
                    this.controlsVisible = false;
                }
            }, 2500);
        },

        onKeydown(event) {
            if (event.target.closest('input, select, textarea')) {
                return;
            }

            const actions = {
                ' ': () => this.toggle(),
                ArrowUp: () => this.adjust('speed', 1),
                ArrowDown: () => this.adjust('speed', -1),
                ArrowLeft: () => this.nudge(-1),
                ArrowRight: () => this.nudge(1),
                '+': () => this.adjust('fontSize', 4),
                '=': () => this.adjust('fontSize', 4),
                '-': () => this.adjust('fontSize', -4),
                m: () => (this.mirror = !this.mirror),
                f: () => this.toggleFullscreen(),
                r: () => this.restart(),
            };

            const action = actions[event.key.length === 1 ? event.key.toLowerCase() : event.key];

            if (action) {
                event.preventDefault();
                action();
                this.showControls();
            }
        },
    };
}
