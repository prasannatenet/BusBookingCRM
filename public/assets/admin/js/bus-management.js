document.addEventListener('DOMContentLoaded', () => {
    const deleteDialog = document.getElementById('deleteBusDialog');
    const deleteForm = document.getElementById('deleteBusForm');
    const deleteBusName = document.getElementById('deleteBusName');

    document.querySelectorAll('[data-delete-bus]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!deleteDialog || !deleteForm || !deleteBusName) {
                return;
            }

            deleteForm.action = button.dataset.action;
            deleteBusName.textContent = button.dataset.name ?? '';
            deleteDialog.showModal();
        });
    });

    document.querySelectorAll('[data-close-delete]').forEach((button) => {
        button.addEventListener('click', () => deleteDialog?.close());
    });

    document.querySelectorAll('[data-confirm-action]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirmAction ?? 'Are you sure?')) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-bus-wizard]').forEach((form) => {
        const panels = [...form.querySelectorAll('[data-wizard-panel]')];
        const tabs = [...form.querySelectorAll('[data-wizard-tab]')];
        const nextButton = form.querySelector('[data-wizard-next]');
        const previousButton = form.querySelector('[data-wizard-previous]');
        const submitButton = form.querySelector('[data-wizard-submit]');
        let currentStep = 0;

        const showStep = (step) => {
            currentStep = step;
            panels.forEach((panel, index) => {
                panel.hidden = index !== step;
            });
            tabs.forEach((tab, index) => {
                const active = index === step;
                tab.classList.toggle('active', active);
                tab.classList.toggle('complete', index < step);
                tab.setAttribute('aria-selected', String(active));
            });
            if (previousButton) {
                previousButton.hidden = step === 0;
            }
            if (nextButton) {
                nextButton.hidden = step === panels.length - 1;
            }
            if (submitButton) {
                submitButton.hidden = step !== panels.length - 1;
            }
        };

        const validateCurrentStep = () => {
            const panel = panels[currentStep];
            const controls = [...panel.querySelectorAll('input, select, textarea')].filter((control) => control.willValidate);
            const firstInvalid = controls.find((control) => !control.checkValidity());

            if (firstInvalid) {
                firstInvalid.reportValidity();
                return false;
            }

            if (panel.querySelector('[name="categories[]"]') && !panel.querySelector('[name="categories[]"]:checked')) {
                window.alert('Select at least one bus category to continue.');
                return false;
            }

            return true;
        };

        nextButton?.addEventListener('click', () => {
            if (validateCurrentStep()) {
                showStep(Math.min(currentStep + 1, panels.length - 1));
            }
        });
        previousButton?.addEventListener('click', () => showStep(Math.max(currentStep - 1, 0)));
        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => {
                if (index <= currentStep || validateCurrentStep()) {
                    showStep(index);
                }
            });
        });

        form.addEventListener('submit', (event) => {
            if (!validateCurrentStep()) {
                event.preventDefault();
                return;
            }

            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Saving bus...';
            }
        });

        const errorPanel = panels.findIndex((panel) => panel.querySelector('.field-error'));
        showStep(errorPanel >= 0 ? errorPanel : 0);

        form.querySelectorAll('[data-image-preview]').forEach((input) => {
            input.addEventListener('change', () => {
                const target = form.querySelector(`[data-preview-target="${input.name.replace('[]', '')}"]`);
                if (!target) {
                    return;
                }

                target.replaceChildren();
                [...input.files].slice(0, 12).forEach((file) => {
                    const image = document.createElement('img');
                    image.alt = `Selected image: ${file.name}`;
                    image.src = URL.createObjectURL(file);
                    target.append(image);
                });
            });
        });
    });
});
