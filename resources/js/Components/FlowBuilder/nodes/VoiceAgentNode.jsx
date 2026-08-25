import { memo } from 'react';
import { Mic } from 'lucide-react';
import NodeShell from './NodeShell';

function VoiceAgentNode({ id, data, selected }) {
  return (
    <NodeShell id={id} accent="purple" icon={<Mic className="size-3.5" />} title="Voice Agent" invalid={data._valid === false} selected={selected}>
      <div className="flex items-center gap-1.5">
        <span className="text-xs text-zinc-600 truncate dark:text-zinc-400">{data.voice || 'Default voice'}</span>
        {data.intelligence_service && (
          <span className="shrink-0 inline-flex items-center rounded bg-purple-50 px-1.5 py-0.5 text-[10px] font-medium text-purple-600 dark:bg-purple-950/30 dark:text-purple-400">CI</span>
        )}
      </div>
      {data.system_prompt && (
        <p className="text-[10px] text-zinc-400 line-clamp-1 dark:text-zinc-500">{data.system_prompt}</p>
      )}
    </NodeShell>
  );
}

export default memo(VoiceAgentNode);
