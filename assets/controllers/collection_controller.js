import { Controller } from '@hotwired/stimulus';

// Unit proposed from the name of an ingredient.
const units = {
    'sucre vanillé': 'sachet', levure: 'sachet', lait: 'ml', eau: 'ml', huile: 'ml',
    poudre: 'g', farine: 'g', maizena: 'g', 'maïzena': 'g', beurre: 'g', sucre: 'g', cassonade: 'g', miel: 'g',
    chocolat: 'g', fromage: 'g', 'pâte': 'g', pate: 'g', sauce: 'g', poulet: 'g', veau: 'g', porc: 'g', poisson: 'g',
    sel: 'pincée',
};

export default class extends Controller {
    static targets = ['list', 'prototype'];
    static values = { index: Number, placeholder: String };

    connect() {
        this.suggest = (event) => {
            if (event.target.dataset.field !== 'name') return;
            const unit = event.target.closest('[data-row]').querySelector('[data-field=unit]');
            const name = event.target.value.toLowerCase();
            const match = Object.keys(units).find((keyword) => name.includes(keyword));
            if (unit && !unit.value && match) unit.value = units[match];
        };
        this.element.addEventListener('change', this.suggest);
    }

    disconnect() {
        this.element.removeEventListener('change', this.suggest);
    }

    // a group nests a collection inside a collection: the innermost one handles the click
    add(event) {
        event.stopPropagation();
        const html = this.prototypeTarget.innerHTML.replaceAll(this.placeholderValue, this.indexValue++);
        this.listTarget.insertAdjacentHTML('beforeend', html);
        this.listTarget.lastElementChild.querySelector('input:not([type=hidden]), textarea')?.focus();
    }

    up(event) {
        event.stopPropagation();
        const row = event.target.closest('[data-row]');
        row.previousElementSibling?.before(row);
        event.target.focus();
    }

    down(event) {
        event.stopPropagation();
        const row = event.target.closest('[data-row]');
        row.nextElementSibling?.after(row);
        event.target.focus();
    }

    remove(event) {
        event.stopPropagation();
        event.target.closest('[data-row]').remove();
    }
}
