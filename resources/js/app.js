import Alpine from 'alpinejs';

Alpine.data('seatsModal', (initiallyOpen = false) => ({
    submitting: false,
    trigger: null,
    previousOverflow: '',
    init() {
        if (initiallyOpen) this.$nextTick(() => this.open());
        // A browser may restore this page from its back/forward cache.
        this.onPageShow = () => { this.submitting = false; };
        window.addEventListener('pageshow', this.onPageShow);
    },
    destroy() {
        window.removeEventListener('pageshow', this.onPageShow);
        if (this.$refs.dialog?.open) document.body.style.overflow = this.previousOverflow;
    },
    open() {
        if (this.$refs.dialog.open) return;
        this.trigger = document.activeElement === document.body
            ? this.$root.querySelector('[data-modal-trigger]') : document.activeElement;
        this.previousOverflow = document.body.style.overflow;
        this.$refs.dialog.showModal();
        document.body.style.overflow = 'hidden';
        this.$refs.dialog.querySelector('[aria-invalid="true"]')?.focus();
    },
    close() {
        if (!this.submitting) this.$refs.dialog.close();
    },
    closed() {
        document.body.style.overflow = this.previousOverflow;
        this.trigger?.focus();
    },
    trap(event) {
        const nodes = [...this.$refs.dialog.querySelectorAll('button, input, select, textarea, a[href], [tabindex="0"]')]
            .filter(el => !el.disabled && el.getClientRects().length);
        if (!nodes.length) { event.preventDefault(); return; }
        const first = nodes[0], last = nodes[nodes.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    },
    submit(event) {
        if (this.submitting) { event.preventDefault(); return; }
        this.submitting = true;
    },
}));

Alpine.data('seatsCopy', () => ({
    message: '',
    async copy() {
        try {
            await navigator.clipboard.writeText(this.$refs.copy.value);
            this.message = 'Link copied!';
        } catch {
            // A private link remains masked until a manual copy is necessary.
            this.$refs.copy.type = 'text';
            this.$refs.copy.focus();
            this.$refs.copy.select();
            this.message = 'Select the link and press Ctrl+C (or Command+C) to copy.';
        }
    },
}));

window.Alpine = Alpine;
Alpine.start();
