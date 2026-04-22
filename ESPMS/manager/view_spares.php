<html>
<head>
<link href="css/table_view.css" type="text/css" rel="stylesheet">
</head>
<body>
<center>
<div style="width:190px;height:25px;background-color:#c8d384;border:1px #ebf5ac solid;border-top-left-radius:8px;
border-top-right-radius:8px;border-bottom-left-radius:8px;border-bottom-right-radius:8px;margin-top:1px">
<font color="#000000" size="3"><b>Spares View</b></font>
</div>
<?php
	//Include the PS_Pagination class
	include('ps_pagination.php');
	
	//Connect to mysql db
	$conn = mysql_connect('localhost','root','');
	if(!$conn) die("Failed to connect to database!");
	$status = mysql_select_db('ewsa_spares_db', $conn);
	if(!$status) die("Failed to select database!");
	$sql = 'SELECT * FROM spares_type as st,spares as s where st.st_id=s.st_id';
	
	/*
	 * Create a PS_Pagination object
	 * 
	 * $conn = MySQL connection object
	 * $sql = SQl Query to paginate
	 * 10 = Number of rows per page
	 * 5 = Number of links
	 * "param1=valu1&param2=value2" = You can append your own parameters to paginations links
	 */
	 
	//Create a PS_Pagination object
	$pager = new PS_Pagination($conn, $sql, 5, 3);

	//The paginate() function returns a mysql result set for the current page
	$rs = $pager->paginate();
?>
<table id="mytable" cellspacing="0" summary="The technical specifications of the Apple PowerMac G5 series">

<tr>
  <th style="width: 50px;">Id</th>
  <th  style="width: 150px;">Spares Type</th>
  <th   style="width: 150px;">Spares</th>
  <th  style="width: 50px;">Change</th>

</tr>
<?php
	//Loop through the result set just as you would loop
	//through a normal mysql result set
	while($row = mysql_fetch_assoc($rs)) {
	  $id = $row['s_id'];
  echo "<tr>";
  echo "<td>" . $row['s_id'] . "</td>";
  echo "<td>" . $row['st_name'] . "</td>";
  echo "<td>" . $row['s_name'] . "</td>";
  echo"<td > <a href ='spares_edit.php?s_id=$id'>";?>
<button type="button"  name="Submit" onclick="return confirm('You Are Going to Update Record!!')"> 
<img class="icon" width="16" height="16" alt="Edit" title="Edit" src="css/images/edit.gif">
</button>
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