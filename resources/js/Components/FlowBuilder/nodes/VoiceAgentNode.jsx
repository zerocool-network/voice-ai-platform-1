import { memo } from 'react';
import { Mic } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import NodeShell from './NodeShell';

function VoiceAgentNode({ id, data, selected }) {
  const { t } = useTranslation();

  return (
    <NodeShell id={id} accent="purple" icon={<Mic className="size-3.5" />} titleKey="ui.node_voice_agent" invalid={data._valid === false} selected={selected} hideSource>
      <div className="flex items-center gap-1.5">
        <span className="text-xs text-zinc-600 truncate dark:text-zinc-400">{data.agent_id || t('ui.placeholder_agent_id')}</span>
        {data.intelligence_service && (
          <span className="shrink-0 inline-flex items-center rounded bg-purple-50 px-1.5 py-0.5 text-[10px] font-medium text-purple-600 dark:bg-purple-950/30 dark:text-purple-400">CI</span>
        )}
      </div>
      <p className="text-[10px] leading-snug text-zinc-400 dark:text-zinc-500">{t('ui.voice_agent_terminal')}</p>
    </NodeShell>
  );
}

export default memo(VoiceAgentNode);
