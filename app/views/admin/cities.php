<?php /** @var array $rows */ /** @var string $q */ ?>
<h1>Cities</h1>
<form method="get" class="admin-search">
    <input type="search" name="q" value="<?= e($q) ?>" class="form-input" placeholder="Filter cities…" aria-label="Filter cities">
    <button class="btn btn-primary btn-sm" type="submit">Filter</button>
</form>

<details class="admin-add">
    <summary>Add / edit city</summary>
    <form method="post" action="<?= base_url('admin/cities') ?>" class="admin-form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="">
        <label>Name <input name="name" class="form-input" required></label>
        <label>Slug <input name="slug" class="form-input mono" placeholder="auto from name if blank"></label>
        <label>Country code <input name="country_code" class="form-input" maxlength="2" required placeholder="JP"></label>
        <label>Country name <input name="country_name" class="form-input" required></label>
        <label>IANA timezone <input name="iana_timezone" class="form-input mono" required placeholder="Asia/Tokyo"></label>
        <label>Latitude <input name="latitude" type="number" step="any" class="form-input mono"></label>
        <label>Longitude <input name="longitude" type="number" step="any" class="form-input mono"></label>
        <label>Population <input name="population" type="number" class="form-input mono"></label>
        <label>Business start <input name="business_start" type="number" min="0" max="23" value="9" class="form-input mono"></label>
        <label>Business end <input name="business_end" type="number" min="1" max="24" value="18" class="form-input mono"></label>
        <label class="checkbox-row"><input type="checkbox" name="is_featured" value="1"> Featured</label>
        <button class="btn btn-primary btn-sm" type="submit">Save city</button>
    </form>
</details>

<div class="table-wrap">
<table class="admin-table">
    <thead><tr><th>City</th><th>Slug</th><th>Country</th><th>Timezone</th><th>Pop.</th><th>Featured</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= e($r['name']) ?></td><td class="mono"><?= e($r['slug']) ?></td><td><?= e($r['country_name']) ?></td>
            <td class="mono"><?= e($r['iana_timezone']) ?></td><td class="mono"><?= $r['population'] !== null ? number_format((int) $r['population']) : '—' ?></td>
            <td><?= !empty($r['is_featured']) ? '★' : '' ?></td>
            <td>
                <form method="post" action="<?= base_url('admin/cities/delete') ?>" class="inline-form">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($r['id'] ?? 0) ?>">
                    <button class="btn btn-sm btn-ghost" type="submit" data-confirm="Delete <?= e($r['name']) ?>?" <?= empty($r['id']) ? 'disabled title="Seed-data city: import to DB first"' : '' ?>>Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<p class="form-note">Rows without a database id come from the fallback seed dataset; import schema + seeds to manage them persistently.</p>
