import { memo } from 'react';
import { BookOpen } from 'lucide-react';
import NodeShell from './NodeShell';

function KnowledgeNode({ id, data, selected }) {
  const query = data.query || '';
  const topK = data.topK || 5;
  const retrievalType = data.retrievalType || 'semantic';

  return (
    <NodeShell id={id} accent="teal" icon={<BookOpen className="size-3.5" />} title="Knowledge" invalid={data._valid === false} selected={selected}>
      <p className="line-clamp-2 text-xs text-zinc-600 dark:text-zinc-400">
        {query ? `"${query}"` : 'No query set'}
      </p>
      <div className="flex gap-2 text-[10px] text-zinc-400">
        <span className="inline-flex items-center rounded bg-zinc-100 px-1.5 py-0.5 dark:bg-zinc-800">Top {topK}</span>
        <span className="inline-flex items-center rounded bg-zinc-100 px-1.5 py-0.5 capitalize dark:bg-zinc-800">{retrievalType}</span>
      </div>
    </NodeShell>
  );
}

export default memo(KnowledgeNode);
