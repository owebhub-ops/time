<?php /** @var array $rows */ /** @var string $q */ ?>
<h1>Timezones</h1>
<p class="admin-sub"><?= count($rows) ?> IANA identifiers from PHP’s tz database. Live values are computed per request; the <span class="mono">timezones</span> table is a seeded snapshot for reference.</p>
<form method="get" class="admin-search">
    <input type="search" name="q" value="<?= e($q) ?>" class="form-input" placeholder="Filter — e.g. Asia, IST, Kolkata…" aria-label="Filter timezones">
    <button class="btn btn-primary btn-sm" type="submit">Filter</button>
</form>
<div class="table-wrap">
<table class="admin-table">
    <thead><tr><th>IANA</th><th>Abbrev.</th><th>Offset now</th><th>DST</th><th>Region</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr><td class="mono"><a href="<?= base_url('timezone/' . $r['iana_name']) ?>"><?= e($r['iana_name']) ?></a></td>
        <td class="mono"><?= e($r['abbreviation'] ?? '') ?></td><td class="mono">UTC<?= e($r['offset'] ?? '') ?></td>
        <td><?= !empty($r['observes_dst']) ? 'Yes' : 'No' ?></td><td><?= e($r['region']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
