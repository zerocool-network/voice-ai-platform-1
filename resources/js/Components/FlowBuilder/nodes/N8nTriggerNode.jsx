import { memo } from 'react';
import { Workflow } from 'lucide-react';
import NodeShell from './NodeShell';

function N8nTriggerNode({ id, data, selected }) {
  return (
    <NodeShell id={id} accent="orange" icon={<Workflow className="size-3.5" />} title="n8n Trigger" invalid={data._valid === false} selected={selected}>
      <span className="text-xs text-zinc-600 truncate dark:text-zinc-400">
        {data.workflow_id || 'No workflow ID'}
      </span>
    </NodeShell>
  );
}

export default memo(N8nTriggerNode);
