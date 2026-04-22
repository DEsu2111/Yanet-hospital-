<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<link href="tcal.css" type="text/css" rel="stylesheet">
<link href="css/button_design.css" type="text/css" rel="stylesheet">
<link href="tcal.css" type="text/css" rel="stylesheet">
<script src="tcal.js" type="text/javascript"></script>
</head>
<?php include('connection.php');
require_once('auth.php');
$lo=$_SESSION['SESS_MEMBER_ID'];
$emp=mysql_query("select * from employees_records ")or die(mysql_error());
$u=mysql_query("select * from users_records as u,employees_records as em where em.emp_id=u.emp_id AND u.u_id='$lo' ")or die(mysql_error());
?>
<body>
<div style="width:220px;height:400px;border:1px #7a7b78 solid;float:left;overflow:scroll ">
<center>
<div style="width:200px;height:35px;background-color:#b0c248;border:1px #b0c248 solid;border-top-left-radius:8px;
border-top-right-radius:8px;border-bottom-left-radius:8px;border-bottom-right-radius:8px">
<div style="width:190px;height:30px;background-color:#c8d384;border:1px #ebf5ac solid;border-top-left-radius:8px;
border-top-right-radius:8px;border-bottom-left-radius:8px;border-bottom-right-radius:8px;margin-top:1px">
<font color="#435000" size="2" face="Arial, Helvetica, sans-serif">
<b>SYSTEM INFORMATION<br/>
<font color="#000000">----------------------</font>
</b>
</font>
</div>
<br/>
<?php include('system_information.php');?>
</div>
</center>
</div>
<div style="width:480px;height:400px;border:1px #7a7b78 solid;float:right;margin-right:20px ">
<br/>
<center>
<div style="width:460px; background-color:#b0c248;border:1px #b0c248 solid;border-top-right-radius:8px;border-top-left-radius:8px;
border-bottom-right-radius:8px;border-bottom-left-radius:8px">

<font color="#435000"><b>OUT SPARES IN SPECIFIED RANGE</b></font>
<div style="width:400px;background-color:#c8d384;border:1px #ebf5ac solid;border-top-right-radius:8px;border-top-left-radius:8px;
border-bottom-right-radius:8px;border-bottom-left-radius:8px; ">
<center>
<form action="out_spares_date.php" method="post">
<table>
<tr>
<td><font color="#212b00" size="2">Select Employee*:</font></td>
<td>
<select name="emp_id" required/><?php while($row=mysql_fetch_array($emp)){ ?>
<option value="<?php print$row['emp_id']?>"><?php print$row['emp_fname'].'--'.$row['emp_lname'].'--'.$row['emp_phone'];?>
<?php }?>
</select>
</td>
</tr>
<tr>
<td><font color="#212b00" size="2">Your Auth selected*:</font></td>
<td>
<select name="u_id" required/><?php while($ro=mysql_fetch_array($u)){ ?>
<option value="<?php print$ro['u_id']?>"><?php print$ro['username'].'--of--'.$ro['emp_fname'].'--'.$ro['emp_lname'];?>
<?php }?>
</select>
</td>
</tr>
</table>

<h3> <font color="#006699" face="Arial, Helvetica, sans-serif">TAKEN SPARES IN SPECIFIED DATE</font></h3><SPAN>
FROM<input name="date1" type="text" class="tcal" placeholder="Start Date...." required/>TO<input name="date2" type="text" class="tcal"  placeholder="End Date.." required/>
<I></I></SPAN><br>
<input name="between" type="submit" value="View report"></form> </center>
</form>
</div>
<font color="#435000" size="1" face="Arial, Helvetica, sans-serif">
<b>---------------------------------------------<br/>
Ewsa Spare Parts Management System</b>
</font>
</center>
</div>

</div>
</body>
</html>
