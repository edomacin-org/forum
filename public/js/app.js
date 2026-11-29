'use strict';

/**
 * Like buttons on the thread page (UC-09, FR-LIKE-04).
 *
 * A click sends a fetch POST to /replies/{id}/like or /replies/{id}/unlike,
 * depending on the current state of the button. The server answers with
 * {liked, count} as JSON, and the button is updated without a page reload.
 *
 * One listener on the document handles every like button, so buttons do not
 * need their own listeners.
 */
document.addEventListener('click', async (event) => {
    const button = event.target.closest('.js-like');

    if (button === null || button.disabled) {
        return;
    }

    const liked = button.dataset.liked === '1';
    const action = liked ? 'unlike' : 'like';
    // The layout puts the session's CSRF token in a meta tag; the server reads it from this header.
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    // Block double clicks while the request is running.
    button.disabled = true;

    try {
        const response = await fetch(`/replies/${button.dataset.replyId}/${action}`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-Token': csrfToken,
            },
            credentials: 'same-origin',
        });

        // The session has expired, so the user has to log in again.
        if (response.status === 401) {
            window.location.href = '/login';
            return;
        }

        const data = await response.json();

        if (!response.ok) {
            alert(data.error ?? 'Something went wrong. Please try again.');
            return;
        }

        renderLike(button, data.liked, data.count);
    } catch (error) {
        alert('The like could not be saved. Check your connection and try again.');
    } finally {
        button.disabled = false;
    }
});

/**
 * Shows the new state on the button: filled icon and green when liked,
 * outline when not, and the new count.
 */
function renderLike(button, liked, count) {
    button.dataset.liked = liked ? '1' : '0';
    button.setAttribute('aria-pressed', liked ? 'true' : 'false');
    button.classList.toggle('btn-success', liked);
    button.classList.toggle('btn-outline-secondary', !liked);

    const icon = button.querySelector('.bi');
    icon.classList.toggle('bi-hand-thumbs-up-fill', liked);
    icon.classList.toggle('bi-hand-thumbs-up', !liked);

    button.querySelector('.js-like-count').textContent = String(count);
}
