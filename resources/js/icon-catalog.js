window.iconCatalog = icons => ({
    icons,
    search: '',
    category: 'all',
    limit: 96,
    message: '',
    get filtered() {
        const query = this.search.toLowerCase().trim().replace(/^bi\s+bi-/, '').replace(/^bi-/, '');
        const categories = {
            network: /router|wifi|ethernet|network|broadcast|hdd|cloud|globe|reception/,
            people: /person|people|user/,
            billing: /cash|currency|wallet|credit-card|receipt|bank|coin|calculator/,
            system: /gear|tools|shield|lock|key|terminal|server|database/,
        };
        return this.icons.filter(name => name.includes(query) && (this.category === 'all' || categories[this.category].test(name)));
    },
    async copy(name) {
        const value = `bi bi-${name}`;
        try {
            await navigator.clipboard.writeText(value);
            this.message = `${value} copied`;
        } catch {
            this.message = `Copy this class: ${value}`;
        }
    },
});
