import { createContext, useCallback, useContext, useState } from 'react';
import i18n from '../../shared/i18n/index.js';
import { ToastContainer } from '../../shared/ui/ToastContainer.jsx';

const ToastContext = createContext({
  toast: { success: () => {}, error: () => {}, info: () => {} },
});

export function ToastProvider({ children }) {
  const [toasts, setToasts] = useState([]);

  const dismiss = useCallback((id) => {
    setToasts((prev) => prev.filter((t) => t.id !== id));
  }, []);

  const push = useCallback(
    (type, message, title = '') => {
      const id = `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`;
      setToasts((prev) => [...prev, { id, type, title, message }]);
      window.setTimeout(() => dismiss(id), 4500);
    },
    [dismiss],
  );

  const toast = {
    success: (message, title = i18n.t('common.toasts.success')) => push('success', message, title),
    error: (message, title = i18n.t('common.toasts.error')) => push('error', message, title),
    info: (message, title = i18n.t('common.toasts.info')) => push('info', message, title),
  };

  return (
    <ToastContext.Provider value={{ toast }}>
      {children}
      <ToastContainer toasts={toasts} onDismiss={dismiss} />
    </ToastContext.Provider>
  );
}

export function useToast() {
  return useContext(ToastContext);
}
