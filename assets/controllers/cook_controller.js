import { Controller } from '@hotwired/stimulus';

// One step at a time, full screen. The screen is kept awake where the browser allows it.
export default class extends Controller {
    static targets = ['dialog', 'step', 'text', 'counter', 'bar', 'previousButton', 'nextButton'];

    async start() {
        this.index = 0;
        this.render();
        this.dialogTarget.showModal();
        this.dialogTarget.addEventListener('close', () => this.lock?.release(), { once: true });
        try {
            this.lock = await navigator.wakeLock?.request('screen');
        } catch {
            // refused, for instance on low battery: cooking goes on
        }
    }

    close() {
        this.dialogTarget.close();
    }

    previous() {
        this.index = Math.max(0, this.index - 1);
        this.render();
    }

    next() {
        if (this.index === this.stepTargets.length - 1) return this.close();
        this.index++;
        this.render();
    }

    render() {
        const total = this.stepTargets.length;
        this.textTarget.textContent = this.stepTargets[this.index].textContent;
        this.counterTarget.textContent = `${this.index + 1}/${total}`;
        this.barTarget.style.width = `${((this.index + 1) / total) * 100}%`;
        this.previousButtonTarget.disabled = this.index === 0;
        const button = this.nextButtonTarget;
        button.textContent = this.index === total - 1 ? button.dataset.done : button.dataset.next;
    }
}
