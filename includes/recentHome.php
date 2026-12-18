<!--Section Recent Properties-->
    <section class="section-md text-center text-sm-left">
      <div class="container">
        <h2>Recent Installations</h2>
        <hr>
        <div class="row clearleft-custom">
<?php
		// Managed in the admin (Recent Installations).
		$recents = getRecentInstalls();
		foreach($recents as $recent){
          echo'<div class="col-xs-12 col-sm-6 col-md-4">';
            echo'<div class="thumbnail thumbnail-3">';
                echo'<img src="'.htmlspecialchars($recent['image']).'" loading="lazy" alt="Recent Solar Panel Installation in New Jersey" width="370" height="250">';
              echo'</a>';
              echo'<div class="caption">';
                echo'<h4>';
                  echo htmlspecialchars($recent['location']);
               echo'</h4>';
                echo'<span class="thumbnail-price h5">'.htmlspecialchars($recent['power']);
                echo'</span>';
                echo'<p class="text-abbey">'.htmlspecialchars($recent['description']).'</p>';
              echo'</div>';
            echo'</div>';
          echo'</div>';
		} ?>
        </div>
      </div>
    </section>
