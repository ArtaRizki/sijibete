import Chart from 'chart.js/auto';
import katex from 'katex';
import renderMathInElement from 'katex/contrib/auto-render';
import 'katex/dist/katex.min.css';

window.Chart = Chart;
window.katex = katex;

window.renderCbtMath = (root = document.body) => {
    if (!root) return;
    try {
        renderMathInElement(root, {
            delimiters: [
                { left: '$$', right: '$$', display: true },
                { left: '\\[', right: '\\]', display: true },
                { left: '$', right: '$', display: false },
                { left: '\\(', right: '\\)', display: false },
            ],
            throwOnError: false,
        });
    } catch (e) {
        // ignore math syntax error in live typing preview
    }
};

document.addEventListener('DOMContentLoaded', () => {
    window.renderCbtMath(document.body);
});

document.addEventListener('livewire:navigated', () => {
    setTimeout(() => window.renderCbtMath(document.body), 50);
});

document.addEventListener('livewire:init', () => {
    if (window.Livewire?.hook) {
        window.Livewire.hook('morph.updated', ({ el }) => {
            setTimeout(() => window.renderCbtMath(el), 30);
        });
    }
});
