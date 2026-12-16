<?php
/**
 * Šablona: Detail Služby / Solution (podle v65 sluzba-*.html s použitím design systému U1)
 */
$cover = $page->cover()->toFile() 
    ?? site()->images()->filterBy('name', '*=', 'solution')->first() 
    ?? site()->images()->first();

$category = $page->category()->isNotEmpty() ? $page->category()->value() : 'Služba';
$perex = $page->intro()->isNotEmpty() ? $page->intro()->inline() : ($page->excerpt()->isNotEmpty() ? $page->excerpt()->inline() : null);

// Specifikace
$workModel = $page->workModel()->isNotEmpty() ? $page->workModel()->value() : ($page->content()->has('model') && $page->content()->get('model')->isNotEmpty() ? $page->content()->get('model')->value() : 'Design & Build (jedna smlouva)');
$location = $page->location()->or('Celá ČR a Slovensko');

// Co služba zahrnuje & Doplňkové služby
$includes   = $page->includes()->toStructure();
$extras     = $page->extras()->toStructure();
$storySteps = $page->storySteps()->toStructure();
$teamRoles  = $page->teamRoles()->toStructure();

// Režim levého sticky panelu (auto | scope | specs | none)
$rawSidebarMode = $page->sidebarMode()->isNotEmpty() ? $page->sidebarMode()->value() : 'auto';
if (in_array($rawSidebarMode, ['scope', 'specs', 'none'], true)) {
    $sidebarMode = $rawSidebarMode;
} elseif ($category === 'Obory a prostory') {
    $sidebarMode = 'none';
} elseif ($includes->isNotEmpty() && $storySteps->isNotEmpty()) {
    $sidebarMode = 'scope';
} else {
    $sidebarMode = 'specs';
}

// Helper pro převod relativní cesty i plné URL na odkaz
$resolveLinkUrl = function ($rawUrl) {
    $u = trim((string)$rawUrl);
    if ($u === '') {
        return null;
    }
    if (preg_match('#^(https?:|mailto:|tel:|/)#i', $u)) {
        return $u;
    }
    return url($u);
};

// Související realizace
$relatedProjects = $page->relatedprojects()->toPages();
if ($relatedProjects->isEmpty()) {
    $mySlug  = $page->slug();
    $myId    = $page->id();
    $myTitle = $page->title()->value();
    $relatedProjects = site()->index()->filterBy('intendedTemplate', 'project')->filter(function($p) use ($mySlug, $myId, $myTitle) {
        $vals = $p->solutions()->split();
        return in_array($mySlug, $vals, true) || in_array($myId, $vals, true) || in_array($myTitle, $vals, true);
    })->limit(3);
}
if ($relatedProjects->isEmpty()) {
    $projectsPage = site()->find('projects');
    $relatedProjects = $projectsPage ? $projectsPage->children()->listed()->limit(3) : pages();
}

// Další služby pro boční panel
$otherSolutions = $page->siblings()->listed()->not($page)->limit(4);

// Časté otázky (FAQ)
$faqs = $page->faq()->toStructure();
if ($faqs->isEmpty()) {
    $faqs = [
        [
            'question' => 'Co znamená kancelář na klíč (Design & Build)?',
            'answer'   => 'Design & Build znamená, že od prvního architektonického konceptu přes stavební úpravy až po dodávku a montáž atypického i typového nábytku jednáte s jedním partnerem. Přebíráme plnou garanci za termín, rozpočet i finální kvalitu provedení.'
        ],
        [
            'question' => 'Jak probíhá cenová nabídka a kontrola rozpočtu?',
            'answer'   => 'Už v úvodní studii pracujeme s reálným nákladovým rámcem. Rozpočet průběžně aktualizujeme podle vybraných materiálů a technologií, takže před zahájením stavby přesně víte, kolik bude realizace stát.'
        ],
        [
            'question' => 'Kde všude projekty realizujete?',
            'answer'   => 'Působíme po celé České republice a na Slovensku. Naše realizační týmy a zázemí máme v Brně, Praze i Bratislavě.'
        ]
    ];
}

