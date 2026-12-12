import { Link } from 'react-router-dom';
import { ArrowLeft, ShieldOff } from 'lucide-react';
import { Button, Card } from '../../shared/ui/index.js';

export function ForbiddenPage() {
  return (
    <div className="min-h-screen flex items-center justify-center bg-[var(--bg-canvas)] p-6">
      <Card elevated className="max-w-md w-full text-center p-8">
        <div className="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center mx-auto mb-4">
          <ShieldOff className="w-6 h-6" aria-hidden="true" />
        </div>
        <p className="text-xs font-mono font-semibold text-rose-600 dark:text-rose-400">
          Erreur 403
        </p>
        <h1 className="mt-2 text-2xl font-semibold text-[var(--text-primary)]">
          Accès non autorisé
        </h1>
        <p className="mt-2 text-sm text-[var(--text-secondary)]">
          Votre profil commercial ne dispose pas des droits d’administration requis pour consulter cette page.
        </p>
        <div className="mt-6 flex justify-center">
          <Link to="/">
            <Button variant="primary">
              <ArrowLeft className="w-4 h-4" aria-hidden="true" />
              Retour au tableau de bord
            </Button>
          </Link>
        </div>
      </Card>
    </div>
  );
}
