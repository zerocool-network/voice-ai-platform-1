import { memo } from 'react';
import { MessageSquare } from 'lucide-react';
import NodeShell from './NodeShell';

function SayNode({ id, data, selected }) {
  const text = data.text || '';
  const charCount = text.length;

  return (
    <NodeShell id={id} accent="emerald" icon={<MessageSquare className="size-3.5" />} title="Say" invalid={data._valid === false} selected={selected}>
      {text ? (
        <p className="text-xs text-zinc-600 line-clamp-2 dark:text-zinc-400">{text}</p>
      ) : (
        <p className="text-xs text-zinc-400 italic dark:text-zinc-500">Empty response</p>
      )}
      {text && <span className="mt-1 block text-[10px] text-zinc-400">{charCount} chars</span>}
    </NodeShell>
  );
}

export default memo(SayNode);
