const STORAGE_KEY = 'mosing:player';
const root = document.querySelector('[data-player]');

const all = (selector) => [...document.querySelectorAll(selector)];

const formatTime = (value) => {
    const seconds = Math.max(0, Math.floor(Number(value) || 0));
    return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
};

const readSaved = () => {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_KEY)) || {};
    } catch {
        return {};
    }
};

if (root) {
    const audio = new Audio();
    audio.preload = 'metadata';

    const saved = readSaved();
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const state = {
        queue: [],
        index: -1,
        source: null,
        counted: false,
        seeking: false,
        shuffle: Boolean(saved.shuffle),
        repeat: ['off', 'all', 'one'].includes(saved.repeat) ? saved.repeat : 'off',
    };

    audio.volume = typeof saved.volume === 'number' ? Math.min(1, Math.max(0, saved.volume)) : 0.7;
    audio.muted = Boolean(saved.muted);

    const current = () => state.queue[state.index] ?? null;
    const toast = (message) => window.MoSingToast?.(message);

    const persist = () => {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({
                ids: state.queue.map((song) => song.id),
                index: state.index,
                time: Math.floor(audio.currentTime || 0),
                playing: !audio.paused,
                volume: audio.volume,
                muted: audio.muted,
                shuffle: state.shuffle,
                repeat: state.repeat,
            }));
        } catch {}
    };

    const fetchQueue = async (params) => {
        const url = new URL(root.dataset.queueUrl, window.location.origin);
        Object.entries(params).forEach(([key, value]) => url.searchParams.set(key, value));

        const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error(`Queue request failed: ${response.status}`);

        return (await response.json()).data ?? [];
    };

    const highlightRows = () => {
        const id = String(current()?.id ?? '');
        all('[data-song-row]').forEach((row) => {
            row.toggleAttribute('data-active', id !== '' && row.dataset.songRow === id);
        });
    };

    const isLiked = (song) => {
        const other = document.querySelector(`[data-song-like][data-song-id="${song.id}"]:not([data-player-like])`);
        return other ? other.dataset.songLiked === 'true' : Boolean(song.is_liked);
    };

    const updateMediaSession = () => {
        const song = current();
        if (!song || !('mediaSession' in navigator)) return;

        navigator.mediaSession.metadata = new MediaMetadata({
            title: song.title,
            artist: song.artist ?? '',
            artwork: song.cover_url ? [{ src: new URL(song.cover_url, window.location.origin).href }] : [],
        });
    };

    const renderSong = () => {
        const song = current();
        all('[data-player-shell]').forEach((shell) => { shell.hidden = !song; });
        if (!song) return;

        all('[data-player-cover]').forEach((el) => { el.innerHTML = song.cover_html; });
        all('[data-player-title]').forEach((el) => {
            el.textContent = song.title;
            if (el.tagName === 'A') el.href = song.album_url ?? '#';
        });
        all('[data-player-title-link]').forEach((el) => { el.href = song.album_url ?? '#'; });
        all('[data-player-artist]').forEach((el) => {
            el.textContent = song.artist ?? '';
            if (el.tagName === 'A') el.href = song.artist_url ?? '#';
        });

        const liked = isLiked(song);
        all('[data-player-like]').forEach((el) => {
            el.dataset.songId = String(song.id);
            el.dataset.songTitle = song.title;
            el.dataset.songLikeUrl = song.like_url;
            el.dataset.songLiked = String(liked);
        });
        all('[data-player-shell]').forEach((shell) => window.MoSingLikes?.initialize(shell));

        all('[data-player-duration]').forEach((el) => { el.textContent = formatTime(song.duration); });
        highlightRows();
        updateMediaSession();
    };

    const renderPlayState = () => {
        const playing = !audio.paused;
        all('[data-player-toggle]').forEach((button) => {
            button.setAttribute('aria-label', playing ? 'Pause' : 'Play');
            button.querySelector('[data-icon-play]')?.classList.toggle('hidden', playing);
            button.querySelector('[data-icon-pause]')?.classList.toggle('hidden', !playing);
        });
        if ('mediaSession' in navigator) navigator.mediaSession.playbackState = playing ? 'playing' : 'paused';
    };

    const duration = () => (Number.isFinite(audio.duration) && audio.duration > 0 ? audio.duration : current()?.duration || 0);

    const renderProgress = (time = audio.currentTime) => {
        const total = duration();
        const percent = total ? Math.min(100, (time / total) * 100) : 0;

        all('[data-player-progress]').forEach((el) => { el.style.width = `${percent}%`; });
        all('[data-player-thumb]').forEach((el) => { el.style.left = `${percent}%`; });
        all('[data-player-current]').forEach((el) => { el.textContent = formatTime(time); });
        all('[data-player-duration]').forEach((el) => { el.textContent = formatTime(total); });

        if (state.seeking) return;
        all('[data-player-seek]').forEach((input) => {
            input.max = String(Math.max(1, Math.floor(total)));
            input.value = String(Math.floor(time));
            input.setAttribute('aria-valuetext', `${formatTime(time)} of ${formatTime(total)}`);
        });
    };

    const renderModes = () => {
        all('[data-player-shuffle]').forEach((button) => button.setAttribute('aria-pressed', String(state.shuffle)));
        all('[data-player-repeat]').forEach((button) => {
            button.setAttribute('aria-pressed', String(state.repeat !== 'off'));
            button.setAttribute('aria-label', { off: 'Repeat', all: 'Repeat one', one: 'Turn off repeat' }[state.repeat]);
            button.querySelector('[data-icon-repeat]')?.classList.toggle('hidden', state.repeat === 'one');
            button.querySelector('[data-icon-repeat-one]')?.classList.toggle('hidden', state.repeat !== 'one');
        });

        const volume = audio.muted ? 0 : Math.round(audio.volume * 100);
        all('[data-player-volume]').forEach((input) => { input.value = String(volume); });
        all('[data-player-volume-fill]').forEach((el) => { el.style.width = `${volume}%`; });
        all('[data-player-mute]').forEach((button) => {
            const muted = audio.muted || audio.volume === 0;
            button.setAttribute('aria-pressed', String(muted));
            button.setAttribute('aria-label', muted ? 'Unmute' : 'Mute');
            button.querySelector('[data-icon-volume]')?.classList.toggle('hidden', muted);
            button.querySelector('[data-icon-muted]')?.classList.toggle('hidden', !muted);
        });
    };

    const play = async () => {
        try {
            await audio.play();
        } catch (error) {
            renderPlayState();
            if (!['AbortError', 'NotAllowedError'].includes(error.name)) {
                console.error('Unable to play song:', error);
                toast('Lagu ini tidak bisa diputar.');
            }
        }
    };

    const load = async (index, { autoplay = true, time = 0 } = {}) => {
        state.index = index;
        state.counted = time > 0;

        const song = current();
        if (!song) return;

        audio.src = time > 0 ? `${song.audio_url}#t=${time}` : song.audio_url;
        renderSong();
        renderProgress(time);

        if (autoplay) await play();
        else renderPlayState();
        persist();
    };

    const startQueue = (songs, { startId = null, source = null } = {}) => {
        if (!songs.length) {
            toast('Belum ada lagu yang bisa diputar di sini.');
            return;
        }

        let index = startId === null ? 0 : songs.findIndex((song) => String(song.id) === String(startId));
        if (index < 0) {
            toast('Lagu ini belum punya file audio.');
            return;
        }
        if (startId === null && state.shuffle) index = Math.floor(Math.random() * songs.length);

        state.queue = songs;
        state.source = source;
        void load(index);
    };

    const togglePlayback = () => {
        if (!current()) return;
        if (audio.paused) void play();
        else audio.pause();
    };

    const next = (auto = false) => {
        if (!state.queue.length) return;

        if (auto && state.repeat === 'one') {
            audio.currentTime = 0;
            void play();
            return;
        }

        let index = state.index + 1;
        if (state.shuffle && state.queue.length > 1) {
            do {
                index = Math.floor(Math.random() * state.queue.length);
            } while (index === state.index);
        }

        if (index >= state.queue.length) {
            if (auto && state.repeat === 'off') {
                audio.pause();
                audio.currentTime = 0;
                persist();
                return;
            }
            index = 0;
        }

        void load(index);
    };

    const previous = () => {
        if (!state.queue.length) return;

        if (audio.currentTime > 3 || state.queue.length === 1) {
            audio.currentTime = 0;
            return;
        }

        void load((state.index - 1 + state.queue.length) % state.queue.length);
    };

    const withBusy = async (button, task) => {
        if (button.dataset.busy) return;
        button.dataset.busy = '';
        try {
            await task();
        } catch (error) {
            console.error('Unable to start playback:', error);
            toast('Gagal memuat lagu. Coba lagi.');
        } finally {
            delete button.dataset.busy;
        }
    };

    const playSongButton = (button) => {
        const id = button.dataset.playSong;
        if (String(current()?.id) === id) {
            togglePlayback();
            return;
        }

        const container = button.closest('[data-play-queue]');
        const ids = container
            ? [...new Set([...container.querySelectorAll('[data-play-song]')]
                .filter((el) => !el.closest('[hidden]'))
                .map((el) => el.dataset.playSong))]
            : [id];

        void withBusy(button, async () => startQueue(await fetchQueue({ songs: ids.join(',') }), { startId: id }));
    };

    const playCollectionButton = (button) => {
        const key = button.dataset.playCollection;
        if (key && state.source === key && current()) {
            togglePlayback();
            return;
        }

        const [type, id] = key.split(':');
        const params = type === 'liked' ? { liked: 1 } : { [type]: id };

        void withBusy(button, async () => startQueue(await fetchQueue(params), { source: key }));
    };

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;

        const songButton = target.closest('[data-play-song]');
        if (songButton) {
            event.preventDefault();
            playSongButton(songButton);
            return;
        }

        const collectionButton = target.closest('[data-play-collection]');
        if (collectionButton) {
            event.preventDefault();
            playCollectionButton(collectionButton);
            return;
        }

        if (target.closest('[data-player-toggle]')) togglePlayback();
        else if (target.closest('[data-player-next]')) next();
        else if (target.closest('[data-player-prev]')) previous();
        else if (target.closest('[data-player-shuffle]')) {
            state.shuffle = !state.shuffle;
            renderModes();
            persist();
        } else if (target.closest('[data-player-repeat]')) {
            state.repeat = { off: 'all', all: 'one', one: 'off' }[state.repeat];
            renderModes();
            persist();
        } else if (target.closest('[data-player-mute]')) {
            if (audio.muted || audio.volume === 0) {
                audio.muted = false;
                if (audio.volume === 0) audio.volume = 0.7;
            } else {
                audio.muted = true;
            }
        }
    });

    document.addEventListener('input', (event) => {
        const input = event.target;
        if (input.matches?.('[data-player-seek]')) {
            state.seeking = true;
            renderProgress(Number(input.value));
        } else if (input.matches?.('[data-player-volume]')) {
            audio.volume = Number(input.value) / 100;
            audio.muted = audio.volume === 0;
        }
    });

    document.addEventListener('change', (event) => {
        const input = event.target;
        if (!input.matches?.('[data-player-seek]')) return;
        if (current()) audio.currentTime = Number(input.value);
        state.seeking = false;
        renderProgress();
    });

    document.addEventListener('keydown', (event) => {
        if (event.code !== 'Space' || event.repeat || !current()) return;
        if (event.target.closest?.('input, textarea, select, button, a, [contenteditable="true"]')) return;
        event.preventDefault();
        togglePlayback();
    });

    let lastSaved = 0;
    audio.addEventListener('timeupdate', () => {
        renderProgress();
        if (Date.now() - lastSaved > 5000) {
            lastSaved = Date.now();
            persist();
        }
    });
    audio.addEventListener('loadedmetadata', () => renderProgress());
    audio.addEventListener('play', () => { renderPlayState(); persist(); });
    audio.addEventListener('pause', () => { renderPlayState(); persist(); });
    audio.addEventListener('ended', () => next(true));
    audio.addEventListener('volumechange', () => { renderModes(); persist(); });
    audio.addEventListener('error', () => {
        if (!audio.getAttribute('src')) return;
        renderPlayState();
        toast(`File audio “${current()?.title ?? 'lagu ini'}” tidak bisa dimuat.`);
    });
    audio.addEventListener('playing', () => {
        const song = current();
        if (!song || state.counted) return;
        state.counted = true;

        fetch(`${root.dataset.playUrl}/${song.id}/play`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken ?? '', 'X-Requested-With': 'XMLHttpRequest' },
        }).catch(() => {});
    });

    window.addEventListener('pagehide', persist);

    if ('mediaSession' in navigator) {
        const handlers = {
            play: () => void play(),
            pause: () => audio.pause(),
            previoustrack: previous,
            nexttrack: () => next(),
            seekto: (details) => { audio.currentTime = details.seekTime; },
        };
        Object.entries(handlers).forEach(([action, handler]) => {
            try {
                navigator.mediaSession.setActionHandler(action, handler);
            } catch {}
        });
    }

    new MutationObserver(highlightRows).observe(document.body, { childList: true, subtree: true });

    const restore = async () => {
        renderModes();
        renderPlayState();

        try {
            const ids = Array.isArray(saved.ids) ? saved.ids : [];
            if (ids.length) {
                const songs = await fetchQueue({ songs: ids.join(',') });
                const savedId = ids[saved.index];
                const index = songs.findIndex((song) => song.id === savedId);

                if (songs.length) {
                    state.queue = songs;
                    await load(Math.max(0, index), {
                        autoplay: Boolean(saved.playing),
                        time: index >= 0 ? Number(saved.time) || 0 : 0,
                    });
                    return;
                }
            }

            if (root.dataset.initialSong) {
                const songs = await fetchQueue({ songs: root.dataset.initialSong });
                if (songs.length) {
                    state.queue = songs;
                    await load(0, { autoplay: false });
                }
            }
        } catch (error) {
            console.error('Unable to restore player:', error);
        }
    };

    void restore();
}