// Fotogalerie
$gallery = $page->gallery()->toFiles();

// Fotografie pro příběh / postup zakázky (2–4 fotky)
$storyImages = [];
if ($gallery->isNotEmpty()) {
    foreach ($gallery as $f) {
        $storyImages[] = $f;
    }
}
if (count($storyImages) < 4) {
    $directProject = site()->find('projects/direct-pojistovna');
    if ($directProject && $directProject->images()->isNotEmpty()) {
        foreach ($directProject->images() as $f) {
            $storyImages[] = $f;
            if (count($storyImages) >= 6) break;
        }
    }
}
if (count($storyImages) < 4 && $relatedProjects->isNotEmpty()) {
    foreach ($relatedProjects as $p) {
        foreach ($p->images() as $f) {
            $storyImages[] = $f;
            if (count($storyImages) >= 6) break;
        }
    }
}
if (count($storyImages) < 4) {
    foreach (site()->index()->filterBy('intendedTemplate', 'project') as $p) {
        foreach ($p->images() as $f) {
            $storyImages[] = $f;
            if (count($storyImages) >= 6) break 2;
        }
    }
}
?>

<!-- Hero sekce služby -->
<?= snippet('sections/Hero/index', [
	'bottomRadius'   => false,
	'gradientBottom' => true
]) ?>


