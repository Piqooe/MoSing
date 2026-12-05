const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-autosubmit]')) event.target.form?.requestSubmit();
});

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-close-dialog]')) {
        event.target.closest('dialog')?.close();
        return;
    }
    if (event.target instanceof HTMLDialogElement) {
        const r = event.target.getBoundingClientRect();
        const inside = event.clientX >= r.left && event.clientX <= r.right && event.clientY >= r.top && event.clientY <= r.bottom;
        if (!inside) event.target.close();
    }
    $$('details[open]').forEach((d) => {
        if (!d.contains(event.target)) d.open = false;
    });
});

const toast = $('[data-admin-toast]');
let toastTimer;

const showToast = (message) => {
    if (!toast) return;
    if (message) $('[data-admin-toast-message]', toast).textContent = message;
    toast.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toast.hidden = true; }, 4500);
};

if (toast) {
    $('[data-admin-toast-close]', toast).addEventListener('click', () => { toast.hidden = true; });
    if (!toast.hidden) showToast();
}

const tooLarge = (input, file) => {
    const max = Number(input.dataset.maxSize);
    if (!file || !max || file.size <= max) return false;
    input.value = '';
    showToast(`“${file.name}” terlalu besar. Maksimal ${Math.round(max / 1024 / 1024)} MB.`);
    return true;
};

const setCover = (dialog, url) => {
    const img = $('[data-cover-preview]', dialog);
    const empty = $('[data-cover-empty]', dialog);
    if (!img) return;
    img.hidden = !url;
    if (url) img.src = url;
    else img.removeAttribute('src');
    if (empty) empty.hidden = Boolean(url);
};

const resetAudio = (dialog) => {
    const card = $('[data-audio-card]', dialog);
    if (card) card.hidden = true;
};

const showAudioName = (dialog, name, meta = 'Current file · choose a new one to replace it') => {
    const card = $('[data-audio-card]', dialog);
    if (!card || !name) return;
    $('[data-audio-name]', card).textContent = name;
    $('[data-audio-meta]', card).textContent = meta;
    card.hidden = false;
};

const fillField = (form, name, value) => {
    const field = form.querySelector(`[data-field="${name}"]`);
    if (!field) return;
    if (field.type === 'checkbox') field.checked = Boolean(value);
    else field.value = value ?? '';
};

const openFormModal = (trigger) => {
    const dialog = document.getElementById(trigger.dataset.openModal);
    if (!dialog) return;
    const form = $('form', dialog);
    const editing = trigger.dataset.mode === 'edit';

    form.reset();
    $$('[role="alert"]', dialog).forEach((el) => el.remove());
    resetAudio(dialog);
    setCover(dialog, null);

    form.action = editing ? trigger.dataset.action : dialog.dataset.createAction;
    $('[data-method]', form).value = editing ? 'PUT' : 'POST';
    $('[data-record-id]', form).value = editing ? trigger.dataset.id : '';
    $('[data-action-input]', form).value = editing ? trigger.dataset.action : '';
    $('[data-modal-title]', dialog).textContent = editing ? dialog.dataset.editTitle : dialog.dataset.createTitle;

    if (editing) {
        const record = JSON.parse(trigger.dataset.record || '{}');
        Object.entries(record).forEach(([key, value]) => fillField(form, key, value));
        setCover(dialog, record.cover);
        showAudioName(dialog, record.audio);
    }

    filterAlbums(dialog);
    dialog.showModal();
};

document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-open-modal]');
    if (trigger) openFormModal(trigger);
});

$$('dialog[data-reopen]').forEach((dialog) => {
    const form = $('form', dialog);
    const action = $('[data-action-input]', form).value;
    if (action) {
        form.action = action;
        $('[data-method]', form).value = 'PUT';
        $('[data-modal-title]', dialog).textContent = dialog.dataset.editTitle;
    }
    filterAlbums(dialog);
    dialog.showModal();
});

function filterAlbums(dialog) {
    const artist = $('[data-artist-select] select', dialog);
    const album = $('[data-album-select]', dialog);
    if (!artist || !album) return;
    $$('option[data-artist]', album).forEach((option) => {
        option.hidden = Boolean(artist.value) && option.dataset.artist !== artist.value;
    });
    if (album.selectedOptions[0]?.hidden) album.value = '';
}

document.addEventListener('change', (event) => {
    if (event.target.closest('[data-artist-select]')) filterAlbums(event.target.closest('dialog'));
});

document.addEventListener('change', (event) => {
    const input = event.target;
    if (!input.matches('[data-cover-input]')) return;
    const file = input.files?.[0];
    if (tooLarge(input, file)) return setCover(input.closest('dialog'), null);
    setCover(input.closest('dialog'), file ? URL.createObjectURL(file) : null);
});

