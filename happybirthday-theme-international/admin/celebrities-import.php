<?php
if (!defined('ABSPATH')) { exit; }
?>
<div class="wrap">
	<h1>Celebrity Import</h1>
	<p>Upload a CSV to bulk import celebrity birthdays. Columns (header row required): <code>name,name_en,profession,birth_date(YYYY-MM-DD),birth_year,death_year,nationality,avatar_url,description,achievements,zodiac_sign,is_featured(0/1)</code></p>

	<?php if (!empty($errors)) : ?>
		<div class="notice notice-error"><p><?php echo implode('<br>', array_map('esc_html', $errors)); ?></p></div>
	<?php endif; ?>
	<?php if (!empty($messages)) : ?>
		<div class="notice notice-success"><p><?php echo implode('<br>', array_map('esc_html', $messages)); ?></p></div>
	<?php endif; ?>

	<form method="post" enctype="multipart/form-data">
		<?php wp_nonce_field('happybirthday_import_celebrities', 'nonce'); ?>
		<input type="hidden" name="action" value="import_celebrities" />
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="csv_file">CSV File</label></th>
				<td><input type="file" id="csv_file" name="csv_file" accept=".csv" required /></td>
			</tr>
		</table>
		<?php submit_button('Import'); ?>
	</form>

	<h2>Alternative: Fetch from Wikidata now</h2>
	<p>Click to fetch today's celebrities from Wikidata and insert (deduplicated).</p>
	<p>
		<button class="button button-primary" id="hb-import-wikidata">Run Wikidata Import</button>
		<span id="hb-import-result" style="margin-left:10px;"></span>
	</p>

	<script>
	(function(){
		document.getElementById('hb-import-wikidata').addEventListener('click', function(){
			this.disabled = true;
			document.getElementById('hb-import-result').textContent = 'Running...';
			var data = new FormData();
			data.append('action', 'import_today_celebrities');
			data.append('nonce', '<?php echo esc_js( wp_create_nonce("happybirthday_nonce") ); ?>');
			fetch(ajaxurl, { method: 'POST', credentials: 'same-origin', body: data })
			.then(r => r.json())
			.then(res => {
				if (res.success) {
					document.getElementById('hb-import-result').textContent = 'Inserted ' + (res.data.inserted||0) + ' / ' + (res.data.total||0);
				} else {
					document.getElementById('hb-import-result').textContent = 'Failed: ' + (res.data && res.data.error ? res.data.error : 'Unknown error');
				}
				this.disabled = false;
			}).catch(e => {
				document.getElementById('hb-import-result').textContent = 'Error: ' + e;
				this.disabled = false;
			});
		});
	})();
	</script>
</div>


