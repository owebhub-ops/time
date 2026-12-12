<?php
declare(strict_types=1);
$cities = require dirname(__DIR__, 2) . '/app/data/cities.php';
echo 'cities: ' . count($cities) . "\n";
$ids = DateTimeZone::listIdentifiers();
$seen = []; $bad = []; $dup = [];
foreach ($cities as $c) {
    if (isset($seen[$c['slug']])) $dup[] = $c['slug'];
    $seen[$c['slug']] = true;
    if (!in_array($c['iana_timezone'], $ids, true)) $bad[] = $c['slug'] . ' => ' . $c['iana_timezone'];
}
echo 'duplicates: ' . (implode(',', $dup) ?: 'none') . "\n";
echo 'invalid tz (' . count($bad) . "):\n" . implode("\n", $bad) . "\n";
echo 'distinct tz: ' . count(array_unique(array_column($cities, 'iana_timezone'))) . "\n";
echo 'php tz total: ' . count($ids) . "\n";
foreach (['Europe/Kyiv','Europe/Kiev','Asia/Kathmandu','Asia/Kolkata','Pacific/Honolulu'] as $z) {
    echo $z . ': ' . (in_array($z, $ids, true) ? 'yes' : 'NO') . "\n";
}
