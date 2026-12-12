/*
 * Small helpers shared by the pages that build table rows with JavaScript
 * (course search and student search/pagination).
 */

/**
 * Escape text before it is placed inside an HTML string.
 * Without this, a course named <img src=x onerror=alert(1)> would run
 * as code when the search results are inserted with innerHTML.
 */
function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

/** Same markup as the <x-delete-form> Blade component. */
function deleteFormHtml(action) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    return `
        <form action="${escapeHtml(action)}" method="POST" class="inline-form"
              onsubmit="return confirm('Are you sure you want to delete this record?')">
            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}" autocomplete="off">
            <input type="hidden" name="_method" value="DELETE">
            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
        </form>
    `;
}

/** A friendly message for a failed Fetch request. */
function fetchErrorMessage(error) {
    if (error.status === 401 || error.status === 419) {
        return 'Your session has expired. Please log in again.';
    }
    if (error.status) {
        return 'The server could not complete the request. Please try again.';
    }
    return 'Could not reach the server. Please check your connection and try again.';
}
