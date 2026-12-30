import { memo } from 'react';
import { Handle, Position } from '@xyflow/react';
import { AlertTriangle } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';

const ACCENTS = {
  emerald: { border: 'border-emerald-200 dark:border-emerald-800', bar: 'bg-emerald-500', header: 'from-emerald-50', badge: 'bg-emerald-500', title: 'text-emerald-800 dark:text-emerald-300', handle: '!border-emerald-400' },
  violet: { border: 'border-violet-200 dark:border-violet-800', bar: 'bg-violet-500', header: 'from-violet-50', badge: 'bg-violet-500', title: 'text-violet-800 dark:text-violet-300', handle: '!border-violet-400' },
  blue: { border: 'border-blue-200 dark:border-blue-800', bar: 'bg-blue-500', header: 'from-blue-50', badge: 'bg-blue-500', title: 'text-blue-800 dark:text-blue-300', handle: '!border-blue-400' },
  amber: { border: 'border-amber-200 dark:border-amber-800', bar: 'bg-amber-500', header: 'from-amber-50', badge: 'bg-amber-500', title: 'text-amber-800 dark:text-amber-300', handle: '!border-amber-400' },
  orange: { border: 'border-orange-200 dark:border-orange-800', bar: 'bg-orange-500', header: 'from-orange-50', badge: 'bg-orange-500', title: 'text-orange-800 dark:text-orange-300', handle: '!border-orange-400' },
  rose: { border: 'border-rose-200 dark:border-rose-800', bar: 'bg-rose-500', header: 'from-rose-50', badge: 'bg-rose-500', title: 'text-rose-800 dark:text-rose-300', handle: '!border-rose-400' },
  cyan: { border: 'border-cyan-200 dark:border-cyan-800', bar: 'bg-cyan-500', header: 'from-cyan-50', badge: 'bg-cyan-500', title: 'text-cyan-800 dark:text-cyan-300', handle: '!border-cyan-400' },
  red: { border: 'border-red-200 dark:border-red-800', bar: 'bg-red-500', header: 'from-red-50', badge: 'bg-red-500', title: 'text-red-800 dark:text-red-300', handle: '!border-red-400' },
  teal: { border: 'border-teal-200 dark:border-teal-800', bar: 'bg-teal-500', header: 'from-teal-50', badge: 'bg-teal-500', title: 'text-teal-800 dark:text-teal-300', handle: '!border-teal-400' },
  purple: { border: 'border-purple-200 dark:border-purple-800', bar: 'bg-purple-500', header: 'from-purple-50', badge: 'bg-purple-500', title: 'text-purple-800 dark:text-purple-300', handle: '!border-purple-400' },
  indigo: { border: 'border-indigo-200 dark:border-indigo-800', bar: 'bg-indigo-500', header: 'from-indigo-50', badge: 'bg-indigo-500', title: 'text-indigo-800 dark:text-indigo-300', handle: '!border-indigo-400' },
};

/**
 * Shared shell for FlowBuilder canvas nodes. Selection/invalid glow use
 * dedicated shadow-node-* tokens (real depth, not a flat shadow-sm) while
 * the ring stays indigo (the app's single UI-state color) regardless of the
 * node's own accent.
 */
function NodeShell({ id, accent, icon, title, titleKey, invalid, selected, minWidth = 'min-w-48', hideSource, extraHandles, children }) {
  const { t } = useTranslation();
  const a = ACCENTS[accent] || ACCENTS.cyan;
  const state = selected ? 'selected' : invalid ? 'invalid' : 'idle';
  const resolvedTitle = titleKey ? t(titleKey) : title;

  return (
    <div
      className={`animate-in fade-in zoom-in-95 relative ${minWidth} max-w-[220px] overflow-visible rounded-xl border bg-white shadow-node duration-200 ease-out transition-[box-shadow,transform] hover:-translate-y-0.5 hover:shadow-node-hover dark:bg-zinc-900 ${
        state === 'selected'
          ? 'border-indigo-400 shadow-node-selected'
          : state === 'invalid'
            ? '!border-red-500 shadow-node-invalid'
            : a.border
      }`}
    >
      <span className={`absolute inset-y-0 left-0 w-[3px] ${a.bar} ${state === 'selected' ? 'bg-indigo-500' : state === 'invalid' ? '!bg-red-500' : ''}`} aria-hidden="true" />
      <div className={`flex items-center gap-2 rounded-t-[11px] border-b border-slate-900/[0.06] bg-gradient-to-b ${a.header} to-white/60 py-2.5 pl-4 pr-3 dark:border-white/5 dark:to-transparent`}>
        <span className={`flex size-5 shrink-0 items-center justify-center rounded-md ${a.badge} text-white shadow-[0_1px_2px_rgba(15,23,42,0.25)]`}>{icon}</span>
        <span className={`text-[11px] font-semibold uppercase tracking-wide ${a.title}`}>{resolvedTitle}</span>
        {id && (
          <span className="ml-auto max-w-20 truncate font-mono text-[9px] text-slate-400/90 dark:text-zinc-500" title={id}>
            {id}
          </span>
        )}
      </div>
      <div className="space-y-1.5 px-3 py-3">{children}</div>
      {state === 'invalid' && (
        <AlertTriangle className="absolute -right-1.5 -top-1.5 size-4 rounded-full bg-white text-red-500 dark:bg-zinc-900" />
      )}
      <Handle
        type="target"
        position={Position.Left}
        className={`!size-3 !border-2 !bg-white !shadow-[0_1px_2px_rgba(15,23,42,0.15)] !transition-transform hover:!scale-125 ${a.handle}`}
      />
      {!hideSource && (
        <Handle
          type="source"
          position={Position.Right}
          className={`!size-3 !border-2 !bg-white !shadow-[0_1px_2px_rgba(15,23,42,0.15)] !transition-transform hover:!scale-125 ${a.handle}`}
        />
      )}
      {extraHandles}
    </div>
  );
}

export default memo(NodeShell);
