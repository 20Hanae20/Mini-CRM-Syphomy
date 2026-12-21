import { beforeEach, describe, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({
  get: vi.fn(),
  post: vi.fn(),
  patch: vi.fn(),
  delete: vi.fn(),
}));

vi.mock('../../../shared/api/httpClient.js', async (importOriginal) => {
  const actual = await importOriginal();
  return { ...actual, API_MODE: 'real', isMockMode: () => false, httpClient: mocks };
});

import { importService } from './importService.js';

describe('importService (mode real)', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('envoie le fichier en multipart sur POST /leads/import et relaie la progression', async () => {
    const report = { totalRows: 2, importedCount: 1, rejectedCount: 1, errors: [{ line: 3, field: 'email', reason: 'Email invalide', raw: '' }] };
    mocks.post.mockResolvedValueOnce({ data: report });
    const file = new File(['prenom;nom\nA;B\n'], 'leads.csv', { type: 'text/csv' });
    const onProgress = vi.fn();

    const result = await importService.uploadCsv(file, { id: '1' }, onProgress);

    expect(result).toEqual(report);
    expect(mocks.post).toHaveBeenCalledTimes(1);
    const [url, formData, config] = mocks.post.mock.calls[0];
    expect(url).toBe('/leads/import');
    expect(formData).toBeInstanceOf(FormData);
    expect(formData.get('file')).toBe(file);
    expect(config.headers).toEqual({ 'Content-Type': 'multipart/form-data' });

    config.onUploadProgress({ loaded: 5, total: 10 });
    expect(onProgress).toHaveBeenCalledWith(50);
  });
});
