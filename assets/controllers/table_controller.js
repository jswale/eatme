import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['row'];

    filter(event) {
        const text = event.target.value.toLowerCase();
        this.rowTargets.forEach((row) => {
            row.hidden = !row.cells[1].textContent.toLowerCase().includes(text);
        });
    }
}
