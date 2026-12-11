/**
 * Son et vibration des toasts, désactivés par défaut :
 *
 *     configureFeedback({ sound: true, vibrate: true, types: ['error', 'warning'] });
 *
 * Les sons sont générés par le navigateur (Web Audio) : aucun fichier à charger.
 * Les navigateurs n'autorisent le son qu'après une première interaction (clic, touche) :
 * Bip prépare l'audio à ce moment-là. Avec Turbo, la page n'est pas rechargée et le son
 * reste disponible ensuite ; sans Turbo, un toast affiché au chargement d'une page peut rester muet.
 *
 * @typedef {{
 *   sound?: boolean,
 *   vibrate?: boolean,
 *   volume?: number,
 *   types?: string[],
 *   sounds?: Record<string, string>,
 * }} FeedbackOptions
 */

export const DEFAULT_FEEDBACK = Object.freeze({
    sound: false,
    vibrate: false,
    volume: 0.4,
    types: ['error', 'warning', 'success'],
    sounds: {},
});

/** Notes [fréquence en Hz, départ en s, durée en s] par type. */
const TONES = {
    success: { wave: 'sine', notes: [[660, 0, 0.09], [880, 0.1, 0.14]] },
    error: { wave: 'square', notes: [[220, 0, 0.12], [175, 0.16, 0.18]] },
    warning: { wave: 'triangle', notes: [[520, 0, 0.18]] },
    info: { wave: 'sine', notes: [[880, 0, 0.06]] },
};

/** Motifs de vibration en millisecondes (vibration, pause, vibration…). */
const VIBRATIONS = {
    success: [40],
    error: [90, 60, 90, 60, 90],
    warning: [70, 60, 70],
    info: [30],
};

const MIN_INTERVAL = 150;
/** Délai maximal (ms) entre la demande de reprise de l'audio et le son : au-delà, le son est abandonné. */
const RESUME_DELAY = 300;
const MUTE_KEY = 'bip-muted';

let config = { ...DEFAULT_FEEDBACK };
let context = null;
let unlockInstalled = false;
let lastSound = 0;
let lastVibration = 0;

/** @param {FeedbackOptions|null|undefined} options */
export function configureFeedback(options) {
    config = {
        ...DEFAULT_FEEDBACK,
        ...(options ?? {}),
        sounds: { ...(options?.sounds ?? {}) },
    };
    config.volume = Math.max(0, Math.min(1, Number(config.volume) || 0));

    if (config.sound) {
        installUnlock();
    }
}

/**
 * Son et vibration d'un toast qui apparaît (ou change de type).
 *
 * @param {string} type
 * @param {{sound?: boolean, vibrate?: boolean}} [toast] réglages propres au toast
 */
export function feedback(type, toast = {}) {
    if (type === 'loading' || isMuted()) return;

    const now = Date.now();

    if (wants(toast.sound, config.sound, type) && now - lastSound >= MIN_INTERVAL) {
        lastSound = now;
        play(type);
    }

    if (wants(toast.vibrate, config.vibrate, type) && now - lastVibration >= MIN_INTERVAL) {
        lastVibration = now;
        vibrate(type);
    }
}

/** Coupe (ou rétablit) son et vibration ; le choix est gardé dans le navigateur. */
export function setMuted(muted) {
    try {
        if (muted) {
            localStorage.setItem(MUTE_KEY, '1');
        } else {
            localStorage.removeItem(MUTE_KEY);
        }
    } catch {
        // stockage indisponible (navigation privée…) : rien à mémoriser
    }
    mutedFallback = Boolean(muted);
}

let mutedFallback = false;

export function isMuted() {
    try {
        return localStorage.getItem(MUTE_KEY) === '1';
    } catch {
        return mutedFallback;
    }
}

/** Réservé aux tests. */
export function resetFeedback() {
    config = { ...DEFAULT_FEEDBACK };
    context = null;
    lastSound = 0;
    lastVibration = 0;
    mutedFallback = false;
    try {
        localStorage.removeItem(MUTE_KEY);
    } catch {
        // rien
    }
}

function wants(own, enabled, type) {
    if (own === true || own === false) return own;
    return Boolean(enabled) && config.types.includes(type);
}

function play(type) {
    const file = config.sounds[type];
    if (file) {
        try {
            const audio = new Audio(file);
            audio.volume = config.volume;
            audio.play()?.catch?.(() => {});
        } catch {
            // lecture refusée par le navigateur
        }
        return;
    }

    const tone = TONES[type];
    const audio = audioContext();
    if (!tone || !audio) return;

    if (audio.state === 'running') {
        playTone(audio, tone);
        return;
    }

    // Audio pas encore débloqué (son demandé par un toast alors que bip.feedback.sound est
    // désactivé, ou aucune interaction depuis le chargement) : on prépare les suivants et on
    // tente une reprise, acceptée si la page a déjà reçu une interaction. Un son qui n'a pas
    // pu partir tout de suite n'est pas joué en retard.
    installUnlock();
    const askedAt = Date.now();
    audio.resume?.()
        .then(() => {
            if (audio.state === 'running' && Date.now() - askedAt < RESUME_DELAY) playTone(audio, tone);
        })
        .catch(() => {});
}

function playTone(audio, tone) {
    const start = audio.currentTime;
    for (const [frequency, offset, duration] of tone.notes) {
        const oscillator = audio.createOscillator();
        const gain = audio.createGain();
        const at = start + offset;
        // square est plus fort à l'oreille : on le baisse
        const peak = config.volume * (tone.wave === 'square' ? 0.35 : 1);

        oscillator.type = tone.wave;
        oscillator.frequency.setValueAtTime(frequency, at);
        gain.gain.setValueAtTime(0.0001, at);
        gain.gain.exponentialRampToValueAtTime(Math.max(0.0001, peak), at + 0.01);
        gain.gain.exponentialRampToValueAtTime(0.0001, at + duration);

        oscillator.connect(gain).connect(audio.destination);
        oscillator.start(at);
        oscillator.stop(at + duration + 0.02);
    }
}

function vibrate(type) {
    const pattern = VIBRATIONS[type];
    if (pattern && typeof navigator !== 'undefined' && typeof navigator.vibrate === 'function') {
        try {
            navigator.vibrate(pattern);
        } catch {
            // refusé (pas d'interaction, iframe…)
        }
    }
}

function audioContext() {
    if (context) return context;
    const AudioContext = window.AudioContext ?? window.webkitAudioContext;
    if (!AudioContext) return null;
    try {
        context = new AudioContext();
    } catch {
        context = null;
    }
    return context;
}

/** Le navigateur n'autorise l'audio qu'après une interaction : on le prépare à la première. */
function installUnlock() {
    if (unlockInstalled || typeof window === 'undefined') return;
    unlockInstalled = true;

    const unlock = () => {
        const audio = audioContext();
        if (audio && audio.state === 'suspended') {
            audio.resume().catch(() => {});
        }
        if (audio?.state === 'running' || !audio) {
            ['pointerdown', 'keydown', 'touchstart'].forEach((name) => window.removeEventListener(name, unlock, true));
            unlockInstalled = false;
        }
    };

    ['pointerdown', 'keydown', 'touchstart'].forEach((name) => window.addEventListener(name, unlock, true));
}
