import { route as ziggyRoute, ZiggyVue } from './lib/ziggy/index.js';

declare global {
    interface Window {
        route: typeof ziggyRoute;
        Ziggy?: unknown;
    }
}

if (typeof window !== 'undefined') {
    window.route = ziggyRoute;
}

export { ziggyRoute as route, ZiggyVue };
export default ziggyRoute;
