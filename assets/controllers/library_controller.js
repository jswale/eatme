import { Controller } from '@hotwired/stimulus';

// Filters as one types. Without JavaScript the form is sent the usual way.
export default class extends Controller {
    later(event) {
        // the chips and the list answer to "change", at once
        if (event.target.type !== 'search') return;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.now(), 250);
    }

    submit(event) {
        event.preventDefault();
        this.now();
    }

    async now() {
        clearTimeout(this.timer);
        const url = `${this.element.action}?${new URLSearchParams(new FormData(this.element))}`;
        this.request?.abort();
        this.request = new AbortController();
        try {
            const response = await fetch(url, { signal: this.request.signal });
            if (!response.ok) throw new Error(response.status);
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            document.getElementById('results').replaceWith(page.getElementById('results'));
            history.replaceState(history.state, '', url);
        } catch (error) {
            if (error.name !== 'AbortError') window.location.assign(url);
        }
    }
}
