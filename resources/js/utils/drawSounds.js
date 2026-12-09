// Sound effects for the draw page, made with the Web Audio API (no files):
// a snare-like drum roll while names flash, and a short fanfare for the winner.

let context = null;
let noise = null;
let rollTimer = null;
let muted = localStorage.getItem('draw-sounds-muted') === '1';

export function isMuted() {
    return muted;
}

export function setMuted(value) {
    muted = value;
    localStorage.setItem('draw-sounds-muted', value ? '1' : '0');

    if (muted) {
        stopDrumRoll();
    }
}

export function startDrumRoll() {
    stopDrumRoll();

    if (muted) {
        return;
    }

    const audio = getContext();
    const started = audio.currentTime;

    const hit = () => {
        // Slowly louder, like a real roll building up.
        const loudness = Math.min(0.35, 0.12 + (audio.currentTime - started) * 0.05);
        playNoiseHit(audio, loudness);
    };

    hit();
    rollTimer = setInterval(hit, 55);
}

export function stopDrumRoll() {
    clearInterval(rollTimer);
    rollTimer = null;
}

export function playFanfare() {
    stopDrumRoll();

    if (muted) {
        return;
    }

    const audio = getContext();
    const now = audio.currentTime;

    // C5, E5, G5, then a held C6 with a chord under it.
    const notes = [
        { frequency: 523.25, at: 0, length: 0.14 },
        { frequency: 659.25, at: 0.14, length: 0.14 },
        { frequency: 783.99, at: 0.28, length: 0.14 },
        { frequency: 1046.5, at: 0.42, length: 0.9 },
        { frequency: 659.25, at: 0.42, length: 0.9 },
        { frequency: 783.99, at: 0.42, length: 0.9 },
    ];

    for (const note of notes) {
        playTone(audio, note.frequency, now + note.at, note.length);
    }
}

function getContext() {
    context ??= new AudioContext();

    // Browsers start audio suspended until the user interacts with the page.
    if (context.state === 'suspended') {
        context.resume();
    }

    return context;
}

function playNoiseHit(audio, loudness) {
    noise ??= createNoise(audio);

    const source = audio.createBufferSource();
    source.buffer = noise;

    const filter = audio.createBiquadFilter();
    filter.type = 'bandpass';
    filter.frequency.value = 1800;

    const gain = audio.createGain();
    const now = audio.currentTime;
    gain.gain.setValueAtTime(loudness, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.05);

    source.connect(filter).connect(gain).connect(audio.destination);
    source.start(now);
    source.stop(now + 0.06);
}

function playTone(audio, frequency, at, length) {
    const oscillator = audio.createOscillator();
    oscillator.type = 'triangle';
    oscillator.frequency.value = frequency;

    const gain = audio.createGain();
    gain.gain.setValueAtTime(0, at);
    gain.gain.linearRampToValueAtTime(0.18, at + 0.02);
    gain.gain.setValueAtTime(0.18, at + length * 0.7);
    gain.gain.linearRampToValueAtTime(0, at + length);

    oscillator.connect(gain).connect(audio.destination);
    oscillator.start(at);
    oscillator.stop(at + length + 0.05);
}

function createNoise(audio) {
    const length = Math.floor(audio.sampleRate * 0.06);
    const buffer = audio.createBuffer(1, length, audio.sampleRate);
    const data = buffer.getChannelData(0);

    for (let i = 0; i < length; i++) {
        data[i] = Math.random() * 2 - 1;
    }

    return buffer;
}
