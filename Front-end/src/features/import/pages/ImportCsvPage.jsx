import { useRef, useState } from 'react';
import {
  AlertTriangle,
  CheckCircle2,
  Download,
  FileSpreadsheet,
  Upload,
} from 'lucide-react';
import { useAuth } from '../../auth/index.js';
import { useToast } from '../../../app/providers/ToastProvider.jsx';
import { Button, Card, DataTable, PageHeader } from '../../../shared/ui/index.js';
import { downloadCsv } from '../../../shared/utils/formatters.js';
import { importService } from '../services/importService.js';

export function ImportCsvPage() {
  const { user } = useAuth();
  const { toast } = useToast();
  const fileInputRef = useRef(null);

  const [dragging, setDragging] = useState(false);
  const [selectedFile, setSelectedFile] = useState(null);
  const [progress, setProgress] = useState(0);
  const [uploading, setUploading] = useState(false);
  const [report, setReport] = useState(null);
  const [errorMsg, setErrorMsg] = useState('');

  const handleFile = (file) => {
    setErrorMsg('');
    setReport(null);
    setProgress(0);
    if (!file) return;
    if (!file.name.toLowerCase().endsWith('.csv')) {
      setErrorMsg('Format non supporté : veuillez sélectionner un fichier .csv.');
      return;
    }
    setSelectedFile(file);
  };

  const handleRunImport = async () => {
    if (!selectedFile) return;
    setUploading(true);
    setErrorMsg('');
    setProgress(15);
    try {
      const res = await importService.uploadCsv(selectedFile, user, (pct) => setProgress(pct));
      setReport(res);
      toast.success(
        `Import terminé : ${res.importedCount} leads importés, ${res.rejectedCount} rejetés.`,
      );
    } catch (err) {
      setErrorMsg(err.message || 'Erreur lors de l’import CSV.');
      setProgress(0);
    } finally {
      setUploading(false);
    }
  };

  const handleDownloadErrors = () => {
    if (!report?.errors?.length) return;
    downloadCsv(
      'rapport_erreurs_import_csv.csv',
      [
        { key: 'line', label: 'Ligne' },
        { key: 'field', label: 'Champ' },
        { key: 'reason', label: 'Motif' },
        { key: 'raw', label: 'Données brutes' },
      ],
      report.errors,
    );
  };

  const errorColumns = [
    {
      key: 'line',
      label: 'Ligne',
      numeric: true,
      render: (row) => <span className="font-mono font-semibold">#{row.line}</span>,
    },
    {
      key: 'field',
      label: 'Champ',
      render: (row) => <span className="font-medium text-rose-600 dark:text-rose-400">{row.field}</span>,
    },
    {
      key: 'reason',
      label: 'Motif de rejet',
    },
    {
      key: 'raw',
      label: 'Extrait',
      render: (row) => (
        <span className="text-xs font-mono text-[var(--text-muted)] truncate max-w-xs block">
          {row.raw}
        </span>
      ),
    },
  ];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Import CSV de leads"
        subtitle="Importez vos prospects par lot avec contrôle de format (+212, email, montants MAD) et déduplication"
        actions={
          <Button variant="secondary" size="sm" onClick={importService.downloadTemplate}>
            <Download className="w-4 h-4" aria-hidden="true" />
            Télécharger le modèle CSV
          </Button>
        }
      />

      <Card>
        <div
          onDragOver={(e) => {
            e.preventDefault();
            setDragging(true);
          }}
          onDragLeave={() => setDragging(false)}
          onDrop={(e) => {
            e.preventDefault();
            setDragging(false);
            handleFile(e.dataTransfer.files?.[0]);
          }}
          className={`rounded-2xl border-2 border-dashed p-8 text-center transition-colors ${
            dragging
              ? 'border-indigo-500 bg-indigo-500/8'
              : 'border-[var(--border-strong)] bg-[var(--bg-surface-muted)]/35'
          }`}
        >
          <input
            ref={fileInputRef}
            type="file"
            accept=".csv,text/csv"
            className="sr-only"
            onChange={(e) => handleFile(e.target.files?.[0])}
          />
          <div className="w-12 h-12 mx-auto rounded-2xl bg-indigo-600/12 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mb-3">
            <FileSpreadsheet className="w-6 h-6" aria-hidden="true" />
          </div>
          <p className="text-sm font-semibold text-[var(--text-primary)]">
            {selectedFile ? selectedFile.name : 'Glissez-déposez votre fichier CSV ici'}
          </p>
          <p className="mt-1 text-xs text-[var(--text-muted)]">
            Colonnes attendues : prenom, nom, entreprise, email, telephone (+212), ville, source,
            montant_mad, notes (séparateur ; ou ,)
          </p>

          <div className="mt-5 flex flex-wrap items-center justify-center gap-3">
            <Button
              type="button"
              variant="secondary"
              size="sm"
              onClick={() => fileInputRef.current?.click()}
            >
              <Upload className="w-3.5 h-3.5" aria-hidden="true" />
              Choisir un fichier (.csv)
            </Button>
            {selectedFile ? (
              <Button type="button" size="sm" loading={uploading} onClick={handleRunImport}>
                Lancer l’import ({Math.max(1, Math.round(selectedFile.size / 1024))} Ko)
              </Button>
            ) : null}
          </div>

          {uploading || progress > 0 ? (
            <div className="mt-6 max-w-md mx-auto">
              <div className="flex justify-between text-xs text-[var(--text-secondary)] mb-1.5 tabular-nums">
                <span>Progression de l’analyse</span>
                <span>{progress} %</span>
              </div>
              <div className="h-2 rounded-full bg-[var(--bg-surface-muted)] overflow-hidden">
                <div
                  className="h-full bg-indigo-600 transition-all duration-200"
                  style={{ width: `${progress}%` }}
                />
              </div>
            </div>
          ) : null}
        </div>

        {errorMsg ? (
          <div
            role="alert"
            className="mt-4 p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/25 text-xs text-rose-600 dark:text-rose-400"
          >
            {errorMsg}
          </div>
        ) : null}
      </Card>

      {report ? (
        <section className="space-y-4" aria-label="Rapport d'import CSV">
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <Card>
              <p className="text-xs text-[var(--text-muted)]">Lignes analysées</p>
              <p className="mt-1.5 text-2xl font-display font-semibold tabular-nums text-[var(--text-primary)]">
                {report.totalRows}
              </p>
            </Card>
            <Card>
              <div className="flex items-center justify-between">
                <p className="text-xs text-[var(--text-muted)]">Lignes importées</p>
                <CheckCircle2 className="w-4 h-4 text-emerald-500" aria-hidden="true" />
              </div>
              <p className="mt-1.5 text-2xl font-display font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">
                {report.importedCount}
              </p>
            </Card>
            <Card>
              <div className="flex items-center justify-between">
                <p className="text-xs text-[var(--text-muted)]">Lignes rejetées</p>
                <AlertTriangle className="w-4 h-4 text-rose-500" aria-hidden="true" />
              </div>
              <p className="mt-1.5 text-2xl font-display font-semibold tabular-nums text-rose-600 dark:text-rose-400">
                {report.rejectedCount}
              </p>
            </Card>
          </div>

          {report.errors.length > 0 ? (
            <div className="space-y-3">
              <div className="flex items-center justify-between gap-3">
                <h2 className="text-base font-semibold text-[var(--text-primary)]">
                  Détail des lignes rejetées
                </h2>
                <Button variant="secondary" size="sm" onClick={handleDownloadErrors}>
                  <Download className="w-3.5 h-3.5" aria-hidden="true" />
                  Exporter les erreurs (CSV)
                </Button>
              </div>
              <DataTable columns={errorColumns} data={report.errors} />
            </div>
          ) : null}
        </section>
      ) : null}
    </div>
  );
}
