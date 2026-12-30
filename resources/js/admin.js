// Admin only: the Trix text editor for long text such as program descriptions
// and news stories. Loaded on admin pages, never on the public website.
import 'trix';
import 'trix/dist/trix.css';
import '../css/admin.css';

// Photos are added through the media library, not pasted into text.
document.addEventListener('trix-file-accept', (event) => {
    event.preventDefault();
});

// A Trix "heading" is an h1. Each page already has one, so the server turns
// these into h2 when saving.
