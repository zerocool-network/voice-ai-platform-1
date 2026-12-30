import { memo } from 'react';
import { Bot } from 'lucide-react';
import NodeShell from './NodeShell';

function LLMNode({ id, data, selected }) {
  const model = data.model || 'gpt-4o';

  return (
    <NodeShell id={id} accent="blue" icon={<Bot className="size-3.5" />} titleKey="ui.node_llm" invalid={data._valid === false} selected={selected}>
      <div className="flex items-center gap-1.5">
        <span className="inline-flex items-center rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-medium text-blue-600 dark:bg-blue-950/30 dark:text-blue-400">
          {model}
        </span>
      </div>
      {data.userPromptTemplate && (
        <p className="text-[10px] text-zinc-400 line-clamp-1 dark:text-zinc-500">{data.userPromptTemplate}</p>
      )}
    </NodeShell>
  );
}

export default memo(LLMNode);
