import { type Server } from "http";
import type { RedisClientType } from "redis";
export declare function createWsServer(redis: RedisClientType): Server;
export declare function getActiveCallCount(): number;
export declare function getIsShuttingDown(): boolean;
export declare function closeAllCalls(): void;
export declare function resetForTest(): void;
//# sourceMappingURL=ws-server.d.ts.map