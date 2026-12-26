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

const updateFavoriteButton = (button, liked, favoriteCount) => {
    if (!button) {
        return;
    }

    button.classList.toggle('is-favorite', liked);
    button.setAttribute('aria-pressed', liked ? 'true' : 'false');
    button.setAttribute('aria-label', liked ? 'Retirer mon Like' : 'Liker ce morceau');
    button.setAttribute('title', liked ? 'Retirer mon Like' : 'Liker ce morceau');
    button.dataset.liked = liked ? 'true' : 'false';
    button.dataset.favoriteCount = String(favoriteCount);

    const count = button.querySelector('.favorite-button__count');
    if (count) {
        count.textContent = String(favoriteCount);
    }
};

const updateFavoriteControls = ({ trackId, liked, favoriteCount }) => {
    const normalizedTrackId = String(trackId);

    document.querySelectorAll('[data-favorite-control]').forEach((control) => {
        if (control.dataset.trackId !== normalizedTrackId) {
            return;
        }

        updateFavoriteButton(control.matches('form') ? control.querySelector('button') : control, liked, favoriteCount);

        const count = control.querySelector('.favorite-button__count');
        if (count) {
            count.textContent = String(favoriteCount);
        }
    });

    document.querySelectorAll(`[data-track-id="${CSS.escape(normalizedTrackId)}"]`).forEach((row) => {
        row.dataset.favoriteCount = String(favoriteCount);
    });

    const playerButton = document.getElementById('player-like-button');
    if (playerButton?.dataset.trackId === normalizedTrackId) {
        updatePlayerLikeButton(liked, favoriteCount);
    }

    const playerCount = document.getElementById('player-like-count');
    if (playerButton === null && playerCount && document.querySelector(`#player-like-login[data-track-id="${CSS.escape(normalizedTrackId)}"]`)) {
        playerCount.textContent = String(favoriteCount);
    }
};

const initFavoriteControls = () => {
    if (document.documentElement.dataset.favoriteControlsBound === 'true') {
        return;
    }

    document.documentElement.dataset.favoriteControlsBound = 'true';
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-favorite-control], #player-like-form');
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        button?.setAttribute('disabled', '');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            const result = await response.json();
            if (!Number.isInteger(result.trackId)
                || typeof result.liked !== 'boolean'
                || !Number.isInteger(result.favoriteCount)
                || result.favoriteCount < 0) {
                throw new Error('Réponse Like invalide.');
            }

            updateFavoriteControls(result);
        } catch (error) {
            console.error('Impossible de mettre à jour le Like.', error);
            window.alert('Le Like n’a pas pu être enregistré. Veuillez réessayer.');
        } finally {
            button?.removeAttribute('disabled');
        }
    });
};

const updateSubscribeControls = ({ artistId, subscribed, subscriberCount }) => {
    const normalizedArtistId = String(artistId);
    document.querySelectorAll('[data-artist-id]').forEach((element) => {
        if (element.dataset.artistId !== normalizedArtistId) {
            return;
        }

        element.dataset.subscribed = subscribed ? 'true' : 'false';
        element.dataset.subscriberCount = String(subscriberCount);
    });

    document.querySelectorAll('[data-subscribe-control]').forEach((control) => {
        if (control.dataset.artistId !== normalizedArtistId) {
            return;
        }

        const button = control.matches('form') ? control.querySelector('button') : control;
        button?.classList.toggle('is-subscribed', subscribed);
        button?.setAttribute('aria-pressed', subscribed ? 'true' : 'false');
        const label = control.querySelector('.subscribe-button__label');
        const count = control.querySelector('.subscribe-button__count');
        if (label) {
            label.textContent = subscribed ? 'Subscribed' : 'Subscribe';
        }
        if (count) {
            count.textContent = String(subscriberCount);
        }
    });

    const playerButton = document.getElementById('player-subscribe-button');
    if (playerButton?.dataset.artistId === normalizedArtistId) {
        updatePlayerSubscribeButton(subscribed, subscriberCount);
    }
};

const updatePlayerSubscribeButton = (subscribed, subscriberCount) => {
    const button = document.getElementById('player-subscribe-button');
    const label = document.getElementById('player-subscribe-label');
    const count = document.getElementById('player-subscribe-count');

    button?.classList.toggle('is-subscribed', subscribed);
    button?.setAttribute('aria-pressed', subscribed ? 'true' : 'false');
    if (label) {
        label.textContent = subscribed ? 'Subscribed' : 'Subscribe';
    }
    if (count) {
        count.textContent = String(subscriberCount);
    }
};

