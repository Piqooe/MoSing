import './navigation';
import './player';

const scrollRoot = document.querySelector('[data-scroll-root]');
const updateTopbar = () => {
    document.querySelector('[data-topbar]')?.toggleAttribute('data-scrolled', (scrollRoot?.scrollTop ?? 0) > 40);
};

scrollRoot?.addEventListener('scroll', updateTopbar, { passive: true });

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-history]');
    if (!button) return;
    button.dataset.history === 'back' ? history.back() : history.forward();
});

const toast = document.querySelector('[data-toast]');
const toastMessage = toast?.querySelector('[data-toast-message]');
const toastUndo = toast?.querySelector('[data-toast-undo]');
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
const loginUrl = document.querySelector('meta[name="login-url"]')?.content;
let toastTimer;
let undoLike = null;

const syncLikeButton = (button, liked) => {
    const title = button.dataset.songTitle || 'song';
    button.dataset.songLiked = String(liked);
    button.setAttribute('aria-pressed', String(liked));
    button.setAttribute('aria-label', `${liked ? 'Remove' : 'Save'} ${title} ${liked ? 'from' : 'to'} Liked Songs`);
    button.classList.toggle('text-accent', liked);
    button.classList.toggle('text-text-secondary', !liked);
    if (!button.hasAttribute('data-like-persistent')) button.classList.toggle('opacity-0', !liked);
    button.querySelector('svg')?.classList.toggle('fill-current', liked);
};

const renderLikedList = () => {
    const list = document.querySelector('[data-liked-song-list]');
    if (!list) return;

    const rows = [...list.querySelectorAll('[data-liked-song-row]')];
    let count = 0;

    rows.forEach((row) => {
        const button = row.querySelector('[data-song-like]');
        const liked = button?.dataset.songLiked === 'true';
        row.hidden = !liked;
        if (liked) {
            count += 1;
            const number = row.querySelector('[data-track-number]');
            if (number) number.textContent = String(count);
        }
    });

    document.querySelectorAll('[data-liked-count]').forEach((element) => {
        element.textContent = String(count);
    });
    document.querySelectorAll('[data-liked-count-label]').forEach((element) => {
        element.textContent = count === 1 ? 'song' : 'songs';
    });

    const content = document.querySelector('[data-liked-songs-content]');
    const emptyState = document.querySelector('[data-liked-empty]');
    if (content) content.hidden = count === 0;
    if (emptyState) emptyState.hidden = count > 0;
};

const initializeLikeButtons = (root = document) => {
    root.querySelectorAll('[data-song-like]').forEach((button) => {
        syncLikeButton(button, button.dataset.songLiked === 'true');
    });
    renderLikedList();
};

const showToast = (message, undo = null) => {
    if (!toast || !toastMessage || !toastUndo) return;

    clearTimeout(toastTimer);
    toastMessage.textContent = message;
    undoLike = undo;
    toastUndo.hidden = !undo;
    toast.hidden = false;
    toastTimer = setTimeout(() => {
        toast.hidden = true;
        undoLike = null;
    }, 5000);
};

const setSongLike = async (songId, liked, url = null) => {
    const buttons = [...document.querySelectorAll('[data-song-like]')]
        .filter((button) => button.dataset.songId === String(songId));
    const button = buttons[0];
    if (!button) return;

    const previous = button.dataset.songLiked === 'true';
    if (previous === liked) return;

    const endpoint = url || button.dataset.songLikeUrl;
    if (!endpoint || !csrfToken) {
        console.error('Unable to update liked song: missing API URL or CSRF token.');
        showToast('Could not update Liked Songs. Please reload and try again.');
        return;
    }

    buttons.forEach((item) => { item.disabled = true; });

    try {
        const response = await fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ liked }),
        });

        if (response.status === 401) {
            if (loginUrl) {
                window.location.assign(loginUrl);
            } else {
                showToast('Log in to save songs to Liked Songs.');
            }
            return;
        }

        if (!response.ok) {
            throw new Error(`Like request failed: ${response.status}`);
        }

        const data = await response.json();
        if (typeof data.is_liked !== 'boolean') {
            throw new Error('Like response did not include a valid state.');
        }

        document.querySelectorAll('[data-song-like]').forEach((item) => {
            if (item.dataset.songId === String(songId)) {
                syncLikeButton(item, data.is_liked);
            }
        });
        renderLikedList();

        const title = button.dataset.songTitle || 'Song';
        showToast(
            `${data.is_liked ? 'Added' : 'Removed'} ${title} ${data.is_liked ? 'to' : 'from'} Liked Songs`,
            () => setSongLike(songId, previous, endpoint),
        );
    } catch (error) {
        console.error('Unable to update liked song:', error);
        showToast('Could not update Liked Songs. Please try again.');
    } finally {
        buttons.forEach((item) => { item.disabled = false; });
    }
};

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-song-like]');
    if (button) {
        event.preventDefault();

        const songId = button.dataset.songId;
        if (!songId) return;

        void setSongLike(songId, button.dataset.songLiked !== 'true');
        return;
    }

    if (event.target.closest('[data-toast-undo]') && undoLike) {
        undoLike();
        toast.hidden = true;
        undoLike = null;
        clearTimeout(toastTimer);
        return;
    }

    if (event.target.closest('[data-toast-close]') && toast) {
        toast.hidden = true;
        undoLike = null;
        clearTimeout(toastTimer);
    }
});

window.MoSingLikes = { initialize: initializeLikeButtons };
window.MoSingToast = showToast;

const initHome = () => {
    const homeLoading = document.querySelector('[data-home-loading]');
    const homeContent = document.querySelector('[data-home-content]');
    const homeError = document.querySelector('[data-home-error]');
    const homeRetry = document.querySelector('[data-home-retry]');

    if (!homeLoading || !homeContent || !homeError) return;

    const loadHomeContent = async () => {
        homeError.hidden = true;
        homeLoading.hidden = false;
        homeContent.hidden = true;
        homeContent.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(homeContent.dataset.homeUrl, {
                headers: { Accept: 'text/html' },
            });

            if (!response.ok) {
                throw new Error(`Home content request failed: ${response.status}`);
            }

            homeContent.innerHTML = await response.text();
            homeContent.hidden = false;
            homeContent.setAttribute('aria-busy', 'false');
            homeLoading.hidden = true;
            initializeLikeButtons(homeContent);
        } catch (error) {
            console.error('Unable to load Home content:', error);
            homeLoading.hidden = true;
            homeError.hidden = false;
        }
    };

    homeRetry?.addEventListener('click', loadHomeContent);
    loadHomeContent();
};

const initPage = () => {
    updateTopbar();
    initializeLikeButtons();
    initHome();
};

document.addEventListener('mosing:navigated', initPage);
initPage();
