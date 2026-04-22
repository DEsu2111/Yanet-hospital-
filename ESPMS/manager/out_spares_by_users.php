<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<link href="../storekeeper/css/report.css" type="text/css" rel="stylesheet">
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
<body>

<div id="frame1"> <a href="#"  onClick="printF('printData')"><img src="../storekeeper/print_icon.JPG" width="40" height="40"></a>
<br/>
  <div id="printData">
 <center>
 <font color="#006699" size="2"><b>Out Spares Report</b></font><br/>
<b>Ewsa Spare Parts Management System<br/>
Tel:0728964563/0783458545(Manager)</b><br/><br/>
<table border="0" bordercolor="#b0c24a" bgcolor="#00CCCC" >
<thead>
			<tr>
			<th>Spares</th>
			<th>Quantity</th>
			<th>Price</th>
			<th>Tot.Price</th>
			<th>Out Date</th>
			<th>Taker Fname</th>
			<th>Taker Lname</th>
			<th>Phone</th>
			
						</tr>
			</thead>
			<tbody>

<?php
include('connection.php');	
$u=$_REQUEST['u_id'];
$qry=mysql_query("SELECT * FROM  spares as s, out_spares as ou, users_records as ur,employees_records as em
 where s.s_id=ou.s_id AND ur.u_id=ou.u_id AND em.emp_id=ou.emp_id AND 
ou.u_id='$u'" ) or die(mysql_error());
$u_r=mysql_query(" select * from users_records as u,employees_records as e where e.emp_id=u.emp_id AND u.u_id=$u")or die(mysql_error());
$u_r_1=mysql_fetch_array($u_r);
$u_r_f=$u_r_1['emp_fname'];
$u_r_l=$u_r_1['emp_lname'];
		while($row = mysql_fetch_array($qry))
		{
		$id = $row['s_id'];
		$totol_price=$row['outs_Quantity']*$row['price'];
		?>
				<?php
				echo '<td>' . $row['s_name'] . '</td>';				
				echo '<td>' . $row['outs_Quantity'] . '</td>';
				echo '<td>' . $row['price'] .'Rwf'. '</td>';
				echo '<td>' . $totol_price .'Rwf'. '</td>';
				echo '<td>' . $row['outs_Date'] . '</td>';
				echo '<td>' . $row['emp_fname'] . '</td>';
				echo '<td>' . $row['emp_lname'] . '</td>';
				echo '<td>' . $row['emp_phone'] . '</td>';
					   			echo "</tr>"; } ?>
						</tbody>
		</table>
		<br/>
		<font color="#006699" size="2"><b>We offer better services</b></font>
		<br/>
		<?php $today = date("l, F d, Y H:i:s");
		print"$today";
		?>
		<br/>
		<b>All Those Was Done by:</b>
		<font color="#006699" size="2"><b><?php print"$u_r_f";print"--";print"$u_r_l";?></b></font>
		</center>
		</div>
		</div>
		
</body>
</html>