<!-- Hlavní sekce: O službě & Levý sticky panel (U1 Design System) -->
<section class="about solution-intro radius-t__0" aria-label="O službě">
	<div class="bg absolute inset__stretch radius-b radius-t__0" theme="dark"></div>
	<div data-scroll class="<?= $sidebarMode === 'none' ? 'grid__1' : 'grid__8 place__start-stretch gap__3 tablet:grid__1 mobile:grid__1' ?> inner-x__4 inner-y__5 tablet:inner-x__2 tablet:inner-y__4 mobile:inner-x__1 mobile:inner-y__3 color__invert relative">

		<?php if ($sidebarMode === 'scope'): ?>
			<!-- Levý sticky panel: Co je součástí služby + Doplňkové služby + Poptat službu -->
			<aside class="span__3 sticky top__3 tablet:static tablet:span__1 mobile:static mobile:span__1 solution-sidebar solution-sidebar--scope grid gap__2 align__start" aria-label="<?= esc($page->includesHeadline()->or('Co je součástí služby')) ?>">
				<?php if ($includes->isNotEmpty()): ?>
					<div class="solution-scope__group grid gap__1">
						<h2 class="font__size__3 font__weight__500"><?= esc($page->includesHeadline()->or('Co je součástí služby')) ?></h2>
						<div class="solution-scope__list">
							<?php foreach ($includes as $item): ?>
								<?php
								$itemLinkUrl   = $resolveLinkUrl($item->linkUrl()->value());
								$itemLinkLabel = trim((string)$item->linkLabel()->value());
								?>
								<details class="solution-scope__item">
									<summary class="solution-scope__summary">
										<span class="solution-scope__title"><?= esc($item->title()) ?></span>
										<span class="solution-scope__icon" aria-hidden="true"><span></span><span></span></span>
									</summary>
									<?php if ($item->text()->isNotEmpty() || ($itemLinkUrl && $itemLinkLabel !== '')): ?>
										<div class="solution-scope__body">
											<?php if ($item->text()->isNotEmpty()): ?>
												<p><?= esc($item->text()) ?></p>
											<?php endif ?>
											<?php if ($itemLinkUrl && $itemLinkLabel !== ''): ?>
												<a href="<?= esc($itemLinkUrl) ?>" class="solution-scope__link link">
													<span><?= esc($itemLinkLabel) ?></span>
													<span class="color__acc" aria-hidden="true">→</span>
												</a>
											<?php endif ?>
										</div>
									<?php endif ?>
								</details>
							<?php endforeach ?>
						</div>
					</div>
				<?php endif ?>

				<?php if ($extras->isNotEmpty()): ?>
					<div class="solution-scope__group solution-scope__extras grid gap__1">
						<h2 class="font__size__3 font__weight__500"><?= esc($page->extrasHeadline()->or('Doplňkové služby')) ?></h2>
						<div class="solution-scope__list">
							<?php foreach ($extras as $extra): ?>
								<?php
								$extraLinkUrl   = $resolveLinkUrl($extra->linkUrl()->value());
								$extraLinkLabel = trim((string)$extra->linkLabel()->value());
								?>
								<details class="solution-scope__item">
									<summary class="solution-scope__summary">
										<span class="solution-scope__title"><?= esc($extra->title()) ?></span>
										<span class="solution-scope__icon" aria-hidden="true"><span></span><span></span></span>
									</summary>
									<?php if ($extra->text()->isNotEmpty() || ($extraLinkUrl && $extraLinkLabel !== '')): ?>
										<div class="solution-scope__body">
											<?php if ($extra->text()->isNotEmpty()): ?>
												<p><?= esc($extra->text()) ?></p>
											<?php endif ?>
											<?php if ($extraLinkUrl && $extraLinkLabel !== ''): ?>
												<a href="<?= esc($extraLinkUrl) ?>" class="solution-scope__link link">
													<span><?= esc($extraLinkLabel) ?></span>
													<span class="color__acc" aria-hidden="true">→</span>
												</a>
											<?php endif ?>
										</div>
									<?php endif ?>
								</details>
							<?php endforeach ?>
						</div>
					</div>
				<?php endif ?>

				<div class="solution-scope__cta inner-t__05">
					<?= snippet('atoms/Button', [
						'label' => 'Poptat službu',
						'icon'  => 'arrow-right',
						'theme' => 'acc',
						'hover' => 'dark',
						'node'  => 'data-contact-toggle="inquiry"'
					]) ?>
				</div>
			</aside>
			<div class="solution-spacer"></div>

		<?php elseif ($sidebarMode === 'specs'): ?>
			<!-- Levý sticky panel: Specifikace služby & Další služby -->
			<aside class="span__3 sticky top__3 tablet:static tablet:span__1 mobile:static mobile:span__1 solution-specs grid gap__2 align__start" data-scroll aria-label="Parametry služby">
				<div class="grid gap__1">
					<div class="grid__2 place__start-start gap__2 border__top inner-y__05 mobile:grid__1 mobile:gap__05">
						<?= snippet('atoms/Label', ['text' => 'Model']) ?>
						<p class="font__size__default"><?= esc($workModel) ?></p>
					</div>

					<div class="grid__2 place__start-start gap__2 border__top inner-y__05 mobile:grid__1 mobile:gap__05">
						<?= snippet('atoms/Label', ['text' => 'Působnost']) ?>
						<p class="font__size__default"><?= esc($location) ?></p>
					</div>

					<?php if ($relatedProjects->first()): ?>
						<div class="grid__2 place__start-start gap__2 border__top inner-y__05 mobile:grid__1 mobile:gap__05">
							<?= snippet('atoms/Label', ['text' => 'Příklad z praxe']) ?>
							<p class="font__size__default">
								<a href="<?= $relatedProjects->first()->url() ?>" class="link font__weight__600">
									<?= esc($relatedProjects->first()->title()) ?>
								</a>
							</p>
						</div>
					<?php endif ?>
				</div>

				<div class="inner-t__1">
					<?= snippet('atoms/Button', [
						'label' => 'Poptat službu',
						'icon'  => 'arrow-right',
						'theme' => 'acc',
						'hover' => 'dark',
						'node'  => 'data-contact-toggle="inquiry"'
					]) ?>
				</div>

				<!-- Další služby -->
				<?php if ($otherSolutions->isNotEmpty()): ?>
					<div class="grid gap__1 inner-t__2">
						<?= snippet('atoms/Label', ['text' => 'Další služby']) ?>
						<div class="grid gap__0">
							<?php foreach ($otherSolutions as $sol): ?>
								<a href="<?= $sol->url() ?>" class="flex justify__space-between align__center inner-y__075 border__bottom link">
									<span class="font__size__default"><?= esc($sol->title()) ?></span>
									<span class="color__acc font__size__small">→</span>
								</a>
							<?php endforeach ?>
						</div>
					</div>
				<?php endif ?>
			</aside>
			<div class="solution-spacer"></div>
		<?php endif ?>

		<!-- Hlavní sloupec: Popis, rozsah (jen v režimu specs) a příběh zakázky -->
		<div class="<?= $sidebarMode === 'none' ? 'solution-editorial' : 'span__4 tablet:span__1 mobile:span__1' ?> flex flex__dir__col gap__3">
			<div class="grid gap__3">
				
				<div class="grid gap__1 place__start-start">
					<?php if ($perex): ?>
						<div data-reveal-text="lines" class="font__size__3 font__weight__500">
							<?= $perex ?>
						</div>
					<?php endif ?>
					<?php if ($page->details()->isNotEmpty()): ?>
						<div class="font__size__default op__8 leading__relaxed grid gap__1">
							<?= $page->details() ?>
						</div>
					<?php endif ?>
				</div>

				<!-- Co služba zahrnuje (v hlavním sloupci pouze když není v levém panelu) -->
				<?php if ($sidebarMode !== 'scope' && $includes->isNotEmpty()): ?>
					<div class="solution-includes grid gap__1">
						<h3 class="larger"><?= esc($page->includesHeadline()->or('Co služba zahrnuje')) ?></h3>
						<ul class="grid gap__1 list-unstyled">
							<?php foreach ($includes as $item): ?>
								<li class="flex gap__1 align__start relative">
									<span class="color__acc font__size__small shrink__0">✓</span>
									<div>
										<?php if ($item->title()->isNotEmpty()): ?>
											<strong class="font__weight__600"><?= esc($item->title()) ?></strong><?php if ($item->text()->isNotEmpty()): ?>: <?php endif ?>
										<?php endif ?>
										<?php if ($item->text()->isNotEmpty()): ?>
											<span class="op__8"><?= esc($item->text()) ?></span>
										<?php endif ?>
									</div>
								</li>
							<?php endforeach ?>
						</ul>
					</div>
				<?php endif ?>

				<!-- Příběh / postup zakázky z Kirby Panelu -->
				<?php if ($storySteps->isNotEmpty()): ?>
					<div class="solution-story grid gap__3" data-scroll>
						<?php if ($page->storyHeading()->isNotEmpty() || $page->storyIntro()->isNotEmpty()): ?>
							<div class="grid gap__1 place__start-start">
								<?php if ($page->storyHeading()->isNotEmpty()): ?>
									<h2><?= esc($page->storyHeading()) ?></h2>
								<?php endif ?>
								<?php if ($page->storyIntro()->isNotEmpty()): ?>
									<div class="font__size__default op__8 leading__relaxed grid gap__1">
										<?= $page->storyIntro() ?>
									</div>
								<?php endif ?>
							</div>
						<?php endif ?>

						<?php foreach ($storySteps as $stepIdx => $step): ?>
							<?php 
							$stepImg = $step->image()->toFile();
							$anchorAttr = $step->anchor()->isNotEmpty() ? ' id="' . esc($step->anchor()->value()) . '"' : '';
							?>
							<article class="solution-step grid gap__1 border__top inner-t__2"<?= $anchorAttr ?> data-scroll>
								<div class="flex gap__1 align__baseline">
									<h3 class=""><?= esc($step->title()) ?></h3>
								</div>
								<?php if ($step->text()->isNotEmpty()): ?>
									<div class="grid gap__1 op__8 font__size__default leading__relaxed">
										<?= $step->text() ?>
									</div>
								<?php endif ?>
								<?php if ($stepImg): ?>
									<figure class="solution-step__figure grid gap__05 inner-t__05">
										<div class="solution-step__media img__radius relative no__overflow" data-reveal-image>
											<?= snippet('atoms/Image', [
												'img' => $stepImg,
												'css' => 'solution-step__img img__radius'
											]) ?>
										</div>
										<?php if ($step->caption()->isNotEmpty()): ?>
											<figcaption class="font__size__small op__5"><?= esc($step->caption()) ?></figcaption>
										<?php endif ?>
									</figure>
								<?php endif ?>
							</article>
						<?php endforeach ?>

						<?php if ($teamRoles->isNotEmpty()): ?>
							<div class="solution-team grid gap__1 border__top inner-t__2" data-scroll>
								<h3 class="larger"><?= esc($page->teamHeading()->or('Kdo se stará o váš projekt')) ?></h3>
								<dl class="grid gap__1">
									<?php foreach ($teamRoles as $tRole): ?>
										<div class="border__top inner-t__1 grid gap__05">
											<dt class="font__weight__600 font__size__default"><?= esc($tRole->role()) ?></dt>
											<dd class="op__8 font__size__default leading__relaxed"><?= esc($tRole->text()) ?></dd>
										</div>
									<?php endforeach ?>
								</dl>
							</div>
						<?php endif ?>
					</div>
				<?php endif ?>
			</div>
		</div>

	</div>
