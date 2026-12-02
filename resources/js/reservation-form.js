/**
 * Alpine.js component for the reservation form.
 *
 * Soft validation: whenever item, date, times or quantity change, ask the server
 * (GET /api/reservations/check-slot) whether the slot is free, highlight conflicts in red and
 * disable the submit button. The server repeats the check inside a locked transaction on submit,
 * so this component is for fast feedback only and is never trusted.
 */
export default (config) => ({
    items: config.items,
    form: {
        item_id: config.old.item_id ?? '',
        res_date: config.old.res_date ?? '',
        start_time: config.old.start_time ?? '',
        end_time: config.old.end_time ?? '',
        quantity: Number(config.old.quantity ?? 1),
    },

    status: 'idle', // idle | checking | ok | conflict | error
    messages: [],
    conflicts: [],
    remaining: null,
    timer: null,
    controller: null,

    get item() {
        return this.items.find((i) => String(i.id) === String(this.form.item_id)) ?? null;
    },

    get isRoom() {
        return this.item?.category === 'Room';
    },

    get ready() {
        const f = this.form;
        return Boolean(f.item_id && f.res_date && f.start_time && f.end_time && f.quantity >= 1);
    },

    get timesInvalid() {
        return Boolean(this.form.start_time && this.form.end_time && this.form.end_time <= this.form.start_time);
    },

    get canSubmit() {
        return this.status === 'ok';
    },

    init() {
        ['form.item_id', 'form.res_date', 'form.start_time', 'form.end_time', 'form.quantity'].forEach((key) =>
            this.$watch(key, () => this.schedule()),
        );

        // A room is a single unit; keep quantity at 1.
        this.$watch('form.item_id', () => {
            if (this.isRoom) this.form.quantity = 1;
        });

        if (this.ready) this.schedule();
    },

    // Debounce so typing a time does not fire one request per keystroke.
    schedule() {
        clearTimeout(this.timer);
        this.messages = [];
        this.conflicts = [];

        if (this.timesInvalid) {
            this.status = 'error';
            this.messages = ['The end time must be later than the start time.'];
            return;
        }
        if (!this.ready) {
            this.status = 'idle';
            return;
        }

        this.status = 'checking';
        this.timer = setTimeout(() => this.check(), 300);
    },

    async check() {
        // Cancel any in-flight request so a slow old response cannot overwrite a newer answer.
        this.controller?.abort();
        this.controller = new AbortController();

        const params = new URLSearchParams({
            item_id: this.form.item_id,
            res_date: this.form.res_date,
            start_time: this.form.start_time,
            end_time: this.form.end_time,
            quantity: this.isRoom ? 1 : this.form.quantity,
        });

        try {
            const res = await fetch(`${config.checkUrl}?${params}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: this.controller.signal,
            });

            if (res.status === 422) {
                const body = await res.json();
                this.status = 'error';
                this.messages = Object.values(body.errors ?? {}).flat();
                return;
            }
            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const data = await res.json();
            this.status = data.available ? 'ok' : 'conflict';
            this.messages = data.messages;
            this.conflicts = data.conflicts;
            this.remaining = data.remaining_qty;
        } catch (e) {
            if (e.name === 'AbortError') return;
            this.status = 'error';
            this.messages = ['Could not check availability. Check your connection and try again.'];
        }
    },
});
