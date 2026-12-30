<?php
/**
 * What runs at fixed times: what you would type after php zlight => when. For several times, give a list of them
 * Cron starts them, with one entry: * * * * * php /path/of/the/site/zlight run:schedule
 *
 * every minute, every 5 minutes, every 2 hours, hourly at 15, daily at 03:00, weekdays at 08:00, weekends at 10:00,
 * mondays at 08:00, monthly on 1 at 04:00, or the five fields of cron, such as 15 3 * * 1-5
 */
return [
    // "clear:cache --expired" => "daily at 03:00",
];
?>