import { Controller } from '@hotwired/stimulus';

// Shows the card of the recipe as it is being written.
export default class extends Controller {
    static targets = ['name', 'description', 'meta', 'image'];

    connect() {
        this.refresh();
    }

    refresh(event) {
        const field = (name) => this.element.querySelector(`[name="recipie[${name}]"]`);
        this.nameTarget.textContent = field('name').value;
        this.descriptionTarget.textContent = field('description').value;
        const category = field('category').selectedOptions[0]?.textContent ?? '';
        const duration = field('duration').value;
        this.metaTarget.textContent = duration ? `${category} · ${duration} min` : category;

        const file = event?.target.type === 'file' && event.target.files[0];
        if (file) {
            URL.revokeObjectURL(this.url);
            this.url = URL.createObjectURL(file);
            this.imageTarget.src = this.url;
            this.imageTarget.hidden = false;
        }
    }

    disconnect() {
        URL.revokeObjectURL(this.url);
    }
}
