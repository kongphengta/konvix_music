const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../assets/app.js'), 'utf8')
    .replace(/^import .*;\s*$/gm, '');

class Element extends EventTarget {
    constructor(dataset = {}) {
        super();
        this.dataset = dataset;
        this.style = {};
        this.classList = { toggle() {} };
        this.value = '100';
        this.textContent = '';
    }

    setAttribute() {}
    removeAttribute() {}
    scrollIntoView() {}
}

class AudioElement extends Element {
    constructor(dataset = {}) {
        super(dataset);
        this.src = '';
        this.volume = 1;
        this.paused = true;
        this.readyState = 4;
        this.currentTime = 0;
        this.duration = 100;
        this.seeking = false;
    }

    load() { this.dispatchEvent(new Event('loadstart')); }
    pause() {}
    play() { return Promise.resolve(); }
}

function createPlayer(standaloneAudio = [], fetchOverride = null, extraRows = []) {
    const row = new Element({
        trackId: '1',
        trackTitle: 'Track',
        trackArtist: 'Artist',
        trackUrl: '/track.mp3',
        trackListeners: '0 Écoutes',
        listenUrl: '/tracks/1/listens',
    });
    const playlist = new Element();
    playlist.querySelectorAll = () => [row, ...extraRows];
    const audio = new AudioElement();
    const ids = Object.fromEntries([
        'player-title', 'player-artist', 'player-listeners', 'play-toggle', 'prev-track',
        'next-track', 'progress-bar', 'current-time', 'duration-time', 'volume-control', 'player-art',
    ].map((id) => [id, new Element()]));
    ids['artist-public-audio'] = audio;
    const document = {
        readyState: 'complete',
        getElementById: (id) => ids[id] || null,
        querySelector: (selector) => {
            if (selector === 'meta[name="track-listen-csrf-token"]') {
                return { content: 'token' };
            }
            if (selector === '.player-panel') {
                return new Element();
            }
            return null;
        },
        querySelectorAll: (selector) => {
            if (selector === '[data-player-playlist]') {
                return [playlist];
            }
            if (selector === 'audio[data-listen-url][data-track-id]') {
                return standaloneAudio;
            }
            return [];
        },
        addEventListener() {},
    };
    const requests = [];
    const window = { location: { origin: 'https://example.test' }, addEventListener() {} };
    const context = {
        document, window, URL, console, Audio: AudioElement,
        fetch: fetchOverride || (async (url) => {
            requests.push(url);
            const count = requests.length;
            return { ok: true, json: async () => ({ listenCount: count, label: `${count} Écoutes` }) };
        }),
    };
    vm.runInNewContext(source, context);

    return { audio, ids, playlist, requests };
}

function start(audio) {
    audio.paused = false;
    audio.dispatchEvent(new Event('play'));
}

function progress(audio, time) {
    audio.currentTime = time;
    audio.dispatchEvent(new Event('timeupdate'));
}

function seek(audio, time) {
    audio.currentTime = time;
    audio.seeking = true;
    audio.dispatchEvent(new Event('seeking'));
    audio.seeking = false;
    audio.dispatchEvent(new Event('seeked'));
}

function finish(audio) {
    progress(audio, audio.duration);
    audio.paused = true;
    audio.dispatchEvent(new Event('ended'));
}

test('only completed playbacks are counted, including repeated completions', async () => {
    const { audio, ids, requests } = createPlayer();
    start(audio);
    progress(audio, 20);
    audio.paused = true;
    audio.dispatchEvent(new Event('pause'));
    assert.equal(requests.length, 0);

    start(audio);
    finish(audio);
    for (let i = 1; i < 10; ++i) {
        audio.currentTime = 0;
        start(audio);
        finish(audio);
    }
    await new Promise(setImmediate);

    assert.equal(requests.length, 10);
    assert.equal(ids['player-listeners'].textContent, '10 Écoutes');
});

test('standalone players count each completion rather than each start', async () => {
    const standalone = new AudioElement({ trackId: '2', listenUrl: '/tracks/2/listens' });
    const { requests } = createPlayer([standalone]);

    start(standalone);
    progress(standalone, 20);
    standalone.paused = true;
    standalone.dispatchEvent(new Event('pause'));
    assert.equal(requests.length, 0);

    start(standalone);
    finish(standalone);
    standalone.currentTime = 0;
    start(standalone);
    finish(standalone);
    await new Promise(setImmediate);
    assert.deepEqual(requests, ['/tracks/2/listens', '/tracks/2/listens']);
});

test('an older response cannot overwrite a newer listen count', async () => {
    const pending = [];
    const { audio, ids } = createPlayer([], () => new Promise((resolve) => pending.push(resolve)));
    start(audio);
    finish(audio);
    audio.currentTime = 0;
    start(audio);
    finish(audio);

    pending[1]({ ok: true, json: async () => ({ listenCount: 2, label: '2 Écoutes' }) });
    await new Promise(setImmediate);
    pending[0]({ ok: true, json: async () => ({ listenCount: 1, label: '1 Écoute' }) });
    await new Promise(setImmediate);

    assert.equal(ids['player-listeners'].textContent, '2 Écoutes');
});

test('skipping forward does not count, but restarting from the beginning can count', async () => {
    const { audio, requests } = createPlayer();
    start(audio);
    progress(audio, 20);
    seek(audio, 80);
    finish(audio);
    await new Promise(setImmediate);
    assert.equal(requests.length, 0);

    seek(audio, 0);
    start(audio);
    finish(audio);
    await new Promise(setImmediate);
    assert.equal(requests.length, 1);
});

test('rewinding and then listening to the end counts', async () => {
    const { audio, requests } = createPlayer();
    start(audio);
    progress(audio, 50);
    seek(audio, 20);
    finish(audio);
    await new Promise(setImmediate);
    assert.equal(requests.length, 1);
});

test('standalone players reject skips, including before playback starts', async () => {
    const standalone = new AudioElement({ trackId: '2', listenUrl: '/tracks/2/listens' });
    const { requests } = createPlayer([standalone]);

    seek(standalone, 80);
    start(standalone);
    finish(standalone);
    await new Promise(setImmediate);
    assert.equal(requests.length, 0);
});

test('playback starting partway through a track does not count', async () => {
    const { audio, requests } = createPlayer();
    audio.currentTime = 50;
    start(audio);
    finish(audio);
    await new Promise(setImmediate);
    assert.equal(requests.length, 0);
});

test('rewinding partway after skipping does not make the listen eligible again', async () => {
    const { audio, requests } = createPlayer();
    start(audio);
    progress(audio, 20);
    seek(audio, 80);
    seek(audio, 10);
    finish(audio);
    await new Promise(setImmediate);
    assert.equal(requests.length, 0);
});

test('changing tracks that share an audio file starts a new playback', async () => {
    const secondRow = new Element({
        trackId: '2',
        trackTitle: 'Another track',
        trackArtist: 'Artist',
        trackUrl: '/track.mp3',
        trackListeners: '0 Écoutes',
        listenUrl: '/tracks/2/listens',
    });
    const { audio, playlist, requests } = createPlayer([], null, [secondRow]);
    start(audio);
    progress(audio, 50);
    playlist.closest = (selector) => selector === '.artist-track-row, .track-row' ? secondRow : null;
    playlist.dispatchEvent(new Event('click'));

    assert.equal(audio.currentTime, 0);
    finish(audio);
    await new Promise(setImmediate);
    assert.equal(requests.length, 0);
});
