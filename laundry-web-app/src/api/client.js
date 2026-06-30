const API_BASE =
  import.meta.env.VITE_LAUNDRY_API_BASE || '/wp-json/laundry/v1';

function getNonceHeader() {
  if (typeof window === 'undefined') {
    return {};
  }

  const nonce =
    window?.wpApiSettings?.nonce ||
    document
      .querySelector('meta[name="wp-rest-nonce"]')
      ?.getAttribute('content') ||
    '';

  return nonce ? { 'X-WP-Nonce': nonce } : {};
}

async function request(path, options = {}) {
  const response = await fetch(`${API_BASE}${path}`, {
    credentials: 'include',
    headers: {
      'Content-Type': 'application/json',
      ...getNonceHeader(),
      ...(options.headers || {}),
    },
    ...options,
  });

  const text = await response.text();
  const data = text ? JSON.parse(text) : null;

  if (!response.ok) {
    throw new Error(data?.message || 'Request failed.');
  }

  return data;
}

export const apiClient = {
  get: (path) => request(path),
  post: (path, body) =>
    request(path, {
      method: 'POST',
      body: JSON.stringify(body || {}),
    }),
};
