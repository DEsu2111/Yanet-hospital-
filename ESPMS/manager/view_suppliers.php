<html>
<head>
<link href="css/table_view.css" type="text/css" rel="stylesheet">
</head>
<body>
<center>
<div style="width:190px;height:25px;background-color:#c8d384;border:1px #ebf5ac solid;border-top-left-radius:8px;
border-top-right-radius:8px;border-bottom-left-radius:8px;border-bottom-right-radius:8px;margin-top:1px">
<font color="#000000" size="3"><b>Suppliers View</b></font>
</div>
<?php
	//Include the PS_Pagination class
	include('ps_pagination.php');
	
	//Connect to mysql db
	$conn = mysql_connect('localhost','root','');
	if(!$conn) die("Failed to connect to database!");
	$status = mysql_select_db('ewsa_spares_db', $conn);
	if(!$status) die("Failed to select database!");
	$sql = 'SELECT * FROM supplier_records';
	
	//Create a PS_Pagination object
	$pager = new PS_Pagination($conn, $sql, 8, 3);

	//The paginate() function returns a mysql result set for the current page
	$rs = $pager->paginate();
?>
<table id="mytable" cellspacing="0" summary="The technical specifications of the Apple PowerMac G5 series">

<tr>
  <th style="width: 50px;">Id</th>
  <th  style="width: 150px;">Fname</th>
  <th style="width: 50px;">Lname</th>
  <th  style="width: 150px;">Phone</th>
  <th style="width: 50px;">Email</th>
  <th  style="width: 150px;">Gender</th>
  <th  style="width: 150px;">RegDate</th>
  <th style="width: 50px;">Change</th>
</tr>
<?php
	//Loop through the result set just as you would loop
	//through a normal mysql result set
	while($row = mysql_fetch_assoc($rs)) {
$id=$row['supp_id'];
  echo "<tr>";
  echo "<td>" . $row['supp_id'] . "</td>";
  echo "<td>" . $row['supp_fname'] . "</td>";
  echo "<td>" . $row['supp_lname'] . "</td>";
  echo "<td>" . $row['supp_phone'] . "</td>";
  echo "<td>" . $row['supp_email'] . "</td>";
  echo "<td>" . $row['supp_gender'] . "</td>";
  echo "<td>" . $row['supp_regdate'] . "</td>";
  echo"<td > <a href ='suppliers_edit.php?supp_id=$id'>";?>
<button type="button"  name="Submit" onclick="return confirm('You Are Going to Update Record!!')"> 
<img class="icon" width="16" height="16" alt="Edit" title="Edit" src="css/images/edit.gif">
<?php print"</a></td>";
  echo "</tr>";
?>

<?php	
	}
?>
	</table>
<?php
	//Display the navigation
	//echo $pager->renderFullNav();
	echo '<div style="text-align:center">'.$pager->renderFullNav().'</div>';
?>
<center>
</body>
</html>