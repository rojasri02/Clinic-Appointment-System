<?php
/**
 * Reusable Footer & Closing Scripts Include
 * Set $showShellFooter = false on standalone pages like index.php (Login).
 */
$showShellFooter = $showShellFooter ?? true;
$pageModals = $pageModals ?? '';
?>
<?php if ($showShellFooter): ?>
        </main>

        <footer class="app-footer">
          <span>&copy; <?php echo date('Y'); ?> ROJA – Clinic Appointment System.</span>
          <span>PHP Session Storage · No Database Connected</span>
        </footer>
      </div>
    </div>
<?php endif; ?>
<?php echo $pageModals; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
  </body>
</html>
