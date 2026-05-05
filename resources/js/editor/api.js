const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

export async function jsonRequest(url, { method = 'GET', body = null } = {}) {
    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
        },
        body: body ? JSON.stringify(body) : null,
    });

    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(extractMessage(payload) || 'De actie kon niet worden uitgevoerd.');
    }

    return payload;
}

function extractMessage(payload) {
    if (payload?.errors) {
        const firstError = Object.values(payload.errors).flat()[0];

        if (firstError) {
            return firstError;
        }
    }

    return payload?.message;
}
