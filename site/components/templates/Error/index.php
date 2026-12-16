<?php
$path = kirby()->path();
if (preg_match('#(?:career|kariera)/positions/([a-zA-Z0-9_-]+)#', $path, $m)) {
    go('career/' . $m[1], 301);
}
if (preg_match('#(?:career|kariera)/positions/?$#', $path)) {
    go('career', 301);
}
?>
<?php if ($page->error()->isNotEmpty()) : ?>
<section class="intro radius" theme="invert" style="--in-delay: 500ms">
	<div data-scroll class="z__1 intro__header place__stretch-stretch grid__4 tablet:grid__1 mobile:grid__1 h__100v tablet:h__auto mobile:h__auto inner__1 tablet:inner-t__6 mobile:inner-t__6 mobile:gap__2 relative">
		<div class="span__4 tablet:span__1 mobile:span__1 grid place__end-stretch border__bottom inner-y__1">
			<?= snippet('molecules/Header', ['header' => $page->error(), 'type' => ['heading']]) ?>
		</div>
		<div class="span__4 tablet:span__1 mobile:span__1 grid__4 tablet:grid__1 mobile:grid__1 place__start-stretch inner-y__1">
			<div class="tablet:none mobile:none"></div>
			<div class="tablet:none mobile:none"></div>
			<div class="grid gap__2">
				<?= snippet('molecules/Header', ['header' => $page->error(), 'type' => ['text']]) ?>
				<?= snippet('molecules/Header', ['header' => $page->error(), 'type' => ['button']]) ?>
			</div>
		</div>
	</div>
</section>
<?php endif ?>