import { PIPELINE_STAGES, ROLES, STAGE_IDS } from '../theme/tokens.js';
import { MOROCCO_TIMEZONE } from './formatters.js';

/**
 * Vérifie si une transition d'étape est autorisée selon les règles métier.
 * @returns {{ allowed: boolean, requiresReason: boolean, isReopen: boolean, reason?: string }}
 */
export function validateStageTransition({ fromStageId, toStageId, userRole, lostReason, reopenReason }) {
  const fromId = Number(fromStageId);
  const toId = Number(toStageId);

  if (fromId === toId) {
    return { allowed: true, requiresReason: false, isReopen: false };
  }

  const isAdmin = userRole === ROLES.ADMIN;

  // Réouverture depuis Gagné ou Perdu : Admin uniquement avec motif
  if (fromId === STAGE_IDS.GAGNE || fromId === STAGE_IDS.PERDU) {
    if (!isAdmin) {
      return {
        allowed: false,
        requiresReason: false,
        isReopen: true,
        reason: 'Seul un administrateur peut rouvrir un lead clôturé.',
      };
    }
    const validTarget =
      (fromId === STAGE_IDS.GAGNE && toId === STAGE_IDS.QUALIFICATION) ||
      (fromId === STAGE_IDS.PERDU && toId === STAGE_IDS.NOUVEAU);
    if (!validTarget) {
      return {
        allowed: false,
        requiresReason: true,
        isReopen: true,
        reason:
          fromId === STAGE_IDS.GAGNE
            ? 'Un lead Gagné ne peut être rouvert que vers Qualification.'
            : 'Un lead Perdu ne peut être rouvert que vers Nouveau.',
      };
    }
    if (!reopenReason || !reopenReason.trim()) {
      return {
        allowed: false,
        requiresReason: true,
        isReopen: true,
        reason: 'Un motif de réouverture est obligatoire.',
      };
    }
    return { allowed: true, requiresReason: true, isReopen: true };
  }

  // Passage à Gagné : uniquement depuis Proposition / Devis (étape 4)
  if (toId === STAGE_IDS.GAGNE) {
    if (fromId !== STAGE_IDS.PROPOSITION) {
      return {
        allowed: false,
        requiresReason: false,
        isReopen: false,
        reason: 'Un lead ne peut être marqué Gagné que depuis l’étape Proposition / Devis.',
      };
    }
    return { allowed: true, requiresReason: false, isReopen: false };
  }

  // Passage à Perdu : depuis les étapes 1 à 4, motif obligatoire
  if (toId === STAGE_IDS.PERDU) {
    if (fromId < STAGE_IDS.NOUVEAU || fromId > STAGE_IDS.PROPOSITION) {
      return {
        allowed: false,
        requiresReason: true,
        isReopen: false,
        reason: 'Transition vers Perdu impossible depuis cette étape.',
      };
    }
    if (!lostReason || !lostReason.trim()) {
      return {
        allowed: false,
        requiresReason: true,
        isReopen: false,
        reason: 'Veuillez préciser le motif de perte.',
      };
    }
    return { allowed: true, requiresReason: true, isReopen: false };
  }

  // Circulation libre entre les étapes 1 à 4
  if (fromId >= 1 && fromId <= 4 && toId >= 1 && toId <= 4) {
    return { allowed: true, requiresReason: false, isReopen: false };
  }

  return {
    allowed: false,
    requiresReason: false,
    isReopen: false,
    reason: 'Transition non autorisée.',
  };
}

/**
 * Détermine si un changement d'étape doit être rejeté immédiatement, ouvrir la modale de motif ou s'exécuter directement.
 * @returns {{ action: 'noop' | 'reject' | 'open_modal' | 'execute', reason?: string }}
 */
export function evaluateStageTransitionIntent({ fromStageId, toStageId, userRole }) {
  const fromId = Number(fromStageId);
  const toId = Number(toStageId);
  if (fromId === toId) return { action: 'noop' };

  const check = validateStageTransition({
    fromStageId: fromId,
    toStageId: toId,
    userRole,
    lostReason: '',
    reopenReason: '',
  });

  if (check.isReopen) {
    if (userRole !== ROLES.ADMIN) {
      return { action: 'reject', reason: check.reason || 'Seul un administrateur peut rouvrir un lead clôturé.' };
    }
    const isValidReopenTarget =
      (fromId === STAGE_IDS.GAGNE && toId === STAGE_IDS.QUALIFICATION) ||
      (fromId === STAGE_IDS.PERDU && toId === STAGE_IDS.NOUVEAU);
    if (!isValidReopenTarget) {
      return { action: 'reject', reason: check.reason || 'Étape de réouverture non autorisée.' };
    }
    return { action: 'open_modal' };
  }

  if (toId === STAGE_IDS.PERDU && fromId >= STAGE_IDS.NOUVEAU && fromId <= STAGE_IDS.PROPOSITION) {
    return { action: 'open_modal' };
  }

  if (!check.allowed) {
    return { action: 'reject', reason: check.reason || 'Transition non autorisée.' };
  }

  return { action: 'execute' };
}

/**
 * Calcule le score par règles et son détail explicatif.
 */
