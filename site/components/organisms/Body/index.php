<body page="<?= $page ?>" theme="light" >
    
    <?= $site->seobodyscripts() ?>

    <!-- The loader -->
    <?php snippet('organisms/Loader') ?>

    <!-- The aside --> 
    <?php snippet('organisms/Aside'); ?>

    <!-- The contact widget --> 
    <?= snippet('organisms/Contact') ?>
    
    <!-- The theme widget --> 
    <?php snippet('atoms/Theme'); ?>

    <!-- Local visual review widget (dev-only) -->
    <?php snippet('atoms/Review'); ?>
    
    <!-- Scroll container -->
    <main id="top" data-scroll-content>

      <!-- The header --> 
      <?php snippet('organisms/Header'); ?>

      <?php if ($main = $slots->main()): ?>
        <!-- The main --> 
        <?= $main ?>
      <?php endif ?>
      
      <!-- The footer --> 
      <?php snippet('organisms/Footer'); ?>

    </main>

    
</body>

