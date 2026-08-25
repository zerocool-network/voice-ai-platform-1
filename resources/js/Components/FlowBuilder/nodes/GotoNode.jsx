import { memo } from 'react';
import { ArrowRight } from 'lucide-react';
import NodeShell from './NodeShell';

function GotoNode({ id, data, selected }) {
  return (
    <NodeShell id={id} accent="orange" icon={<ArrowRight className="size-3.5" />} title="Goto" invalid={data._valid === false} selected={selected} minWidth="min-w-40" hideSource>
      <p className="text-xs text-zinc-600 dark:text-zinc-400">
        → {data.target || 'Select target...'}
      </p>
    </NodeShell>
  );
}

export default memo(GotoNode);
