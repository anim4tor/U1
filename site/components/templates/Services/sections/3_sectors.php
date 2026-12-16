<?php
/**
 * Služby — Sekce 2: Neděláme jen kanceláře (6 oborů / typů prostor)
 */
$homePage = page('home');

$heading = $page->sectorsHeading()->isNotEmpty()
    ? $page->sectorsHeading()->value()
    : ($homePage ? $homePage->sectorsHeading()->or('Neděláme jen kanceláře')->value() : 'Neděláme jen kanceláře');

$sourceSectors = $page->sectorsItems()->isNotEmpty()
    ? $page->sectorsItems()
    : ($homePage && $homePage->sectorsItems()->isNotEmpty() ? $homePage->sectorsItems() : null);

$items = [];
if ($sourceSectors) {
    foreach ($sourceSectors->toStructure() as $item) {
        $rawUrl = trim((string)$item->url()->value());
        if ($targetPage = page($rawUrl)) {
            $targetUrl = $targetPage->url();
        } elseif (str_starts_with($rawUrl, 'http') || str_starts_with($rawUrl, '/') || str_starts_with($rawUrl, '#')) {
            $targetUrl = $rawUrl;
        } else {
            $targetUrl = url($rawUrl ?: 'services');
        }
        $img = $item->image()->toFile();
        $items[] = [
            'title' => $item->title()->value(),
            'text'  => $item->text()->value(),
            'url'   => $targetUrl,
            'img'   => $img
        ];
    }
}

if (empty($items)) return;
?>
<section class="sectors-section radius relative z__2" theme="invert" aria-labelledby="services-sectors-heading" data-scroll>
	<div class="grid gap__3 mobile:gap__2 inner-x__4 inner-y__5 tablet:inner-x__2 tablet:inner-y__4 mobile:inner-x__1 mobile:inner-y__3">
		<div class="flex justify__space-between align__end gap__1" data-scroll>
			<h2 id="services-sectors-heading" data-reveal-text><?= esc($heading) ?></h2>
		</div>
		<ol class="grid__3 gap__2 gap-y__3 tablet:grid__2 mobile:grid__1 mobile:gap-y__2" data-scroll>
			<?php foreach ($items as $item): ?>
				<li class="item --sector">
					<a href="<?= esc($item['url']) ?>" class="grid gap__1 relative">
						<?php if ($item['img']): ?>
							<div class="item__figure grid img__radius no__overflow relative">
								<?= snippet('atoms/Image', [
									'img'    => $item['img'],
									'reveal' => true,
									'css'    => 'aspect__4/3',
									'node'   => 'data-reveal-image'
								]) ?>
							</div>
						<?php endif ?>
						<div class="grid gap__05">
							<h3 class="font__size__3"><?= esc($item['title']) ?></h3>
							<?php if (!empty($item['text'])): ?>
								<p class="font__size__default op__7"><?= esc($item['text']) ?></p>
							<?php endif ?>
						</div>
					</a>
				</li>
			<?php endforeach ?>
		</ol>
	</div>
</section>
