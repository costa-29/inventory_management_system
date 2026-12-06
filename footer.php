<?php if (isLoggedIn()): ?>
    </main>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
setTimeout(function() {
    var flash = document.getElementById('flash-message');
    if (flash) {
        flash.style.transition = 'opacity 0.5s';
        flash.style.opacity = '0';
        setTimeout(function() { flash.remove(); }, 500);
    }
}, 5000);
</script>
</body>
</html>