<section class="events" >

	<div class="grid__3 gap__3 tablet:grid__1 mobile:grid__1 inner__4 tablet:inner-x__2 tablet:inner-y__4 mobile:inner-x__1 mobile:inner-y__3 mobile:gap__2 relative z__1" data-carousel data-per="3" data-per-tablet="2" data-per-mobile="1">
		<div data-scroll class="flex align__start gap__01 span__2 tablet:span__1 mobile:span__1 relative">
			<h2 class="smaller"><?= t('related-articles') ?></h2>
		</div>
		<div class="flex gap__02 justify__end align__end ">
			<button data-carousel-prev class="button upper" theme="ghost" hover="dark" aria-label="Předchozí články"><span class="icon"><?= svg('public/assets/images/ui/ui_arrow-left.svg') ?></span></button>
			<button data-carousel-next class="button upper" theme="ghost" hover="dark" aria-label="Další články"><span class="icon"><?= svg('public/assets/images/ui/ui_arrow-right.svg') ?></span></button>
		</div>
		<div class="span__3 tablet:span__1 mobile:span__1 relative z__1" data-carousel-scroll data-scroll>
			<ol class="flex justify__start align__start no__wrap gap__2 " data-carousel-slides >	
			<?php foreach (collection('Blog') as $item) : ?>
				<li data-slide class="vw__5" >	
					<?= snippet('molecules/Feed/list', ['item' => $item, 'type' => 'blog']) ?>
				</li>
			<?php endforeach ?>
			</ol>
		</div>
		
	</div>
	<div class="bg radius absolute inset__stretch" theme="light"></div>

</section>