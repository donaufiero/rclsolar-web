<!--Section Our Advantages-->
    <section class="section-md bg-gray text-center text-md-left">
      <div class="container">
        <h2>Our Advantages</h2>
        <hr>
        <div class="row flow-offset-8">
<?php
	// Managed in the admin (Our Advantages).
	foreach(getAdvantages() as $adv){ ?>
          <div class="col-sm-6 col-md-3">
            <div class="media media-mod-6">
              <div class="media-left">
                <span class="<?php echo htmlspecialchars($adv['icon_class']); ?> icon icon-lg bg-primary"></span>
              </div>
              <div class="media-body">
                <h4><?php echo htmlspecialchars($adv['heading']); ?></h4>
                <p><?php echo htmlspecialchars($adv['body']); ?></p>
              </div>
            </div>
          </div>
<?php } ?>
        </div>
      </div>
    </section>
