import { useEffect, useState } from 'react';
import { LOST_REASONS, STAGE_IDS } from '../../../shared/theme/tokens.js';
import { Button, Input, Modal, Select } from '../../../shared/ui/index.js';

export function StageTransitionModal({
  open,
  onClose,
  lead,
  targetStageId,
  onConfirm,
  loading = false,
}) {
  const isLost = Number(targetStageId) === STAGE_IDS.PERDU;
  const isReopen = lead && (lead.stageId === STAGE_IDS.GAGNE || lead.stageId === STAGE_IDS.PERDU);

  const [lostReason, setLostReason] = useState(LOST_REASONS[0]);
  const [customReason, setCustomReason] = useState('');

  useEffect(() => {
    setLostReason(LOST_REASONS[0]);
    setCustomReason('');
  }, [open, targetStageId]);

  const handleSubmit = (e) => {
    e.preventDefault();
    if (isLost) {
      const finalReason = lostReason === 'Autre' ? customReason.trim() : lostReason;
      if (!finalReason) return;
      onConfirm({ lostReason: finalReason });
    } else if (isReopen) {
      if (!customReason.trim()) return;
      onConfirm({ reopenReason: customReason.trim() });
    }
  };

  return (
    <Modal
      open={open}
      onClose={onClose}
      title={isLost ? 'Motif de perte obligatoire' : 'Réouverture de lead clôturé (Admin)'}
      description={
        lead
          ? [lead.company, `${lead.firstName} ${lead.lastName}`.trim()].filter(Boolean).join(' · ')
          : ''
      }
      maxWidth="max-w-md"
    >
      <form onSubmit={handleSubmit} className="space-y-4">
        {isLost ? (
          <>
            <Select
              label="Raison principale"
              value={lostReason}
              onChange={(e) => setLostReason(e.target.value)}
              options={[
                ...LOST_REASONS.map((r) => ({ value: r, label: r })),
                { value: 'Autre', label: 'Autre motif...' },
              ]}
            />
            {lostReason === 'Autre' ? (
              <Input
                label="Précisez le motif"
                value={customReason}
                onChange={(e) => setCustomReason(e.target.value)}
                required
              />
            ) : null}
          </>
        ) : (
          <Input
            label="Motif de réouverture"
            value={customReason}
            onChange={(e) => setCustomReason(e.target.value)}
            placeholder="Ex. Nouveau budget débloqué par le client"
            required
          />
        )}

        <div className="pt-2 flex justify-end gap-3">
          <Button variant="secondary" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant={isLost ? 'danger' : 'primary'} loading={loading}>
            Confirmer la transition
          </Button>
        </div>
      </form>
    </Modal>
  );
}
