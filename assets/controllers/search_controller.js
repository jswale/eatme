import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['list', 'avec', 'sans'];

    connect() {
        if (!this.listTarget.children.length) this.append('avec');
    }

    add({ params: { kind } }) {
        this.append(kind);
    }

    remove(event) {
        event.target.closest('[data-row]').remove();
    }

    append(kind) {
        this.listTarget.append(this[`${kind}Target`].content.cloneNode(true));
        this.listTarget.lastElementChild.querySelector('input').focus();
    }
}
