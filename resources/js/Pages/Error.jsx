import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, ChevronLeft } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';

export default function Error({ status = 500, message }) {
  const { t } = useTranslation();

  const defaultMessage = {
    403: t('ui.error_403_body'),
    404: t('ui.error_404_body'),
    419: t('ui.error_419_body'),
    500: t('ui.error_500_body'),
    503: t('ui.error_503_body'),
  };

  const titles = {
    403: t('ui.error_403'),
    404: t('ui.error_404'),
    419: t('ui.error_419'),
  };

  const title = titles[status] || t('ui.error_unexpected');

  return (
    <div className="flex min-h-screen items-center justify-center bg-white dark:bg-zinc-950">
      <Head title={`${status} — ${message || title || t('ui.error_generic')}`} />

      <div className="mx-auto flex max-w-md flex-col items-center px-6 text-center">
        <div className="flex h-16 w-16 items-center justify-center rounded-full bg-red-50 dark:bg-red-950">
          <AlertTriangle className="h-8 w-8 text-red-500 dark:text-red-400" />
        </div>

        <p className="mt-6 text-6xl font-extrabold tracking-tight text-zinc-200 dark:text-zinc-800">
          {status}
        </p>

        <h1 className="mt-2 text-xl font-semibold text-zinc-950 dark:text-white">
          {title}
        </h1>

        <p className="mt-3 text-sm leading-relaxed text-zinc-500 dark:text-zinc-400">
          {message || defaultMessage[status] || defaultMessage[500]}
        </p>

        {status === 419 ? (
          <button
            type="button"
            onClick={() => window.location.reload()}
            className="mt-8 inline-flex items-center gap-2 rounded-lg bg-zinc-950 px-4 py-2.5 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-100 transition-colors"
          >
            {t('ui.session_expired_reload')}
          </button>
        ) : (
          <Link
            href="/dashboard"
            className="mt-8 inline-flex items-center gap-2 rounded-lg bg-zinc-950 px-4 py-2.5 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-100 transition-colors"
          >
            <ChevronLeft className="h-4 w-4" />
            {t('ui.back_to_dashboard')}
          </Link>
        )}
      </div>
    </div>
  );
}
