import { useCallback, useRef, useState, useEffect, useImperativeHandle, forwardRef } from 'react';
import {
  ReactFlow,
  ReactFlowProvider,
  Background,
  Controls,
  MiniMap,
  useNodesState,
  useEdgesState,
  addEdge,
  useReactFlow,
  useNodesInitialized,
  MarkerType,
} from '@xyflow/react';
import '@xyflow/react/dist/style.css';
import { Undo2, Redo2, LayoutGrid } from 'lucide-react';
import { motion, AnimatePresence } from 'motion/react';
import { useTranslation } from '@/hooks/useTranslation';

import nodeTypes from './nodes';
import ConditionEdge from './ConditionEdge';
import Toolbox from './Toolbox';
import PropertiesPanel from './PropertiesPanel';
import { configToReactFlow, reactFlowToConfig, generateId, NODE_DEFAULTS, layoutReactFlowNodes } from './flowConfig';
import useUndoRedo from './useUndoRedo';
import useFlowValidation from './useFlowValidation';

const edgeTypes = {
  'condition-edge': ConditionEdge,
};

const NODE_COLORS = {
  say: '#10b981',
  ask: '#8b5cf6',
  gather: '#8b5cf6',
  llm: '#3b82f6',
  n8n_trigger: '#f97316',
  hubspot: '#f97316',
  condition: '#f59e0b',
  goto: '#f97316',
  transfer: '#f43f5e',
  webhook: '#06b6d4',
  mcp_tool: '#a855f7',
  knowledge: '#14b8a6',
  hangup: '#ef4444',
  voice_agent: '#a855f7',
  analyze: '#6366f1',
  memory: '#06b6d4',
};

const defaultEdgeOptions = {
  type: 'smoothstep',
  animated: false,
  style: { stroke: '#94a3b8', strokeWidth: 1.75 },
  pathOptions: { borderRadius: 16 },
  markerEnd: { type: MarkerType.ArrowClosed, width: 16, height: 16, color: '#94a3b8' },
};

const READABLE_ZOOM = 0.9;

function applyReadableViewport(reactFlow, nodes, startStepId) {
  const start = nodes.find((node) => node.id === startStepId) || nodes[0];
  if (!start) {
    return;
  }

  const width = start.measured?.width || start.width || 220;
  const height = start.measured?.height || start.height || 80;
  reactFlow.setCenter(start.position.x + width / 2, start.position.y + height / 2, {
    zoom: READABLE_ZOOM,
    duration: 0,
  });
}

const EMPTY_AGENTS = [];

