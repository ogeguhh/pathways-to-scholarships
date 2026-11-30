document.addEventListener('change', async (event) => {
    const select = event.target.closest('[data-application-status]');

    if (!select) {
        return;
    }

    const status = select.parentElement.querySelector('[data-status-message]');
    const previousValue = select.dataset.currentStatus || select.value;
    const body = new URLSearchParams({
        csrf_token: select.dataset.csrfToken,
        profile_id: select.dataset.profileId,
        scholarship_id: select.dataset.scholarshipId,
        application_status: select.value
    });

    select.disabled = true;

    try {
        const response = await fetch('/pages/update_application_status.php', {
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
            throw new Error(result.message || 'Status could not be updated.');
        }

        if (status) {
            status.textContent = result.message;
        }
        select.dataset.currentStatus = select.value;
    } catch (error) {
        select.value = previousValue;

        if (status) {
            status.textContent = error.message;
        }
    } finally {
        select.disabled = false;
    }
});
