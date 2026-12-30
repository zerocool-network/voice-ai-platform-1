import { memo } from 'react';
import { BookOpen } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import NodeShell from './NodeShell';

function KnowledgeNode({ id, data, selected }) {
  const { t } = useTranslation();
  const query = data.query || '';
  const topK = data.topK || 5;
  const retrievalType = data.retrievalType || 'semantic';

  return (
    <NodeShell id={id} accent="teal" icon={<BookOpen className="size-3.5" />} titleKey="ui.node_knowledge" invalid={data._valid === false} selected={selected}>
      <p className="line-clamp-2 text-xs text-zinc-600 dark:text-zinc-400">
        {query ? `"${query}"` : t('ui.node_empty_query')}
      </p>
      <div className="flex gap-2 text-[10px] text-zinc-400">
        <span className="inline-flex items-center rounded bg-zinc-100 px-1.5 py-0.5 dark:bg-zinc-800">{t('ui.node_top_k', { count: topK })}</span>
        <span className="inline-flex items-center rounded bg-zinc-100 px-1.5 py-0.5 capitalize dark:bg-zinc-800">
          {retrievalType === 'summary' ? t('ui.option_summary') : t('ui.option_semantic')}
        </span>
      </div>
    </NodeShell>
  );
}

export default memo(KnowledgeNode);
