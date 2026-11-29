<?php if ($shops === []) { ?>
    <p class="restaurant-empty">No stores are listed yet.</p>
<?php } else { ?>
    <div class="restaurant-grid" id="restaurant-grid">
        <?php foreach ($shops as $shop) { ?>
            <article class="restaurant-card">
                <img class="restaurant-image" src="assets/storebanner.png" alt="" />
                <div class="restaurant-info">
                    <h3><?php echo htmlspecialchars($shop['StoreName']); ?></h3>
                    <a class="view-menu" href="menu.php?link=<?php echo rawurlencode($shop['PageID']); ?>">
                        View menu &rarr;
                    </a>
                </div>
            </article>
        <?php } ?>
    </div>
<?php } ?>
