import { memo } from 'react';
import { ArrowRight } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import NodeShell from './NodeShell';

function GotoNode({ id, data, selected }) {
  const { t } = useTranslation();

  return (
    <NodeShell id={id} accent="orange" icon={<ArrowRight className="size-3.5" />} titleKey="ui.node_goto" invalid={data._valid === false} selected={selected} minWidth="min-w-40">
      <p className="text-xs text-zinc-600 dark:text-zinc-400">
        → {data.target || t('ui.node_empty_target')}
      </p>
    </NodeShell>
  );
}

export default memo(GotoNode);
