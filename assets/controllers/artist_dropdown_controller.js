import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['trigger', 'menu'];

    connect() {
        this.setupEventListeners();
    }

    setupEventListeners() {
        this.triggerTarget.addEventListener('click', (event) => {
            event.stopPropagation();
            this.toggle();
        });

        document.addEventListener('click', (event) => {
            if (!this.element.contains(event.target)) {
                this.close();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                this.close();
            }
        });
    }

    toggle() {
        const isOpen = this.triggerTarget.getAttribute('aria-expanded') === 'true';
        isOpen ? this.close() : this.open();
    }

    open() {
        this.triggerTarget.setAttribute('aria-expanded', 'true');
    }

    close() {
        this.triggerTarget.setAttribute('aria-expanded', 'false');
    }
}
