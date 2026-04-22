<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
</head>
<body>
<center>
<div style="width:230px;height:25px;background-color:#c8d384;border:1px #ebf5ac solid;border-top-left-radius:8px;
border-top-right-radius:8px;border-bottom-left-radius:8px;border-bottom-right-radius:8px;margin-top:1px">
<font color="#000000" size="3"><b>Spares Type and Spares</b></font>
</div><br/>
<table border="1" bordercolor="#b0c24a" >
<thead>
			<tr>
			<th>Spares Types</th>
			<th>Spares</th>
			<th>Price</th>
			</tr>
			</thead>
			<tbody>

<?php
include('connection.php');	
		$qry=mysql_query("SELECT * FROM  spares_type as st,spares as s where st.st_id=s.st_id") or die(mysql_error());
		while($row = mysql_fetch_array($qry))
		{
		$id = $row['st_id'];
		?>
				<?php
				echo '<td>' . $row['st_name'] . '</td>';
				echo '<td>' . $row['s_name'] . '</td>';
				echo '<td>' . $row['price'] . '</td>';
					   			echo "</tr>"; } ?>
						</tbody>
		</table>
		<br/>
		<div style="width:230px;height:25px;background-color:#c8d384;border:1px #ebf5ac solid;border-top-left-radius:8px;
border-top-right-radius:8px;border-bottom-left-radius:8px;border-bottom-right-radius:8px;margin-top:1px">
<font color="#000000" size="3"><b>Available Spares</b></font>
</div><br/>
<table border="1" bordercolor="#b0c24a" >
<thead>
<tr>
  <th  style="width: 150px;">Spares Names</th>
  <th style="width: 50px;">Av.Quantity</th>
  <th  style="width: 150px;">Price</th>
  <th  style="width: 100px;">Total Price</th>
</tr>
			</thead>
			<tbody>

<?php
include('connection.php');	
		$qry=mysql_query("SELECT * FROM available_spares as sr,spares as s where s.s_id=sr.s_id") or die(mysql_error());
		while($row = mysql_fetch_array($qry))
		{
$id=$row['s_id'];
$total=$row['price']*$row['as_Quantity'];
		?>
				<?php
  echo "<td>" . $row['s_name'] . "</td>";
  echo "<td>" . $row['as_Quantity'] . "</td>";
   echo "<td>" . $row['price'] .'Rwf'."</td>";
  echo "<td>" . $total .'Rwf'. "</td>";
					   			echo "</tr>"; } ?>
						</tbody>
		</table>
		</center>
</body>
</html>