const formatSize = (bytes) => `${(bytes / 1024 / 1024).toFixed(1)} MB`;
const formatDuration = (seconds) => `${Math.floor(seconds / 60)}:${String(Math.round(seconds % 60)).padStart(2, '0')}`;

const handleAudio = (input) => {
    const dialog = input.closest('dialog');
    const file = input.files?.[0];
    if (!file || tooLarge(input, file)) return resetAudio(dialog);

    showAudioName(dialog, file.name, `${formatSize(file.size)} · ready to upload`);

    const audio = new Audio();
    audio.preload = 'metadata';
    audio.src = URL.createObjectURL(file);
    audio.addEventListener('loadedmetadata', () => {
        if (Number.isFinite(audio.duration)) {
            fillField(input.form, 'duration', formatDuration(audio.duration));
            showAudioName(dialog, file.name, `${formatSize(file.size)} · ${formatDuration(audio.duration)} · ready to upload`);
        }
        URL.revokeObjectURL(audio.src);
    }, { once: true });

    const title = input.form.querySelector('[data-field="title"]');
    if (title && !title.value) {
        title.value = file.name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
    }
};

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-audio-input]')) handleAudio(event.target);
});

document.addEventListener('click', (event) => {
    const clear = event.target.closest('[data-audio-clear]');
    if (!clear) return;
    const dialog = clear.closest('dialog');
    const input = $('[data-audio-input]', dialog);
    input.value = '';
    resetAudio(dialog);
});

$$('[data-dropzone]').forEach((zone) => {
    const input = $('[data-audio-input]', zone);
    ['dragenter', 'dragover'].forEach((type) => zone.addEventListener(type, (event) => {
        event.preventDefault();
        zone.dataset.dragging = '';
    }));
    ['dragleave', 'drop'].forEach((type) => zone.addEventListener(type, () => delete zone.dataset.dragging));
    zone.addEventListener('drop', (event) => {
        event.preventDefault();
        if (!event.dataTransfer?.files.length) return;
        input.files = event.dataTransfer.files;
        handleAudio(input);
    });
});

const confirmDialog = $('[data-confirm-dialog]');

const openConfirm = ({ action, method = 'DELETE', title, body, label, extra = [] }) => {
    const form = $('[data-confirm-form]', confirmDialog);
    form.action = action;
    $('input[name="_method"]', form).value = method;
    $('[data-confirm-title]', confirmDialog).textContent = title;
    $('[data-confirm-body]', confirmDialog).textContent = body;
    $('[data-confirm-submit]', confirmDialog).textContent = label;

    const holder = $('[data-confirm-extra]', form);
    holder.replaceChildren(...extra.map(([name, value]) => Object.assign(document.createElement('input'), { type: 'hidden', name, value })));

    confirmDialog.showModal();
};

document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-confirm-action]:not([data-bulk-delete])');
    if (!trigger) return;
    trigger.closest('details')?.removeAttribute('open');
    openConfirm({
        action: trigger.dataset.confirmAction,
        title: trigger.dataset.confirmTitle,
        body: trigger.dataset.confirmBody,
        label: trigger.dataset.confirmLabel || 'Delete',
    });
});

const bulkBar = $('[data-bulk-bar]');

if (bulkBar) {
    const checks = () => $$('[data-row-check]');
    const selected = () => checks().filter((c) => c.checked);
    const selectAll = $('[data-select-all]');

    const sync = () => {
        const count = selected().length;
        bulkBar.hidden = count === 0;
        $('[data-bulk-count]', bulkBar).textContent = count;
        if (selectAll) {
            selectAll.checked = count > 0 && count === checks().length;
            selectAll.indeterminate = count > 0 && count < checks().length;
        }
    };

    document.addEventListener('change', (event) => {
        if (event.target === selectAll) checks().forEach((c) => { c.checked = selectAll.checked; });
        if (event.target.matches('[data-row-check], [data-select-all]')) sync();
    });

    $('[data-bulk-clear]', bulkBar).addEventListener('change', (event) => {
        event.target.checked = true;
        checks().forEach((c) => { c.checked = false; });
        sync();
    });

    $('[data-bulk-delete]', bulkBar).addEventListener('click', (event) => {
        const rows = selected();
        const titles = rows.map((c) => `“${c.dataset.title}”`);
        const named = titles.length <= 3 ? titles.join(titles.length === 2 ? ' and ' : ', ') : `${titles.length} songs`;
        openConfirm({
            action: event.currentTarget.dataset.confirmAction,
            method: 'POST',
            title: `Delete ${rows.length} ${rows.length === 1 ? 'song' : 'songs'}?`,
            body: `${named} will be permanently removed from the catalog, playlists and listeners' libraries. This action cannot be undone.`,
            label: rows.length === 1 ? 'Delete song' : 'Delete songs',
            extra: [['action', 'delete'], ...rows.map((c) => ['ids[]', c.value])],
        });
    });

    sync();
}
