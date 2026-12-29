import { memo } from 'react';
import { Workflow } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import NodeShell from './NodeShell';

function N8nTriggerNode({ id, data, selected }) {
  const { t } = useTranslation();

  return (
    <NodeShell id={id} accent="orange" icon={<Workflow className="size-3.5" />} titleKey="ui.node_n8n_trigger" invalid={data._valid === false} selected={selected}>
      <span className="text-xs text-zinc-600 truncate dark:text-zinc-400">
        {data.workflow_id || t('ui.n8n_no_workflow')}
      </span>
    </NodeShell>
  );
}

export default memo(N8nTriggerNode);
