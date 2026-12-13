import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import { ArrowLeft, Compass } from 'lucide-react';
import { Button, Card } from '../../shared/ui/index.js';

export function NotFoundPage() {
  const { t } = useTranslation();

  return (
    <div className="min-h-screen flex items-center justify-center bg-[var(--bg-canvas)] p-6">
      <Card elevated className="max-w-md w-full text-center p-8">
        <div className="w-12 h-12 rounded-2xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mx-auto mb-4">
          <Compass className="w-6 h-6" aria-hidden="true" />
        </div>
        <p className="text-xs font-mono font-semibold text-indigo-600 dark:text-indigo-400">
          {t('pages.notFound.code')}
        </p>
        <h1 className="mt-2 text-2xl font-semibold text-[var(--text-primary)]">
          {t('pages.notFound.title')}
        </h1>
        <p className="mt-2 text-sm text-[var(--text-secondary)]">
          {t('pages.notFound.description')}
        </p>
        <div className="mt-6 flex justify-center">
          <Link to="/">
            <Button variant="primary">
              <ArrowLeft className="w-4 h-4 rtl:rotate-180" aria-hidden="true" />
              {t('pages.notFound.backHome')}
            </Button>
          </Link>
        </div>
      </Card>
    </div>
  );
}
