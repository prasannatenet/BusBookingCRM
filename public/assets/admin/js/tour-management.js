(() => {
    const wizard = document.querySelector('[data-tour-wizard]');
    if (!wizard) return;

    let current = 0;
    const panels = [...wizard.querySelectorAll('[data-tour-step]')];
    const buttons = [...wizard.querySelectorAll('[data-tour-step-button]')];
    const previous = wizard.querySelector('[data-tour-prev]');
    const next = wizard.querySelector('[data-tour-next]');

    function show(index) {
        current = Math.max(0, Math.min(panels.length - 1, index));
        panels.forEach((panel, i) => panel.classList.toggle('d-none', i !== current));
        buttons.forEach((button, i) => button.classList.toggle('active', i === current));
        previous.classList.toggle('d-none', current === 0);
        next.classList.toggle('d-none', current === panels.length - 1);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    previous?.addEventListener('click', () => show(current - 1));
    next?.addEventListener('click', () => show(current + 1));
    buttons.forEach(button => button.addEventListener('click', () => show(Number(button.dataset.tourStepButton))));
    show(0);

    wizard.querySelectorAll('[data-image-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const targetName = input.name.replace('[]', '');
            const target = wizard.querySelector(`[data-preview-target="${targetName}"]`);
            if (!target) return;

            target.replaceChildren();
            [...input.files].slice(0, targetName === 'gallery_images' ? 4 : 1).forEach((file) => {
                const image = document.createElement('img');
                image.alt = `Selected image: ${file.name}`;
                image.src = URL.createObjectURL(file);
                target.append(image);
            });
        });
    });

    const stops = wizard.querySelector('[data-tour-stops]');
    wizard.querySelector('[data-add-tour-stop]')?.addEventListener('click', () => {
        const index = stops.querySelectorAll('[data-tour-stop]').length;
        const row = document.createElement('div');
        row.className = 'tour-stop-row';
        row.dataset.tourStop = '';
        row.innerHTML = `
            <input type="hidden" name="stops[${index}][stop_sequence]" value="${index + 1}">
            <input class="form-control" name="stops[${index}][stop_name]" placeholder="Stop name">
            <input class="form-control" name="stops[${index}][address]" placeholder="Address">
            <input class="form-control" type="time" name="stops[${index}][expected_arrival_time]" aria-label="Arrival time">
            <input class="form-control" type="time" name="stops[${index}][expected_departure_time]" aria-label="Departure time">
            <label><input type="checkbox" name="stops[${index}][pickup_enabled]" value="1" checked> Pickup</label>
            <label><input type="checkbox" name="stops[${index}][drop_enabled]" value="1" checked> Drop</label>
            <input class="form-control" name="stops[${index}][boarding_instructions]" placeholder="Boarding instructions">
            <button class="bus-action-button action-danger" type="button" data-remove-tour-stop title="Remove"><i class="bi bi-trash3"></i></button>`;
        stops.appendChild(row);
    });
    wizard.addEventListener('click', event => {
        if (event.target.closest('[data-remove-tour-stop]')) event.target.closest('[data-tour-stop]').remove();
        if (event.target.closest('[data-remove-pricing]')) event.target.closest('.tour-pricing-row').remove();
    });

    const pricing = wizard.querySelector('[data-pricing-rules]');
    wizard.querySelector('[data-add-pricing]')?.addEventListener('click', () => {
        const index = pricing.querySelectorAll('.tour-pricing-row').length;
        const row = document.createElement('div');
        row.className = 'tour-pricing-row';
        row.innerHTML = `
            <input class="form-control" name="pricing_rules[${index}][boarding_stop_id]" placeholder="Boarding stop ID">
            <input class="form-control" name="pricing_rules[${index}][dropping_stop_id]" placeholder="Dropping stop ID">
            <input class="form-control" name="pricing_rules[${index}][seat_type]" placeholder="Seat type">
            <input class="form-control" name="pricing_rules[${index}][seat_number]" placeholder="Individual seat">
            <input class="form-control" type="number" min="0" step="0.01" name="pricing_rules[${index}][price]" placeholder="Fare">
            <button class="bus-action-button action-danger" type="button" data-remove-pricing><i class="bi bi-trash3"></i></button>`;
        pricing.appendChild(row);
    });
})();
