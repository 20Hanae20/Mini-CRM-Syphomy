import { describe, it, beforeEach } from 'vitest';
import assert from 'node:assert/strict';
import { getMockDb, resetMockDb, saveMockDb } from '../../../shared/mocks/crmStore.js';
import { ROLES, STAGE_IDS } from '../../../shared/theme/tokens.js';
import {
  mockCreateLead,
  mockDeleteLead,
  mockExportLeads,
  mockUpdateLead,
} from './leadsMock.js';
import { mockTransitionStage } from '../../pipeline/mocks/pipelineMock.js';

const adminActor = { id: 'usr-1', firstName: 'Kawtar', lastName: 'Saydi', role: ROLES.ADMIN };
const commActor = { id: 'usr-2', firstName: 'Salma', lastName: 'El Fassi', role: ROLES.COMMERCIAL };

describe('leadsMock & pipelineMock business rules', () => {
  beforeEach(() => {
    resetMockDb();
  });

  it('rejects duplicate email with 409 unless Admin passes forceDuplicate', async () => {
    await assert.rejects(
      () =>
        mockCreateLead(
          {
            firstName: 'Mehdi',
            lastName: 'Berrada',
            company: 'Atlas Digital Studio',
            email: 'mehdi.berrada@atlasdigitalstudio.ma',
            phone: '+212 6 61 99 88 77',
            estimatedAmount: 40000,
          },
          commActor,
        ),
      (err) => err.status === 409,
    );

    const created = await mockCreateLead(
      {
        firstName: 'Mehdi',
        lastName: 'Berrada Bis',
        company: 'Atlas Digital Studio',
        email: 'mehdi.berrada@atlasdigitalstudio.ma',
        phone: '+212 6 61 99 88 77',
        estimatedAmount: 40000,
        forceDuplicate: true,
      },
      adminActor,
    );
    assert.ok(created.id);
    assert.equal(created.version, 1);
  });

  it('detects duplicate on mockUpdateLead excluding current lead and allows Admin forceDuplicate', async () => {
    const db = getMockDb();
    const lead1 = db.leads[0];
    const lead2 = db.leads[1];

    // Conserve son propre email sans erreur 409
    const selfUpdated = await mockUpdateLead(
      lead1.id,
      { email: lead1.email, company: 'Entreprise Mise à Jour', version: lead1.version },
      adminActor,
    );
    assert.equal(selfUpdated.company, 'Entreprise Mise à Jour');

    // Reprend l'email d'un autre lead -> 409 même pour Admin sans forceDuplicate
    await assert.rejects(
      () =>
        mockUpdateLead(
          lead1.id,
          { email: lead2.email, version: selfUpdated.version },
          adminActor,
        ),
      (err) => err.status === 409 && err.details?.existingLead?.id === lead2.id,
    );

    // Commercial ne peut pas forcer le doublon à la modification
    await assert.rejects(
      () =>
        mockUpdateLead(
          lead1.id,
          { email: lead2.email, version: selfUpdated.version, forceDuplicate: true },
          { id: lead1.assigneeId, firstName: 'Com', lastName: 'User', role: ROLES.COMMERCIAL },
        ),
      (err) => err.status === 409,
    );

    // Admin peut forcer le doublon à la modification
    const forced = await mockUpdateLead(
      lead1.id,
      { email: lead2.email, version: selfUpdated.version, forceDuplicate: true },
      adminActor,
    );
    assert.equal(forced.email, lead2.email.toLowerCase());
  });

  it('rejects mockDeleteLead with 403 for ROLE_COMMERCIAL and allows Admin', async () => {
    await assert.rejects(
      () => mockDeleteLead('lead-1', commActor),
      (err) => err.status === 403,
    );

    const deleted = await mockDeleteLead('lead-1', adminActor);
    assert.equal(deleted.deleted, true);
  });

  it('exports all filtered leads beyond 100 rows without truncation', async () => {
    const db = getMockDb();
    const base = db.leads[0];
    const extra = Array.from({ length: 115 }, (_, idx) => ({
      ...base,
      id: `lead-bulk-${idx}`,
      email: `bulk-${idx}@entreprise.ma`,
      phone: `+212 6 99 ${String(idx).padStart(2, '0')} 11 22`,
    }));
    db.leads.push(...extra);
    saveMockDb(db);

    const exported = await mockExportLeads({}, adminActor);
    assert.ok(exported.length >= 115);
  });

  it('detects optimistic concurrency conflict (409) when version is stale', async () => {
    const updated = await mockUpdateLead(
      'lead-1',
      { company: 'Atlas Digital Pro', version: 1 },
      adminActor,
    );
    assert.equal(updated.version, 2);

    await assert.rejects(
      () =>
        mockUpdateLead(
          'lead-1',
          { company: 'Conflit simultané', version: 1 },
          adminActor,
        ),
      (err) => err.status === 409,
    );
  });

  it('enforces Kanban stage rules (cannot jump from Nouveau to Gagné, requires lostReason for Perdu)', async () => {
    await assert.rejects(
      () =>
        mockTransitionStage(
          'lead-1',
          { toStageId: STAGE_IDS.GAGNE, version: 1 },
          adminActor,
        ),
      (err) => err.status === 422,
    );

    await assert.rejects(
      () =>
        mockTransitionStage(
          'lead-1',
          { toStageId: STAGE_IDS.PERDU, lostReason: '', version: 1 },
          adminActor,
        ),
      (err) => err.status === 422,
    );

    const lostLead = await mockTransitionStage(
      'lead-1',
      { toStageId: STAGE_IDS.PERDU, lostReason: 'Budget insuffisant', version: 1 },
      adminActor,
    );
    assert.equal(lostLead.stageId, STAGE_IDS.PERDU);
    assert.equal(lostLead.lostReason, 'Budget insuffisant');
  });
});
