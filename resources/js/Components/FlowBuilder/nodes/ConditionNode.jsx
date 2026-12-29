import { memo } from 'react';
import { Handle, Position } from '@xyflow/react';
import { GitBranch } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import NodeShell from './NodeShell';

function ConditionNode({ id, data, selected }) {
  const { t } = useTranslation();
  const branches = data.branches || [];
  const handleSlots = branches.length + 2;

  return (
    <NodeShell
      id={id}
      accent="amber"
      icon={<GitBranch className="size-3.5" />}
      titleKey="ui.node_condition"
      invalid={data._valid === false}
      selected={selected}
      hideSource
      extraHandles={(
        <>
          {branches.map((b, i) => (
            <Handle
              key={b.label || i}
              type="source"
              position={Position.Right}
              id={`branch-${i}`}
              className="!size-3 !border-2 !border-amber-400 !bg-white"
              style={{ top: `${((i + 1) / handleSlots) * 100}%` }}
            />
          ))}
          <Handle
            type="source"
            position={Position.Right}
            id="else"
            className="!size-3 !border-2 !border-zinc-400 !bg-white"
            style={{ top: `${((branches.length + 1) / handleSlots) * 100}%` }}
          />
        </>
      )}
    >
      {branches.length === 0 && (
        <p className="text-xs text-zinc-400 italic">{t('ui.node_empty_branches')}</p>
      )}
      {branches.map((b, i) => (
        <div key={`${b.label || 'branch'}-${i}`} className="flex items-center gap-1.5">
          <span className="text-[10px] font-medium text-amber-600 dark:text-amber-400">
            {b.label === 'Yes' ? t('ui.condition_yes') : (b.label || `${t('ui.field_branches')} ${i + 1}`)}
          </span>
          {b.expression && (
            <code className="truncate rounded bg-zinc-100 px-1 text-[10px] text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">{b.expression}</code>
          )}
        </div>
      ))}
      <div className="flex items-center gap-1.5 text-[10px] text-zinc-400">
        <span className="font-medium text-zinc-500">{t('ui.node_else')}</span>
        <span>→ {data.elseNext || '?'}</span>
      </div>
    </NodeShell>
  );
}

export default memo(ConditionNode);
