import { useEffect, useState } from 'react';
import { Save } from 'lucide-react';
import { useToast } from '../../../app/providers/ToastProvider.jsx';
import { Button, Card, ErrorState, Input, PageHeader, Skeleton } from '../../../shared/ui/index.js';
import { usersService } from '../services/usersService.js';

export function SettingsPage() {
  const { toast } = useToast();
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState(null);
  const [threshold, setThreshold] = useState('25000');
  const [retentionMonths, setRetentionMonths] = useState('24');

  useEffect(() => {
    let active = true;
    usersService
      .getSettings()
      .then((s) => {
        if (!active) return;
        setThreshold(String(s.scoreAmountThreshold ?? 25000));
        setRetentionMonths(String(s.retentionMonths ?? 24));
      })
      .catch((err) => active && setError(err.message))
      .finally(() => active && setLoading(false));
    return () => {
      active = false;
    };
  }, []);

  const handleSave = async (e) => {
    e.preventDefault();
    setSaving(true);
    try {
      await usersService.updateSettings({
        scoreAmountThreshold: Number(threshold),
        retentionMonths: Number(retentionMonths),
      });
      toast.success('Paramètres enregistrés et scores recalculés.');
    } catch (err) {
      toast.error(err.message);
    } finally {
      setSaving(false);
    }
  };

  if (error) return <ErrorState message={error} />;

  return (
    <div className="space-y-6 max-w-3xl">
      <PageHeader
        title="Paramètres du CRM"
        subtitle="Règles de scoring financier (MAD) et conformité de conservation CNDP / loi 09-08."
      />

      {loading ? (
        <Card>
          <Skeleton className="h-44 w-full" />
        </Card>
      ) : (
        <Card>
          <form onSubmit={handleSave} className="space-y-6">
            <Input
              label="Seuil de montant élevé pour le scoring (MAD)"
              type="number"
              min="0"
              step="1000"
              value={threshold}
              onChange={(e) => setThreshold(e.target.value)}
              hint="Tout lead dont le montant estimé dépasse ce seuil reçoit +20 points automatiquement."
              required
            />

            <Input
              label="Durée de conservation des données personnelles (mois)"
              type="number"
              min="1"
              max="120"
              value={retentionMonths}
              onChange={(e) => setRetentionMonths(e.target.value)}
              hint="Durée maximale recommandée avant anonymisation des leads inactifs (loi marocaine 09-08)."
              required
            />

            <div className="pt-2 flex justify-end">
              <Button type="submit" loading={saving}>
                <Save className="w-4 h-4" aria-hidden="true" />
                Enregistrer les paramètres
              </Button>
            </div>
          </form>
        </Card>
      )}
    </div>
  );
}
