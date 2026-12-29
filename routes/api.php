<?php

/*
|--------------------------------------------------------------------------
| API routes
|--------------------------------------------------------------------------
| Each goal registers its routes in routes/modules/<goal-name>.php.
| Every file in that folder is loaded here under the /api prefix.
*/

foreach (glob(__DIR__.'/modules/*.php') ?: [] as $moduleRoutes) {
    require $moduleRoutes;
}
