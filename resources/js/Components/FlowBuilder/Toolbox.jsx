import { useEffect, useState } from 'react';
import { motion, AnimatePresence } from 'motion/react';
import {
  Search, MessageSquare, HelpCircle, PhoneOff,
  GitBranch, ArrowRight, Bot, Webhook,
  PhoneForwarded, BookOpen, Mic, Activity, Brain, Cpu, Hash,
  ChevronDown, Workflow, Building2, ChevronsLeft, Plus,
} from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';

const iconMap = {
  say: MessageSquare,
  ask: HelpCircle,
  gather: Hash,
  hangup: PhoneOff,
  condition: GitBranch,
  goto: ArrowRight,
  llm: Bot,
  webhook: Webhook,
  mcp_tool: Cpu,
  n8n_trigger: Workflow,
  hubspot: Building2,
  transfer: PhoneForwarded,
  knowledge: BookOpen,
  voice_agent: Mic,
  analyze: Activity,
  memory: Brain,
};

const CATEGORIES = [
  {
    labelKey: 'ui.basic',
    items: ['say', 'ask', 'gather', 'hangup'],
  },
  {
    labelKey: 'ui.ai',
    items: ['llm', 'knowledge', 'voice_agent'],
  },
  {
    labelKey: 'ui.flow_control',
    items: ['condition', 'goto'],
  },
  {
    labelKey: 'ui.actions',
    items: ['transfer', 'webhook', 'mcp_tool', 'n8n_trigger', 'hubspot'],
  },
  {
    labelKey: 'ui.intelligence',
    items: ['analyze', 'memory'],
  },
];

const NODE_ITEMS = [
  { type: 'say', labelKey: 'ui.node_say', color: 'emerald', descKey: 'ui.node_say_desc' },
  { type: 'ask', labelKey: 'ui.node_ask', color: 'violet', descKey: 'ui.node_ask_desc' },
  { type: 'gather', labelKey: 'ui.node_gather', color: 'violet', descKey: 'ui.node_gather_desc' },
  { type: 'llm', labelKey: 'ui.node_llm', color: 'blue', descKey: 'ui.node_llm_desc' },
  { type: 'condition', labelKey: 'ui.node_condition', color: 'amber', descKey: 'ui.node_condition_desc' },
  { type: 'goto', labelKey: 'ui.node_goto', color: 'orange', descKey: 'ui.node_goto_desc' },
  { type: 'transfer', labelKey: 'ui.node_transfer', color: 'rose', descKey: 'ui.node_transfer_desc' },
  { type: 'webhook', labelKey: 'ui.node_webhook', color: 'cyan', descKey: 'ui.node_webhook_desc' },
  { type: 'mcp_tool', labelKey: 'ui.node_mcp_tool', color: 'purple', descKey: 'ui.node_mcp_tool_desc' },
  { type: 'n8n_trigger', labelKey: 'ui.node_n8n_trigger', color: 'orange', descKey: 'ui.node_n8n_trigger_desc' },
  { type: 'hubspot', labelKey: 'ui.node_hubspot', color: 'orange', descKey: 'ui.node_hubspot_desc' },
  { type: 'knowledge', labelKey: 'ui.node_knowledge', color: 'teal', descKey: 'ui.node_knowledge_desc' },
  { type: 'voice_agent', labelKey: 'ui.node_voice_agent', color: 'purple', descKey: 'ui.node_voice_agent_desc' },
  { type: 'analyze', labelKey: 'ui.node_analyze', color: 'indigo', descKey: 'ui.node_analyze_desc' },
  { type: 'memory', labelKey: 'ui.node_memory', color: 'cyan', descKey: 'ui.node_memory_desc' },
  { type: 'hangup', labelKey: 'ui.node_hangup', color: 'red', descKey: 'ui.node_hangup_desc' },
];

