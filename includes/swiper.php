<?php
	// Slides are managed in the admin (Homepage Slides).
	$slides = getSlides();
?>
    <section>
      <!--Swiper-->
      <div data-height="" data-min-height="600px" class="swiper-container swiper-slider">
        <div class="swiper-wrapper">
<?php foreach($slides as $slide){ ?>
          <div data-slide-bg="<?php echo htmlspecialchars($slide['image']); ?>" class="swiper-slide">
            <div class="swiper-slide-caption">
              <div class="container">
                <div data-caption-animate="fadeInDown" class="swiper-caption-wrap">
                  <p data-caption-animate="fadeIn" data-caption-delay="900" class="h3"><?php echo htmlspecialchars($slide['heading']); ?></p>
                  <hr data-caption-animate="fadeIn" data-caption-delay="900">
                  <p data-caption-animate="fadeIn" data-caption-delay="900" class="hidden-xs"><?php echo htmlspecialchars($slide['body']); ?></p>
                  <div data-caption-animate="fadeIn" data-caption-delay="900" class="price text-ubold"><?php echo htmlspecialchars($slide['tagline']); ?>
                    <span></span>
                  </div>
<?php if($slide['button_link'] !== ''){ ?>
                  <a href="<?php echo htmlspecialchars($slide['button_link']); ?>" data-caption-animate="fadeIn" data-caption-delay="900" class="btn btn-sm btn-sushi"><?php echo htmlspecialchars($slide['button_text']); ?></a>
<?php } ?>
                </div>
              </div>
            </div>
          </div>
<?php } ?>
        </div>
        <!-- Swiper Navigation-->
        <div class="swiper-button-prev"></div>
        <div class="swiper-button-next"></div>
      </div>
    </section>
