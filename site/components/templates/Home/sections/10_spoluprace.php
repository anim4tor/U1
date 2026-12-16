<?php
$title = $page->cooperationHeading()->or('Jak s námi můžete spolupracovat');

$defaultItems = [
    [
        'badge' => 'Vše pod jednou smlouvou',
        'title' => 'Kanceláře na klíč',
        'text' => 'Navrhneme, postavíme a vybavíme. Za celý projekt odpovídáme my a vy řešíte všechno s jedním týmem.',
        'url' => url('services'),
        'main' => true
    ],
    [
        'badge' => 'Jen návrh',
        'title' => 'Návrh interiéru kanceláře',
        'text' => 'Naši architekti připraví dispozici, materiály i dokumentaci. Stavět pak můžete s námi, nebo s jinou firmou.',
        'url' => url('services'),
        'main' => false
    ],
    [
        'badge' => 'Podle vašeho architekta',
        'title' => 'Realizace pro architekty',
        'text' => 'Máte návrh od jiného studia? Postavíme ho a vybavíme nábytkem na míru.',
        'url' => url('services'),
        'main' => false
    ]
];

$items = [];
if ($page->cooperationItems()->isNotEmpty()) {
    foreach ($page->cooperationItems()->toStructure() as $rawItem) {
        $rawUrl = trim($rawItem->url()->value());
        if ($targetPage = page($rawUrl)) {
            $targetUrl = $targetPage->url();
        } elseif (str_starts_with($rawUrl, 'http') || str_starts_with($rawUrl, '#') || str_starts_with($rawUrl, 'mailto:')) {
            $targetUrl = $rawUrl;
        } else {
            $targetUrl = url($rawUrl ?: 'services');
        }
        $items[] = [
            'badge' => $rawItem->badge()->value(),
            'title' => $rawItem->title()->value(),
            'text'  => $rawItem->text()->value(),
            'url'   => $targetUrl,
            'main'  => $rawItem->main()->toBool()
        ];
    }
}

if (empty($items)) {
    $items = $defaultItems;
}

$designItems = [];
if ($page->designOptionsItems()->isNotEmpty()) {
    foreach ($page->designOptionsItems()->toStructure() as $dItem) {
        $rawUrl = trim($dItem->url()->value());
        $hash = '';
        if (str_contains($rawUrl, '#')) {
            [$pathPart, $hashPart] = explode('#', $rawUrl, 2);
            $hash = '#' . $hashPart;
        } else {
            $pathPart = $rawUrl;
        }
        $pathPart = trim($pathPart, '/');
        if ($pathPart && ($targetPage = page($pathPart))) {
            $targetUrl = $targetPage->url() . $hash;
        } else {
            $targetUrl = url($pathPart ?: 'services/interior-design') . $hash;
        }
        $designItems[] = [
            'title' => $dItem->title()->value(),
            'text'  => $dItem->text()->value(),
            'url'   => $targetUrl
        ];
    }
}
?>
<section class="cooperation radius" theme="light" aria-labelledby="cooperation-heading" data-scroll>
	<div class="grid place__start-stretch gap__3 inner-x__4 inner-y__5 tablet:inner-x__2 tablet:inner-y__4 mobile:inner-x__1 mobile:inner-y__3">
		<div class="grid gap__1" data-scroll>
			<h2 id="cooperation-heading" data-reveal-text><?= esc($title) ?></h2>
		</div>
		<div class="grid gap__2">
			<div class="grid__3 gap__2 tablet:grid__1 mobile:grid__1" data-scroll>
			<?php foreach ($items as $item): ?>
				<a href="<?= $item['url'] ?>" class="grid place__space-between-stretch gap__1 inner__1.5 img__radius border__subtle" <?= $item['main'] ? 'theme="dark"' : 'theme="invert"' ?>>
					<div class="grid gap__2">
						<?= snippet('atoms/Label', [
							'text' => $item['badge'],
							'css' => $item['main'] ? 'color__acc op__10' : ''
						]) ?>
						<div class="grid gap__05">
							<h3 class=""><?= $item['title'] ?></h3>
							<p class="font__size__default op__7"><?= $item['text'] ?></p>
						</div>
					</div>    
					<div class="flex justify__end align__center inner-t__05">
						<?= snippet('atoms/Button', [
							'label' => false,
							'icon'  => 'arrow-right',
							'css'   => '',
							'theme' => $item['main'] ? 'invert-ghost' : 'ghost',
							'hover' => 'acc',
							'tag'   => 'span',
							'node'  => 'tabindex="-1" aria-hidden="true"'
						]) ?>
					</div>
				</a>
			<?php endforeach ?>
		</div>

		<?php if (!empty($designItems)): ?>
			<details class="cooperation-design img__radius border__subtle inner__1.5" theme="invert" data-scroll>
				<summary class="flex justify__space-between align__center gap__1 cursor__pointer" style="list-style:none;">
					<div class="grid gap__05">
						<?= snippet('atoms/Label', ['text' => $page->designOptionsBadge()->or('Návrh interiéru')]) ?>
						<h3 class=""><?= esc($page->designOptionsTitle()->or('Začneme návrhem')) ?></h3>
						<p class="font__size__default op__7"><?= esc($page->designOptionsText()->or('Vyberte si, co má na návrh navázat.')) ?></p>
					</div>
					<?= snippet('atoms/Button', [
						'label' => false,
						'icon'  => 'arrow-down',
						'css'   => 'shrink__0',
						'theme' => 'ghost',
						'hover' => 'acc',
						'tag'   => 'span',
						'node'  => 'tabindex="-1" aria-hidden="true"'
					]) ?>
				</summary>
				<div class="grid__3 gap__2 inner-t__1.5 tablet:grid__1 mobile:grid__1">
					<?php foreach ($designItems as $dItem): ?>
						<a href="<?= esc($dItem['url']) ?>" class="flex justify__space-between align__end gap__1 border__top inner-t__1">
							<div class="grid gap__05">
								<strong class="font__size__default font__weight__600"><?= esc($dItem['title']) ?></strong>
								<p class="op__7"><?= esc($dItem['text']) ?></p>
							</div>
							<?= snippet('atoms/Button', [
								'label' => false,
								'icon'  => 'arrow-right',
								'css'   => 'shrink__0',
								'theme' => 'ghost',
								'hover' => 'acc',
								'tag'   => 'span',
								'node'  => 'tabindex="-1" aria-hidden="true"'
							]) ?>
						</a>
					<?php endforeach ?>
				</div>
			</details>
		<?php endif ?>
		</div>
	</div>
</section>


