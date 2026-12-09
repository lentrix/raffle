// JSON requests to the app. They throw an Error with a message suitable for
// showing to the user when the request fails.
export function postJson(url, data) {
    return sendJson('POST', url, data);
}

export function deleteJson(url) {
    return sendJson('DELETE', url);
}

async function sendJson(method, url, data = undefined) {
    let response;

    try {
        response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(),
            },
            body: data === undefined ? undefined : JSON.stringify(data),
        });
    } catch {
        throw new Error('Could not reach the server. Check the connection and try again.');
    }

    const body = await response.json().catch(() => ({}));

    if (response.status === 419) {
        throw new Error('Your session has expired. Reload the page and try again.');
    }

    if (!response.ok) {
        throw new Error(body.message || 'Something went wrong. Please try again.');
    }

    return body;
}

// Laravel sets the CSRF token in the XSRF-TOKEN cookie.
function xsrfToken() {
    const cookie = document.cookie
        .split('; ')
        .find((part) => part.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.split('=')[1]) : '';
}
