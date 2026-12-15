<?php
/**
 * Sekce: Pro koho pracujeme (DRY — načítá loga klientů centrálně z O nás → Klienti)
 */
$aboutPage = page('about');
$heading = ($aboutPage && $aboutPage->clientsHeading()->isNotEmpty())
    ? $aboutPage->clientsHeading()->value()
    : 'Pro koho pracujeme';

$logos = [];
if ($aboutPage && $aboutPage->clients()->isNotEmpty()) {
    foreach ($aboutPage->clients()->toStructure() as $client) {
        $logoFile = $client->logo()->toFile() ?? $aboutPage->file($client->logo()->value());
        $rendered = null;

        if ($logoFile) {
            if ($logoFile->extension() === 'svg') {
                $rendered = svg($logoFile);
            } else {
                $rendered = '<img src="' . esc($logoFile->url()) . '" alt="' . esc($client->name()) . '" class="client-logo-img" loading="lazy" />';
            }
        }

        if ($rendered) {
            $logos[] = [
                'html' => $rendered,
                'name' => $client->name()->value()
            ];
        }
    }
}

if (empty($logos)) return;
?>
<section class="clients-section recognition radius relative z__2" theme="light" aria-labelledby="home-clients-heading">
	<div class="flex align__center inner-x__4 gap__3 inner-y__2 mobile:grid__1 mobile:gap__1">
		<div class="no__wrap" data-scroll>
			<span class="label font__size__label op__6" id="home-clients-heading"><?= esc($heading) ?></span>
		</div>
		<div class="logo-ticker-container">
			<div class="logo-ticker-track">
				<div class="logo-ticker-group flex gap__2 inner-x__2 inner-y__1 align__center">
					<?php foreach ($logos as $logo) : ?>
						<figure class="client-logo flex align__center justify__center" title="<?= esc($logo['name']) ?>">
							<?= $logo['html'] ?>
						</figure>
					<?php endforeach ?>
				</div>
				<div class="logo-ticker-group flex gap__2 inner-x__2 inner-y__1 align__center" aria-hidden="true">
					<?php foreach ($logos as $logo) : ?>
						<figure class="client-logo flex align__center justify__center" title="<?= esc($logo['name']) ?>">
							<?= $logo['html'] ?>
						</figure>
					<?php endforeach ?>
				</div>
			</div>
		</div>
	</div>
</section>
