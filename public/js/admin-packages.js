(function () {
    function slugify(value) {
        return value
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .replace(/-+/g, '-');
    }

    function initPackageForm() {
        var form = document.querySelector('[data-package-form]');

        if (!form) {
            return;
        }

        initBillingToggle(form);
        initSlugGenerator(form);
        initFeatureBuilder(form);
    }

    function initBillingToggle(form) {
        var billing = form.querySelector('[data-billing-type]');
        var durationWrapper = form.querySelector('[data-duration-wrapper]');

        if (!billing || !durationWrapper) {
            return;
        }

        var durationInput = durationWrapper.querySelector('input[name="duration_days"]');
        var billingLocked = billing.disabled;

        function syncDuration() {
            var oneTime = billing.value === 'one_time';
            durationWrapper.classList.toggle('d-none', oneTime);

            if (!durationInput || billingLocked) {
                return;
            }

            if (oneTime) {
                durationInput.removeAttribute('required');
            } else {
                durationInput.setAttribute('required', 'required');

                if (durationInput.value === '') {
                    durationInput.value = '30';
                }
            }
        }

        billing.addEventListener('change', syncDuration);
        syncDuration();
    }

    function initSlugGenerator(form) {
        var name = form.querySelector('[data-package-name]');
        var slug = form.querySelector('[data-package-slug]');

        if (!name || !slug || slug.disabled || slug.readOnly) {
            return;
        }

        var slugTouched = slug.value.trim() !== '';

        slug.addEventListener('input', function () {
            slugTouched = slug.value.trim() !== '';
        });

        name.addEventListener('input', function () {
            if (!slugTouched) {
                slug.value = slugify(name.value);
            }
        });
    }

    function initFeatureBuilder(form) {
        var container = form.querySelector('[data-features-container]');
        var template = form.querySelector('[data-feature-template]');
        var addButton = form.querySelector('[data-add-feature]');
        var count = form.querySelector('[data-feature-count]');

        if (!container || !template || !addButton) {
            return;
        }

        function rows() {
            return Array.prototype.slice.call(container.querySelectorAll('[data-feature-row]'));
        }

        function updateState() {
            var currentRows = rows();

            currentRows.forEach(function (row, index) {
                var indexLabel = row.querySelector('[data-feature-index]');
                var up = row.querySelector('[data-feature-up]');
                var down = row.querySelector('[data-feature-down]');

                if (indexLabel) {
                    indexLabel.textContent = String(index + 1);
                }

                if (up) {
                    up.disabled = index === 0;
                }

                if (down) {
                    down.disabled = index === currentRows.length - 1;
                }
            });

            var nonEmpty = currentRows.filter(function (row) {
                var input = row.querySelector('[data-feature-input]');
                return input && input.value.trim() !== '';
            }).length;

            if (count) {
                count.textContent = String(nonEmpty);
            }

            addButton.disabled = currentRows.length >= 20;
        }

        function addRow(value) {
            if (rows().length >= 20) {
                return;
            }

            var fragment = template.content.cloneNode(true);
            var input = fragment.querySelector('[data-feature-input]');

            if (input) {
                input.value = value || '';
            }

            container.appendChild(fragment);
            updateState();

            if (input) {
                input.focus();
            }
        }

        addButton.addEventListener('click', function () {
            addRow('');
        });

        container.addEventListener('input', function (event) {
            if (event.target.matches('[data-feature-input]')) {
                updateState();
            }
        });

        container.addEventListener('click', function (event) {
            var button = event.target.closest('button');

            if (!button) {
                return;
            }

            var row = button.closest('[data-feature-row]');

            if (!row) {
                return;
            }

            if (button.matches('[data-feature-remove]')) {
                row.remove();
                updateState();

                return;
            }

            if (button.matches('[data-feature-up]')) {
                var previous = row.previousElementSibling;

                if (previous && previous.matches('[data-feature-row]')) {
                    container.insertBefore(row, previous);
                    updateState();
                }

                return;
            }

            if (button.matches('[data-feature-down]')) {
                var next = row.nextElementSibling;

                if (next && next.matches('[data-feature-row]')) {
                    container.insertBefore(next, row);
                    updateState();
                }
            }
        });

        form.addEventListener('submit', function () {
            container.querySelectorAll('[data-feature-input]').forEach(function (input) {
                input.value = input.value.trim();
            });
        });

        updateState();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPackageForm);
    } else {
        initPackageForm();
    }
})();
