<?php
$finishedGallery = $GLOBALS['highlight'] === 'finished';
$galleryTitle = $finishedGallery ? 'Finished quilts' : 'Pending quilts';
$galleryPages = $pageCount > 1
    ? '<nav class="gallery-pages" aria-label="Gallery pages">Page ' . pages('?s=' . $GLOBALS['highlight'], $_page, $pageCount) . '</nav>'
    : '';
?>
<div class="quilt-gallery">
    <?php if ($finishedGallery && $_page === 1) { ?>
        <section class="gallery-intro" aria-labelledby="join-quilts">
            <div class="quilt-motif" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
            <div>
                <h2 id="join-quilts">Make art together, one tile at a time.</h2>
                <p>Choose a quilt, reserve a square, and continue the artwork from the edges your neighbors drew.</p>
            </div>
            <a class="browse-quilts" href="?s=quilts">Browse open quilts <span aria-hidden="true">&rarr;</span></a>
        </section>
    <?php } ?>
    <div class="gallery-heading">
        <h1><?= $galleryTitle ?></h1>
        <?php if (!empty($GLOBALS['auth']['create_quilt'])) { ?>
            <a href="?s=quilt_create">Create a new quilt</a>
        <?php } ?>
        <?= $galleryPages ?>
    </div>
    <?php if (!$quiltsRows) { ?>
        <p class="content">There are no quilts to show on this page.</p>
    <?php } ?>
    <div class="gallery-grid">
        <?php foreach ($quiltsRows as $index => $quilt) {
            $id = (int)$quilt['id'];
            $stats = $quilt['stats'];
            $total = (int)$quilt['quilt_width'] * (int)$quilt['quilt_height'];
            $completed = (int)$stats['completed'];
            $percent = $total ? round(100 * $completed / $total, 2) : 0;
            $artists = (int)$stats['artists'];
            $pending = (int)$stats['pending'];
            $name = safeHtml($quilt['name']);
        ?>
            <article class="quilt-card" aria-labelledby="quilt-title-<?= $id ?>">
                <a class="quilt-preview" href="?s=quilt&amp;i=<?= $id ?>" aria-label="View <?= $name ?>">
                    <img src="?g=quilt_thumb&amp;i=<?= $id ?>" alt="<?= $name ?>" loading="<?= $index < 2 ? 'eager' : 'lazy' ?>" decoding="async">
                </a>
                <div class="quilt-overview">
                    <div class="quilt-meta">
                        <span><?= quiltLevelLabel((int)$quilt['level']) ?></span>
                        <?= $artists ?> <?= $artists === 1 ? 'artist' : 'artists' ?>
                    </div>
                    <h2 id="quilt-title-<?= $id ?>"><a href="?s=quilt&amp;i=<?= $id ?>"><?= $name ?></a></h2>
                    <div class="quilt-size"><?= (int)$quilt['quilt_width'] ?> &times; <?= (int)$quilt['quilt_height'] ?> tiles</div>
                    <div class="quilt-progress">
                        <div><span><?= $completed ?> of <?= $total ?> tiles</span><strong><?= $percent ?>%</strong></div>
                        <progress aria-label="Completed tiles" value="<?= min($completed, $total) ?>" max="<?= max(1, $total) ?>"></progress>
                        <?php if (!$finishedGallery) { ?>
                            <small><?= $pending ?> <?= $pending === 1 ? 'tile' : 'tiles' ?> checked out</small>
                        <?php } ?>
                    </div>
                </div>
                <details class="quilt-details">
                    <summary>Quilt rules and details</summary>
                    <?php quiltRuleTable($quilt, 'quilt-rules-' . $id); ?>
                    <p>Each tile is <?= (int)$quilt['tile_width'] ?> &times; <?= (int)$quilt['tile_height'] ?> pixels.
                        Artists have spent <?= round($stats['seconds'] / 3600, 2) ?> hours on this quilt.</p>
                    <p>Started <?= niceDate($quilt['posted_on'], 'F j, Y') ?> &middot; Last updated <?= niceDate($quilt['modified_on'], 'F j, Y') ?></p>
                </details>
            </article>
        <?php } ?>
    </div>
    <?= $galleryPages ?>
</div>
