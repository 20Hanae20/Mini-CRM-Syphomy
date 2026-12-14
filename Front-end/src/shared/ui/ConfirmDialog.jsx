import { useTranslation } from 'react-i18next';
import { Button } from './Button.jsx';
import { Modal } from './Modal.jsx';

export function ConfirmDialog({
  open,
  onClose,
  onConfirm,
  title,
  message,
  confirmLabel,
  cancelLabel,
  variant = 'danger',
  loading = false,
}) {
  const { t } = useTranslation();

  return (
    <Modal
      open={open}
      onClose={onClose}
      title={title ?? t('common.states.confirmTitle')}
      maxWidth="max-w-md"
    >
      <p className="text-sm text-[var(--text-secondary)] leading-relaxed">{message}</p>
      <div className="mt-6 flex items-center justify-end gap-3">
        <Button variant="secondary" onClick={onClose} disabled={loading}>
          {cancelLabel ?? t('common.actions.cancel')}
        </Button>
        <Button variant={variant} onClick={onConfirm} loading={loading}>
          {confirmLabel ?? t('common.actions.confirm')}
        </Button>
      </div>
    </Modal>
  );
}
