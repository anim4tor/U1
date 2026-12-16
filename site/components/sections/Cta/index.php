<?php 
$type = in_array($page->intendedTemplate()->name(), ['career', 'job']) ? 'career' : 'contact';
$ctaData = $page->resolvedCta($type);
?>
<?php if ($ctaData && $ctaData->isNotEmpty()) : ?>
<?php $GLOBALS['hasCtaSection'] = true; ?>
<section class="cta radius radius-b__0" theme="dark" data-scroll>
	<div class="" data-contact-toggle="inquiry">
		<div class="bg radius radius-b__0 absolute inset__stretch" >
			<!-- <?= asset('public/assets/images/cta_bg.png') ?> -->
		</div>
		<div class="relative grid__4 gap__2 tablet:grid__1 mobile:grid__1 inner-x__4 inner-y__5 tablet:inner-x__2 tablet:inner-y__4 mobile:inner-x__1 mobile:inner-y__3">
			
			<div class="cta__image-col vh__6 -wrap-y__3 -wrap-b__5 grid place__stretch-stretch relative blend__lighten">
				<?= snippet('molecules/Header', ['header' => $ctaData, 'type' => ['image']]) ?>
			</div>
			<div class="cta__content-col grid place__end-start gap__1 span__2 tablet:span__1 mobile:span__1">
				<?= snippet('molecules/Header', ['header' => $ctaData, 'type' => ['label']]) ?>

				<?= snippet('molecules/Header', ['header' => $ctaData, 'type' => ['heading']]) ?>
				<?= snippet('molecules/Header', ['header' => $ctaData, 'type' => ['text']]) ?>
			</div>
			<div class="cta__action-col grid place__end-end tablet:place__start-start mobile:place__start-start">
				<?= snippet('molecules/Header', ['header' => $ctaData, 'type' => ['button']]) ?>
			</div>
		</div>
	</div>

	<script type="text/javascript">
	(function() {
		if (!window.matchMedia('(hover: hover)').matches) return;
		var targetX = 1, targetY = 1;
		var currentX = 1, currentY = 1;
		var ease = 0.05;
		var element = document.currentScript ? document.currentScript.closest('.cta') : document.querySelector('.cta');
		if (!element) return;

		element.addEventListener('mousemove', function(e) {
			var rect = element.getBoundingClientRect();
			targetX = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
			targetY = Math.max(0, Math.min(1, (e.clientY - rect.top) / rect.height));
		});

		function animate() {
			currentX += (targetX - currentX) * ease;
			currentY += (targetY - currentY) * ease;
			element.style.setProperty('--x', currentX);
			element.style.setProperty('--y', currentY);
			requestAnimationFrame(animate);
		}
		animate();
	})();
	</script>
</section>
<?php endif ?>
