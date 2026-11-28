<?php

declare(strict_types=1);

/**
 * Pathways to Scholarships
 * Iteration 8 - Reusable Fields of Interest Selector
 */

function renderProfileInterests(
    array $fields,
    array $selectedIds = [],
    string $inputName = 'interests[]'
): void {
    $selectedIds = array_map('intval', $selectedIds);
    $componentId = 'interests_' . uniqid();

    ?>

    <div id="<?= e($componentId) ?>"
         class="profile-interest-selector">

        <label class="form-label fw-semibold">
            Fields of Interest
        </label>

        <p class="text-muted small mb-2">
            Select the subjects or career areas
            that interest you.
        </p>

        <input
            type="search"
            class="form-control mb-2 interest-search"
            placeholder="Search fields of interest..."
            aria-label="Search fields of interest"
        >

        <div class="d-flex justify-content-between
                    align-items-center mb-2">

            <small class="text-muted interest-count"
                   aria-live="polite">
                0 selected
            </small>

            <button type="button"
                    class="btn btn-sm btn-outline-secondary
                           interest-clear">
                Clear selections
            </button>

        </div>

        <div class="border rounded p-3"
             style="max-height: 300px; overflow-y: auto;">

            <div class="row g-2">

                <?php foreach ($fields as $field): ?>

                    <?php
                    $fieldId = (int) $field['field_id'];
                    $fieldName = (string) $field['field_name'];
                    $checkboxId = $componentId . '_' . $fieldId;
                    ?>

                    <div class="col-md-6 interest-option"
                         data-name="<?= e($fieldName) ?>">

                        <div class="form-check">

                            <input
                                class="form-check-input
                                       interest-checkbox"
                                type="checkbox"
                                name="<?= e($inputName) ?>"
                                value="<?= $fieldId ?>"
                                id="<?= e($checkboxId) ?>"
                                <?= in_array(
                                    $fieldId,
                                    $selectedIds,
                                    true
                                ) ? 'checked' : '' ?>
                            >

                            <label class="form-check-label"
                                   for="<?= e($checkboxId) ?>">
                                <?= e($fieldName) ?>
                            </label>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <p class="text-muted small mt-2 mb-0
                      interest-empty"
               hidden>
                No matching fields found.
            </p>

        </div>

        <div class="form-text">
            You may select multiple fields of interest.
        </div>

    </div>

    <script>
    (() => {
        const root = document.getElementById(
            <?= json_encode($componentId) ?>
        );

        const search = root.querySelector('.interest-search');
        const options = root.querySelectorAll('.interest-option');
        const checkboxes = root.querySelectorAll('.interest-checkbox');
        const count = root.querySelector('.interest-count');
        const clear = root.querySelector('.interest-clear');
        const empty = root.querySelector('.interest-empty');

        function updateCount() {
            const selected = Array.from(checkboxes)
                .filter(box => box.checked).length;

            count.textContent = selected + ' selected';
        }

        function filterInterests() {
            const query = search.value.trim().toLowerCase();
            let visible = 0;

            options.forEach(option => {
                const name = option.dataset.name.toLowerCase();
                const matches = name.includes(query);

                option.hidden = !matches;

                if (matches) {
                    visible++;
                }
            });

            empty.hidden = visible !== 0;
        }

        search.addEventListener('input', filterInterests);

        checkboxes.forEach(box => {
            box.addEventListener('change', updateCount);
        });

        clear.addEventListener('click', () => {
            checkboxes.forEach(box => {
                box.checked = false;
            });

            updateCount();
        });

        updateCount();
        filterInterests();
    })();
    </script>

    <?php
}