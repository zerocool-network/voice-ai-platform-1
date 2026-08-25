import { memo } from 'react';
import { PhoneForwarded } from 'lucide-react';
import NodeShell from './NodeShell';

function TransferNode({ id, data, selected }) {
  return (
    <NodeShell id={id} accent="rose" icon={<PhoneForwarded className="size-3.5" />} title="Transfer" invalid={data._valid === false} selected={selected} minWidth="min-w-44" hideSource>
      <p className="text-xs text-zinc-600 truncate dark:text-zinc-400">
        {data.value || 'No destination set'}
      </p>
      <span className="inline-flex items-center rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-medium text-rose-600 dark:bg-rose-950/30 dark:text-rose-400">
        {data.destination || 'number'}
      </span>
    </NodeShell>
  );
}

export default memo(TransferNode);
