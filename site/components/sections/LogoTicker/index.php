<?php
/**
 * Sdílená sekce: LogoTicker (Pro koho pracujeme / Napsali o nás)
 * Plně řiditelná z Kirby Panelu: nadpis, téma (dark/invert/light), rychlost, Play/Pause, per-logo filterMode.
 *
 * Parametry:
 * - $heading   (string)
 * - $logos     (array of ['src' => url, 'name' => string, 'filterMode' => 'auto'|'grayscale'|'original'])
 * - $theme     (string: 'dark' | 'invert' | 'light')
 * - $speed     (int: sekundy na cyklus, výchozí 44)
 * - $showPause (bool: výchozí true)
 * - $id        (string: unikátní ID pro aria-labelledby)
 */
$heading   = $heading ?? 'Pro koho pracujeme';
$logos     = $logos ?? [];
$theme     = in_array(($theme ?? 'dark'), ['dark', 'invert', 'light'], true) ? $theme : 'dark';
$speed     = max(15, min(120, (int)($speed ?? 44)));
$showPause = isset($showPause) ? (bool)$showPause : true;
$headingId = $id ?? ('logo-ticker-' . substr(md5($heading . $theme), 0, 8));

if (empty($logos)) return;
?>
<section
	class="logo-ticker-band radius relative z__2"
	theme="<?= esc($theme) ?>"
	aria-labelledby="<?= esc($headingId) ?>"
	style="--ticker-duration: <?= $speed ?>s;"
	data-logo-ticker
>
	<div class="logo-ticker-band__grid inner-x__4 tablet:inner-x__2 mobile:inner-x__1">
		<div class="logo-ticker-band__head">
			<span class="label font__size__label logo-ticker-band__label" id="<?= esc($headingId) ?>"><?= esc($heading) ?></span>
			<?php if ($showPause): ?>
				<button
					type="button"
					class="logo-ticker-band__toggle"
					aria-label="Pozastavit posun log (<?= esc($heading) ?>)"
					aria-pressed="false"
					data-ticker-toggle
				><span aria-hidden="true">Ⅱ</span></button>
			<?php endif ?>
		</div>

		<div class="logo-ticker-band__viewport">
			<div class="logo-ticker-band__track">
				<div class="logo-ticker-band__group">
					<?php foreach ($logos as $logo): ?>
						<?php $fMode = $logo['filterMode'] ?? 'auto'; ?>
						<figure class="logo-ticker-band__item" title="<?= esc($logo['name']) ?>">
							<img
								src="<?= esc($logo['src']) ?>"
								alt="<?= esc($logo['name']) ?>"
								loading="lazy"
								decoding="async"
								data-filter="<?= esc($fMode) ?>"
							>
						</figure>
					<?php endforeach ?>
				</div>
				<div class="logo-ticker-band__group" aria-hidden="true">
					<?php foreach ($logos as $logo): ?>
						<?php $fMode = $logo['filterMode'] ?? 'auto'; ?>
						<figure class="logo-ticker-band__item">
							<img
								src="<?= esc($logo['src']) ?>"
								alt=""
								loading="lazy"
								decoding="async"
								data-filter="<?= esc($fMode) ?>"
							>
						</figure>
					<?php endforeach ?>
				</div>
			</div>
		</div>
	</div>
</section>
<?php if (empty($GLOBALS['u1LogoTickerScriptInjected'])): $GLOBALS['u1LogoTickerScriptInjected'] = true; ?>
<script>
(function () {
	if (window.__u1LogoTickerInit) return;
	window.__u1LogoTickerInit = true;
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-ticker-toggle]');
		if (!btn) return;
		var paused = btn.getAttribute('aria-pressed') === 'true';
		var next = !paused;
		btn.setAttribute('aria-pressed', String(next));
		var section = btn.closest('[data-logo-ticker]');
		if (section) section.classList.toggle('is-paused', next);
		var glyph = btn.querySelector('span');
		if (glyph) glyph.textContent = next ? '▶' : 'Ⅱ';
	});
})();
</script>
<?php endif ?>

