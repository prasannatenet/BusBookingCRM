document.querySelectorAll('[data-amenity-selector]').forEach((selector) => {
    const search = selector.querySelector('[data-amenity-search]');
    const options = [...selector.querySelectorAll('[data-amenity-option]')];
    const groups = [...selector.querySelectorAll('[data-amenity-category]')];
    const selectedCount = selector.querySelector('[data-amenity-selected-count]');
    const selectedList = selector.querySelector('[data-amenity-selected-list]');

    const updateSelection = () => {
        const selected = options.filter((option) => option.querySelector('[data-amenity-checkbox]').checked);

        if (selectedCount) {
            selectedCount.textContent = `${selected.length} selected`;
        }

        if (selectedList) {
            selectedList.replaceChildren();

            if (selected.length === 0) {
                const empty = document.createElement('span');
                empty.className = 'text-muted';
                empty.textContent = 'None selected';
                selectedList.append(empty);
                return;
            }

            selected.forEach((option) => {
                const chip = document.createElement('span');
                chip.className = 'amenity-selected-chip';
                chip.textContent = option.querySelector('.amenity-selector-copy strong').textContent;
                selectedList.append(chip);
            });
        }
    };

    search?.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();

        options.forEach((option) => {
            option.hidden = !option.dataset.amenitySearchText.includes(query);
        });

        groups.forEach((group) => {
            group.hidden = !group.querySelector('[data-amenity-option]:not([hidden])');
        });
    });

    selector.querySelectorAll('[data-select-category]').forEach((button) => {
        button.addEventListener('click', () => {
            const checkboxes = [...button.closest('[data-amenity-category]').querySelectorAll('[data-amenity-checkbox]:not(:disabled)')];
            const shouldCheck = checkboxes.some((checkbox) => !checkbox.checked);

            checkboxes.forEach((checkbox) => {
                checkbox.checked = shouldCheck;
                checkbox.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    });

    options.forEach((option) => {
        const checkbox = option.querySelector('[data-amenity-checkbox]');
        checkbox.addEventListener('change', () => {
            option.classList.toggle('is-selected', checkbox.checked);
            updateSelection();
        });
    });

    updateSelection();
});

document.querySelectorAll('[data-icon-picker]').forEach((picker) => {
    const value = picker.querySelector('[data-icon-value]');
    const preview = picker.querySelector('[data-icon-preview]');
    const search = picker.querySelector('[data-icon-search]');
    const options = [...picker.querySelectorAll('[data-icon-option]')];

    search?.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();
        options.forEach((option) => {
            option.hidden = !option.dataset.iconLabel.includes(query);
        });
    });

    options.forEach((option) => {
        option.addEventListener('click', () => {
            value.value = option.dataset.iconClass;
            preview.className = option.dataset.iconClass;
            options.forEach((item) => item.classList.toggle('active', item === option));
        });
    });

    picker.querySelector('[data-icon-clear]')?.addEventListener('click', () => {
        value.value = '';
        preview.className = 'bi bi-stars';
        options.forEach((option) => option.classList.remove('active'));
    });
});

document.querySelectorAll('[data-slug-source]').forEach((source) => {
    const target = source.form?.querySelector('[data-slug-target]');

    if (!target) {
        return;
    }

    let manuallyEdited = target.value !== '';
    target.addEventListener('input', () => {
        manuallyEdited = target.value !== '';
    });

    source.addEventListener('input', () => {
        if (!manuallyEdited) {
            target.value = source.value
                .toLocaleLowerCase()
                .normalize('NFKD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-|-$/g, '');
        }
    });
});

document.querySelectorAll('[data-amenity-image-input]').forEach((input) => {
    input.addEventListener('change', () => {
        const preview = input.form.querySelector('[data-amenity-upload-preview]');
        const image = preview.querySelector('[data-amenity-preview-image]');
        const name = preview.querySelector('[data-amenity-preview-name]');
        const file = input.files?.[0];

        if (!file) {
            preview.hidden = true;
            image.removeAttribute('src');
            return;
        }

        name.textContent = file.name;
        if (file.name.toLocaleLowerCase().endsWith('.svg')) {
            image.removeAttribute('src');
            preview.hidden = true;
            return;
        }

        image.src = URL.createObjectURL(file);
        preview.hidden = false;
    });
});
