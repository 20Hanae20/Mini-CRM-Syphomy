import { describe, it, beforeEach } from 'vitest';
import assert from 'node:assert/strict';
import { getMockDb, resetMockDb } from '../../../shared/mocks/crmStore.js';
import { ROLES } from '../../../shared/theme/tokens.js';
import { mockImportCsvText } from './importMock.js';
import {
  mockSubmitPublicLead,
  resetPublicFormRateLimit,
} from '../../public-form/mocks/publicFormMock.js';

const adminActor = { id: 'usr-1', firstName: 'Kawtar', lastName: 'Saydi', role: ROLES.ADMIN };

describe('importMock & publicFormMock rules', () => {
  beforeEach(() => {
    resetMockDb();
    resetPublicFormRateLimit();
  });

  it('imports valid CSV rows and returns detailed rejection report for invalid rows', async () => {
    const csv = [
      'prenom;nom;entreprise;email;telephone;ville;source;montant_mad;notes',
      'Nabil;Chakiri;Casatech SARL;nabil@casatech.ma;+212 6 61 11 22 33;Casablanca;Site web;55000;Lead qualifié',
      'Bad;Phone;TestCorp;bad@test.ma;012345;Rabat;LinkedIn;12000;Téléphone invalide',
      'No;Contact;EmptyCorp;;;Tanger;Site web;20000;Sans email ni téléphone',
    ].join('\n');

    const report = await mockImportCsvText(csv, adminActor);
    assert.equal(report.totalRows, 3);
    assert.equal(report.importedCount, 1);
    assert.equal(report.rejectedCount, 2);
    assert.equal(report.errors[0].line, 3);
    assert.equal(report.errors[0].field, 'telephone');
    assert.equal(report.errors[1].line, 4);
  });

  it('silently accepts honeypot bot submissions, leaves estimatedAmount null by default and enforces 429 after 10/min', async () => {
    const botRes = await mockSubmitPublicLead({
      firstName: 'Bot',
      lastName: 'Spam',
      email: 'bot@spam.ma',
      consentCndp: true,
      website: 'https://spam.example',
    });
    assert.equal(botRes.accepted, true);

    for (let i = 0; i < 10; i += 1) {
      const ok = await mockSubmitPublicLead({
        firstName: 'Samira',
        lastName: `El Ouafi ${i}`,
        email: `samira${i}@entreprise.ma`,
        phone: `+212 6 6${i} 12 34 56`,
        consentCndp: true,
        website: '',
      });
      assert.equal(ok.accepted, true);
    }

    const db = getMockDb();
    const createdLead = db.leads.find((l) => l.email === 'samira0@entreprise.ma');
    assert.ok(createdLead);
    assert.equal(createdLead.estimatedAmount, null);
    assert.ok(createdLead.consentAt);

    await assert.rejects(
      () =>
        mockSubmitPublicLead({
          firstName: 'Samira',
          lastName: 'Trop Rapide',
          email: 'samira11@entreprise.ma',
          consentCndp: true,
          website: '',
        }),
      (err) => err.status === 429,
    );
  });
});
