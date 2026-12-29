// Event countdown. The page prints the date as text, so it reads fine without JavaScript.
//
// <div x-data="countdown" data-target="2027-12-18T10:00:00+01:00">
//   <span x-text="days"></span> days ...
// </div>
export default (Alpine) => {
    const pad = (value) => String(value).padStart(2, '0');

    Alpine.data('countdown', () => ({
        target: 0,
        now: Date.now(),
        timer: null,

        init() {
            this.target = Date.parse(this.$el.dataset.target || '');
            this.timer = setInterval(() => {
                this.now = Date.now();
            }, 1000);
        },

        destroy() {
            clearInterval(this.timer);
        },

        get remaining() {
            return Number.isNaN(this.target) ? 0 : Math.max(0, this.target - this.now);
        },

        get started() {
            return this.remaining === 0;
        },

        get running() {
            return this.remaining > 0;
        },

        get days() {
            return Math.floor(this.remaining / 86400000);
        },

        get hours() {
            return pad(Math.floor((this.remaining % 86400000) / 3600000));
        },

        get minutes() {
            return pad(Math.floor((this.remaining % 3600000) / 60000));
        },

        get seconds() {
            return pad(Math.floor((this.remaining % 60000) / 1000));
        },
    }));
};