const initSubscribeControls = () => {
    if (document.documentElement.dataset.subscribeControlsBound === 'true') {
        return;
    }

    document.documentElement.dataset.subscribeControlsBound = 'true';
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-subscribe-control], #player-subscribe-form');
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        button?.setAttribute('disabled', '');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            const result = await response.json();
            if (!Number.isInteger(result.artistId)
                || typeof result.subscribed !== 'boolean'
                || !Number.isInteger(result.subscriberCount)) {
                throw new Error('Réponse abonnement invalide.');
            }

            updateSubscribeControls(result);
        } catch (error) {
            console.error('Impossible de mettre à jour l’abonnement.', error);
            window.alert('L’abonnement n’a pas pu être mis à jour. Veuillez réessayer.');
        } finally {
            button?.removeAttribute('disabled');
        }
    });
};

const updatePlayerLikeButton = (liked, favoriteCount) => {
    const button = document.getElementById('player-like-button');
    const label = document.getElementById('player-like-label');
    const count = document.getElementById('player-like-count');

    if (button) {
        button.classList.toggle('is-liked', liked);
        button.setAttribute('aria-pressed', liked ? 'true' : 'false');
        button.setAttribute('aria-label', liked ? 'Retirer mon Like' : 'Liker ce morceau');
    }
    if (label) {
        label.textContent = liked ? 'Liked' : 'Like';
    }
    if (count) {
        count.textContent = String(favoriteCount);
    }
};

let commentRequestSequence = 0;

const formatCommentDate = (value) => {
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return new Intl.DateTimeFormat('fr-FR', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date);
};

const renderTrackComments = (comments) => {
    const list = document.getElementById('track-comments-list');
    const status = document.getElementById('track-comments-status');
    if (!list || !status) {
        return;
    }

    list.replaceChildren();
    comments.forEach((comment) => {
        if (typeof comment?.content !== 'string' || typeof comment?.author !== 'string') {
            return;
        }

        const article = document.createElement('article');
        article.className = 'track-comment';

        const header = document.createElement('div');
        header.className = 'track-comment__header';

        const author = document.createElement('strong');
        author.textContent = comment.author;

        const date = document.createElement('time');
        date.dateTime = comment.createdAt || '';
        date.textContent = formatCommentDate(comment.createdAt);

        const content = document.createElement('p');
        content.textContent = comment.content;

        header.append(author, date);
        article.append(header, content);
        list.append(article);
    });

    status.textContent = comments.length === 0 ? 'No comments yet. Be the first to share what this song means to you.' : '';
};

const loadTrackComments = async (row) => {
    const panel = document.getElementById('track-comments');
    const status = document.getElementById('track-comments-status');
    const count = document.getElementById('track-comments-count');
    const form = document.getElementById('track-comment-form');
    const commentUrl = row?.dataset.commentUrl || '';
    const trackId = row?.dataset.trackId || '';

    if (!panel || !status || !count || !commentUrl || !trackId) {
        if (panel) {
            panel.hidden = true;
        }
        return;
    }

    const requestSequence = ++commentRequestSequence;
    panel.hidden = false;
    status.textContent = 'Loading comments…';
    if (form) {
        form.dataset.commentUrl = commentUrl;
        form.dataset.commentToken = row.dataset.commentToken || '';
        form.dataset.trackId = trackId;
    }

    try {
        const response = await fetch(commentUrl, {
            headers: {
                Accept: 'application/json',
            },
            credentials: 'same-origin',
        });
        if (!response.ok) {
            throw new Error(`Erreur HTTP ${response.status}`);
        }

        const result = await response.json();
        if (requestSequence !== commentRequestSequence) {
            return;
        }
        if (!Array.isArray(result.comments) || !Number.isInteger(result.total)) {
            throw new Error('Réponse commentaires invalide.');
        }

        count.textContent = `${result.total} comment${result.total === 1 ? '' : 's'}`;
        renderTrackComments(result.comments);
    } catch (error) {
        if (requestSequence === commentRequestSequence) {
            console.error('Impossible de charger les commentaires.', error);
            status.textContent = 'Comments could not be loaded. Please try again.';
            document.getElementById('track-comments-list')?.replaceChildren();
        }
    }
};

