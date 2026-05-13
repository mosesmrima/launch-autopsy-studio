document.querySelectorAll('[data-signal-lab]').forEach((lab) => {
    const sliders = [...lab.querySelectorAll('input[type="range"]')];
    const rows = [...lab.querySelectorAll('[data-components]')];

    const update = () => {
        const weights = Object.fromEntries(sliders.map((slider) => [slider.name, Number(slider.value)]));
        const total = Object.values(weights).reduce((sum, value) => sum + value, 0) || 1;

        rows.forEach((row) => {
            const components = JSON.parse(row.dataset.components || '{}');
            const score = Math.round(
                ((components.momentum || 0) * weights.momentum +
                    (components.liquidity || 0) * weights.liquidity +
                    (components.participation || 0) * weights.participation -
                    (components.risk_penalty || 0) * weights.risk) / total
            );
            row.querySelector('[data-score]').textContent = Math.max(0, Math.min(100, score));
        });
    };

    sliders.forEach((slider) => slider.addEventListener('input', update));
    update();
});
