import { normalizeApiError } from '../../../shared/api/apiError.js';
import { httpClient, isMockMode } from '../../../shared/api/httpClient.js';
import { CSV_TEMPLATE_CONTENT, mockImportCsvText } from '../mocks/importMock.js';

export const importService = {
  downloadTemplate() {
    const blob = new Blob([CSV_TEMPLATE_CONTENT], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', 'modele_import_leads_atlascrm.csv');
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
  },

  async uploadCsv(file, actor, onProgress) {
    try {
      if (isMockMode()) {
        const text = await file.text();
        return await mockImportCsvText(text, actor, onProgress);
      }

      const formData = new FormData();
      formData.append('file', file);
      const { data } = await httpClient.post('/leads/import', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
        onUploadProgress: (evt) => {
          if (onProgress && evt.total) {
            onProgress(Math.round((evt.loaded / evt.total) * 100));
          }
        },
      });
      return data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },
};
