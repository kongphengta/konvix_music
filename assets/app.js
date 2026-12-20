import './stimulus_bootstrap.js';
import 'bootstrap';
import 'bootstrap/dist/css/bootstrap.min.css';
import './styles/app.css';

/*
 * Bootstrap est intégré via AssetMapper.
 * On place ici les scripts globaux de l’application.
 * Chaque page ou fonctionnalité doit être commentée clairement.
 */

const initializedPlayers = new WeakSet();
let activeAudio = null;

const activateAudio = (audio) => {
    if (activeAudio && activeAudio !== audio) {
        activeAudio.pause();
    }

    activeAudio = audio;
};

const recordCompletedListen = async (listenUrl) => {
    const csrfToken = document.querySelector('meta[name="track-listen-csrf-token"]')?.content;
    if (!csrfToken) {
        console.error('Impossible de comptabiliser l’écoute : jeton CSRF manquant.');
        return null;
    }

    try {
        const response = await fetch(listenUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-Token': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            keepalive: true,
        });

        if (!response.ok) {
            throw new Error(`Erreur HTTP ${response.status}`);
        }

        const result = await response.json();
        if (!Number.isInteger(result?.listenCount) || typeof result.label !== 'string') {
            throw new Error('Réponse de comptabilisation invalide.');
        }

        return result;
    } catch (error) {
        console.error('Impossible de comptabiliser l’écoute terminée.', error);
        return null;
    }
};

const trackFullPlayback = (audio, onCompleted) => {
    let lastPosition = 0;
    let started = false;
    let eligible = true;

    audio.addEventListener('loadstart', () => {
        lastPosition = 0;
        started = false;
        eligible = true;
    });

    audio.addEventListener('play', () => {
        if (!started) {
            started = audio.currentTime === 0;
        }
    });

    audio.addEventListener('timeupdate', () => {
        if (!audio.seeking) {
            lastPosition = audio.currentTime;
        }
    });

    audio.addEventListener('seeking', () => {
        if (audio.currentTime === 0) {
            eligible = true;
            started = !audio.paused;
        } else if (audio.currentTime > lastPosition) {
            eligible = false;
        }
    });

    audio.addEventListener('seeked', () => {
        lastPosition = audio.currentTime;
    });

    audio.addEventListener('ended', () => {
        if (started && eligible && Number.isFinite(audio.duration) && audio.duration > 0 && audio.currentTime >= audio.duration) {
            onCompleted();
        }
        lastPosition = 0;
        started = false;
        eligible = true;
    });
};

const initHeaderDropdowns = () => {
    document.querySelectorAll('.artist-menu-dropdown, .user-dropdown').forEach((dropdown) => {
        const trigger = dropdown.querySelector('[data-artist-dropdown-target="trigger"], [data-user-dropdown-target="trigger"]');
        if (!trigger || dropdown.dataset.headerDropdownInitialized === 'true') {
            return;
        }

        dropdown.dataset.headerDropdownInitialized = 'true';

        const applyState = (nextState) => {
            trigger.setAttribute('aria-expanded', nextState ? 'true' : 'false');
        };

        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            applyState(trigger.getAttribute('aria-expanded') !== 'true');
        });

        document.addEventListener('click', (event) => {
            if (!dropdown.contains(event.target)) {
                applyState(false);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                applyState(false);
            }
        });
    });
};

