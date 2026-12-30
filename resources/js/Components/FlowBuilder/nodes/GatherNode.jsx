import { memo } from 'react';
import { Hash } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import NodeShell from './NodeShell';

function GatherNode({ id, data, selected }) {
  const { t } = useTranslation();
  const optionCount = Object.keys(data.options || {}).length;
  const digitCount = Number(data.num_digits || 1);

  return (
    <NodeShell id={id} accent="violet" icon={<Hash className="size-3.5" />} titleKey="ui.node_gather" invalid={data._valid === false} selected={selected}>
      <p className="text-xs text-zinc-600 line-clamp-1 dark:text-zinc-400">{data.prompt || t('ui.node_empty_gather')}</p>
      <div className="flex flex-wrap gap-1">
        <span className="inline-flex items-center rounded bg-zinc-100 px-1.5 py-0.5 text-[10px] font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
          {digitCount} {t(digitCount === 1 ? 'ui.node_digit' : 'ui.node_digits')}
        </span>
        {optionCount > 0 && (
          <span className="inline-flex items-center rounded bg-violet-50 px-1.5 py-0.5 text-[10px] font-medium text-violet-600 dark:bg-violet-950/30 dark:text-violet-400">
            {optionCount} {t(optionCount === 1 ? 'ui.node_route' : 'ui.node_routes')}
          </span>
        )}
      </div>
    </NodeShell>
  );
}

export default memo(GatherNode);
