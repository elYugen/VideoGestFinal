/**
 * Compteur du script : mots et durée estimée à voix haute (calcul indicatif, pas une statistique).
 *
 * @param {{ wordsPerMinute: number }} options
 */
export function scriptMeter({ wordsPerMinute }) {
    return {
        words: 0,

        init() {
            this.count(this.$refs.script.value);
        },

        count(text) {
            this.words = (text.trim().match(/\S+/gu) || []).length;
        },

        get duration() {
            if (this.words === 0) {
                return '—';
            }

            const seconds = Math.ceil((this.words / wordsPerMinute) * 60);
            const minutes = Math.floor(seconds / 60);

            return `${minutes}:${String(seconds % 60).padStart(2, '0')}`;
        },
    };
}
