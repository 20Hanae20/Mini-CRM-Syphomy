import { AuthProvider } from '../../features/auth/index.js';
import { ThemeProvider } from './ThemeProvider.jsx';
import { ToastProvider } from './ToastProvider.jsx';

export function AppProviders({ children }) {
  return (
    <ThemeProvider>
      <ToastProvider>
        <AuthProvider>{children}</AuthProvider>
      </ToastProvider>
    </ThemeProvider>
  );
}
