import { memo } from 'react';
import { PhoneOff } from 'lucide-react';
import NodeShell from './NodeShell';

function HangupNode({ id, data, selected }) {
  return (
    <NodeShell id={id} accent="red" icon={<PhoneOff className="size-3.5" />} title="Hangup" invalid={data._valid === false} selected={selected} minWidth="min-w-36" hideSource>
      <p className="text-xs text-zinc-400 italic">End call</p>
    </NodeShell>
  );
}

export default memo(HangupNode);
