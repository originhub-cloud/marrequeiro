// Paginação só no celular: mostra 5 itens por vez dentro da página do servidor.
// No computador todos os itens da página ficam visíveis (paginação normal do servidor).
// Nos limites, "Anterior"/"Próxima" levam à página anterior/seguinte do servidor.
export default (count, offset, total, prevUrl, nextUrl, perPage = 5) => ({
    count, offset, total, prevUrl, nextUrl, perPage,
    page: 0,
    mobile: false,
    get pages() { return Math.max(1, Math.ceil(this.count / this.perPage)); },
    get from() { return this.offset + this.page * this.perPage + 1; },
    get to() { return Math.min(this.offset + (this.page + 1) * this.perPage, this.offset + this.count); },
    init() {
        const mq = window.matchMedia('(max-width: 639px)');
        this.mobile = mq.matches;
        mq.addEventListener('change', (e) => { this.mobile = e.matches; });
        if (window.location.hash === '#ultimo') this.page = this.pages - 1;
    },
    visible(i) { return !this.mobile || Math.floor(i / this.perPage) === this.page; },
    go(page) {
        this.page = page;
        this.$nextTick(() => this.$root.scrollIntoView({ behavior: 'smooth', block: 'start' }));
    },
    next() {
        if (this.page < this.pages - 1) return this.go(this.page + 1);
        if (this.nextUrl) window.location.href = this.nextUrl + '#em-aberto';
    },
    prev() {
        if (this.page > 0) return this.go(this.page - 1);
        if (this.prevUrl) window.location.href = this.prevUrl + '#ultimo';
    },
});
