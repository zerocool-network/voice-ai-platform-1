import HubSpotConsoleController from './HubSpotConsoleController'
import HubSpotCrmObjectController from './HubSpotCrmObjectController'
import HubSpotModulePageController from './HubSpotModulePageController'
import HubSpotVoiceSyncController from './HubSpotVoiceSyncController'

const HubSpot = {
    HubSpotConsoleController: Object.assign(HubSpotConsoleController, HubSpotConsoleController),
    HubSpotCrmObjectController: Object.assign(HubSpotCrmObjectController, HubSpotCrmObjectController),
    HubSpotModulePageController: Object.assign(HubSpotModulePageController, HubSpotModulePageController),
    HubSpotVoiceSyncController: Object.assign(HubSpotVoiceSyncController, HubSpotVoiceSyncController),
}

export default HubSpot