<?php
/** @var string $slug */
/** @var array  $meta */
/** @var string $layout  'keypad' | 'form' */
?>
<section class="calc-page">
    <div class="container">

        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= base_url('/') ?>">Home</a>
            <span aria-hidden="true">/</span>
            <a href="<?= base_url('/') ?>#calc">Calculators</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= htmlspecialchars($meta['name']) ?></span>
        </nav>

        <header class="calc-head">
            <span class="calc-head-icon" aria-hidden="true"><?= $meta['icon'] ?></span>
            <h1 class="calc-head-title"><?= htmlspecialchars($meta['name']) ?></h1>
        </header>

        <div class="calc-layout calc-layout--<?= $layout ?>">
            <?php require BASE_PATH . "/app/views/frontend/calculators/_{$slug}.php"; ?>
        </div>

    </div>
</section>