</section>

<!-- Fotogalerie (pokud je vyplněna) -->
<?php if ($gallery->isNotEmpty()) : ?>
<section class="gallery radius" theme="dark" aria-label="Fotogalerie realizací">
	<div class="grid__2 gap__2 inner-x__4 inner-y__4 tablet:inner-x__2 mobile:grid__1 mobile:inner-x__1 mobile:inner-y__2">
		<?php foreach ($gallery as $image) : ?>
			<?php if ($image->orientation() === "landscape") : ?>
				<div class="grid span__2 mobile:span__1 inner__0" data-scroll>
					<?= snippet('atoms/Image', ['img' => $image, 'parallax' => 2, 'css' => 'aspect__16/9 img__radius']) ?>
				</div>
			<?php else : ?>
				<div class="grid inner__0" data-scroll>
					<?= snippet('atoms/Image', ['img' => $image, 'parallax' => 2, 'css' => 'aspect__4/3 img__radius']) ?>
				</div>
			<?php endif; ?>
		<?php endforeach ?>
	</div>
</section>
<?php endif; ?>

<!-- Realizace s touto službou -->
<?php if ($relatedProjects->isNotEmpty()): ?>
	<?= snippet('sections/Projects/related', [
		'projects' => $relatedProjects,
		'title'    => 'Realizace s touto službou',
		'theme'    => 'invert'
	]) ?>
