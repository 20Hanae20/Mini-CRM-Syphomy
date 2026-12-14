import { useEffect } from 'react';

export function useKeyboardShortcut(key, callback, { ctrlOrMeta = false, enabled = true } = {}) {
  useEffect(() => {
    if (!enabled) return undefined;
    const handleKeyDown = (event) => {
      const target = event.target;
      const isInput =
        target &&
        (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.isContentEditable);

      if (ctrlOrMeta) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === key.toLowerCase()) {
          event.preventDefault();
          callback(event);
        }
        return;
      }

      if (!isInput && event.key === key) {
        callback(event);
      }
    };

    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [key, callback, ctrlOrMeta, enabled]);
}
