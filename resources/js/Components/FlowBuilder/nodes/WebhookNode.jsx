import { memo } from 'react';
import { Webhook as WebhookIcon } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import NodeShell from './NodeShell';

const methodColors = {
  POST: 'text-green-600 bg-green-50 dark:text-green-400 dark:bg-green-950/30',
  GET: 'text-blue-600 bg-blue-50 dark:text-blue-400 dark:bg-blue-950/30',
  PUT: 'text-orange-600 bg-orange-50 dark:text-orange-400 dark:bg-orange-950/30',
  DELETE: 'text-red-600 bg-red-50 dark:text-red-400 dark:bg-red-950/30',
};

function WebhookNode({ id, data, selected }) {
  const { t } = useTranslation();
  const method = data.method || 'POST';

  return (
    <NodeShell id={id} accent="cyan" icon={<WebhookIcon className="size-3.5" />} titleKey="ui.node_webhook" invalid={data._valid === false} selected={selected}>
      <div className="flex items-center gap-1.5">
        <span className={`inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-medium ${methodColors[method] || methodColors.POST}`}>
          {method}
        </span>
        <span className="text-xs text-zinc-600 truncate dark:text-zinc-400">{data.url || t('ui.node_empty_url')}</span>
      </div>
      {data.variable && (
        <span className="inline-flex items-center rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-medium text-indigo-600 dark:bg-indigo-950/30 dark:text-indigo-400">
          {t('ui.node_save_var', { variable: data.variable })}
        </span>
      )}
    </NodeShell>
  );
}

export default memo(WebhookNode);