<?php endif ?>

<!-- Časté dotazy ke službě -->
<?php if (!empty($faqs)): ?>
<section class="faq radius" theme="dark" data-scroll aria-labelledby="solution-faq-heading">
	<div class="grid__4 gap__2 inner-x__4 inner-y__5 tablet:grid__1 tablet:inner-x__2 tablet:inner-y__4 mobile:grid__1 mobile:inner-x__1 mobile:inner-y__3">
		<div class="span__2 tablet:span__1 mobile:span__1 grid gap__1 place__start-start">
			<h2 id="solution-faq-heading" class="font__size__2"><?= esc($page->faqHeadline()->or('Časté dotazy ke službě')) ?></h2>
		</div>
		<div class="span__2 tablet:span__1 mobile:span__1 grid gap__1">
			<ol class="faq__list grid" data-scroll data-collapsibles="true">
				<?php foreach ($faqs as $item) : ?>
					<?php 
					$itemObj = is_array($item) ? new \Kirby\Cms\StructureObject(['content' => $item]) : $item;
					?>
					<?= snippet('molecules/Collapsible', ['item' => $itemObj, 'list' => $faqs]) ?>
				<?php endforeach ?>
				<div class="border__top"></div>
			</ol>
		</div>
	</div>
</section>
<?php endif ?>

<!-- Články k tématu -->
<?= snippet('sections/Feed/related') ?>

<!-- Výzva / CTA -->
<?= snippet('sections/Cta') ?>
