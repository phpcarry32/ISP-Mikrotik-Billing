window.adminNavigationSearch = () => ({
    query: '',
    open: false,
    selected: 0,
    items: [],
    refresh() {
        const seen = new Set();
        this.items = [...document.querySelectorAll('.isp-sidebar .sidebar-menu a[href]')].flatMap(link => {
            const label = link.querySelector('.nav-link-text')?.textContent.trim();
            const url = new URL(link.href, location.href);
            if (!label || url.hash || url.origin !== location.origin || seen.has(url.href)) return [];
            seen.add(url.href);
            return [{ label, url: url.href }];
        });
    },
    get matches() {
        const query = this.query.trim().toLocaleLowerCase();
        return query ? this.items.filter(item => item.label.toLocaleLowerCase().includes(query)).slice(0, 7) : [];
    },
    move(direction) {
        this.open = true;
        const count = this.matches.length;
        this.selected = count ? (this.selected + direction + count) % count : 0;
    },
    choose() {
        const item = this.matches[this.selected];
        if (item) this.go(item.url);
    },
    go(url) {
        this.open = false;
        this.query = '';
        if (window.Livewire?.navigate) window.Livewire.navigate(url);
        else location.assign(url);
    },
});
