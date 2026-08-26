import analytics from './analytics'
import flows from './flows'
import calls from './calls'
import tenants from './tenants'

const v1 = {
    analytics: Object.assign(analytics, analytics),
    flows: Object.assign(flows, flows),
    calls: Object.assign(calls, calls),
    tenants: Object.assign(tenants, tenants),
}

export default v1