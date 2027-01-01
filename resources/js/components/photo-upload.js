// Admin photo pickers: small previews of the photos chosen from the computer,
// before the form is saved. Without JavaScript the browser still shows the file
// names, and the upload works the same.
export default (Alpine) => {
    Alpine.data('photoUpload', () => ({
        round: 0,

        show() {
            const box = this.$refs.previews;
            box.replaceChildren();
            // Only the newest choice is shown, even if an earlier one finishes reading later.
            const round = ++this.round;

            [...this.$refs.input.files].slice(0, 12).forEach((file) => {
                if (!file.type.startsWith('image/')) {
                    return;
                }
                const reader = new FileReader();
                reader.addEventListener('load', () => {
                    if (round !== this.round) {
                        return;
                    }
                    const image = document.createElement('img');
                    image.src = reader.result;
                    image.alt = '';
                    image.className = 'size-20 rounded-lg object-cover ring-2 ring-love';
                    box.append(image);
                });
                reader.readAsDataURL(file);
            });
        },
    }));
};
