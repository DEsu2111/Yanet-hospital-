<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<link rel="stylesheet" type="text/css" href="css/reset.css" />
 <link rel="stylesheet" type="text/css" href="css/web_center_design.css" />
 <link href="facefiles/facebox.css" media="screen" rel="stylesheet" type="text/css" />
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
<body>
<?php 
require_once('connection.php');
require_once('auth.php');
$lo=$_SESSION['SESS_MEMBER_ID'];
$emp=mysql_query(" select * from employees_records as em,users_records as ur where em.emp_id=ur.emp_id AND ur.u_id='$lo' ")or die(mysql_error());
$row = mysql_fetch_array($emp);
?>
<center>
<ul class="ca-menu">
                    <li>
                        <a href="../storekeeper/prod_information.php" rel="facebox">
                            <span class="ca-icon"><img src="images/available_prod.png"></span>
                            <div class="ca-content">
                                <h2 class="ca-main">Available Spares into stock</h2>
                                <h3 class="ca-sub">Check Stock</h3>
                            </div>
                        </a>                    </li>
                    <li>
                        <a href="employees_records_center.php" rel="facebox">
                            <span class="ca-icon"><img src="images/emp_records_icon.png"></span>
                            <div class="ca-content">
                                <h2 class="ca-main">Employees Records</h2>
                                <h3 class="ca-sub">Find Employees info</h3>
                            </div>
                        </a>                    </li>
                    <li>
                        <a href="prod_information_center.php" rel="facebox">
                            <span class="ca-icon"><img src="images/spares_icon.png"></span>
                            <div class="ca-content">
                                <h2 class="ca-main">Spares Information</h2>
                                <h3 class="ca-sub">Spares and Spares Type</h3>
                            </div>
                        </a>                    </li>
                    
                </ul>
				<br/>
				<div style="width:300px;height:140px;border:1px #000 solid;margin-top:4px;margin-right:4px;margin-botton:4px;
border-top-left-radius:8px;
border-top-right-radius:8px;border-bottom-left-radius:8px;border-bottom-right-radius:8px;box-shadow: 0 0 8px  #000;
border:2px #3b7101 solid;margin-top:210px">
<div style="width:142px;height:130px;border:1px #000 solid;float:left;margin-top:4px;margin-left:4px ">
<?php '<td><img src="'.$row['location'].'" width="100" height="100" class="img-rounded"></td>';
								 $location='<td><img src="'.$row['location'].'" width="130" height="130" class="img-rounded"></td>';
								 print"$location";?>
</div>
<div style="width:142px;height:130px;border:1px #000 solid;float:right;margin-top:4px;margin-right:4px ">
<br/><br/>
<font color="#003399"><b>
 <?php if(isset($_SESSION['USER1'])){echo ' '.htmlentities($_SESSION['USER1'], ENT_QUOTES, 'UTF-8');} ?>
	<?php if(isset($_SESSION['USER'])){echo ' '.htmlentities($_SESSION['USER'], ENT_QUOTES, 'UTF-8');} ?></b>
	<br/>
You are</b></font><?php if(isset($_SESSION['CATEGORY'])){echo ' '.htmlentities($_SESSION['CATEGORY'], ENT_QUOTES, 'UTF-8');} ?>

</div>
</div>
				</center>
</body>
</html>
