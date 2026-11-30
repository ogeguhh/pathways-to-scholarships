document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-saved-toggle]');

    if (!button) {
        return;
    }

    event.preventDefault();

    if (button.disabled) {
        return;
    }

    const status = button.parentElement.querySelector('[data-save-status]');
    const action = button.dataset.saved === 'true' ? 'unsave' : 'save';
    const body = new URLSearchParams({
        csrf_token: button.dataset.csrfToken,
        profile_id: button.dataset.profileId,
        scholarship_id: button.dataset.scholarshipId,
        action
    });

    button.disabled = true;

    try {
        const response = await fetch('/pages/toggle_saved.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body
        });
        const result = await response.json();

        if (!response.ok || !result.ok) {
            throw new Error(result.message || 'The scholarship could not be updated.');
        }

        button.dataset.saved = String(result.saved);
        button.setAttribute('aria-pressed', String(result.saved));
        button.textContent = result.saved ? 'Unsave' : 'Save';

        if (status) {
            status.textContent = result.message;
        }
    } catch (error) {
        if (status) {
            status.textContent = error.message;
        }
    } finally {
        button.disabled = false;
    }
});
