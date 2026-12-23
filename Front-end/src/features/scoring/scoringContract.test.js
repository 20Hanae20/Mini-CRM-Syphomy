import { describe, expect, it } from 'vitest';
import { computeLeadScore } from './index.js';

/**
 * Contrat de scoring partagé avec LeadScoringService (back-end) :
 * mêmes règles, mêmes catégories et mêmes bornes que l'API.
 */
describe('scoring (contrat API)', () => {
  const nowMs = Date.parse('2026-12-12T12:00:00Z');

  it('un lead chaud cumule téléphone, entreprise, montant et interactions sortantes', () => {
    const result = computeLeadScore(
      {
        phone: '+212612345678',
        company: 'Atlas Tech',
        estimatedAmount: 50000,
        stageId: 3,
        lastActivityAt: '2026-12-10T12:00:00Z',
      },
      3,
      { amountThreshold: 25000, nowMs },
    );

    expect(result.score).toBe(85);
    expect(result.category).toBe('CHAUD');
  });

  it('retire 15 points d’inactivité uniquement aux étapes 1 à 4', () => {
    const base = {
      phone: '+212612345678',
      company: 'Atlas',
      estimatedAmount: 50000,
      lastActivityAt: '2026-11-01T12:00:00Z',
    };

    const active = computeLeadScore({ ...base, stageId: 4 }, 1, { amountThreshold: 25000, nowMs });
    const closed = computeLeadScore({ ...base, stageId: 5 }, 1, { amountThreshold: 25000, nowMs });

    expect(active.score).toBe(50);
    expect(active.category).toBe('TIEDE');
    expect(closed.score).toBe(65);
    expect(closed.category).toBe('TIEDE');
  });

  it('plafonne le bonus sortant à 30 points et borne le score entre 0 et 100', () => {
    const capped = computeLeadScore(
      {
        phone: '+212612345678',
        company: 'Atlas',
        estimatedAmount: 50000,
        stageId: 5,
      },
      100,
      { amountThreshold: 25000, nowMs },
    );
    expect(capped.score).toBe(85);
    expect(capped.category).toBe('CHAUD');

    const floor = computeLeadScore(
      { stageId: 1, lastActivityAt: '2026-11-01T12:00:00Z' },
      0,
      { amountThreshold: 25000, nowMs },
    );
    expect(floor.score).toBe(0);
    expect(floor.category).toBe('FROID');
  });

  it('ignore un compteur sortant négatif comme le back-end', () => {
    const result = computeLeadScore({ stageId: 5 }, -3, { amountThreshold: 25000, nowMs });

    expect(result.score).toBe(0);
  });

  it('applique les seuils de catégories FROID / TIEDE / CHAUD', () => {
    const cold = computeLeadScore({ stageId: 5 }, 0, { nowMs });
    const warm = computeLeadScore({ phone: '1', company: 'Atlas', stageId: 5 }, 1, { nowMs });
    const hot = computeLeadScore(
      { phone: '1', company: 'Atlas', estimatedAmount: 50000, stageId: 5 },
      3,
      { amountThreshold: 25000, nowMs },
    );

    expect(cold.category).toBe('FROID');
    expect(warm.category).toBe('TIEDE');
    expect(hot.category).toBe('CHAUD');
  });
});
