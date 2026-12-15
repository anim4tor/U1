<?php
$recognitionHeading = $page->recognitionHeading()->or('Napsali o nás');
$uploadedLogos = $page->recognitionLogos()->isNotEmpty() ? $page->recognitionLogos()->toFiles() : null;
?>
<section class="clients-section recognition radius" theme="light" >
	<div class="flex align__center inner-x__4 gap__3 inner-y__2 mobile:grid__1 mobile:gap__1">
		<div class="no__wrap">
			<span class="label font__size__label op__6"><?= esc($recognitionHeading) ?></span>
		</div>
		<div class="logo-ticker-container">
			<div class="logo-ticker-track">
				<div class="logo-ticker-group flex gap__2 inner-x__2 inner-y__1 align__center">
					<?php if ($uploadedLogos && $uploadedLogos->isNotEmpty()): ?>
						<?php foreach ($uploadedLogos as $l): ?>
							<figure class="client-logo flex align__center justify__center" title="<?= esc($l->alt()->or($l->name())) ?>">
								<?= $l->extension() === 'svg' ? svg($l) : '<img src="' . $l->url() . '" alt="' . esc($l->alt()->or($l->name())) . '" loading="lazy">' ?>
							</figure>
						<?php endforeach ?>
					<?php else: ?>
						<figure class="client-logo flex align__center justify__center"><?= asset('public/assets/images/logo_featured_1.png') ?></figure>
						<figure class="client-logo flex align__center justify__center"><?= asset('public/assets/images/logo_featured_2.png') ?></figure>
						<figure class="client-logo flex align__center justify__center"><?= asset('public/assets/images/logo_featured_3.png') ?></figure>
						<figure class="client-logo flex align__center justify__center"><?= asset('public/assets/images/logo_featured_4.png') ?></figure>
						<figure class="client-logo flex align__center justify__center"><?= asset('public/assets/images/logo_featured_5.png') ?></figure>
					<?php endif ?>
				</div>
				<div class="logo-ticker-group flex gap__2 inner-x__2 inner-y__1 align__center" aria-hidden="true">
					<?php if ($uploadedLogos && $uploadedLogos->isNotEmpty()): ?>
						<?php foreach ($uploadedLogos as $l): ?>
							<figure class="client-logo flex align__center justify__center">
								<?= $l->extension() === 'svg' ? svg($l) : '<img src="' . $l->url() . '" alt="" loading="lazy">' ?>
							</figure>
						<?php endforeach ?>
					<?php else: ?>
						<figure class="client-logo flex align__center justify__center"><?= asset('public/assets/images/logo_featured_1.png') ?></figure>
						<figure class="client-logo flex align__center justify__center"><?= asset('public/assets/images/logo_featured_2.png') ?></figure>
						<figure class="client-logo flex align__center justify__center"><?= asset('public/assets/images/logo_featured_3.png') ?></figure>
						<figure class="client-logo flex align__center justify__center"><?= asset('public/assets/images/logo_featured_4.png') ?></figure>
						<figure class="client-logo flex align__center justify__center"><?= asset('public/assets/images/logo_featured_5.png') ?></figure>
					<?php endif ?>
				</div>
			</div>
		</div>
	</div>
</section>
