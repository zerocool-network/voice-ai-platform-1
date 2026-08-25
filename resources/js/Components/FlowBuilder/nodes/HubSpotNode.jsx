import { memo } from 'react';
import { Building2 } from 'lucide-react';
import NodeShell from './NodeShell';

function HubSpotNode({ id, data, selected }) {
  const action = data.action || 'sync_call';

  return (
    <NodeShell id={id} accent="orange" icon={<Building2 className="size-3.5" />} title="HubSpot" invalid={data._valid === false} selected={selected}>
      <span className="text-xs text-zinc-600 truncate dark:text-zinc-400">{action}</span>
    </NodeShell>
  );
}

export default memo(HubSpotNode);
