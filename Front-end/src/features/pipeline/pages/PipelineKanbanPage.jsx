import { useCallback, useEffect, useState } from 'react';
import {
  DndContext,
  DragOverlay,
  KeyboardSensor,
  PointerSensor,
  useSensor,
  useSensors,
} from '@dnd-kit/core';
import { RefreshCw } from 'lucide-react';
import { useAuth } from '../../auth/index.js';
import { useToast } from '../../../app/providers/ToastProvider.jsx';
import { Button, ErrorState, PageHeader, Skeleton } from '../../../shared/ui/index.js';
import { getLeadDisplayName } from '../../../shared/utils/formatters.js';
import { evaluateStageTransitionIntent } from '../../../shared/utils/pipelineRules.js';
import { KanbanCard } from '../components/KanbanCard.jsx';
import { KanbanColumn } from '../components/KanbanColumn.jsx';
import { StageTransitionModal } from '../components/StageTransitionModal.jsx';
import { pipelineService } from '../services/pipelineService.js';

export function PipelineKanbanPage() {
  const { user } = useAuth();
  const { toast } = useToast();

  const [board, setBoard] = useState({ columns: [], users: [] });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [activeLead, setActiveLead] = useState(null);
  const [pendingModal, setPendingModal] = useState(null);
  const [transitioning, setTransitioning] = useState(false);

  const sensors = useSensors(
    useSensor(PointerSensor, { activationConstraint: { distance: 6 } }),
    useSensor(KeyboardSensor),
  );

  const loadBoard = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await pipelineService.getBoard();
      setBoard(data);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadBoard();
  }, [loadBoard]);

  const executeTransition = async (lead, toStageId, extra = {}) => {
    setTransitioning(true);
    try {
      await pipelineService.transitionStage(lead.id, {
        toStageId,
        version: lead.version,
        ...extra,
      });
      toast.success(`${getLeadDisplayName(lead)} déplacé avec succès.`);
      setPendingModal(null);
      await loadBoard();
    } catch (err) {
      toast.error(err.message);
      if (err.status === 409) {
        await loadBoard();
      }
    } finally {
      setTransitioning(false);
    }
  };

  const handleRequestStageChange = (lead, toStageId) => {
    const intent = evaluateStageTransitionIntent({
      fromStageId: lead.stageId,
      toStageId,
      userRole: user?.role,
    });
    if (intent.action === 'noop') return;
    if (intent.action === 'reject') {
      toast.error(intent.reason);
      return;
    }
    if (intent.action === 'open_modal') {
      setPendingModal({ lead, toStageId });
      return;
    }
    executeTransition(lead, toStageId);
  };

  const handleDragStart = (event) => {
    const lead = event.active.data.current?.lead;
    if (lead) setActiveLead(lead);
  };

  const handleDragEnd = (event) => {
    setActiveLead(null);
    const { active, over } = event;
    if (!over) return;
    const lead = active.data.current?.lead;
    const toStageId = over.data.current?.stageId;
    if (lead && toStageId) {
      handleRequestStageChange(lead, toStageId);
    }
  };

  if (error) return <ErrorState message={error} onRetry={loadBoard} />;

  return (
    <div className="space-y-6">
      <PageHeader
        title="Pipeline Kanban"
        subtitle="Glissez-déposez les cartes ou utilisez le sélecteur d’étape au clavier. Gagné uniquement depuis Proposition / Devis."
        actions={
          <Button variant="secondary" size="sm" onClick={loadBoard} disabled={loading}>
            <RefreshCw className="w-3.5 h-3.5" aria-hidden="true" />
            Actualiser
          </Button>
        }
      />

      {loading ? (
        <div className="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4">
          {Array.from({ length: 6 }).map((_, i) => (
            <Skeleton key={i} className="h-96 rounded-2xl" />
          ))}
        </div>
      ) : (
        <DndContext
          sensors={sensors}
          onDragStart={handleDragStart}
          onDragEnd={handleDragEnd}
        >
          <div className="flex gap-4 overflow-x-auto pb-4 items-start">
            {board.columns.map((col) => (
              <KanbanColumn
                key={col.id}
                column={col}
                users={board.users}
                onSelectStage={handleRequestStageChange}
              />
            ))}
          </div>

          <DragOverlay>
            {activeLead ? <KanbanCard lead={activeLead} isOverlay /> : null}
          </DragOverlay>
        </DndContext>
      )}

      <StageTransitionModal
        open={Boolean(pendingModal)}
        onClose={() => setPendingModal(null)}
        lead={pendingModal?.lead}
        targetStageId={pendingModal?.toStageId}
        loading={transitioning}
        onConfirm={(extra) =>
          executeTransition(pendingModal.lead, pendingModal.toStageId, extra)
        }
      />
    </div>
  );
}
