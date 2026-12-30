import { memo } from 'react';
import { MessageSquare } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import NodeShell from './NodeShell';

function SayNode({ id, data, selected }) {
  const { t } = useTranslation();
  const text = data.text || '';
  const charCount = text.length;

  return (
    <NodeShell id={id} accent="emerald" icon={<MessageSquare className="size-3.5" />} titleKey="ui.node_say" invalid={data._valid === false} selected={selected}>
      {text ? (
        <p className="text-xs text-zinc-600 line-clamp-2 dark:text-zinc-400">{text}</p>
      ) : (
        <p className="text-xs text-zinc-400 italic dark:text-zinc-500">{t('ui.node_empty_say')}</p>
      )}
      {text && <span className="mt-1 block text-[10px] text-zinc-400">{t('ui.char_count', { count: charCount })}</span>}
    </NodeShell>
  );
}

export default memo(SayNode);