const colorMap = {
  emerald: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300',
  violet: 'border-violet-500/30 bg-violet-500/10 text-violet-300',
  blue: 'border-blue-500/30 bg-blue-500/10 text-blue-300',
  amber: 'border-amber-500/30 bg-amber-500/10 text-amber-300',
  orange: 'border-orange-500/30 bg-orange-500/10 text-orange-300',
  rose: 'border-rose-500/30 bg-rose-500/10 text-rose-300',
  cyan: 'border-cyan-500/30 bg-cyan-500/10 text-cyan-300',
  red: 'border-red-500/30 bg-red-500/10 text-red-300',
  teal: 'border-teal-500/30 bg-teal-500/10 text-teal-300',
  purple: 'border-purple-500/30 bg-purple-500/10 text-purple-300',
  indigo: 'border-indigo-500/30 bg-indigo-500/10 text-indigo-300',
};

const miniColorMap = {
  emerald: 'bg-emerald-500',
  violet: 'bg-violet-500',
  blue: 'bg-blue-500',
  amber: 'bg-amber-500',
  orange: 'bg-orange-500',
  rose: 'bg-rose-500',
  cyan: 'bg-cyan-500',
  red: 'bg-red-500',
  teal: 'bg-teal-500',
  purple: 'bg-purple-500',
  indigo: 'bg-indigo-500',
};

function DraggableItem({ type, labelKey, color, descKey, isSearching }) {
  const { t } = useTranslation();
  const Icon = iconMap[type];
  const label = t(labelKey);
  const desc = t(descKey);

  const onDragStart = (event) => {
    event.dataTransfer.setData('application/reactflow', type);
    event.dataTransfer.effectAllowed = 'move';
  };

  return (
    <div
      className={`group flex cursor-grab items-center gap-3 rounded-xl border px-3 py-3 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-node active:cursor-grabbing active:scale-[0.98] ${colorMap[color]}`}
      draggable
      data-node-type={type}
      onDragStart={onDragStart}
    >
      <span className={`size-2.5 shrink-0 rounded-full ${miniColorMap[color]} ring-2 ring-slate-900`} />
      <div className="flex min-w-0 flex-col gap-0.5">
        <span className="text-[13px] font-semibold leading-tight">{label}</span>
        {!isSearching && (
          <span className="text-[11px] leading-tight opacity-55">{desc}</span>
        )}
      </div>
      {Icon && <Icon className="ml-auto size-3.5 shrink-0 opacity-40 transition-opacity group-hover:opacity-70" />}
    </div>
  );
}

