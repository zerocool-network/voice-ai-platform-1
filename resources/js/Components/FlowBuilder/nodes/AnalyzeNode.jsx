import { memo } from 'react';
import { Activity } from 'lucide-react';
import NodeShell from './NodeShell';

function AnalyzeNode({ id, data, selected }) {
  return (
    <NodeShell id={id} accent="indigo" icon={<Activity className="size-3.5" />} title="Analyze" invalid={data._valid === false} selected={selected}>
      {data.language_operator ? (
        <p className="text-xs text-zinc-600 line-clamp-1 dark:text-zinc-400">Operator: {data.language_operator}</p>
      ) : (
        <p className="text-xs text-zinc-400 line-clamp-1 dark:text-zinc-500">Conversation Intelligence</p>
      )}
      {data.conversation_profile && (
        <p className="text-[10px] text-zinc-400 line-clamp-1 dark:text-zinc-500">{data.conversation_profile}</p>
      )}
    </NodeShell>
  );
}

export default memo(AnalyzeNode);
