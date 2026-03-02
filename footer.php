</main>

<!-- МОДАЛЬНОЕ ОКНО -->
<div class="modal-overlay" id="modalOverlay">
    <div class="modal">
        <button class="modal-close" onclick="closeModal()">×</button>
        <div id="modalBody"></div>
    </div>
</div>

<footer class="footer">
    &copy; <?php echo $CONFIG['year']; ?> <?php echo htmlspecialchars($CONFIG['site_name']); ?>
</footer>

<script>
    window.APP_CONFIG = {
        fieldAlerts: <?php echo json_encode($CONFIG['field_alerts'], JSON_UNESCAPED_UNICODE); ?>,
        requireAgreement: <?php echo $CONFIG['require_agreement'] ? 'true' : 'false'; ?>,
        statuses: <?php echo json_encode($CONFIG['statuses'], JSON_UNESCAPED_UNICODE); ?>,
        rejectStatuses: <?php echo json_encode($CONFIG['reject_statuses'], JSON_UNESCAPED_UNICODE); ?>
    };
</script>
<script src="script.js"></script>
</body>
</html>
