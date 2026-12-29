# ADR: IVR stored graph is the source of truth

- **Status:** Accepted
- **Date:** 2026-12-29
- **Context:** The React Flow canvas, `FlowSimulator`, and `FlowExecutor` do not share one graph. Condition edges without `branchLabel` are dropped on save, `goto` is not drawn, and digit edges do not update `config.options`. Evidence: `resources/js/Components/FlowBuilder/flowConfig.js`, `app/Services/FlowSimulator.php`, `app/Application/Flow/Services/FlowExecutor.php`.

## Decision

1. Persist the flow as a domain graph: `start_step`, steps, and typed successors (`next`, branches, digit options, goto target).
2. Treat the canvas as a view of that graph.
3. Make validator, simulator, and Twilio runtime read the same graph rules from domain services.

## Consequences

- Canvas connect/save must write every valid edge the runtime can follow.
- Existing flows keep only edges that were actually stored; migration must not invent missing branches.
- Client-only validation is no longer sufficient to activate a flow.