const initHomePlayer = () => {
    const playlistRoots = [...document.querySelectorAll('[data-player-playlist]')];

    if (playlistRoots.length === 0) {
        return;
    }

    const titleEl = document.getElementById('player-title');
    const artistEl = document.getElementById('player-artist');
    const descriptionEl = document.getElementById('player-description');
    const listenersEl = document.getElementById('player-listeners');
    const playToggle = document.getElementById('play-toggle');
    const prevTrackButton = document.getElementById('prev-track');
    const nextTrackButton = document.getElementById('next-track');
    const progressBar = document.getElementById('progress-bar');
    const currentTimeEl = document.getElementById('current-time');
    const durationTimeEl = document.getElementById('duration-time');
    const volumeControl = document.getElementById('volume-control');
    const playerArt = document.getElementById('player-art');
    const audio = document.getElementById('artist-public-audio') || new Audio();
    let audioContext = null;
    let gainNode = null;

    if (!titleEl || !artistEl || !listenersEl || !playToggle || !progressBar || !currentTimeEl || !durationTimeEl || !volumeControl || !playerArt) {
        return;
    }

    if (playToggle.dataset.playerBound === 'true') {
        return;
    }

    const rows = [];
    const rowIndexByElement = new WeakMap();

    playlistRoots.forEach((playlistRoot) => {
        const rootElements = [...playlistRoot.querySelectorAll('.artist-track-row, .track-row, .artist-album-card')];

        rootElements.forEach((element) => {
            if (!rowIndexByElement.has(element)) {
                rowIndexByElement.set(element, rows.length);
                rows.push(element);
            }
        });
    });

    if (rows.length === 0) {
        return;
    }

    let currentIndex = 0;
    let isDraggingProgress = false;
    const latestListenCounts = new Map();

    const getVolumeLevel = () => Math.max(0, Math.min(1, Number(volumeControl.value) / 100));

    const initAudioGain = () => {
        if (gainNode) {
            return true;
        }

        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) {
            return false;
        }

        try {
            audioContext = new AudioContextClass();
            const source = audioContext.createMediaElementSource(audio);
            gainNode = audioContext.createGain();
            const compressor = audioContext.createDynamicsCompressor();

            compressor.threshold.value = -10;
            compressor.knee.value = 8;
            compressor.ratio.value = 4;
            compressor.attack.value = 0.003;
            compressor.release.value = 0.25;

            source.connect(gainNode);
            gainNode.connect(compressor);
            compressor.connect(audioContext.destination);
            gainNode.gain.value = getVolumeLevel();
            audio.volume = 1;

            return true;
        } catch {
            audioContext = null;
            gainNode = null;
            return false;
        }
    };

    const applyVolume = () => {
        const volume = getVolumeLevel();
        volumeControl.setAttribute('aria-valuetext', `${Math.round(volume * 100)}%`);

        if (gainNode) {
            gainNode.gain.setTargetAtTime(volume, audioContext.currentTime, 0.01);
            audio.volume = 1;
            return;
        }

        audio.volume = volume;
    };

    const resolveTrackFromRow = (row) => ({
        id: row.dataset.trackId || '',
        listenUrl: row.dataset.listenUrl || '',
        title: row.dataset.trackTitle || 'Morceau',
        artist: row.dataset.trackArtist || 'Artiste',
        description: row.dataset.trackDescription || '',
        url: row.dataset.trackUrl || '',
        cover: row.dataset.trackCover || '',
        listeners: row.dataset.trackListeners || '0K Écoutes',
    });

    const formatTime = (seconds) => {
        if (!Number.isFinite(seconds) || seconds < 0) {
            return '0:00';
        }

        const wholeSeconds = Math.floor(seconds);
        const minutes = Math.floor(wholeSeconds / 60);
        const secs = wholeSeconds % 60;

        return `${minutes}:${String(secs).padStart(2, '0')}`;
    };

    const parseListenValue = (rawValue) => {
        const normalized = String(rawValue ?? '0K Écoutes').trim();
        const match = normalized.match(/(\d+(?:[.,]\d+)?)([KMB]?)/i);

        if (!match) {
            return { value: 0, unit: '' };
        }

        const numericValue = Number.parseFloat(match[1].replace(',', '.'));
        const unit = (match[2] || '').toUpperCase();

        return {
            value: unit === 'M' ? numericValue * 1000 : numericValue,
            unit,
        };
    };

    const formatListenValue = (value, unit = 'K') => {
        const safeValue = Number.isFinite(value) ? value : 0;
        const normalizedUnit = (unit || 'K').toUpperCase();

        if (unit === '') {
            const wholeValue = Math.max(0, Math.round(safeValue));
            return `${wholeValue} Écoute${wholeValue === 1 ? '' : 's'}`;
        }

        if (normalizedUnit === 'M') {
            const displayValue = safeValue >= 1000 ? (safeValue / 1000).toFixed(1).replace(/\.0$/, '') : (safeValue / 1000).toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
            return `${displayValue}M Écoutes`;
        }

        const displayValue = safeValue >= 100 ? safeValue.toFixed(0) : safeValue.toFixed(1).replace(/\.0$/, '');

        return `${displayValue}K Écoutes`;
    };

    const recordTrackListen = async (row) => {
        const { id, listenUrl } = resolveTrackFromRow(row);
        if (!id || !listenUrl) {
            return;
        }

        const result = await recordCompletedListen(listenUrl);
        if (!result || result.listenCount < (latestListenCounts.get(id) ?? 0)) {
            return;
        }

        latestListenCounts.set(id, result.listenCount);
        rows.forEach((trackRow) => {
            if (trackRow.dataset.trackId === id) {
                trackRow.dataset.trackListeners = result.label;
            }
        });
        if (rows[currentIndex]?.dataset.trackId === id) {
            listenersEl.textContent = result.label;
        }
    };

    trackFullPlayback(audio, () => recordTrackListen(rows[currentIndex]));

    const setPlayerFallback = (label = 'Aucun morceau', artist = 'Choisissez une piste') => {
        titleEl.textContent = label;
        artistEl.textContent = artist;
        if (descriptionEl) {
            descriptionEl.textContent = '';
            descriptionEl.hidden = true;
        }
        listenersEl.textContent = '0K Écoutes';
        playerArt.textContent = '♪';
        playerArt.style.background = 'linear-gradient(135deg, rgba(139, 92, 246, 0.85), rgba(96, 165, 250, 0.85))';
        playerArt.style.backgroundImage = 'linear-gradient(135deg, rgba(139, 92, 246, 0.85), rgba(96, 165, 250, 0.85))';
        progressBar.style.width = '0%';
        currentTimeEl.textContent = '0:00';
        durationTimeEl.textContent = '0:00';
        playToggle.textContent = '▶';
        playToggle.setAttribute('aria-label', 'Lecture');
        if (audio && typeof audio.pause === 'function') {
            audio.pause();
            audio.removeAttribute('src');
            audio.load();
        }
    };

    const updateActiveRow = () => {
        rows.forEach((row, index) => {
            const isActive = index === currentIndex;
            row.classList.toggle('is-active', isActive);
            row.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
    };

    const setCoverArt = (coverUrl) => {
        if (!coverUrl) {
            playerArt.textContent = '♪';
            playerArt.style.background = 'linear-gradient(135deg, rgba(139, 92, 246, 0.85), rgba(96, 165, 250, 0.85))';
            playerArt.style.backgroundImage = 'linear-gradient(135deg, rgba(139, 92, 246, 0.85), rgba(96, 165, 250, 0.85))';
            return;
        }

        playerArt.textContent = '';
        playerArt.style.backgroundImage = `url('${coverUrl}')`;
        playerArt.style.backgroundSize = 'cover';
        playerArt.style.backgroundPosition = 'center';
    };

    const setTrack = (index, shouldAutoplay = true) => {
        const row = rows[index];

        if (!row) {
            return;
        }

        const previousTrackId = rows[currentIndex]?.dataset.trackId;
        currentIndex = index;
        updateActiveRow();

        const { title, artist, description, url, cover, listeners } = resolveTrackFromRow(row);
        const { value, unit } = parseListenValue(listeners);

        titleEl.textContent = title;
        artistEl.textContent = artist;
        if (descriptionEl) {
            descriptionEl.textContent = description;
            descriptionEl.hidden = !description.trim();
        }
        listenersEl.textContent = formatListenValue(value, unit);
        setCoverArt(cover);

        if (!url) {
            setPlayerFallback(title, artist);
            return;
        }

        const absoluteUrl = new URL(url, window.location.origin).toString();

        if (audio.src !== absoluteUrl || previousTrackId !== row.dataset.trackId) {
            audio.pause();
            audio.src = absoluteUrl;
            audio.load();
            audio.currentTime = 0;
        }

        applyVolume();

        const playerBar = document.querySelector('.player-panel');
        playerBar?.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });

        if (shouldAutoplay) {
            const startPlayback = () => {
                audio.play().then(() => {
                    playToggle.textContent = '❚❚';
                    playToggle.setAttribute('aria-label', 'Pause');
                }).catch(() => {
                    playToggle.textContent = '▶';
                    playToggle.setAttribute('aria-label', 'Lecture');
                });
            };

            if (audio.readyState >= 2) {
                startPlayback();
                return;
            }

            audio.addEventListener('loadeddata', startPlayback, { once: true });
            audio.addEventListener('canplay', startPlayback, { once: true });
        }
    };

    const selectTrackByElement = (element) => {
        if (!element) {
            return;
        }

        const index = rowIndexByElement.get(element);
        if (typeof index === 'number') {
            setTrack(index, true);
            return;
        }

        const albumCard = element.closest('.artist-album-card');
        if (!albumCard) {
            return;
        }

        const targetIndex = rows.findIndex((row) => row.dataset.trackTitle === albumCard.dataset.trackTitle && row.dataset.trackArtist === albumCard.dataset.trackArtist);
        const playIndex = targetIndex !== -1 ? targetIndex : Number.parseInt(albumCard.dataset.index || '0', 10) % rows.length;

        if (rows[playIndex] && rows[playIndex].dataset.trackUrl) {
            setTrack(playIndex, true);
        }
    };

    playlistRoots.forEach((playlistRoot) => {
        playlistRoot.addEventListener('click', (event) => {
            if (event.target.closest('.favorite-control')) {
                return;
            }

            const playButton = event.target.closest('.track-play-btn, .track-duration-btn');

            if (playButton) {
                const row = playButton.closest('.artist-track-row, .track-row');
                selectTrackByElement(row);
                return;
            }

            const clickedRow = event.target.closest('.artist-track-row, .track-row');
            if (clickedRow) {
                selectTrackByElement(clickedRow);
                return;
            }

            const clickedAlbumCard = event.target.closest('.artist-album-card');
            if (clickedAlbumCard) {
                selectTrackByElement(clickedAlbumCard);
            }
        });
    });

    rows.forEach((card, index) => {
        card.dataset.index = String(index);
    });

    const listenButton = document.querySelector('.artist-profile-hero__actions .btn-primary');
    listenButton?.addEventListener('click', () => {
        const firstPlayableIndex = rows.findIndex((row) => row.dataset.trackUrl);
        if (firstPlayableIndex !== -1) {
            setTrack(firstPlayableIndex, true);
        }
    });

    playToggle.addEventListener('click', () => {
        if (!audio.src) {
            const row = rows[currentIndex];
            if (row && row.dataset.trackUrl) {
                setTrack(currentIndex, true);
                return;
            }

            return;
        }

        if (audio.paused) {
            audio.play().catch(() => {});
            return;
        }

        audio.pause();
    });

    prevTrackButton.addEventListener('click', () => {
        const previousIndex = (currentIndex - 1 + rows.length) % rows.length;
        setTrack(previousIndex, true);
    });

    nextTrackButton.addEventListener('click', () => {
        const nextIndex = (currentIndex + 1) % rows.length;
        setTrack(nextIndex, true);
    });

    volumeControl.addEventListener('input', (event) => {
        applyVolume();
    });

    audio.addEventListener('play', () => {
        activateAudio(audio);
        if (initAudioGain() && audioContext.state === 'suspended') {
            audioContext.resume().catch(() => {});
        }
        playToggle.textContent = '❚❚';
        playToggle.setAttribute('aria-label', 'Pause');
    });

    audio.addEventListener('pause', () => {
        playToggle.textContent = '▶';
        playToggle.setAttribute('aria-label', 'Lecture');
    });

    audio.addEventListener('loadedmetadata', () => {
        durationTimeEl.textContent = formatTime(audio.duration || 0);
    });

    audio.addEventListener('timeupdate', () => {
        if (!isDraggingProgress && Number.isFinite(audio.duration) && audio.duration > 0) {
            const percentage = (audio.currentTime / audio.duration) * 100;
            progressBar.style.width = `${percentage}%`;
            progressBar.setAttribute('aria-valuenow', String(Math.round(percentage)));
            currentTimeEl.textContent = formatTime(audio.currentTime);
        }
    });

    audio.addEventListener('ended', () => {
        const nextIndex = (currentIndex + 1) % rows.length;
        setTrack(nextIndex, true);
    });

    applyVolume();
    playToggle.dataset.playerBound = 'true';

    const initialIndex = rows.findIndex((row) => row.dataset.trackUrl);
    if (initialIndex !== -1) {
        setTrack(initialIndex, false);
    } else {
        setPlayerFallback('Aucun morceau', 'Choisissez une piste');
        updateActiveRow();
    }
};

