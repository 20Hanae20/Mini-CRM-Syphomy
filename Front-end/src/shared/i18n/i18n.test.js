import { beforeEach, describe, expect, it, vi } from 'vitest';
import {
  formatDateCasablanca,
  formatDateTimeCasablanca,
  formatMAD,
} from '../utils/formatters.js';
import i18n, { LANGUAGE_STORAGE_KEY, resolveInitialLanguage } from './index.js';
import ar from './locales/ar.json';
import en from './locales/en.json';
import fr from './locales/fr.json';

function collectLeafKeys(obj, prefix = '') {
  const keys = [];
  for (const [k, v] of Object.entries(obj)) {
    const path = prefix ? `${prefix}.${k}` : k;
    if (v && typeof v === 'object' && !Array.isArray(v)) {
      keys.push(...collectLeafKeys(v, path));
    } else {
      keys.push(path);
    }
  }
  return keys.sort();
}

function getValueByPath(obj, path) {
  return path.split('.').reduce((acc, part) => acc?.[part], obj);
}

describe('Configuration i18n et parité des clés FR / AR / EN', () => {
  beforeEach(async () => {
    localStorage.clear();
    await i18n.changeLanguage('fr');
  });

  it('fr.json, ar.json et en.json possèdent exactement les mêmes clés non vides', () => {
    const frKeys = collectLeafKeys(fr);
    const arKeys = collectLeafKeys(ar);
    const enKeys = collectLeafKeys(en);

    expect(frKeys.length).toBeGreaterThan(50);
    expect(arKeys).toEqual(frKeys);
    expect(enKeys).toEqual(frKeys);

    for (const key of frKeys) {
      expect(typeof getValueByPath(fr, key)).toBe('string');
      expect(getValueByPath(fr, key).trim().length).toBeGreaterThan(0);

      expect(typeof getValueByPath(ar, key)).toBe('string');
      expect(getValueByPath(ar, key).trim().length).toBeGreaterThan(0);

      expect(typeof getValueByPath(en, key)).toBe('string');
      expect(getValueByPath(en, key).trim().length).toBeGreaterThan(0);
    }
  });

  it('met à jour dir, lang et localStorage lors du changement de langue', async () => {
    expect(document.documentElement.getAttribute('dir')).toBe('ltr');
    expect(document.documentElement.getAttribute('lang')).toBe('fr');

    await i18n.changeLanguage('ar');
    expect(document.documentElement.getAttribute('dir')).toBe('rtl');
    expect(document.documentElement.getAttribute('lang')).toBe('ar');
    expect(JSON.parse(localStorage.getItem(LANGUAGE_STORAGE_KEY))).toBe('ar');
    expect(resolveInitialLanguage()).toBe('ar');

    await i18n.changeLanguage('en');
    expect(document.documentElement.getAttribute('dir')).toBe('ltr');
    expect(document.documentElement.getAttribute('lang')).toBe('en');
    expect(JSON.parse(localStorage.getItem(LANGUAGE_STORAGE_KEY))).toBe('en');
  });

  it('formate les dates (Africa/Casablanca) et montants (MAD) selon la langue active', async () => {
    // 2026-04-15 is UTC+1 in Africa/Casablanca under both the old (permanent DST, post-Ramadan)
    // and current (UTC+0 permanent from 2026-09-20) Morocco rules, so it is stable across ICU tzdata versions.
    const sampleIso = '2026-04-15T10:30:00Z';
    const dateTimeFormatSpy = vi.spyOn(Intl, 'DateTimeFormat');

    await i18n.changeLanguage('fr');
    expect(formatMAD(85000)).toMatch(/85.*000 MAD/);
    expect(formatDateCasablanca(sampleIso)).toMatch(/2026/);
    expect(formatDateTimeCasablanca(sampleIso)).toMatch(/11:30/);

    await i18n.changeLanguage('ar');
    expect(formatMAD(85000)).toMatch(/85.*000 MAD/);
    expect(formatDateCasablanca(sampleIso)).toMatch(/2026/);
    expect(formatDateTimeCasablanca(sampleIso)).toMatch(/11:30/);

    await i18n.changeLanguage('en');
    expect(formatMAD(85000)).toBe('85,000 MAD');
    expect(formatDateCasablanca(sampleIso)).toMatch(/Apr/);
    expect(formatDateTimeCasablanca(sampleIso)).toMatch(/11:30/);

    expect(dateTimeFormatSpy.mock.calls.some(([, options]) => options?.timeZone === 'Africa/Casablanca')).toBe(true);
    dateTimeFormatSpy.mockRestore();
  });
});
