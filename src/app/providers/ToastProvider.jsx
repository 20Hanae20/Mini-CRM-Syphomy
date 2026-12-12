import { createContext, useCallback, useContext, useState } from 'react';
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
    success: (message, title = 'Succès') => push('success', message, title),
    error: (message, title = 'Erreur') => push('error', message, title),
    info: (message, title = 'Information') => push('info', message, title),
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
