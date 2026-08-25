import { memo } from 'react';
import { HelpCircle } from 'lucide-react';
import NodeShell from './NodeShell';

function AskNode({ id, data, selected }) {
  return (
    <NodeShell id={id} accent="violet" icon={<HelpCircle className="size-3.5" />} title="Ask" invalid={data._valid === false} selected={selected}>
      <p className="text-xs text-zinc-600 line-clamp-1 dark:text-zinc-400">{data.prompt || 'Ask prompt...'}</p>
      <div className="flex flex-wrap gap-1">
        <span className="inline-flex items-center rounded bg-zinc-100 px-1.5 py-0.5 text-[10px] font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
          {data.inputType === 'dtmf' ? 'DTMF' : 'Speech'} {data.timeoutSec ? `(${data.timeoutSec}s)` : ''}
        </span>
        {data.variable && (
          <span className="inline-flex items-center rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-medium text-indigo-600 dark:bg-indigo-950/30 dark:text-indigo-400">
            ${data.variable}
          </span>
        )}
      </div>
    </NodeShell>
  );
}

export default memo(AskNode);
