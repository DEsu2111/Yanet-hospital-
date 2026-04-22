<!DOCTYPE html>
<html lang="en">
<head>
<title> &#x2605; ::. Manager ... &#x2605; </title>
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
						<li id="nav1" class="active"><a href="manager_web_center.php" target="ifrm">Home<span>Welcome!</span></a></li>
						<li id="nav2"><a href="News.html" rel="facebox">HELP<span>More Info</span></a></li>
						<li id="nav3"><a href="system_information.php" rel="facebox">System<span>Information</span></a></li>
						<li id="nav4"><a href="../storekeeper/prod_information.php" rel="facebox">Products<span>Info.</span></a></li>
						<li id="nav5"><a href="modify_username_pwd.php" target="ifrm">Employees<span>Information</span></a></li>
																	</ul>
				</nav>
				</div>

				<div class="wrapper row">
					<div class="slider">
					  	<div id="hagati">
						<div id="hagati_left">
						<div style="margin-left:10px ">
						<iframe name="ifrm" id="ifrm" src="manager_web_center.php">Your browser doesn't support iframes.</iframe>
						</div>
						</div>
						<div id="hagati_right">
	 <ul id="nav">
                <li><a href="manager_web_center.php" target="ifrm"><img src="images/menu_icon1.gif" /> Home</a></li>
                <li><a href="#" class="sub" tabindex="1"><img src="images/t2.png" />Registration</a><img src="images/up.gif" alt="" />
                    <ul>
                        <li><a href="employees_reg.php" target="ifrm"><img src="images/registration.png" />Employees</a></li>
						<li><a href="suppliers_records.php" target="ifrm"><img src="images/registration.png" />Suppliers</a></li>
                        <li><a href="spares_type.php" target="ifrm"><img src="images/registration.png" />Spares Type</a></li>
						<li><a href="spares.php" target="ifrm"><img src="images/registration.png" /> Spares</a></li>
				</ul>
                </li>
				<li><a href="#" class="sub" tabindex="1"><img src="images/t2.png" />Users Records</a><img src="images/up.gif" alt="" />
                    <ul>
                        <li><a href="assign_uname_pwd.php" target="ifrm"><img src="images/registration.png" /> Assign Uname&Pwd </a></li>
                        <li><a href="modify_username_pwd.php" target="ifrm"><img src="images/registration.png" /> Modify Uname&Pwd </a></li>
												                    </ul>
                </li>
                <li><a href="#" class="sub" tabindex="1"><img src="images/t2.png" />View & Modifie</a><img src="images/up.gif" alt="" />
                    <ul>
					<li><a href="view_employees.php" target="ifrm"><img src="images/view.png" />Employees Info </a></li>
					<li><a href="view_employees_photo.php" target="ifrm"><img src="images/view.png" />Employees Photo </a></li>
					<li><a href="view_suppliers.php" target="ifrm"><img src="images/view.png" />Suppliers </a></li>
                        <li><a href="view_spares_type.php" target="ifrm"><img src="images/view.png" />Spares Type </a></li>
                        <li><a href="view_spares.php" target="ifrm"><img src="images/view.png" />Spares</a></li>
						                    </ul>
                </li>
				<li><a href="emp_status.php" target="ifrm"><img src="images/t2.png" />Emp.Status</a></li>
				<li><a href="../storekeeper/storekeeper_day_overview.php" target="ifrm"><img src="images/t2.png" />Day Overview</a></li>
				<li><a href="#" class="sub" tabindex="1"><img src="images/t2.png" />Report</a><img src="images/up.gif" alt="" />
                    <ul>
                        <li><a href="supplier_bf_act.php" target="ifrm"><img src="images/report2.png" />Suppliers Acts</a></li>
                        <li><a href="supplier_bf_supplied.php" target="ifrm"><img src="images/report.png" />Suppplied Date</a></li>
<li><a href="../storekeeper/available_spares_stock.php" target="ifrm"><img src="images/report.png" />Available Spares</a></li>
<li><a href="recorded_spares_bf_range.php" target="ifrm"><img src="images/report.png" >Recorded Spares</a></li>
<li><a href="out_spares_bf_by_type.php" target="ifrm"><img src="images/report2.png" />Out by Type</a></li>
<li><a href="out_spares_bf_date.php" target="ifrm"><img src="images/report.png" />Out by Range</a></li>
<li><a href="out_spares_bf_by_users.php" target="ifrm"><img src="images/report.png" />Out by Users</a></li>
                     
                    </ul>
                </li>
				<li><a href="recorded_spares_bf_range.php" target="ifrm"><img src="images/report.png" >Recorded Spares</a></li>
				<li><a href="employee_bf_act.php" target="ifrm"><img src="images/report.png" >Employees Acts</a></li>
				<li><a href="general_report.php" target="ifrm"><img src="images/report2.png" />General Report</a></li>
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
	Designed and Developed by Maxim NDAYIZEYE<br><br>
2013 ::: SPARE PARTS MANAGEMENT SYSTEM</font>
</center>
</div>
<!-- footer end -->
</div>
<script type="text/javascript"> Cufon.now(); </script>
</body>
</html>