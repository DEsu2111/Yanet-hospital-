<!DOCTYPE html>
<html lang="en">
<head>
<title>&#x2605; ::. Storekeeper ... &#x2605;</title>
<link rel="shortcut icon" href="images/favicon.ico" type="image" />
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<link rel="stylesheet" href="css/reset.css" type="text/css" media="all">
<link rel="stylesheet" href="css/layout.css" type="text/css" media="all">
<link rel="stylesheet" href="css/style.css" type="text/css" media="all">
<link rel="stylesheet" href="css/zerogrid.css">
<link rel="stylesheet" href="css/responsive.css">
<link rel="stylesheet" href="css/responsiveslides.css" />
<link rel="stylesheet" href="css/menu.css" type="text/css" media="screen">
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
	<script src="js/responsiveslides.js"></script>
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

<style type="text/css">
iframe#ifrm {
    width:757px; 
    border: 0px;
    height: 417px;

    }
</style>
	
</head>
<body id="page1">
 <?php
	require_once('auth.php');
?>
<div class="body1">
	<div class="body2">
		<div class="main zerogrid">
<!-- header -->
			<header>
				<div class="wrapper row">
				<h1><a href="index.html" id="logo"><img src="images/logo.png" /></a></h1>
				<nav>
					<ul id="menu">
						<li id="nav1" class="active"><a href="../manager/storekeeper_web_center.php" target="ifrm">Home<span>Welcome!</span></a></li>
						<li id="nav2"><a href="News.html" rel="facebox">Help<span>More information</span></a></li>
						<li id="nav3"><a href="system_information.php" rel="facebox">System<span>Information</span></a></li>
						<li id="nav4"><a href="prod_information.php" rel="facebox">Products<span>Info.</span></a></li>
						<li id="nav5"><a href="own_username_pwd.php" target="ifrm">Auth.<span>Authentication</span></a></li>
																	</ul>
				</nav>
				</div>

				<div class="wrapper row">
					<div class="slider">
					  	<div id="hagati">
						<div id="hagati_left">
						<div style="margin-left:10px ">
						<iframe name="ifrm" id="ifrm" src="../manager/storekeeper_web_center.php">Your browser doesn't support iframes.</iframe>
						</div>
						</div>
						<div id="hagati_right">
	 <ul id="nav">
                <li><a href="../manager/storekeeper_web_center.php" target="ifrm"><img src="images/menu_icon1.gif" /> Home</a></li>
                <li><a href="#" class="sub" tabindex="1"><img src="images/t2.png" />Records</a><img src="images/up.gif" alt="" />
                    <ul>
                        <li><a href="spares_main_stock.php" target="ifrm"><img src="images/registration.png" />Spares main stock</a></li>
                        <li><a href="out_spares.php" target="ifrm"><img src="images/registration.png" />Spares out</a></li>
						                    </ul>
                </li>
                <li><a href="#" class="sub" tabindex="1"><img src="images/t2.png" />All View</a><img src="images/up.gif" alt="" />
                    <ul>
                        <li><a href="view_main_stock.php" target="ifrm"><img src="images/view.png" /> Main Stock</a></li>
                        <li><a href="out_spares_view.php" target="ifrm"><img src="images/view.png" />Out Spares</a></li>
						<li><a href="available_spares.php" target="ifrm"><img src="images/view.png" />Available Spares</a></li>
                    </ul>
					<li><a href="storekeeper_day_overview.php" target="ifrm"><img src="images/t2.png" />Day Overview</a></li>
                </li>
				<li><a href="#" class="sub" tabindex="1"><img src="images/t2.png" />Reports</a><img src="images/up.gif" alt="" />
                    <ul>
					<li><a href="available_spares_stock.php" target="ifrm"><img src="images/report.png" />Available Spares</a></li>
                        <li><a href="1storekeeper_out_spares.php" target="ifrm"><img src="images/report2.png" />OutSpares</a></li>
                        <li><a href="out_spares_bf_date.php" target="ifrm"><img src="images/report.png" />Out by Range</a></li>
                        <li><a href="out_bf_by_type.php" target="ifrm"><img src="images/report2.png" />Out by Type</a></li>
                        
                    </ul>
                </li>
<li><a href="recorded_spares_bf_range.php" target="ifrm"><img src="images/report.png" >Recorded Spares</a></li>
                <li><a href="own_username_pwd.php" target="ifrm"><img src="images/t2.png" />Own Auth.</a></li>
				<li><a href="receipt_generator.php" target="ifrm"><img src="images/t2.png" />Receipt</a></li>
                <li><a href="../index.php"><img src="images/t3.png" />Logout</a></li>
            </ul>
						
						</div>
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
	Designed and Developed by Alphonse<br><br>
ULK/CS Academic Year 2012-2013 :::
EWSA SPARE PARTS MANAGEMENT SYSTEM</font>
</center>
</div>
<!-- footer end -->
</div>
<script type="text/javascript"> Cufon.now(); </script>
</body>
</html>