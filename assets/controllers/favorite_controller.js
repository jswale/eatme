import { Controller } from '@hotwired/stimulus';

// Keeps the page where it is: the heart is sent in the background.
export default class extends Controller {
    static values = { add: String, remove: String };

    async toggle(event) {
        event.preventDefault();
        const button = this.element.querySelector('button');
        button.disabled = true;
        try {
            const response = await fetch(this.element.action, { method: 'POST', body: new FormData(this.element), redirect: 'manual' });
            // the server answers with a redirection, anything else is a failure
            if (response.type !== 'opaqueredirect') throw new Error(response.status);
            const liked = button.getAttribute('aria-pressed') !== 'true';
            const label = liked ? this.removeValue : this.addValue;
            button.setAttribute('aria-pressed', liked);
            button.setAttribute('aria-label', label);
            button.title = label;
            button.firstElementChild.textContent = liked ? '♥' : '♡';
        } catch {
            this.element.submit();
        }
        button.disabled = false;
    }
}