function FlowCanvas({ config, onConfigChange, onDirty, onSave, onValidation, agents = EMPTY_AGENTS, innerRef }) {
  const { t } = useTranslation();
  const reactFlowWrapper = useRef(null);
  const reactFlow = useReactFlow();
  const { screenToFlowPosition } = reactFlow;
  const nodesInitialized = useNodesInitialized();
  const fittedConfigRef = useRef(null);
  const [selectedNode, setSelectedNode] = useState(null);

  const { nodes: initialNodes, edges: initialEdges } = configToReactFlow(config);
  const [nodes, setNodes, onNodesChange] = useNodesState(initialNodes);
  const [edges, setEdges, onEdgesChange] = useEdgesState(initialEdges);

  const nodesRef = useRef(nodes);
  const edgesRef = useRef(edges);
  useEffect(() => { nodesRef.current = nodes; }, [nodes]);
  useEffect(() => { edgesRef.current = edges; }, [edges]);

  const { pushState, undo, redo, canUndo, canRedo, reset: resetHistory } = useUndoRedo();

  const markDirty = useCallback(() => {
    onDirty?.();
  }, [onDirty]);

  const doSyncToConfig = useCallback(() => {
    const startNodeId = config?.start_step || '';
    const newConfig = reactFlowToConfig(nodesRef.current, edgesRef.current, startNodeId);
    onConfigChange(newConfig);
    return newConfig;
  }, [onConfigChange, config?.start_step]);

  const doUndo = useCallback(() => {
    const restored = undo(nodesRef.current, edgesRef.current);
    if (restored) {
      setNodes(restored.nodes);
      setEdges(restored.edges);
    }
  }, [undo, setNodes, setEdges]);

  const doRedo = useCallback(() => {
    const restored = redo(nodesRef.current, edgesRef.current);
    if (restored) {
      setNodes(restored.nodes);
      setEdges(restored.edges);
    }
  }, [redo, setNodes, setEdges]);

  const doAutoLayout = useCallback(() => {
    pushState(nodesRef.current, edgesRef.current);
    const startId = config?.start_step || nodesRef.current[0]?.id;
    const laidOut = layoutReactFlowNodes(nodesRef.current, edgesRef.current, startId);
    setNodes(laidOut);
    markDirty();
    requestAnimationFrame(() => {
      applyReadableViewport(reactFlow, laidOut, startId);
    });
  }, [pushState, setNodes, config?.start_step, reactFlow, markDirty]);

  useImperativeHandle(innerRef, () => ({
    syncToConfig: doSyncToConfig,
    undo: doUndo,
    redo: doRedo,
    canUndo,
    canRedo,
    autoLayout: doAutoLayout,
  }), [doSyncToConfig, doUndo, doRedo, canUndo, canRedo, doAutoLayout]);


  useEffect(() => {
    const { nodes: n, edges: e } = configToReactFlow(config);
    setNodes(n);
    setEdges(e);
  }, [config]);

  useEffect(() => {
    if (!nodesInitialized || fittedConfigRef.current === config) {
      return;
    }
    fittedConfigRef.current = config;
    const frame = requestAnimationFrame(() => {
      applyReadableViewport(reactFlow, nodesRef.current, config?.start_step);
    });
    return () => cancelAnimationFrame(frame);
  }, [nodesInitialized, config, reactFlow]);

  useEffect(() => {
    pushState(initialNodes, initialEdges);
    resetHistory();
  }, [config]);

  useEffect(() => {
    const handler = (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key === 'z' && !e.shiftKey) {
        e.preventDefault();
        doUndo();
      }
      if ((e.ctrlKey || e.metaKey) && (e.key === 'y' || (e.key === 'z' && e.shiftKey))) {
        e.preventDefault();
        doRedo();
      }
      if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        doSyncToConfig();
        onSave?.();
      }
    };

    window.addEventListener('keydown', handler);
    return () => window.removeEventListener('keydown', handler);
  }, [doUndo, doRedo, doSyncToConfig, onSave]);

  const trackedNodesChange = useCallback(
    (changes) => {
      onNodesChange(changes);
      const hasStructural = changes.some((c) => c.type === 'add' || c.type === 'remove');
      if (hasStructural) {
        markDirty();
        setTimeout(() => pushState(nodesRef.current, edgesRef.current), 0);
      }
    },
    [onNodesChange, pushState, markDirty],
  );

  const trackedEdgesChange = useCallback(
    (changes) => {
      onEdgesChange(changes);
      const hasStructural = changes.some((c) => c.type === 'add' || c.type === 'remove');
      if (hasStructural) {
        markDirty();
        setTimeout(() => pushState(nodesRef.current, edgesRef.current), 0);
      }
    },
    [onEdgesChange, pushState, markDirty],
  );

  const handleNodeDragStop = useCallback(
    (_event, _node, updatedNodes) => {
      pushState(updatedNodes, edgesRef.current);
      markDirty();
    },
    [pushState, markDirty],
  );

  const onConnect = useCallback(
    (params) => {
      pushState(nodesRef.current, edgesRef.current);
      const sourceNode = nodesRef.current.find((node) => node.id === params.source);
      let branchLabel = params.data?.branchLabel;

      if (sourceNode?.type === 'condition') {
        if (params.sourceHandle === 'else') {
          branchLabel = 'else';
        } else if (typeof params.sourceHandle === 'string' && params.sourceHandle.startsWith('branch-')) {
          const index = Number.parseInt(params.sourceHandle.slice('branch-'.length), 10);
          branchLabel = sourceNode.data?.branches?.[index]?.label || branchLabel;
        }
      }

      setEdges((eds) => addEdge({
        ...params,
        ...defaultEdgeOptions,
        data: { ...(params.data || {}), ...(branchLabel ? { branchLabel } : {}) },
      }, eds));
      markDirty();
    },
    [setEdges, pushState, markDirty],
  );

  const onNodeClick = useCallback((_, node) => {
    setSelectedNode(node);
  }, []);

  const onPaneClick = useCallback(() => {
    setSelectedNode(null);
  }, []);

  const onDrop = useCallback(
    (event) => {
      event.preventDefault();
      const type = event.dataTransfer.getData('application/reactflow');
      if (!type) return;

      const defaults = NODE_DEFAULTS[type];
      if (!defaults) {
        return;
      }

      pushState(nodesRef.current, edgesRef.current);

      const position = screenToFlowPosition({ x: event.clientX, y: event.clientY });
      const id = generateId();
      const label = type.charAt(0).toUpperCase() + type.slice(1);

      const newNode = {
        id,
        type,
        position,
        data: { ...defaults.config, label },
      };

      setNodes((nds) => nds.concat(newNode));
      markDirty();
    },
    [screenToFlowPosition, setNodes, pushState, markDirty],
  );

  const onDragOver = useCallback((event) => {
    event.preventDefault();
    event.dataTransfer.dropEffect = 'move';
  }, []);

  const onNodeUpdate = useCallback(
    (id, data) => {
      pushState(nodesRef.current, edgesRef.current);
      setNodes((nds) =>
        nds.map((n) => (n.id === id ? { ...n, data: { ...n.data, ...data } } : n)),
      );
      setSelectedNode((prev) => (prev?.id === id ? { ...prev, data: { ...prev.data, ...data } } : prev));
      markDirty();
    },
    [setNodes, pushState, markDirty],
  );

  const { errors: validationErrors, globalErrors, errorCount } = useFlowValidation(nodes, edges, config?.start_step);

  useEffect(() => {
    onValidation?.({
      globalErrors,
      errorCount,
      errors: validationErrors,
    });
  }, [globalErrors, errorCount, validationErrors, onValidation]);

  const displayNodes = nodes.map((n) => ({
    ...n,
    data: {
      ...n.data,
      _valid: !validationErrors[n.id],
      _errors: validationErrors[n.id] || [],
    },
  }));

  return (
    <div className="relative flex h-full min-h-0">
      <Toolbox />

      <div ref={reactFlowWrapper} className="relative min-w-0 flex-1">
        <div className="absolute right-4 top-4 z-10 flex gap-1.5">
          <button
            type="button"
            onClick={doAutoLayout}
            title={t('ui.auto_layout')}
            className="inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-700/60 bg-slate-900/80 px-2.5 text-[12px] font-semibold text-slate-300 shadow-sm backdrop-blur-xl transition hover:border-slate-600 hover:bg-slate-800 hover:text-white"
          >
            <LayoutGrid className="size-3.5" />
            <span className="hidden sm:inline">{t('ui.auto_layout')}</span>
          </button>
          <button
            type="button"
            onClick={doUndo}
            disabled={!canUndo}
            title={t('ui.undo_shortcut')}
            className="flex size-8 items-center justify-center rounded-lg border border-slate-700/60 bg-slate-900/80 text-slate-300 shadow-sm backdrop-blur-xl transition hover:border-slate-600 hover:bg-slate-800 hover:text-white disabled:cursor-not-allowed disabled:opacity-30"
          >
            <Undo2 className="size-3.5" />
          </button>
          <button
            type="button"
            onClick={doRedo}
            disabled={!canRedo}
            title={t('ui.redo_shortcut')}
            className="flex size-8 items-center justify-center rounded-lg border border-slate-700/60 bg-slate-900/80 text-slate-300 shadow-sm backdrop-blur-xl transition hover:border-slate-600 hover:bg-slate-800 hover:text-white disabled:cursor-not-allowed disabled:opacity-30"
          >
            <Redo2 className="size-3.5" />
          </button>
        </div>

        <ReactFlow
          nodes={displayNodes}
          edges={edges}
          onNodesChange={trackedNodesChange}
          onEdgesChange={trackedEdgesChange}
          onNodeDragStop={handleNodeDragStop}
          onConnect={onConnect}
          onDrop={onDrop}
          onDragOver={onDragOver}
          onNodeClick={onNodeClick}
          onPaneClick={onPaneClick}
          nodeTypes={nodeTypes}
          edgeTypes={edgeTypes}
          defaultEdgeOptions={defaultEdgeOptions}
          minZoom={0.25}
          maxZoom={1.5}
          snapToGrid
          snapGrid={[16, 16]}
          deleteKeyCode={['Backspace', 'Delete']}
          style={{ backgroundColor: '#020617' }}
          className="[background-image:radial-gradient(circle_at_12%_-4%,rgba(99,102,241,0.22),transparent_45%),radial-gradient(circle_at_92%_104%,rgba(99,102,241,0.14),transparent_40%),radial-gradient(circle_at_50%_50%,rgba(15,23,42,0.30),transparent_70%)]"
          proOptions={{ hideAttribution: true }}
        >
          <Controls
            showInteractive={false}
            className="!bottom-4 !left-4 !m-0 !rounded-xl !border !border-slate-700/60 !bg-slate-900/80 !shadow-elevated [&_button]:!border-slate-700 [&_button]:!bg-slate-800 [&_button]:!text-slate-300 [&_button]:hover:!bg-slate-700 [&_button]:hover:!text-white [&_svg]:!size-3.5"
          />
          <MiniMap
            nodeStrokeWidth={3}
            nodeColor={(node) => NODE_COLORS[node.type] || '#6366f1'}
            maskColor="rgba(2,6,23,0.65)"
            position="bottom-left"
            className="!bottom-4 !left-[4.5rem] !m-0 hidden !rounded-xl !border !border-slate-700/60 !bg-slate-900/80 !shadow-elevated md:!block"
          />
          <Background
            id="grid"
            variant="lines"
            gap={144}
            lineWidth={1}
            color="rgba(148,163,184,0.10)"
          />
          <Background
            id="dots"
            variant="dots"
            gap={18}
            size={1.2}
            color="rgba(148,163,184,0.22)"
          />
        </ReactFlow>

        <AnimatePresence>
          {selectedNode && (
            <motion.div
              key={selectedNode.id}
              initial={{ x: 24, opacity: 0 }}
              animate={{ x: 0, opacity: 1 }}
              exit={{ x: 24, opacity: 0 }}
              transition={{ duration: 0.18, ease: 'easeOut' }}
              className="absolute inset-x-3 bottom-3 top-16 z-10 sm:inset-x-auto sm:bottom-4 sm:right-4 sm:top-4 sm:w-80"
            >
              <PropertiesPanel
                node={selectedNode}
                onUpdate={onNodeUpdate}
                nodes={nodes}
                validationErrors={validationErrors}
                agents={agents}
              />
            </motion.div>
          )}
        </AnimatePresence>
      </div>
    </div>
  );
}

const FlowBuilder = forwardRef(function FlowBuilder({ config, onConfigChange, onDirty, onSave, onValidation, agents = EMPTY_AGENTS }, ref) {
  return (
    <ReactFlowProvider>
      <FlowCanvas
        config={config}
        onConfigChange={onConfigChange}
        onDirty={onDirty}
        onSave={onSave}
        onValidation={onValidation}
        agents={agents}
        innerRef={ref}
      />
    </ReactFlowProvider>
  );
});

export default FlowBuilder;
