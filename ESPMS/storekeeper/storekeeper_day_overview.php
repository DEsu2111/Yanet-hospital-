<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<link href="css/table_view.css" type="text/css" rel="stylesheet">
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<script type="text/javascript">
function printF(printData)
{
	var a = window.open ('',  '',"status=1,scrollbars=1, width=760,height=800");
	a.document.write(document.getElementById(printData).innerHTML.replace(/<a\/?[^>]+>/gi, ''));
	a.document.close();
	a.focus();
	a.print();
	a.close();
}
</script>
</head>
<?php include('connection.php');
require_once('auth.php');
$lo=$_SESSION['SESS_MEMBER_ID'];
$u=mysql_query("select * from users_records as u,employees_records as em where em.emp_id=u.emp_id AND u.u_id='$lo' ")or die(mysql_error());
$user=mysql_fetch_array($u);
$user1=$user['emp_fname'];
$user2=$user['emp_lname'];
$today = date("l, F d, Y H:i:s");
$sql =mysql_query("SELECT * FROM out_spares as ou,spares as s where s.s_id=ou.s_id AND ou.outs_Date=CURDATE()")or die(mysql_error());
$icyonabonye=mysql_query("SELECT * FROM spares_main_stock as ms,spares as s where s.s_id=ms.s_id AND ms.ss_Date=CURDATE()")or die(mysql_query());
?>
<?php 
$guteranya=mysql_query("SELECT sum(ou.outs_Quantity) as igi,s.price,ou.outs_Date from
spares as s, out_spares as ou where s.s_id=ou.s_id AND ou.outs_Date=CURDATE()")or die(mysql_error());
$stock=mysql_query("SELECT sum(sm.ss_Quantity) as sto,s.price,sm.ss_Date from
spares as s,  spares_main_stock as sm where s.s_id=sm.s_id AND sm.ss_Date =CURDATE()")or die(mysql_error());
$igiteranyo1=mysql_fetch_array($guteranya);
$stock1=mysql_fetch_array($stock);
$to=0;
$sto1=0;
$to=$igiteranyo1['igi']*$igiteranyo1['price'];
$sto1=$stock1['sto']*$stock1['price'];

?>
<a href="#"  onClick="printF('printData')" title="Print this page"><img src="../storekeeper/print_icon.JPG" width="40px" height="40"></a>
<div id="printData">
<div style="width:730px;height:80px; ">
<div style="float:left;width:528px "><font size="7"><b>Day Overview</b></font></div>
<div style="float: right;width:200px;">
<b>Ewsa Rwanda<br/>
<font color="#90a7ad">Done by <?php print"$user1";print"--";print"$user2";?><br/>
Created:<?php print"$today"; ?><br/></font></b></div>
<br/><br/><br/><br/><hr>
</div><br/>
<b><font color="#000">Sales Summary:</font></b>
<br/>
<div style="width:200px;height:100px; ">
<table bordercolor="#dddddd" border="1">
<tr><td>Total.Out Spares Amount:</td><td><?php print"$to Rwf"; ?></td></tr>
<tr><td>Today Recorded Amount:</td><td><?php print"$sto1 Rwf"; ?></td></tr>
</table>
</div><br/><br/>
<b><font color="#000"><u>Out Spares</u></font></b>
<table id="mytable" cellspacing="0" summary="The technical specifications of the Apple PowerMac G5 series">

<tr>
  <th  style="width: 150px;">Spares Names</th>
  <th style="width: 50px;">O.Quantity</th>
  <th  style="width: 150px;">Price</th>
  <th  style="width: 100px;">Total Price</th>
</tr>
<?php
$to=0;
$vat=0;
$tov=0;
	while($row = mysql_fetch_assoc($sql)) {
$id=$row['s_id'];
$total=$row['price']*$row['outs_Quantity'];
  echo "<tr>";
  echo "<td>" . $row['s_name'] . "</td>";
  echo "<td>" . $row['outs_Quantity'] . "</td>";
   echo "<td>" . $row['price'] .'Rwf'."</td>";
  echo "<td>" . $total .'Rwf'. "</td>";
  echo "</tr>";
?>

<?php	
	}
?>
	</table>
	<br/>
<font color="#000"><b><u>Today Recorded Spares</u></b></font>
<br/>
<table id="mytable" cellspacing="0" summary="The technical specifications of the Apple PowerMac G5 series">

<tr>
  <th  style="width: 150px;">Spares Names</th>
  <th style="width: 50px;">S.Quantity</th>
  <th  style="width: 150px;">Price</th>
  <th  style="width: 100px;">Total Price</th>
  <th style="width: 100px;">Date</th>
</tr>
<?php
	//Loop through the result set just as you would loop
	//through a normal mysql result set
	while($row = mysql_fetch_assoc($icyonabonye)) {
$id=$row['s_id'];
$total=$row['price']*$row['ss_Quantity'];
  echo "<tr>";
  echo "<td>" . $row['s_name'] . "</td>";
  echo "<td>" . $row['ss_Quantity'] . "</td>";
   echo "<td>" . $row['price'] .'Rwf'. "</td>";
  echo "<td>" . $total .'Rwf'. "</td>";
    echo "<td>" . $row['ss_Date'] . "</td>";
  echo "</tr>";
?>

<?php	
	}
?>
	</table>
	</div>
</body>
</html>
