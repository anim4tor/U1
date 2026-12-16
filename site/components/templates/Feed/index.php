<?php
$cover = ((isset($page) && $page->cover()->isNotEmpty()) ? $page->cover()->toFile() : null)
    ?? $page->image('feed_hero.webp')
    ?? site()->images()->filterBy('name', '*=', 'studio')->first()
    ?? site()->images()->first();
$mediaItems = $page->mediaItems()->isNotEmpty() ? $page->mediaItems()->toStructure() : null;
$mediaCount = $mediaItems ? $mediaItems->count() : 0;
?>
<div class="feed-page" data-tabs="default" theme="invert">
	<?= snippet('sections/Hero/list', [
		'theme' => 'dark',
		'cover' => $cover,
		'tabs'  => [
			['id' => 'blog',    'label' => 'Články', 'count' => collection('Blog')->count()],
			['id' => 'socials', 'label' => 'Sítě',   'count' => collection('Socials')->count()],
			['id' => 'media',   'label' => 'Média',  'count' => $mediaCount],
		]
	]) ?>

	<div data-pane-container class="grid__stack place__start-start relative z__1">
		<!-- 1. Blog Tab -->
		<div data-pane="blog" data-tab-reveal class="w__full">
			<ol class="grid__3 tablet:grid__2 mobile:grid__1 gap__2 gap-y__3 mobile:gap-y__2 inner__4 tablet:inner-x__2 mobile:inner-x__1 inner-y__5 tablet:inner-y__4 mobile:inner-y__3">
				<?php foreach (collection('Blog') as $feed) : ?>
					<li class="">
						<?= snippet('molecules/Feed/list', ['item' => $feed, 'type' => 'blog']) ?>
					</li>
				<?php endforeach ?>
			</ol>
		</div>

		<!-- 2. Socials Tab -->
		<div data-pane="socials" data-tab-reveal class="w__full">
			<ol class="grid__3 tablet:grid__2 mobile:grid__1 gap__2 gap-y__3 mobile:gap-y__2 inner__4 tablet:inner-x__2 mobile:inner-x__1 inner-y__5 tablet:inner-y__4 mobile:inner-y__3">
				<?php foreach (collection('Socials') as $post) : ?>
					<li class="">
						<?= snippet('molecules/Feed/list', ['item' => $post, 'type' => 'social']) ?>
					</li>
				<?php endforeach ?>
			</ol>
		</div>

		<!-- 3. Media Tab -->
		<div data-pane="media" data-tab-reveal class="w__full">
			<ol class="grid__3 tablet:grid__2 mobile:grid__1 gap__2 gap-y__3 mobile:gap-y__2 inner__4 tablet:inner-x__2 mobile:inner-x__1 inner-y__5 tablet:inner-y__4 mobile:inner-y__3">
				<?php if ($mediaItems && $mediaItems->isNotEmpty()) : ?>
					<?php foreach ($mediaItems as $mediaItem) : ?>
						<li class="">
							<?= snippet('molecules/Feed/media', ['item' => $mediaItem]) ?>
						</li>
					<?php endforeach ?>
				<?php endif ?>
			</ol>
		</div>
	</div>
</div>

<?= snippet('sections/Cta') ?>
