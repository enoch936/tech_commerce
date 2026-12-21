const API = {
  home() {
    return Promise.resolve(window.ET_DATA);
  },
  async request(path, options = {}) {
    const response = await fetch(path, {
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', ...options.headers },
      ...options
    });
    if (!response.ok) throw new Error(`Request failed: ${response.status}`);
    return response.json();
  },
  createOrder(payload) {
    return this.request('/api/orders', { method: 'POST', body: JSON.stringify(payload) });
  },
  confirmPayment(payload) {
    return this.request('/api/payments/confirm', { method: 'POST', body: JSON.stringify(payload) });
  }
};
