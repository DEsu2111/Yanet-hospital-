<html>
<head>
<link href="css/table_view.css" type="text/css" rel="stylesheet">
</head>
<body>
<center>
<div style="width:230px;height:25px;background-color:#c8d384;border:1px #ebf5ac solid;border-top-left-radius:8px;
border-top-right-radius:8px;border-bottom-left-radius:8px;border-bottom-right-radius:8px;margin-top:1px">
<font color="#000000" size="3"><b>Your Own Authentication</b></font>
</div>
<?php
	//Include the PS_Pagination class
	include('ps_pagination.php');
	require_once('auth.php');
	$lo=$_SESSION['SESS_MEMBER_ID'];
	//Connect to mysql db
	$conn = mysql_connect('localhost','root','');
	if(!$conn) die("Failed to connect to database!");
	$status = mysql_select_db('ewsa_spares_db', $conn);
	if(!$status) die("Failed to select database!");
	$sql ="SELECT * FROM  users_records as u,employees_records as em where em.emp_id=u.emp_id AND u.u_id='$lo'";
	
	//Create a PS_Pagination object
	$pager = new PS_Pagination($conn, $sql, 6, 3);

	//The paginate() function returns a mysql result set for the current page
	$rs = $pager->paginate();
?>
<table id="mytable" cellspacing="0" summary="The technical specifications of the Apple PowerMac G5 series">

<tr>
  <th  style="width: 150px;">Fname</th>
  <th style="width: 50px;">Lname</th>
  <th  style="width: 150px;">Phone</th>
  <th style="width: 50px;">Username</th>
  <th  style="width: 150px;">Password</th>
  <th style="width: 50px;">Change</th>
</tr>
<?php
	//Loop through the result set just as you would loop
	//through a normal mysql result set
	while($row = mysql_fetch_assoc($rs)) {
$id=$row['u_id'];
  echo "<tr>";
  echo "<td>" . $row['emp_fname'] . "</td>";
  echo "<td>" . $row['emp_lname'] . "</td>";
  echo "<td>" . $row['emp_phone'] . "</td>";
  echo "<td>" . $row['username'] . "</td>";

  echo "<td>" . $row['password'] . "</td>";
  echo"<td > <a href ='own_username_pwd_edit.php?u_id=$id'>";?>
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