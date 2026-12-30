import { memo } from 'react';
import { Brain } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import NodeShell from './NodeShell';

function MemoryNode({ id, data, selected }) {
  const { t } = useTranslation();

  return (
    <NodeShell id={id} accent="cyan" icon={<Brain className="size-3.5" />} titleKey="ui.node_memory" selected={selected}>
      <p className="text-xs text-zinc-600 dark:text-zinc-400">{t('ui.node_memory_hint')}</p>
      {data.from_number && (
        <span className="inline-flex items-center rounded bg-zinc-100 px-1.5 py-0.5 text-[10px] font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">{data.from_number}</span>
      )}
    </NodeShell>
  );
}

export default memo(MemoryNode);