const initStandaloneListenTracking = () => {
    document.querySelectorAll('audio[data-listen-url][data-track-id]').forEach((audio) => {
        if (audio.dataset.listenTrackingBound === 'true') {
            return;
        }

        audio.dataset.listenTrackingBound = 'true';
        audio.addEventListener('play', () => {
            activateAudio(audio);
        });

        trackFullPlayback(audio, () => recordCompletedListen(audio.dataset.listenUrl));
    });
};

const initPage = () => {
    initHeaderDropdowns();
    initHomePlayer();
    initStandaloneListenTracking();
};

window.KonvixMusicInit = initPage;

const ensurePageInit = () => {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPage, { once: true });
        return;
    }

    initPage();
};

if (document.readyState !== 'loading') {
    ensurePageInit();
} else {
    ensurePageInit();
}

window.addEventListener('pageshow', () => {
    initHeaderDropdowns();
    initHomePlayer();
    initStandaloneListenTracking();
});

window.addEventListener('pagehide', () => {
    activeAudio?.pause();
});

document.addEventListener('turbo:before-render', () => {
    if (activeAudio) {
        activeAudio.pause();
        activeAudio = null;
    }
});

document.addEventListener('turbo:load', () => {
    initHeaderDropdowns();
    initHomePlayer();
    initStandaloneListenTracking();
});

document.addEventListener('turbo:render', () => {
    initHeaderDropdowns();
    initHomePlayer();
    initStandaloneListenTracking();
});

console.log('Konvix Music - bootstrap chargé via AssetMapper.');
