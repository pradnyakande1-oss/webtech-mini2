const BASE_API_URL = 'http://localhost:8000/api';

async function apiRequest(path, options = {}) {
  const url = `${BASE_API_URL}/${path}`;
  const response = await fetch(url, {
    headers: { 'Content-Type': 'application/json', ...(options.headers || {}) },
    ...options,
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    throw new Error(data?.error || `Request failed: ${response.status}`);
  }
  return data;
}

export async function login(email, password) {
  return apiRequest('auth.php?action=login', {
    method: 'POST',
    body: JSON.stringify({ email, password }),
  });
}

export async function fetchRides() {
  return apiRequest('rides.php', { method: 'GET' });
}

export async function createRide(ride) {
  return apiRequest('rides.php', {
    method: 'POST',
    body: JSON.stringify(ride),
  });
}

export async function fetchCarpools() {
  return apiRequest('carpool.php', { method: 'GET' });
}

export async function createBooking(booking) {
  return apiRequest('bookings.php', {
    method: 'POST',
    body: JSON.stringify(booking),
  });
}