export default function Toolbox() {
  const { t } = useTranslation();
  const [search, setSearch] = useState('');
  const [collapsed, setCollapsed] = useState(false);
  const [openCategories, setOpenCategories] = useState(CATEGORIES.map((_, i) => i));

  useEffect(() => {
    const media = window.matchMedia('(max-width: 1023px)');
    if (media.matches) {
      setCollapsed(true);
    }

    function handleChange(event) {
      if (event.matches) {
        setCollapsed(true);
      }
    }

    media.addEventListener('change', handleChange);
    return () => media.removeEventListener('change', handleChange);
  }, []);

  const toggleCategory = (i) => {
    setOpenCategories((prev) =>
      prev.includes(i) ? prev.filter((idx) => idx !== i) : [...prev, i]
    );
  };

  const filteredCategories = CATEGORIES.map((cat) => ({
    ...cat,
    label: t(cat.labelKey),
    items: cat.items.filter((type) => {
      if (!search.trim()) return true;
      const item = NODE_ITEMS.find((n) => n.type === type);
      const q = search.toLowerCase();
      if (!item) {
        return type.toLowerCase().includes(q);
      }
      return (
        t(item.labelKey).toLowerCase().includes(q) ||
        t(item.descKey).toLowerCase().includes(q) ||
        type.toLowerCase().includes(q)
      );
    }),
  })).filter((cat) => cat.items.length > 0);

  const isSearching = search.trim().length > 0;

  if (collapsed) {
    return (
      <div className="flex h-full w-14 shrink-0 items-start justify-center border-r border-slate-800 bg-slate-950 p-2">
        <button
          type="button"
          onClick={() => setCollapsed(false)}
          title={t('ui.steps_toolbox')}
          className="flex size-10 items-center justify-center rounded-xl border border-slate-700/60 bg-slate-900/80 text-slate-300 shadow-elevated transition hover:border-indigo-500/60 hover:text-white"
        >
          <Plus className="size-4" />
        </button>
      </div>
    );
  }

  return (
    <div className="absolute inset-y-0 left-0 z-20 flex h-full w-[min(280px,85vw)] flex-col overflow-hidden border-r border-slate-800 bg-slate-950 shadow-elevated lg:relative lg:w-[280px] lg:shadow-none">
      <div className="flex items-center gap-2 border-b border-slate-800 px-4 py-3">
        <span className="size-1.5 rounded-full bg-indigo-500" />
        <span className="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-400">{t('ui.steps_toolbox')}</span>
        <button
          type="button"
          onClick={() => setCollapsed(true)}
          title={t('ui.collapse')}          className="ml-auto flex size-6 items-center justify-center rounded-md text-slate-500 transition hover:bg-slate-800 hover:text-slate-300"
        >
          <ChevronsLeft className="size-3.5" />
        </button>
      </div>

      <div className="p-3">
        <label className="mb-3 flex items-center gap-2.5 rounded-xl border border-slate-700 bg-slate-800/60 py-2.5 pl-3.5 pr-3 shadow-sm focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20">
          <Search className="size-3.5 shrink-0 text-slate-500" />
          <input
            type="text"
            placeholder={t('ui.search_nodes')}
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            className="flex-1 bg-transparent text-[13px] text-slate-200 outline-none placeholder:text-slate-500"
          />
        </label>
      </div>

      <div className="flex flex-col gap-3 overflow-y-auto px-3 pb-3">
        {isSearching ? (
          <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} className="flex flex-col gap-2">
            {filteredCategories.flatMap((cat) =>
              cat.items.map((type) => {
                const item = NODE_ITEMS.find((n) => n.type === type);
                if (!item) {
                  return null;
                }
                return <DraggableItem key={type} {...item} isSearching />;
              })
            )}
          </motion.div>
        ) : (
          filteredCategories.map((cat, i) => {
            const isOpen = openCategories.includes(i);
            return (
              <div key={cat.labelKey} className="flex flex-col gap-1.5">
                <button
                  type="button"
                  onClick={() => toggleCategory(i)}
                  className="flex w-full items-center gap-1.5 rounded-lg px-1.5 py-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-500 hover:bg-slate-800/80 hover:text-slate-300"
                >
                  <ChevronDown className={`size-3 transition-transform duration-200 ${isOpen ? 'rotate-0' : '-rotate-90'}`} />
                  {cat.label}
                </button>
                <AnimatePresence initial={false}>
                  {isOpen && (
                    <motion.div
                      initial={{ height: 0, opacity: 0 }}
                      animate={{ height: 'auto', opacity: 1 }}
                      exit={{ height: 0, opacity: 0 }}
                      transition={{ duration: 0.2, ease: 'easeInOut' }}
                      className="flex flex-col gap-2 overflow-hidden pb-0.5"
                    >
                      {cat.items.map((type) => {
                        const item = NODE_ITEMS.find((n) => n.type === type);
                        if (!item) {
                          return null;
                        }
                        return <DraggableItem key={type} {...item} />;
                      })}
                    </motion.div>
                  )}
                </AnimatePresence>
              </div>
            );
          })
        )}
        {filteredCategories.length === 0 && (
          <p className="py-8 text-center text-xs text-slate-500">{t('ui.no_matching_nodes')}</p>
        )}
      </div>
    </div>
  );
}
