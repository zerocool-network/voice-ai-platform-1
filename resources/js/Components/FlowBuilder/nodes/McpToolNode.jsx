import { memo } from 'react';
import { Cpu } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import NodeShell from './NodeShell';

function McpToolNode({ id, data, selected }) {
  const { t } = useTranslation();

  return (
    <NodeShell id={id} accent="purple" icon={<Cpu className="size-3.5" />} titleKey="ui.node_mcp_tool" invalid={data._valid === false} selected={selected}>
      <p className="text-xs text-zinc-600 truncate dark:text-zinc-400">
        {data.server || '?'}/{data.tool || t('ui.node_empty_tool')}
      </p>
      {data.variable && (
        <span className="inline-flex items-center rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-medium text-indigo-600 dark:bg-indigo-950/30 dark:text-indigo-400">
          {t('ui.node_save_var', { variable: data.variable })}
        </span>
      )}
    </NodeShell>
  );
}

export default memo(McpToolNode);
