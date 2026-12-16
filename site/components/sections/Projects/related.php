<?php
// Normalize $projects input (supports Kirby Field, Pages Collection, or Array)
if (isset($projects)) {
    if ($projects instanceof \Kirby\Cms\Field) {
        $projects = $projects->toPages();
    }
} else {
    $projects = isset($page) && $page->relatedProjects()->isNotEmpty() ? $page->relatedProjects()->toPages() : null;
}

$title   = $title  ?? 'Související projekty';
$theme   = $theme  ?? 'dark';
$hasProj = $projects && (is_countable($projects) ? count($projects) > 0 : $projects->isNotEmpty());

$btnTheme = ($theme === 'dark') ? 'invert-ghost' : 'ghost';
$btnHover = ($theme === 'dark') ? 'invert' : 'dark';

// Button handling
if (!isset($button)) {
    $button = isset($page) && $page->projects()->isNotEmpty() 
        ? snippet('molecules/Header', ['header' => $page->projects(), 'type' => ['button']], true) 
        : null;
}
?>

<?php if ($hasProj) : ?>
<section class="projects radius" theme="<?= $theme ?>">
	<div class="grid__3 gap__3 tablet:grid__1 mobile:grid__1 inner__4 tablet:inner-x__2 tablet:inner-y__4 mobile:inner-x__1 mobile:inner-y__3 mobile:gap__2" data-carousel data-per="3" data-per-tablet="2" data-per-mobile="1">
		<div data-scroll class="flex align__start gap__01 span__2 tablet:span__1 mobile:span__1 relative">
			<h2><?= $title ?></h2>
		</div>
		<div class="flex gap__02 justify__end align__end ">
			<button data-carousel-prev class="button upper" theme="<?= $btnTheme ?>" hover="<?= $btnHover ?>" aria-label="Předchozí projekty"><span class="icon"><?= svg('public/assets/images/ui/ui_arrow-left.svg') ?></span></button>
			<button data-carousel-next class="button upper" theme="<?= $btnTheme ?>" hover="<?= $btnHover ?>" aria-label="Další projekty"><span class="icon"><?= svg('public/assets/images/ui/ui_arrow-right.svg') ?></span></button>
		</div>
		<div class="span__3 tablet:span__1 mobile:span__1" data-carousel-scroll>
			<ol class="flex justify__start align__center no__wrap gap__2" data-carousel-slides>	
			<?php foreach ($projects as $project) : ?>
				<li data-slide class="project__wrapper vw__5">	
					<?= snippet('molecules/Project/', compact('project')) ?>
				</li>
			<?php endforeach ?>
			<?php if ($button) : ?>
				<li data-slide class="vw__6 flex justify__end">	
					<div class="span__3 flex justify__center">
						<?= $button ?>
					</div>
				</li>
			<?php endif ?>
			</ol>
		</div>
	</div>
</section>
<?php endif ?>
