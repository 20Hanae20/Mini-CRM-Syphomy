import { useEffect, useMemo, useState } from 'react';
import { Button, Modal, Select } from '../../../shared/ui/index.js';

export function ReassignLeadsModal({ open, onClose, sourceUser, users = [], onConfirm, loading }) {
  const activeCandidates = useMemo(
    () => users.filter((u) => u.isActive && u.id !== sourceUser?.id),
    [users, sourceUser?.id],
  );
  const [targetUserId, setTargetUserId] = useState('');

  useEffect(() => {
    setTargetUserId(activeCandidates[0]?.id || '');
  }, [activeCandidates, sourceUser, open]);

  const handleSubmit = (e) => {
    e.preventDefault();
    if (!targetUserId) return;
    onConfirm(sourceUser.id, targetUserId);
  };

  return (
    <Modal
      open={open}
      onClose={onClose}
      title="Réassigner le portefeuille de leads"
      description={
        sourceUser
          ? `Transférer les ${sourceUser.leadsCount || 0} leads de ${sourceUser.firstName} ${sourceUser.lastName}.`
          : ''
      }
      maxWidth="max-w-md"
    >
      <form onSubmit={handleSubmit} className="space-y-4">
        <Select
          label="Nouveau responsable actif"
          value={targetUserId}
          onChange={(e) => setTargetUserId(e.target.value)}
          options={activeCandidates.map((u) => ({
            value: u.id,
            label: `${u.firstName} ${u.lastName} (${u.city})`,
          }))}
        />
        <div className="pt-2 flex justify-end gap-3">
          <Button variant="secondary" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" loading={loading} disabled={!targetUserId}>
            Transférer les leads
          </Button>
        </div>
      </form>
    </Modal>
  );
}
