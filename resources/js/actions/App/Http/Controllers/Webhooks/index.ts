import N8nWebhookController from './N8nWebhookController'
import HubSpotWebhookController from './HubSpotWebhookController'

const Webhooks = {
    N8nWebhookController: Object.assign(N8nWebhookController, N8nWebhookController),
    HubSpotWebhookController: Object.assign(HubSpotWebhookController, HubSpotWebhookController),
}

export default Webhooks