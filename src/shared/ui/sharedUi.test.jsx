import { render, screen, fireEvent } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { ThemeProvider } from '../../app/providers/ThemeProvider.jsx';
import { DataTable } from './DataTable.jsx';
import { EmptyState } from './EmptyState.jsx';
import { Modal } from './Modal.jsx';

describe('Composants UI partagés (Modal, DataTable, EmptyState)', () => {
  it('Modal applique max-h-[90vh] avec défilement et piège le focus au clavier', async () => {
    const onClose = vi.fn();
    render(
      <Modal open onClose={onClose} title="Test modale">
        <button type="button">Action 1</button>
        <button type="button">Action 2</button>
      </Modal>,
    );

    const dialog = screen.getByRole('dialog');
    const panel = dialog.firstElementChild;
    expect(panel.className).toContain('max-h-[90vh]');
    expect(panel.querySelector('.overflow-y-auto')).toBeTruthy();

    const closeBtn = screen.getByRole('button', { name: 'Fermer la fenêtre' });
    const action2 = screen.getByRole('button', { name: 'Action 2' });
    // Simuler un layout visible dans jsdom pour le filtre offsetParent
    Object.defineProperty(closeBtn, 'offsetParent', { value: panel, configurable: true });
    Object.defineProperty(action2, 'offsetParent', { value: panel, configurable: true });

    action2.focus();
    fireEvent.keyDown(window, { key: 'Tab' });
    expect(document.activeElement).toBe(closeBtn);

    fireEvent.keyDown(window, { key: 'Tab', shiftKey: true });
    expect(document.activeElement).toBe(action2);

    fireEvent.keyDown(window, { key: 'Escape' });
    expect(onClose).toHaveBeenCalledTimes(1);
  });

  it('DataTable permet de déclencher onRowClick avec Entrée et Espace', () => {
    const onRowClick = vi.fn();
    const rows = [{ id: '1', name: 'Atlas Digital' }];
    render(
      <DataTable
        columns={[{ key: 'name', label: 'Entreprise' }]}
        data={rows}
        onRowClick={onRowClick}
      />,
    );

    const row = screen.getByText('Atlas Digital').closest('tr');
    expect(row).toHaveAttribute('tabindex', '0');

    fireEvent.keyDown(row, { key: 'Enter' });
    fireEvent.keyDown(row, { key: ' ' });
    expect(onRowClick).toHaveBeenCalledTimes(2);
    expect(onRowClick).toHaveBeenCalledWith(rows[0]);
  });

  it('EmptyState respecte le thème sombre via ThemeProvider', () => {
    window.localStorage.setItem('atlascrm_theme', JSON.stringify('dark'));
    render(
      <ThemeProvider>
        <EmptyState title="Vide test" />
      </ThemeProvider>,
    );
    expect(screen.getByText('Vide test')).toBeInTheDocument();
    expect(document.documentElement.classList.contains('dark')).toBe(true);
    window.localStorage.removeItem('atlascrm_theme');
  });
});
