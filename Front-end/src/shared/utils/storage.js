const MEMORY_FALLBACK = new Map();

function hasLocalStorage() {
  try {
    return typeof window !== 'undefined' && typeof window.localStorage !== 'undefined';
  } catch {
    return false;
  }
}

export function getStoredItem(key, fallback = null) {
  try {
    if (!hasLocalStorage()) {
      return MEMORY_FALLBACK.has(key) ? MEMORY_FALLBACK.get(key) : fallback;
    }
    const raw = window.localStorage.getItem(key);
    if (raw === null) return fallback;
    return JSON.parse(raw);
  } catch {
    return fallback;
  }
}

export function setStoredItem(key, value) {
  try {
    if (!hasLocalStorage()) {
      MEMORY_FALLBACK.set(key, value);
      return;
    }
    window.localStorage.setItem(key, JSON.stringify(value));
  } catch {
    MEMORY_FALLBACK.set(key, value);
  }
}

export function removeStoredItem(key) {
  try {
    if (!hasLocalStorage()) {
      MEMORY_FALLBACK.delete(key);
      return;
    }
    window.localStorage.removeItem(key);
  } catch {
    MEMORY_FALLBACK.delete(key);
  }
}
