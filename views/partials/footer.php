<?php
/* footer.php - closes the layout of header.php. A view can set
   $page_scripts = ["schedule.js"] to load its own script after app.js. */
?>
            <footer class="content__footer">
                <p>&copy; <?php echo date("Y"); ?> HeartCare Clinic. All rights reserved.</p>
            </footer>
        </main>
    </div>
</div>
<script src="js/app.js"></script>
<?php
foreach ($page_scripts ?? [] as $script) {
    echo '<script src="js/' . esc($script) . '"></script>' . "\n";
}
?>
</body>
</html>
