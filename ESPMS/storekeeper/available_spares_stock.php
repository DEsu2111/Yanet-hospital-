<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<link href="css/report.css" type="text/css" rel="stylesheet">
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

<div id="frame1"> <a href="#"  onClick="printF('printData')"><img src="print_icon.JPG" width="40" height="40"></a>
<br/>
  <div id="printData">
 <center>
 <font color="#006699" size="2"><b><u>Available Spares in the Stock</u></b></font><br/>
<b>Ewsa Spare Parts Management System<br/>
Tel:0728964563/0783458545(Manager)</b><br/><br/>
<table border="0" bordercolor="#b0c24a" bgcolor="#00CCCC" >
<thead>
			<tr>
			<th>Spares</th>
			<th>Quantity</th>
			<th>Price</th>
			<th>Tot.Price</th>
						</tr>
			</thead>
			<tbody>

<?php
include('connection.php');	
		$qry=mysql_query("SELECT * FROM   available_spares as sr,  spares as s where s.s_id=sr.s_id") or die(mysql_error());
		while($row = mysql_fetch_array($qry))
		{
		$id = $row['as_id'];
		$totol_price=$row['as_Quantity']*$row['price'];
		?>
				<?php
				echo '<td>' . $row['s_name'] . '</td>';
				
				echo '<td>' . $row['as_Quantity'] . '</td>';
				echo '<td>' . $row['price'] .'Rwf'. '</td>';
				echo '<td>' . $totol_price .'Rwf'. '</td>';
				
					   			echo "</tr>"; } ?>
						</tbody>
		</table>
		<br/>
		<font color="#006699" size="2"><b>We offer better services</b></font>
		<br/>
		<?php $today = date("l, F d, Y H:i:s");;
		print"$today";
		?>
		</center>
		</div>
		</div>
		
</body>
</html>
