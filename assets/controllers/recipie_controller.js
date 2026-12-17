import { Controller } from '@hotwired/stimulus';

const fractions = { 0.25: '1/4', 0.5: '1/2', 0.75: '3/4' };

// Scales every quantity for another number of servings.
export default class extends Controller {
    static targets = ['quantity', 'servings'];
    static values = { base: Number, unit: String };

    connect() {
        // without a number of servings, the recipe is simply multiplied, by halves
        this.count = this.baseValue || 1;
    }

    change({ params: { sign } }) {
        const step = this.baseValue ? (this.baseValue > 12 ? 5 : 1) : 0.5;
        this.count = Math.max(step, this.count + sign * step);
        const ratio = this.count / (this.baseValue || 1);
        this.servingsTarget.textContent = this.baseValue ? `${this.count} ${this.unitValue}` : `× ${format(this.count)}`;
        this.quantityTargets.forEach((element) => {
            element.textContent = format(Number(element.dataset.default) * ratio);
        });
    }
}

function format(value) {
    const rounded = value > 10 ? Math.round(value) : Math.round(value * 100) / 100;
    const whole = Math.floor(rounded);
    const fraction = fractions[rounded - whole];
    if (!fraction) return rounded.toLocaleString(document.documentElement.lang);
    return whole > 0 ? `${whole} et ${fraction}` : fraction;
}
