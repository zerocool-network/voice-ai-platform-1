import assert from 'node:assert/strict';
import { mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { createServer } from 'vite';

// Node ESM cannot resolve the extensionless `./layoutFlow` import that Vite accepts.
// Load through Vite so the assertion exercises the same module the builder uses.
// Its own cache: sharing node_modules/.vite wipes the cache of a running `pnpm run dev` and blanks the app.
const cacheDir = mkdtempSync(join(tmpdir(), 'flow-config-vite-'));
const server = await createServer({
  configFile: false,
  cacheDir,
  appType: 'custom',
  server: { middlewareMode: true },
  logLevel: 'error',
});

try {
  const { reactFlowToConfig, configToReactFlow, NODE_DEFAULTS, NODE_TYPES } = await server.ssrLoadModule(
    '/resources/js/Components/FlowBuilder/flowConfig.js',
  );

  assert.ok(NODE_TYPES.includes('gather'), 'gather is a first-class builder node');
  assert.equal(NODE_DEFAULTS.gather.type, 'gather');
  assert.equal(NODE_DEFAULTS.voice_agent.config.agent_id, '');

  const conditionNodes = [
    { id: 'cond', type: 'condition', position: { x: 0, y: 0 }, data: { branches: [{ label: 'Yes', expression: '{{input}} == 1', next: null }], elseNext: null } },
    { id: 'yes', type: 'hangup', position: { x: 200, y: 0 }, data: {} },
    { id: 'no', type: 'hangup', position: { x: 200, y: 120 }, data: {} },
  ];

  const unlabeledBranch = reactFlowToConfig(
    conditionNodes,
    [{ id: 'e1', source: 'cond', target: 'yes', sourceHandle: 'branch-0' }],
    'cond',
  );
  assert.equal(unlabeledBranch.steps.cond.config.branches[0].next, 'yes');

  const elseEdge = reactFlowToConfig(
    conditionNodes,
    [{ id: 'e2', source: 'cond', target: 'no', sourceHandle: 'else' }],
    'cond',
  );
  assert.equal(elseEdge.steps.cond.config.elseNext, 'no');

  const gotoConfig = reactFlowToConfig(
    [
      { id: 'jump', type: 'goto', position: { x: 0, y: 0 }, data: { target: '' } },
      { id: 'end', type: 'hangup', position: { x: 200, y: 0 }, data: {} },
    ],
    [{ id: 'e3', source: 'jump', target: 'end' }],
    'jump',
  );
  assert.equal(gotoConfig.steps.jump.config.target, 'end');

  const loadedGoto = configToReactFlow({
    start_step: 'jump',
    steps: {
      jump: { id: 'jump', type: 'goto', config: { target: 'end' }, next: null },
      end: { id: 'end', type: 'hangup', config: {} },
    },
  });
  assert.equal(
    loadedGoto.edges.some((edge) => edge.source === 'jump' && edge.target === 'end'),
    true,
  );

  const digitConfig = reactFlowToConfig(
    [
      { id: 'menu', type: 'ask', position: { x: 0, y: 0 }, data: { prompt: 'Press 1', options: {}, next: 'invalid' } },
      { id: 'sales', type: 'hangup', position: { x: 200, y: 0 }, data: {} },
      { id: 'invalid', type: 'hangup', position: { x: 200, y: 120 }, data: {} },
    ],
    [
      { id: 'e4', source: 'menu', target: 'sales', data: { branchLabel: 'digit:1' } },
      { id: 'e5', source: 'menu', target: 'invalid' },
    ],
    'menu',
  );
  assert.equal(digitConfig.steps.menu.config.options['1'], 'sales');
  assert.equal(digitConfig.steps.menu.next, 'invalid');

  const explicitStart = reactFlowToConfig(
    [
      { id: 'first', type: 'say', position: { x: 0, y: 0 }, data: { text: 'A' } },
      { id: 'second', type: 'hangup', position: { x: 200, y: 0 }, data: {} },
    ],
    [],
    'second',
  );
  assert.equal(explicitStart.start_step, 'second');

  const missingStart = reactFlowToConfig(
    [
      { id: 'first', type: 'say', position: { x: 0, y: 0 }, data: { text: 'A' } },
      { id: 'second', type: 'hangup', position: { x: 200, y: 0 }, data: {} },
    ],
    [],
    '',
  );
  assert.equal(missingStart.start_step, '');

  const knowledgeBase = configToReactFlow({
    start_step: 'welcome',
    steps: {
      welcome: { id: 'welcome', type: 'say', config: { text: 'Hello' }, next: 'gather_question' },
      gather_question: { id: 'gather_question', type: 'ask', config: { prompt: 'Ask', inputType: 'speech', variable: 'query', timeoutSec: 15 }, next: 'search_knowledge' },
      search_knowledge: { id: 'search_knowledge', type: 'knowledge', config: { query: '{{query}}', topK: 3 }, next: 'follow_up' },
      follow_up: { id: 'follow_up', type: 'ask', config: { prompt: 'More?', inputType: 'speech', variable: 'more_help', timeoutSec: 10 }, next: 'check_follow_up' },
      check_follow_up: { id: 'check_follow_up', type: 'condition', config: { branches: [{ label: 'Yes', expression: '{{more_help contains yes}}', next: 'gather_question' }], elseNext: 'goodbye' }, next: null },
      goodbye: { id: 'goodbye', type: 'say', config: { text: 'Bye' }, next: 'hangup_step' },
      hangup_step: { id: 'hangup_step', type: 'hangup', config: {} },
    },
  });
  const positions = Object.fromEntries(knowledgeBase.nodes.map((node) => [node.id, node.position]));
  assert.ok(positions.welcome.x < positions.gather_question.x, 'welcome stays left of gather_question');
  assert.ok(positions.gather_question.x < positions.search_knowledge.x, 'gather_question stays left of search_knowledge');
  assert.ok(positions.search_knowledge.x < positions.follow_up.x, 'search_knowledge stays left of follow_up');
  assert.ok(positions.follow_up.x < positions.check_follow_up.x, 'follow_up stays left of check_follow_up');
  assert.ok(positions.check_follow_up.x < positions.goodbye.x, 'condition else branch stays right of the condition');
  assert.ok(positions.goodbye.x < positions.hangup_step.x, 'goodbye stays left of hangup');

  console.log('ok');
} finally {
  await server.close();
  rmSync(cacheDir, { recursive: true, force: true });
}