const initTrackCommentForm = () => {
    if (document.documentElement.dataset.trackCommentFormBound === 'true') {
        return;
    }

    document.documentElement.dataset.trackCommentFormBound = 'true';
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('#track-comment-form');
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        event.preventDefault();
        const contentInput = form.querySelector('#track-comment-content');
        const submitButton = form.querySelector('#track-comment-submit');
        const errorElement = document.getElementById('track-comment-error');
        const content = contentInput?.value.trim() || '';

        if (!form.dataset.commentUrl || !form.dataset.commentToken) {
            return;
        }
        if (content.length < 2 || content.length > 500) {
            if (errorElement) {
                errorElement.textContent = 'Your comment must contain between 2 and 500 characters.';
            }
            return;
        }

        if (errorElement) {
            errorElement.textContent = '';
        }
        submitButton?.setAttribute('disabled', '');

        try {
            const response = await fetch(form.dataset.commentUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': form.dataset.commentToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ content }),
            });

            if (!response.ok) {
                let message = 'Your comment could not be published. Please try again.';
                try {
                    const problem = await response.json();
                    if (typeof problem.detail === 'string') {
                        message = problem.detail;
                    }
                } catch {
                    // Keep the generic message when the response is not JSON.
                }
                throw new Error(message);
            }

            const result = await response.json();
            if (!result.comment || !Number.isInteger(result.total)) {
                throw new Error('Invalid comment response.');
            }

            const list = document.getElementById('track-comments-list');
            const status = document.getElementById('track-comments-status');
            const count = document.getElementById('track-comments-count');
            list?.prepend(createCommentElement(result.comment));
            if (status) {
                status.textContent = '';
            }
            if (count) {
                count.textContent = `${result.total} comment${result.total === 1 ? '' : 's'}`;
            }
            if (contentInput) {
                contentInput.value = '';
                contentInput.focus();
            }
        } catch (error) {
            console.error('Impossible de publier le commentaire.', error);
            if (errorElement) {
                errorElement.textContent = error instanceof Error ? error.message : 'Your comment could not be published.';
            }
        } finally {
            submitButton?.removeAttribute('disabled');
        }
    });
};

