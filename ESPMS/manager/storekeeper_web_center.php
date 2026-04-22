<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<link rel="stylesheet" type="text/css" href="css/reset.css" />
 <link rel="stylesheet" type="text/css" href="css/web_center_design.css" />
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
<div style="width:650px;height:230px;border:4px #666666 double;margin-top:13px">
<div style="width:400px;height:30px;border:1px #38a441 solid; background-color:#f1ffed;margin-top:8px;border-top-left-radius:10px;border-top-right-radius:10px ">
<font color="#1862db" face="Arial, Helvetica, sans-serif"><b>EWSA SPARE PART MANAGEMENT SYSTEM</b></font></div>

<div style="width:280px;height:170px; float:left;margin-top:8px;margin-left:10px " >
<font face="Arial, Helvetica, sans-serif"><b>SYSTEM OBJECTIF</font></b><br/><br/>
-provide a new electronic system <br/>
-reduce paper bazed system<br/>
-improve performance activity<br/>
-manage stock easily(out and in spares)<br/>
-Easily know day,month,annaul report.
</div>
<div style="width:1px;height:170px;border-left:1px #3da33d solid;float:left;margin-top:8px;margin-left:10px " >

</div>
<div style="width:320px;height:170px; float:right;margin-top:8px;margin-right:10px " >
<font face="Arial, Helvetica, sans-serif">
<b> <img src="images/store_center_icon.png"></b></font></div>
</div>		
<div style="width:300px;height:140px;border:1px #000 solid;margin-top:4px;margin-right:4px;margin-botton:4px;border-top-left-radius:8px;
border-top-right-radius:8px;border-bottom-left-radius:8px;border-bottom-right-radius:8px;box-shadow: 0 0 8px  #000;
border:2px #3b7101 solid;margin-top:10px">
<div style="width:142px;height:130px;border:1px #000 solid;float:left;margin-top:4px;margin-left:4px ">
<?php '<td><img src="'.$row['location'].'" width="100" height="100" class="img-rounded"></td>';
								 $location='<td><img src="'.$row['location'].'" width="130" height="130" class="img-rounded"></td>';
								 print"$location";?>
</div>
<div style="width:142px;height:130px;border:1px #000 solid;float:right;margin-top:4px;margin-right:4px ">
<br/><br/>
<font color="#1862db"><b>
 <?php if(isset($_SESSION['USER1'])){echo ' '.htmlentities($_SESSION['USER1'], ENT_QUOTES, 'UTF-8');} ?>
	<?php if(isset($_SESSION['USER'])){echo ' '.htmlentities($_SESSION['USER'], ENT_QUOTES, 'UTF-8');} ?></b>
	<br/>
You are</b></font><?php if(isset($_SESSION['CATEGORY'])){echo ' '.htmlentities($_SESSION['CATEGORY'], ENT_QUOTES, 'UTF-8');} ?>

</div>
</div>
				</center>
</body>
</html>
