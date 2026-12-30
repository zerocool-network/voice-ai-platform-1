const LAYER_X = 320
const BASE_Y = 40
const NODE_GAP_Y = 64
const NODE_WIDTH = 220

const ESTIMATED_HEIGHT = {
  say: 150,
  ask: 160,
  gather: 160,
  llm: 140,
  condition: 150,
  goto: 110,
  transfer: 120,
  webhook: 130,
  mcp_tool: 130,
  knowledge: 140,
  hangup: 100,
  voice_agent: 160,
  analyze: 130,
  memory: 120,
}

function getOutgoingTargets(step) {
  const targets = []
  if (!step) return targets
  if (step.next) targets.push(step.next)
  if (step.type === 'condition' && step.config) {
    step.config.branches?.forEach((b) => {
      if (b.next) targets.push(b.next)
    })
    if (step.config.elseNext) targets.push(step.config.elseNext)
  }
  if (step.type === 'goto' && step.config?.target) {
    targets.push(step.config.target)
  }
  if ((step.type === 'gather' || step.type === 'ask') && step.config?.options) {
    Object.values(step.config.options).forEach((t) => { if (t) targets.push(t) })
  }
  return targets
}

function estimatedHeight(type) {
  return ESTIMATED_HEIGHT[type] || 120
}

/**
 * Layered left-to-right layout from start step following next/condition edges.
 * Uses a barycenter pass to order each layer by its parents' position (fewer
 * crossings) and straightens single-parent/single-child chains so simple
 * pipelines render as clean vertical runs instead of a staircase.
 * Returns Map<id, { x, y }>.
 */
function computeAutoLayout(steps, startStepId) {
  const ids = Object.keys(steps || {})
  if (ids.length === 0) return new Map()

  const parents = Object.fromEntries(ids.map((id) => [id, []]))
  const children = Object.fromEntries(ids.map((id) => [id, []]))
  ids.forEach((id) => {
    getOutgoingTargets(steps[id]).forEach((t) => {
      if (!steps[t]) return
      children[id].push(t)
      parents[t].push(id)
    })
  })

  let start = startStepId && steps[startStepId] ? startStepId : null
  if (!start) {
    start = ids.find((id) => parents[id].length === 0) || ids[0]
  }

  const layerOf = {}
  const queue = [start]
  layerOf[start] = 0
  const visited = new Set([start])

  while (queue.length) {
    const id = queue.shift()
    const layer = layerOf[id]
    children[id].forEach((t) => {
      // First visit wins. A back-edge in a loop must not push an earlier
      // step into a later layer, or the graph walks off the canvas.
      if (layerOf[t] === undefined) {
        layerOf[t] = layer + 1
      }
      if (!visited.has(t)) {
        visited.add(t)
        queue.push(t)
      }
    })
  }

  // orphans (disconnected) → append after max layer
  let maxLayer = Math.max(0, ...Object.values(layerOf), 0)
  ids.forEach((id) => {
    if (layerOf[id] === undefined) {
      maxLayer += 1
      layerOf[id] = maxLayer
    }
  })

  const byLayer = {}
  ids.forEach((id) => {
    const L = layerOf[id]
    if (!byLayer[L]) byLayer[L] = []
    byLayer[L].push(id)
  })

  const layerNums = Object.keys(byLayer).map(Number).sort((a, b) => a - b)

  // First layer: start node leads, rest alphabetical for a stable order.
  byLayer[layerNums[0]].sort((a, b) => (a === start ? -1 : b === start ? 1 : a.localeCompare(b)))

  // Barycenter ordering: each later layer is sorted by the average order-index
  // of its already-placed parents, which is the standard trick for keeping
  // related branches close together and cutting down edge crossings.
  const orderIndex = {}
  byLayer[layerNums[0]].forEach((id, i) => { orderIndex[id] = i })
  for (let li = 1; li < layerNums.length; li++) {
    const layerIds = byLayer[layerNums[li]]
    const bary = {}
    layerIds.forEach((id) => {
      const ps = parents[id].filter((p) => orderIndex[p] !== undefined)
      bary[id] = ps.length
        ? ps.reduce((sum, p) => sum + orderIndex[p], 0) / ps.length
        : Number.MAX_SAFE_INTEGER
    })
    layerIds.sort((a, b) => bary[a] - bary[b] || a.localeCompare(b))
    layerIds.forEach((id, i) => { orderIndex[id] = i })
  }

  const positions = new Map()
  layerNums.forEach((L) => {
    let y = BASE_Y
    byLayer[L].forEach((id) => {
      positions.set(id, { x: 40 + L * LAYER_X, y })
      y += estimatedHeight(steps[id].type) + NODE_GAP_Y
    })
  })

  // Straighten simple chains: a node with exactly one parent whose only
  // child it is can just inherit the parent's y, turning a staircase of
  // elbowed edges into a straight run.
  layerNums.slice(1).forEach((L) => {
    byLayer[L].forEach((id) => {
      const ps = parents[id]
      if (ps.length === 1 && children[ps[0]].length === 1) {
        const parentPos = positions.get(ps[0])
        if (parentPos) positions.set(id, { ...positions.get(id), y: parentPos.y })
      }
    })
  })

  // Re-pack each layer top to bottom (in barycenter order) so the straighten
  // pass above can't leave overlapping cards.
  layerNums.forEach((L) => {
    let minY = -Infinity
    byLayer[L].forEach((id) => {
      const pos = positions.get(id)
      const y = Math.max(pos.y, minY === -Infinity ? BASE_Y : minY)
      positions.set(id, { ...pos, y })
      minY = y + estimatedHeight(steps[id].type) + NODE_GAP_Y
    })
  })

  return positions
}

function applyLayoutToNodes(nodes, positions) {
  return nodes.map((n) => {
    const pos = positions.get(n.id)
    return pos ? { ...n, position: { ...pos } } : n
  })
}

export {
  LAYER_X,
  NODE_WIDTH,
  computeAutoLayout,
  applyLayoutToNodes,
  estimatedHeight,
  getOutgoingTargets,
}
