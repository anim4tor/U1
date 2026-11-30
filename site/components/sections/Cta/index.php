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
		<div class="relative grid__4 gap__2 mobile:grid__1 inner-x__4 inner-y__5 mobile:inner-x__1 mobile:inner-y__3">
			
			<div class="cta__image-col vh__6 -wrap-y__3 -wrap-b__5 grid place__stretch-stretch relative blend__lighten">
				<?= snippet('molecules/Header', ['header' => $ctaData, 'type' => ['image']]) ?>
			</div>
			<div class="cta__content-col grid place__end-start gap__1 span__2">
				<?= snippet('molecules/Header', ['header' => $ctaData, 'type' => ['label']]) ?>

				<?= snippet('molecules/Header', ['header' => $ctaData, 'type' => ['heading']]) ?>
				<?= snippet('molecules/Header', ['header' => $ctaData, 'type' => ['text']]) ?>
			</div>
			<div class="cta__action-col grid place__end-end mobile:place__start-start">
				<?= snippet('molecules/Header', ['header' => $ctaData, 'type' => ['button']]) ?>
			</div>
		</div>
	</div>

	<script type="text/javascript">
	let targetX = 1, targetY = 1;
	let currentX = 1, currentY = 1;
	const ease = 0.05; // Lower is slower/smoother, higher is snappier

	const element = document.querySelector('.cta');

	// Update targets on mouse move
	element.addEventListener('mousemove', (e) => {
	  const rect = element.getBoundingClientRect();
	  targetX = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
	  targetY = Math.max(0, Math.min(1, (e.clientY - rect.top) / rect.height));
	});

	// Animation loop for smooth movement
	function animate() {
	  // Lerp formula: current + (target - current) * easing
	  currentX += (targetX - currentX) * ease;
	  currentY += (targetY - currentY) * ease;
	  
	  element.style.setProperty('--x', currentX);
	  element.style.setProperty('--y', currentY);
	  
	  requestAnimationFrame(animate);
	}

	animate();
	</script>
</section>
<?php endif ?>