export function computeLeadScore(lead, outboundCount = 0, options = {}) {
  const amountThreshold = Number(options.amountThreshold ?? 25000);
  const nowMs = Number(options.nowMs ?? Date.now());
  const breakdown = [];
  let total = 0;

  if (lead?.phone && String(lead.phone).trim().length > 0) {
    total += 20;
    breakdown.push({ label: 'Téléphone renseigné', points: 20 });
  }
  if (lead?.company && String(lead.company).trim().length > 0) {
    total += 15;
    breakdown.push({ label: 'Entreprise renseignée', points: 15 });
  }
  if (Number(lead?.estimatedAmount || 0) > amountThreshold) {
    total += 20;
    breakdown.push({ label: `Montant > ${amountThreshold.toLocaleString('fr-MA')} MAD`, points: 20 });
  }

  const outboundPoints = Math.min(Math.max(0, Number(outboundCount || 0)) * 10, 30);
  if (outboundPoints > 0) {
    total += outboundPoints;
    breakdown.push({
      label: `Interactions sortantes (${Math.min(outboundCount, 3)} retenues)`,
      points: outboundPoints,
    });
  }

  const lastActivityIso = lead?.lastActivityAt || lead?.updatedAt || lead?.createdAt;
  const stageId = Number(lead?.stageId);
  if (lastActivityIso) {
    const diffDays = (nowMs - new Date(lastActivityIso).getTime()) / (1000 * 60 * 60 * 24);
    if (diffDays >= 7 && stageId >= 1 && stageId <= 4) {
      total -= 15;
      breakdown.push({ label: 'Inactif depuis plus de 7 jours', points: -15 });
    }
  }

  const score = Math.max(0, Math.min(100, total));
  let category = 'FROID';
  if (score >= 70) category = 'CHAUD';
  else if (score >= 40) category = 'TIEDE';

  return { score, category, breakdown };
}

/**
 * Retourne la date locale YYYY-MM-DD à l'heure du Maroc (Africa/Casablanca).
 */
export function getCasablancaDateKey(isoOrDate) {
  const date = isoOrDate instanceof Date ? isoOrDate : new Date(isoOrDate);
  const parts = new Intl.DateTimeFormat('en-CA', {
    timeZone: MOROCCO_TIMEZONE,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).formatToParts(date);
  const y = parts.find((p) => p.type === 'year')?.value;
  const m = parts.find((p) => p.type === 'month')?.value;
  const d = parts.find((p) => p.type === 'day')?.value;
  return `${y}-${m}-${d}`;
}

/**
 * Classe une relance non terminée selon l'heure du Maroc : 'OVERDUE' | 'TODAY' | 'UPCOMING' | 'DONE'.
 */
export function classifyFollowUp(followUp, now = new Date()) {
  if (!followUp) return 'UPCOMING';
  if (followUp.completedAt || followUp.status === 'DONE') return 'DONE';
  const dueMs = new Date(followUp.dueAt).getTime();
  const nowMs = now.getTime();
  const dueDay = getCasablancaDateKey(new Date(dueMs));
  const todayDay = getCasablancaDateKey(now);

  if (dueDay === todayDay) {
    return dueMs < nowMs ? 'OVERDUE' : 'TODAY';
  }
  return dueDay < todayDay ? 'OVERDUE' : 'UPCOMING';
}

/**
 * Calcule les KPIs globaux avec protection contre la division par zéro.
 */
export function computeDashboardKpis(leads, followUps = []) {
  const totalLeads = leads.length;
  const wonLeads = leads.filter((l) => l.stageId === STAGE_IDS.GAGNE);
  const lostLeads = leads.filter((l) => l.stageId === STAGE_IDS.PERDU);
  const activeLeads = leads.filter((l) => l.stageId >= 1 && l.stageId <= 4);

  const globalConversion = totalLeads > 0 ? (wonLeads.length / totalLeads) * 100 : 0;
  const closedTotal = wonLeads.length + lostLeads.length;
  const winRate = closedTotal > 0 ? (wonLeads.length / closedTotal) * 100 : 0;

  const contactedLeads = leads.filter((l) => l.firstContactedAt && l.createdAt);
  const avgFirstContactHours =
    contactedLeads.length > 0
      ? contactedLeads.reduce((acc, l) => {
          const diff =
            (new Date(l.firstContactedAt).getTime() - new Date(l.createdAt).getTime()) /
            (1000 * 60 * 60);
          return acc + Math.max(0, diff);
        }, 0) / contactedLeads.length
      : 0;

  const wonAmount = wonLeads.reduce((sum, l) => sum + Number(l.estimatedAmount || 0), 0);
  const pipelineAmount = activeLeads.reduce((sum, l) => sum + Number(l.estimatedAmount || 0), 0);

  const openFollowUps = followUps.filter((f) => !f.completedAt && f.status !== 'DONE');
  const overdueCount = openFollowUps.filter((f) => classifyFollowUp(f) === 'OVERDUE').length;
  const overdueRatio = openFollowUps.length > 0 ? (overdueCount / openFollowUps.length) * 100 : 0;

  return {
    totalLeads,
    wonCount: wonLeads.length,
    lostCount: lostLeads.length,
    activeCount: activeLeads.length,
    globalConversion,
    winRate,
    avgFirstContactHours,
    wonAmount,
    pipelineAmount,
    openFollowUpsCount: openFollowUps.length,
    overdueFollowUpsCount: overdueCount,
    overdueRatio,
  };
}

export function getStageMeta(stageId) {
  return PIPELINE_STAGES.find((s) => s.id === Number(stageId)) || PIPELINE_STAGES[0];
}
