<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN" "http://www.w3.org/TR/html4/strict.dtd">
<html>
<head>
<title>Print webpage data using Javascripts</title>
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
<link href="css/print.css" type="text/css" rel="stylesheet">
</head>
<body>
<?php
	include('connection.php');	
	require_once('auth.php');
	$lo=$_SESSION['SESS_MEMBER_ID'];
		$qry1=mysql_query("select * from employees_records as em,users_records as ur where em.emp_id=ur.emp_id AND ur.u_id='$lo'") 
		or die(mysql_error());
	while($row1 = mysql_fetch_array($qry1))
	{
	$u=$row1['emp_fname'];
	$u1=$row1['emp_lname'];
	}
	?>
	<?php
	include('connection.php');	
	$em= $_POST['emp_id'];
		$qry1=mysql_query("select * from employees_records where emp_id='$em'") or die(mysql_error());
	while($row1 = mysql_fetch_array($qry1))
	{
	$emp=$row1['emp_fname'];
	$emp1=$row1['emp_lname'];
	}
	?>
<div id="frame1"> <a href="#"  onClick="printF('printData')"><img src="print_icon.JPG" width="40" height="40"></a>
  <div id="printData">
    <center>
<font face="Verdana, Arial, Helvetica, sans-serif" size="2">
<div style="width:520px;height:680px;border:1px #d2d4d3 solid;">
<div style="width:235px;height:150px;float:left;text-align:left;margin-left:15px ">
<center><img src="images/receipt_lo.png" width="70px" height="40px"></center>
<div style="width:230px;height:20px; background-color:#a5a5a5; "><b>Employees</b>
</div>
<font size="1"><b>Users Name:</b><font color="#990c00"><b><?php
print"$u";
print"..$u1";
?></b>
</font>
<br/>
-----------------<br/>
<b>Employee Name:</b><font color="#990c00"><b>
<?php
print"$emp";
print"..$emp1";
?>
</b>
</font><br/>
-----------------<br/>
Date:<?php
print strftime('%c');
?>
</font>
</div>
<div style="width:235px;height:150px;float:right;text-align:left ">
<center><font color="#848484" size="5"><b>Receipt Order</b></font></center>
<div style="width:230px;height:20px; background-color:#a5a5a5; "><b>Ship to</b></div>
<font size="1">
<center>Ewsa Spare parts management system</center>
Phone:0783744745/0722343210
Email:ewsa@yahoo.co.uk
Fax:37Kigali-Rwanda
<br/>
-----------------------<br/>
</font>
</div>

<div style="height:646px;width:518px;">
<table width="450px" border="0" cellpadding="4" cellspacing="1" class="table">
      <thead>
			<tr bgcolor="#61bced">
			<th width=\"10%\">Spares</th>
						<th width=\"5%\"> S.Quantity</th>
						<th width=\"5%\">Unit price</th>
			<th width=\"5%\">Total price</th>
			<th width=\"5%\">Date</th>
						</tr>
			</thead>
			<tbody>
			<?php
	include('connection.php');	
	$em= $_POST['emp_id'];
	$qry=mysql_query("select * from out_spares as ou,spares as s,employees_records as em where s.s_id=ou.s_id AND
	em.emp_id=ou.emp_id AND ou.emp_id='$em' AND ou.outs_Date= CURDATE()") or die(mysql_error());
	$to= 0;
		while($row = mysql_fetch_array($qry))
	{
	$total=$row['price']*$row['outs_Quantity'];
	$to+=$total;
		?>
	<?php
	echo '<td>' . $row['s_name'] . '</td>';
		echo '<td>' . $row['outs_Quantity'] . '</td>';
	echo '<td>' . $row['price'] .'Rwf'.'</td>';
	echo '<td>' . $total .'Rwf'. '</td>';
	echo '<td>' . $row['outs_Date'] . '</td>';
	echo "</tr>"; } ?>
			</tbody>
	</table>
	<br/>
	<div style="width:230px;height:60px;border:1px #969696 solid;float:right;">
	<?php print"Total Amount:";?><?php print"$to Rwf";?><br/>
	</div>
</div>
	
<hr width="80%" color="#5dbbee">
<div style="height:50px;width:518px"><font color="#848484" size="2"><b>We offer better services</b></font></div>
</div>

</font>
</center>

  </div>
</div>
</body>
</html>