<?php
$recognitionHeading = $page->recognitionHeading()->or('Napsali o nás');
$uploadedLogos = $page->recognitionLogos()->isNotEmpty() ? $page->recognitionLogos()->toFiles() : null;
?>
<section class="recognition radius" theme="light" >
	<div class="flex align__center inner-x__4 gap__2">
		<div class="no__wrap">
			<div class="upper op__6"><?= esc($recognitionHeading) ?></div>
		</div>
		<div class="logo-ticker-container">
			<div class="logo-ticker-track">
				<div class="logo-ticker-group flex gap__1 inner-x__1 inner-y__1">
					<?php if ($uploadedLogos && $uploadedLogos->isNotEmpty()): ?>
						<?php foreach ($uploadedLogos as $l): ?>
							<figure class="grid place__center-center inner-y__1 op__3">
								<?= $l->extension() === 'svg' ? svg($l) : '<img src="' . $l->url() . '" alt="' . esc($l->alt()->or($l->name())) . '" loading="lazy">' ?>
							</figure>
						<?php endforeach ?>
					<?php else: ?>
						<figure class="grid place__center-center inner-y__1 op__3"><?= asset('public/assets/images/logo_featured_1.png') ?></figure>
						<figure class="grid place__center-center inner-y__1 op__3"><?= asset('public/assets/images/logo_featured_2.png') ?></figure>
						<figure class="grid place__center-center inner-y__1 op__3"><?= asset('public/assets/images/logo_featured_3.png') ?></figure>
						<figure class="grid place__center-center inner-y__1 op__3"><?= asset('public/assets/images/logo_featured_4.png') ?></figure>
						<figure class="grid place__center-center inner-y__1 op__3"><?= asset('public/assets/images/logo_featured_5.png') ?></figure>
					<?php endif ?>
				</div>
				<div class="logo-ticker-group flex gap__2 inner-x__1 inner-y__1" aria-hidden="true">
					<?php if ($uploadedLogos && $uploadedLogos->isNotEmpty()): ?>
						<?php foreach ($uploadedLogos as $l): ?>
							<figure class="grid place__center-center inner-y__1 op__3">
								<?= $l->extension() === 'svg' ? svg($l) : '<img src="' . $l->url() . '" alt="' . esc($l->alt()->or($l->name())) . '" loading="lazy">' ?>
							</figure>
						<?php endforeach ?>
					<?php else: ?>
						<figure class="grid place__center-center inner-y__1 op__3"><?= asset('public/assets/images/logo_featured_1.png') ?></figure>
						<figure class="grid place__center-center inner-y__1 op__3"><?= asset('public/assets/images/logo_featured_2.png') ?></figure>
						<figure class="grid place__center-center inner-y__1 op__3"><?= asset('public/assets/images/logo_featured_3.png') ?></figure>
						<figure class="grid place__center-center inner-y__1 op__3"><?= asset('public/assets/images/logo_featured_4.png') ?></figure>
						<figure class="grid place__center-center inner-y__1 op__3"><?= asset('public/assets/images/logo_featured_5.png') ?></figure>
					<?php endif ?>
				</div>
			</div>
		</div>
	</div>
</section>
