<?php
// Look the person up before head.php so the browser tab title can use their name
include_once('includes/common.php');
include_once('includes/db.php');
include_once('includes/functions.php');

$member = (string)($_GET['member'] ?? '');
// getTeam only returns published people, so this also covers anyone hidden in the admin
$Member = getTeam('member',$member);
if(!$Member){
  header('Location: 404.php');
  exit;
}
foreach($Member as $key => $value){
  $mFName = trim($value['fname']);
  $mLName = trim($value['lname']);
  $mPicture = $value['picture'];
  $mEmail = $value['email'];
  $mAbout = $value['about'];
  $mPhone = $value['phone'];
  $mPageTitle = $value['page_title'];
  $mPage = $value['page'];
}
$mName = trim($mFName.' '.$mLName);

// "Browser tab title" from the admin, or their name if it's blank
$title = htmlspecialchars($mPageTitle !== '' ? $mPageTitle : $mName)." | RCL Solar | New Jerseys Premier Solar Installer! Since 1999";
include ('includes/head.php');
?>

<body>
  <!-- Page-->
  <div class="page">
    <!-- Page Header-->
    <?php include ('includes/header.php'); ?>
    <section class="section-full text-left">
      <div class="container">
        <div class="row">
          <div class="col-xs-12 col-lg-8 col-lg-offset-4">
            <h1><?php echo htmlspecialchars($mName); ?></h1>
            <p></p>
            <ol class="breadcrumb">
              <li>
                <a href="index.php">Home</a>
              </li>
              <li>
                <a href="about.php">About</a>
              </li>
        <li>
                <a href="ourTeam.php">Team</a>
              </li>
              <li class="active"><?php echo htmlspecialchars($mName); ?></li>
            </ol>
          </div>
        </div>
      </div>
    </section>
    <!--Section Description-->
    <section class="section-sm bg-dark text-left">
      <div class="container">
        <div class="row">
          <div class="col-sm-6 col-sm-offset-3 col-md-offset-0 col-md-4 inset-8">
            <div class="img-wrap-mod-1">
              <img src="<?php echo htmlspecialchars($mPicture); ?>" alt="<?php echo htmlspecialchars($mName); ?>" width="320" height="320">
            </div>

          </div>
          <div class="col-xs-12 col-md-8 offset-5">
            <div class="row row-mod-1">
<?php if($mPhone !== ''){ ?>
              <div class="col-xs-12 col-sm-4 col-md-3">
                <dl class="contact-info">
                  <dt>
                    <span class="h6 text-ubold">Phones</span>
                  </dt>
                  <dd>
                    <a href="tel:<?php echo preg_replace('/[^0-9+]/', '', $mPhone); ?>" class="text-light"><?php echo htmlspecialchars($mPhone); ?>
                      <br>
                    </a>
                  </dd>
                </dl>
              </div>
<?php } ?>
<?php if($mEmail !== ''){ ?>
              <div class="col-xs-12 col-sm-4 col-md-4">
                <dl class="contact-info">
                  <dt>
                    <span class="h6 text-ubold">E-mail</span>
                  </dt>
                  <dd>
                    <a href="mailto:<?php echo htmlspecialchars($mEmail); ?>" class="text-sushi"><?php echo htmlspecialchars($mEmail); ?></a>
                  </dd>
                </dl>
              </div>
<?php } ?>
              <div class="col-xs-12 col-sm-4 col-md-4">
                <address class="address">
                  <span class="h6 text-ubold">Address</span>
                  <p><?php echo htmlspecialchars($hqAddress); ?></p>
                </address>
              </div>
            </div>
            <h4 class="offset-8 border-bottom">About <?php echo htmlspecialchars($mFName); ?></h4>
            <p><?php echo $mAbout; ?></p>
          </div>
        </div>
      </div>
    </section>

  <?php include ('includes/smallFooter.php'); ?>
  </div>

</body>

</html>