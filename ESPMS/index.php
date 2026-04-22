<!DOCTYPE html>
 <?php
	//Start session
	session_start();
	//Unset the variables stored in session
	unset($_SESSION['SESS_MEMBER_ID']);
	unset($_SESSION['SESS_U']);
	unset($_SESSION['SESS_P']);
?>
<html lang="en">
<head>
<title> &#x2605; ::. SPMS ... &#x2605; </title>
<link rel="shortcut icon" href="images/favicon.ico" type="image" />
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<link rel="stylesheet" href="css/reset.css" type="text/css" media="all">
<link rel="stylesheet" href="css/layout.css" type="text/css" media="all">
<link rel="stylesheet" href="css/style.css" type="text/css" media="all">
<link rel="stylesheet" href="css/zerogrid.css">
<link rel="stylesheet" href="css/responsive.css">
<link rel="stylesheet" href="css/responsiveslides.css" />
<link href="facefiles/facebox.css" media="screen" rel="stylesheet" type="text/css" />
<script type="text/javascript" src="js/jquery-1.6.js" ></script>
<script type="text/javascript" src="js/cufon-yui.js"></script>
<script type="text/javascript" src="js/cufon-replace.js"></script>
<script type="text/javascript" src="js/Swis721_Cn_BT_400.font.js"></script>
<script type="text/javascript" src="js/Swis721_Cn_BT_700.font.js"></script>
<script type="text/javascript" src="js/jquery.easing.1.3.js"></script>
<script type="text/javascript" src="js/tms-0.3.js"></script>
<script type="text/javascript" src="js/tms_presets.js"></script>
<script type="text/javascript" src="js/jcarousellite.js"></script>
<script type="text/javascript" src="js/script.js"></script>
<script src="js/css3-mediaqueries.js"></script>
<script src="facefiles/jquery-1.2.2.pack.js" type="text/javascript"></script>
<script src="facefiles/facebox.js" type="text/javascript"></script>
	<script src="js/responsiveslides.js"></script>
	<script>
		$(function () {
		  $("#slider").responsiveSlides({
			auto: true,
			pager: false,
			nav: true,
			speed: 500,
			maxwidth: 960,
			namespace: "centered-btns"
		  });
		});
	</script>
	<script type="text/javascript">
    jQuery(document).ready(function($) {
      $('a[rel*=facebox]').facebox() 
    })
</script>

</head>
<body id="page1">
<div class="body1">
	<div class="body2">
		<div class="main zerogrid">
<!-- header -->
			<header>
				<div class="wrapper row">
				<h1><a href="index.html" id="logo"><img src="images/logo.png" /></a></h1>
				<nav>
					<ul id="menu">
						<li id="nav1" class="active"><a href="#">Home<span>Welcome!</span></a></li>
						<li id="nav2"><a href="login_desgin.php" rel="facebox">Login<span>User Login</span></a></li>
						<li id="nav3"><a href="Services.html" rel="facebox">Services<span>for you</span></a></li>
						<li id="nav4"><a href="Products.html" rel="facebox">About us<span>The best</span></a></li>
						<li id="nav5"><a href="Contacts.html" rel="facebox">Contacts<span>Our Address</span></a></li>
																	</ul>
				</nav>
				</div>

				<div class="wrapper row">
					<div class="slider">
					  	<div class="rslides_container" style="border:1px #fff solid ">
							<ul class="rslides" id="slider">
								<li><img src="images/img1.jpg" alt=""></li>
								<li><img src="images/img2.jpg" alt=""></li>
								<li><img src="images/img3.jpg" alt=""></li>
								<li><img src="images/img4.jpg" alt=""></li>
							</ul>
						</div>
					</div>
				</div>
			</header>
<!-- header end-->
		</div>
	</div>
</div>
	<div class="body3">
		<div class="main zerogrid">
<!-- content -->

<!-- content end -->
		</div>
	</div>
		<div class="main zerogrid">
<!-- footer -->
<div style="border:1px #fff solid; background-image:url(images/bg.jpg) ">
<center>
<font color="#fffcff">Copyright &copy; 2013 |
	Designed and Developed by Maxim NDAYIZEYE<br><br>
2013 :::SPARE PARTS MANAGEMENT SYSTEM</font>
</center>
</div>
<!-- footer end -->
</div>
<script type="text/javascript"> Cufon.now(); </script>
</body>
</html>