const createCommentElement = (comment) => {
    const article = document.createElement('article');
    article.className = 'track-comment';
    const header = document.createElement('div');
    header.className = 'track-comment__header';
    const author = document.createElement('strong');
    author.textContent = comment.author || 'Listener';
    const date = document.createElement('time');
    date.dateTime = comment.createdAt || '';
    date.textContent = formatCommentDate(comment.createdAt);
    const content = document.createElement('p');
    content.textContent = comment.content || '';
    header.append(author, date);
    article.append(header, content);

    return article;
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

const initGlobalSearch = () => {
    document.querySelectorAll('[data-global-search]').forEach((root) => {
        if (root.dataset.searchInitialized === 'true') {
            return;
        }
        root.dataset.searchInitialized = 'true';

        const input = root.querySelector('input[type="search"]');
        const suggestions = root.querySelector('.global-search__suggestions');
        if (!(input instanceof HTMLInputElement) || !suggestions) {
            return;
        }

        let timer = null;
        let requestId = 0;

        const closeSuggestions = () => {
            suggestions.hidden = true;
            suggestions.replaceChildren();
            input.setAttribute('aria-expanded', 'false');
        };

        const appendGroup = (label, items) => {
            if (!Array.isArray(items) || items.length === 0) {
                return;
            }

            const group = document.createElement('section');
            group.className = 'global-search__group';
            const title = document.createElement('span');
            title.className = 'global-search__group-title';
            title.textContent = label;
            group.append(title);

            items.forEach((item) => {
                if (typeof item?.title !== 'string' || typeof item?.url !== 'string') {
                    return;
                }
                const link = document.createElement('a');
                link.className = 'global-search__suggestion';
                link.href = item.url;
                link.setAttribute('role', 'option');

                const content = document.createElement('span');
                const name = document.createElement('strong');
                name.textContent = item.title;
                content.append(name);
                if (typeof item.subtitle === 'string' && item.subtitle !== '') {
                    const subtitle = document.createElement('small');
                    subtitle.textContent = item.subtitle;
                    content.append(subtitle);
                }
                link.append(content);
                group.append(link);
            });
            suggestions.append(group);
        };

        input.addEventListener('input', () => {
            window.clearTimeout(timer);
            const query = input.value.trim();
            if (query.length < 2) {
                closeSuggestions();
                return;
            }

            timer = window.setTimeout(async () => {
                const currentRequest = ++requestId;
                const url = new URL(root.dataset.suggestionsUrl || '/search/suggestions', window.location.origin);
                url.searchParams.set('q', query);
                try {
                    const response = await fetch(url, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    if (!response.ok) {
                        throw new Error(`Erreur HTTP ${response.status}`);
                    }
                    const result = await response.json();
                    if (currentRequest !== requestId) {
                        return;
                    }
                    suggestions.replaceChildren();
                    appendGroup('Tracks', result.tracks);
                    appendGroup('Artists', result.artists);
                    appendGroup('Playlists', result.playlists);
                    suggestions.hidden = suggestions.childElementCount === 0;
                    input.setAttribute('aria-expanded', suggestions.hidden ? 'false' : 'true');
                } catch (error) {
                    if (currentRequest === requestId) {
                        console.error('Impossible de charger les suggestions.', error);
                        closeSuggestions();
                    }
                }
            }, 250);
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeSuggestions();
            }
        });

        document.addEventListener('click', (event) => {
            if (!root.contains(event.target)) {
                closeSuggestions();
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
    const playerLikeForm = document.getElementById('player-like-form');
    const playerLikeButton = document.getElementById('player-like-button');
    const playerLikeToken = document.getElementById('player-like-token');
    const playerLikeLogin = document.getElementById('player-like-login');
    const playerSubscribeForm = document.getElementById('player-subscribe-form');
    const playerSubscribeButton = document.getElementById('player-subscribe-button');
    const playerSubscribeToken = document.getElementById('player-subscribe-token');
    const playerSubscribeLogin = document.getElementById('player-subscribe-login');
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
        loadTrackComments(row);

        const trackId = row.dataset.trackId || '';
        const favoriteCount = Math.max(0, Number.parseInt(row.dataset.favoriteCount || '0', 10) || 0);
        const favoriteControl = document.querySelector(`form[data-favorite-control][data-track-id="${CSS.escape(trackId)}"]`);
        const favoriteButton = favoriteControl?.querySelector('button[type="submit"]');
        const liked = favoriteButton?.dataset.liked === 'true';

        if (playerLikeForm && favoriteControl && playerLikeButton && playerLikeToken) {
            playerLikeForm.hidden = false;
            playerLikeForm.action = favoriteControl.action;
            playerLikeToken.value = favoriteControl.querySelector('input[name="_token"]')?.value || '';
            playerLikeButton.dataset.trackId = trackId;
            updatePlayerLikeButton(liked, favoriteCount);
        }
        if (playerLikeLogin) {
            playerLikeLogin.dataset.trackId = trackId;
            const playerLikeCount = document.getElementById('player-like-count');
            if (playerLikeCount) {
                playerLikeCount.textContent = String(favoriteCount);
            }
        }

        const artistId = row.dataset.artistId || '';
        const subscriberCount = Math.max(0, Number.parseInt(row.dataset.subscriberCount || '0', 10) || 0);
        const subscribed = row.dataset.subscribed === 'true';
        if (playerSubscribeForm && playerSubscribeButton && playerSubscribeToken && row.dataset.subscribeUrl && artistId) {
            playerSubscribeForm.hidden = false;
            playerSubscribeForm.action = row.dataset.subscribeUrl;
            playerSubscribeToken.value = row.dataset.subscribeToken || '';
            playerSubscribeButton.dataset.artistId = artistId;
            updatePlayerSubscribeButton(subscribed, subscriberCount);
        }
        if (playerSubscribeLogin) {
            playerSubscribeLogin.dataset.artistId = artistId;
            const playerSubscribeCount = document.getElementById('player-subscribe-count');
            if (playerSubscribeCount) {
                playerSubscribeCount.textContent = String(subscriberCount);
            }
        }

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
    initFavoriteControls();
    initSubscribeControls();
    initTrackCommentForm();
    initGlobalSearch();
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
    initFavoriteControls();
    initSubscribeControls();
    initTrackCommentForm();
    initGlobalSearch();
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
    initFavoriteControls();
    initSubscribeControls();
    initTrackCommentForm();
    initGlobalSearch();
    initHeaderDropdowns();
    initHomePlayer();
    initStandaloneListenTracking();
});

document.addEventListener('turbo:render', () => {
    initFavoriteControls();
    initSubscribeControls();
    initTrackCommentForm();
    initGlobalSearch();
    initHeaderDropdowns();
    initHomePlayer();
    initStandaloneListenTracking();
});

console.log('Konvix Music - bootstrap chargé via AssetMapper.');
