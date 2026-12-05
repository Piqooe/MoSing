const main = document.getElementById('main');
const isAppShell = Boolean(main && document.querySelector('[data-player]'));

const runScripts = (container) => {
    container.querySelectorAll('script').forEach((old) => {
        const script = document.createElement('script');
        [...old.attributes].forEach((attribute) => script.setAttribute(attribute.name, attribute.value));
        script.textContent = old.textContent;
        old.replaceWith(script);
    });
};

const progress = (() => {
    const bar = document.createElement('div');
    bar.className = 'pointer-events-none fixed top-0 left-0 z-[200] h-0.5 w-0 bg-accent opacity-0 transition-[width,opacity] duration-300';
    bar.setAttribute('aria-hidden', 'true');
    document.body.append(bar);

    let timer;
    return {
        start() {
            clearTimeout(timer);
            timer = setTimeout(() => {
                bar.style.transitionDuration = '0s';
                bar.style.width = '0';
                bar.style.opacity = '1';
                requestAnimationFrame(() => {
                    bar.style.transitionDuration = '';
                    bar.style.width = '70%';
                });
            }, 120);
        },
        done() {
            clearTimeout(timer);
            if (bar.style.opacity !== '1') return;
            bar.style.width = '100%';
            setTimeout(() => { bar.style.opacity = '0'; }, 200);
        },
    };
})();

if (isAppShell) {
    let lastUrl = location.href;
    let visitId = 0;

    const swap = (doc) => {
        document.title = doc.title;

        document.querySelectorAll('[data-swap]').forEach((element) => {
            const fresh = doc.querySelector(`[data-swap="${element.dataset.swap}"]`);
            if (fresh) element.innerHTML = fresh.innerHTML;
        });

        const filter = window.libraryFilter?.current();
        if (filter) window.libraryFilter.apply(filter);

        main.innerHTML = doc.getElementById('main').innerHTML;
        runScripts(main);
        document.querySelectorAll('script[data-navigate-rerun]').forEach((script) => {
            const copy = document.createElement('script');
            copy.dataset.navigateRerun = '';
            copy.textContent = script.textContent;
            script.replaceWith(copy);
        });

        document.dispatchEvent(new CustomEvent('mosing:navigated'));
    };

    const visit = async (url, { push = true } = {}) => {
        const id = ++visitId;
        progress.start();
        main.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'text/html' } });
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (id !== visitId) return;

            if (!response.ok || !doc.getElementById('main') || !doc.querySelector('[data-player]')) {
                location.assign(response.url || url);
                return;
            }

            const target = new URL(response.url || url);
            target.hash = new URL(url, location.href).hash;

            if (push) history.pushState({ mosing: true }, '', target);
            else if (target.href !== location.href) history.replaceState({ mosing: true }, '', target);
            lastUrl = location.href;

            swap(doc);
            main.scrollTop = 0;
            if (target.hash) document.getElementById(decodeURIComponent(target.hash.slice(1)))?.scrollIntoView();
        } catch (error) {
            console.error('Navigation failed, falling back to a full page load:', error);
            location.assign(url);
        } finally {
            if (id === visitId) {
                main.removeAttribute('aria-busy');
                progress.done();
            }
        }
    };

    const shouldHandle = (link, event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return false;
        if (link.target && link.target !== '_self') return false;
        if (link.hasAttribute('download') || link.hasAttribute('data-full-reload')) return false;

        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:')) return false;

        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin) return false;
        if (url.pathname.startsWith('/storage/') || url.pathname.startsWith('/api/')) return false;

        return !(url.pathname === location.pathname && url.search === location.search && url.hash);
    };

    document.addEventListener('click', (event) => {
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!link || !shouldHandle(link, event)) return;

        event.preventDefault();
        void visit(link.href);
    });

    window.addEventListener('popstate', () => {
        const previous = new URL(lastUrl);
        const next = new URL(location.href);
        lastUrl = location.href;

        if (previous.pathname === next.pathname && previous.search === next.search) return;
        void visit(location.href, { push: false });
    });

    history.replaceState({ mosing: true }, '', location.href);
    window.MoSingNavigate = (url) => visit(new URL(url, location.href).href);
}
