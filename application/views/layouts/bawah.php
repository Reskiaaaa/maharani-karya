<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
		<footer class="footer pt-3">
			<div class="text-center text-sm text-muted">&copy; <?= date('Y') ?> Maharani Karya. Sistem Informasi Persediaan Kayu.</div>
		</footer>
	</div>
</main>

<script>
window.APP_FLASH = <?= json_encode(array(
	'sukses' => $this->session->flashdata('sukses'),
	'galat'  => $this->session->flashdata('galat'),
), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/argon/js/argon-dashboard.min.js') ?>"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<?php foreach (isset($skrip) ? $skrip : array() as $berkas): ?>
<script src="<?= base_url($berkas) ?>"></script>
<?php endforeach; ?>
</body>
</html>
