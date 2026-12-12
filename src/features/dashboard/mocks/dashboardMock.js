import { getMockDb } from '../../../shared/mocks/crmStore.js';
import { simulateLatency } from '../../../shared/api/httpClient.js';
import { LOST_REASONS, PIPELINE_STAGES, ROLES, STAGE_IDS } from '../../../shared/theme/tokens.js';
import { computeDashboardKpis, getCasablancaDateKey } from '../../../shared/utils/pipelineRules.js';

function filterByPeriod(items, period, dateField = 'createdAt') {
  if (!period || period === 'all') return items;
  const days = period === '7d' ? 7 : period === '30d' ? 30 : period === '90d' ? 90 : 365;
  // Ancré sur la date la plus récente du jeu de données ou aujourd'hui pour garantir des données cohérentes
  const maxDateMs = items.reduce(
    (max, item) => Math.max(max, new Date(item[dateField] || 0).getTime()),
    Date.now(),
  );
  const cutoffMs = maxDateMs - days * 86400000;
  return items.filter((item) => new Date(item[dateField] || 0).getTime() >= cutoffMs);
}

export async function mockGetDashboardSummary({ period = '30d', user }) {
  await simulateLatency(90);
  const db = getMockDb();
  const isAdmin = user?.role === ROLES.ADMIN;

  const roleLeads = isAdmin ? db.leads : db.leads.filter((l) => l.assigneeId === user?.id);
  const roleFollowUps = isAdmin
    ? db.followUps
    : db.followUps.filter((f) => f.userId === user?.id);

  const scopedLeads = filterByPeriod(roleLeads, period, 'createdAt');
  const kpis = computeDashboardKpis(scopedLeads, roleFollowUps);

  const stageSummary = PIPELINE_STAGES.map((stage) => {
    const items = scopedLeads.filter((l) => l.stageId === stage.id);
    const amount = items.reduce((sum, l) => sum + Number(l.estimatedAmount || 0), 0);
    return {
      ...stage,
      count: items.length,
      amount,
    };
  });

  // Répartition par source
  const sourceMap = new Map();
  scopedLeads.forEach((lead) => {
    const src = lead.source || 'Autre';
    const current = sourceMap.get(src) || { source: src, count: 0, amount: 0 };
    current.count += 1;
    current.amount += Number(lead.estimatedAmount || 0);
    sourceMap.set(src, current);
  });
  const bySource = Array.from(sourceMap.values()).sort((a, b) => b.count - a.count);

  // Tendance temporelle groupée par jour (Casablanca)
  const trendMap = new Map();
  scopedLeads.forEach((lead) => {
    const dayKey = getCasablancaDateKey(lead.createdAt);
    const bucket = trendMap.get(dayKey) || { date: dayKey, label: dayKey.slice(5), leads: 0, won: 0 };
    bucket.leads += 1;
    if (lead.stageId === STAGE_IDS.GAGNE) bucket.won += 1;
    trendMap.set(dayKey, bucket);
  });
  const trend = Array.from(trendMap.values())
    .sort((a, b) => a.date.localeCompare(b.date))
    .slice(-14);

  // Motifs de perte
  const lostLeads = scopedLeads.filter((l) => l.stageId === STAGE_IDS.PERDU);
  const reasonMap = new Map(LOST_REASONS.map((r) => [r, 0]));
  lostLeads.forEach((lead) => {
    const reason = lead.lostReason || 'Autre';
    reasonMap.set(reason, (reasonMap.get(reason) || 0) + 1);
  });
  const lostReasons = Array.from(reasonMap.entries())
    .map(([reason, count]) => ({ reason, count }))
    .filter((item) => item.count > 0)
    .sort((a, b) => b.count - a.count);

  // Classement par commercial (Admin uniquement)
  const leaderboard = isAdmin
    ? db.users
        .filter((u) => u.role === ROLES.COMMERCIAL)
        .map((comm) => {
          const commLeads = scopedLeads.filter((l) => l.assigneeId === comm.id);
          const won = commLeads.filter((l) => l.stageId === STAGE_IDS.GAGNE);
          const wonAmount = won.reduce((s, l) => s + Number(l.estimatedAmount || 0), 0);
          const activeCount = commLeads.filter((l) => l.stageId <= STAGE_IDS.PROPOSITION).length;
          const conversion = commLeads.length > 0 ? (won.length / commLeads.length) * 100 : 0;
          return {
            id: comm.id,
            name: `${comm.firstName} ${comm.lastName}`,
            city: comm.city,
            isActive: comm.isActive,
            totalLeads: commLeads.length,
            activeCount,
            wonCount: won.length,
            wonAmount,
            conversion,
          };
        })
        .sort((a, b) => b.wonAmount - a.wonAmount)
    : [];

  const recentLeads = [...scopedLeads]
    .sort((a, b) => new Date(b.updatedAt).getTime() - new Date(a.updatedAt).getTime())
    .slice(0, 6);

  return {
    period,
    kpis,
    stageSummary,
    bySource,
    trend,
    lostReasons,
    leaderboard,
    recentLeads,
  };
}
