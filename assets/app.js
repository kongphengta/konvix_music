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

const initHomePlayer = () => {
    const playlistRoot = document.querySelector('[data-player-playlist]');

    if (!playlistRoot || initializedPlayers.has(playlistRoot)) {
        return;
    }

    initializedPlayers.add(playlistRoot);

    const rows = [...playlistRoot.querySelectorAll('.artist-track-row, .track-row')];

    if (rows.length === 0) {
        return;
    }

    const resolveTrackFromRow = (row) => ({
        title: row.dataset.trackTitle || 'Morceau',
        artist: row.dataset.trackArtist || 'Artiste',
        url: row.dataset.trackUrl || '',
        cover: row.dataset.trackCover || '',
        listeners: row.dataset.trackListeners || '0K Écoutes',
    });

    const titleEl = document.getElementById('player-title');
    const artistEl = document.getElementById('player-artist');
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

    if (!titleEl || !artistEl || !listenersEl || !playToggle || !progressBar || !currentTimeEl || !durationTimeEl || !volumeControl || !playerArt) {
        return;
    }

    let currentIndex = 0;
    let isDraggingProgress = false;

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
            return { value: 0, unit: 'K' };
        }

        const numericValue = Number.parseFloat(match[1].replace(',', '.'));
        const unit = (match[2] || 'K').toUpperCase();

        return {
            value: unit === 'M' ? numericValue * 1000 : numericValue,
            unit,
        };
    };

    const formatListenValue = (value, unit = 'K') => {
        const safeValue = Number.isFinite(value) ? value : 0;
        const normalizedUnit = (unit || 'K').toUpperCase();

        if (normalizedUnit === 'M') {
            const displayValue = safeValue >= 1000 ? (safeValue / 1000).toFixed(1).replace(/\.0$/, '') : (safeValue / 1000).toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
            return `${displayValue}M Écoutes`;
        }

        const displayValue = safeValue >= 100 ? safeValue.toFixed(0) : safeValue.toFixed(1).replace(/\.0$/, '');

        return `${displayValue}K Écoutes`;
    };

    const setPlayerFallback = (label = 'Aucun morceau', artist = 'Choisissez une piste') => {
        titleEl.textContent = label;
        artistEl.textContent = artist;
        listenersEl.textContent = '0K Écoutes';
        playerArt.textContent = '♪';
        playerArt.style.background = 'linear-gradient(135deg, rgba(139, 92, 246, 0.85), rgba(96, 165, 250, 0.85))';
        playerArt.style.backgroundImage = 'linear-gradient(135deg, rgba(139, 92, 246, 0.85), rgba(96, 165, 250, 0.85))';
        progressBar.style.width = '0%';
        currentTimeEl.textContent = '0:00';
        durationTimeEl.textContent = '0:00';
        playToggle.textContent = '▶';
        playToggle.setAttribute('aria-label', 'Lecture');
        audio.pause();
        audio.removeAttribute('src');
        audio.load();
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

    const playAudioTrack = () => {
        if (!audio.src) {
            return;
        }

        audio.play().then(() => {
            playToggle.textContent = '❚❚';
            playToggle.setAttribute('aria-label', 'Pause');
        }).catch(() => {
            playToggle.textContent = '▶';
            playToggle.setAttribute('aria-label', 'Lecture');
        });
    };

    const focusPlayerOnSelectedTrack = () => {
        const playerBar = document.querySelector('.player-bar');
        if (!playerBar) {
            return;
        }

        const yOffset = window.innerWidth < 992 ? -90 : -40;
        const top = playerBar.getBoundingClientRect().top + window.scrollY + yOffset;

        window.scrollTo({
            top,
            behavior: 'smooth',
        });
    };

    const setTrack = (index, shouldAutoplay = true) => {
        const row = rows[index];

        if (!row) {
            return;
        }

        currentIndex = index;
        updateActiveRow();

        const { title, artist, url, cover, listeners } = resolveTrackFromRow(row);
        const { value, unit } = parseListenValue(listeners);

        titleEl.textContent = title;
        artistEl.textContent = artist;
        listenersEl.textContent = formatListenValue(value, unit);
        setCoverArt(cover);

        if (!url) {
            setPlayerFallback(title, artist);
            return;
        }

        const absoluteUrl = new URL(url, window.location.origin).toString();

        if (audio.src !== absoluteUrl) {
            audio.pause();
            audio.src = absoluteUrl;
            audio.load();
            audio.currentTime = 0;
        }

        audio.volume = Number(volumeControl.value) / 100;

        focusPlayerOnSelectedTrack();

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

            const onAudioReady = () => {
                startPlayback();
            };

            audio.addEventListener('loadeddata', onAudioReady, { once: true });
            audio.addEventListener('canplay', onAudioReady, { once: true });
        }
    };

    const rowIndexByElement = new WeakMap();

    rows.forEach((row, index) => {
        rowIndexByElement.set(row, index);
    });

    playlistRoot.addEventListener('click', (event) => {
        const playButton = event.target.closest('.track-play-btn, .track-duration-btn');

        if (playButton) {
            const row = playButton.closest('.artist-track-row, .track-row');
            const index = row ? rowIndexByElement.get(row) : undefined;

            if (typeof index === 'number') {
                setTrack(index, true);
            }

            return;
        }

        const clickedRow = event.target.closest('.artist-track-row, .track-row');

        if (!clickedRow) {
            const clickedAlbumCard = event.target.closest('.artist-album-card');
            if (!clickedAlbumCard) {
                return;
            }

            const targetIndex = rows.findIndex((row) => row.dataset.trackTitle === clickedAlbumCard.dataset.trackTitle && row.dataset.trackArtist === clickedAlbumCard.dataset.trackArtist);
            const playIndex = targetIndex !== -1 ? targetIndex : Number.parseInt(clickedAlbumCard.dataset.index || '0', 10) % rows.length;

            if (rows[playIndex] && rows[playIndex].dataset.trackUrl) {
                setTrack(playIndex, true);
            }

            return;
        }

        const index = rowIndexByElement.get(clickedRow);
        if (typeof index === 'number') {
            setTrack(index, true);
        }
    });

    const albumCards = [...document.querySelectorAll('.artist-album-card')];
    albumCards.forEach((card, index) => {
        card.dataset.index = String(index);
        const targetIndex = rows.findIndex((row) => row.dataset.trackTitle === card.dataset.trackTitle && row.dataset.trackArtist === card.dataset.trackArtist);
        const playIndex = targetIndex !== -1 ? targetIndex : index % rows.length;
        card.dataset.playIndex = String(playIndex);

        card.addEventListener('click', (event) => {
            if (event.target.closest('button')) {
                return;
            }

            if (rows[playIndex] && rows[playIndex].dataset.trackUrl) {
                setTrack(playIndex, true);
            }
        });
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

        const row = rows[currentIndex];
        if (row) {
            const { value, unit } = parseListenValue(row.dataset.trackListeners || '0K Écoutes');
            listenersEl.textContent = formatListenValue(value, unit);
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
        const value = Number(event.target.value);
        audio.volume = value / 100;
    });

    audio.addEventListener('play', () => {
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

    audio.volume = Number(volumeControl.value) / 100;

    const initialIndex = rows.findIndex((row) => row.dataset.trackUrl);
    if (initialIndex !== -1) {
        setTrack(initialIndex, false);
    } else {
        setPlayerFallback('Aucun morceau', 'Choisissez une piste');
        updateActiveRow();
    }

    const currentTrack = rows[currentIndex] ? resolveTrackFromRow(rows[currentIndex]) : null;
    if (currentTrack && currentTrack.url) {
        titleEl.textContent = currentTrack.title;
        artistEl.textContent = currentTrack.artist;
        setCoverArt(currentTrack.cover);
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHomePlayer, { once: true });
} else {
    initHomePlayer();
}

window.addEventListener('pageshow', () => {
    initHomePlayer();
});

document.addEventListener('turbo:load', () => {
    initHomePlayer();
});

console.log('Konvix Music - bootstrap chargé via AssetMapper.');
