<?php
/* pagination.php - page links under a long table. Uses $page_no and $pages
   from paginate(). The filters already in the address are kept. */
if ($pages > 1) {
    $query = $_GET;
    unset($query["edit"], $query["view"]);
    ?>
    <nav class="pagination" aria-label="Pages">
        <span>Page <?php echo $page_no; ?> of <?php echo $pages; ?></span>
        <div class="pagination__pages">
            <?php for ($i = 1; $i <= $pages; $i++) {
                $query["p"] = $i;
                if ($i === $page_no) { ?>
                    <span class="is-current"><?php echo $i; ?></span>
                <?php } else { ?>
                    <a href="?<?php echo esc(http_build_query($query)); ?>"><?php echo $i; ?></a>
                <?php }
            } ?>
        </div>
    </nav>
<?php } ?>
