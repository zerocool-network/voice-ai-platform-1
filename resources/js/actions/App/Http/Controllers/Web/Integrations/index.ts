import IntegrationsController from './IntegrationsController'
import N8nIntegrationController from './N8nIntegrationController'
import HubSpot from './HubSpot'
import HubSpotIntegrationController from './HubSpotIntegrationController'
import LookerStudioIntegrationController from './LookerStudioIntegrationController'

const Integrations = {
    IntegrationsController: Object.assign(IntegrationsController, IntegrationsController),
    N8nIntegrationController: Object.assign(N8nIntegrationController, N8nIntegrationController),
    HubSpot: Object.assign(HubSpot, HubSpot),
    HubSpotIntegrationController: Object.assign(HubSpotIntegrationController, HubSpotIntegrationController),
    LookerStudioIntegrationController: Object.assign(LookerStudioIntegrationController, LookerStudioIntegrationController),
}

export default Integrations