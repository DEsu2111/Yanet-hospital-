<html>
<head>
<link href="css/table_view.css" type="text/css" rel="stylesheet">
</head>
<body>
<center>
<div style="width:230px;height:25px;background-color:#c8d384;border:1px #ebf5ac solid;border-top-left-radius:8px;
border-top-right-radius:8px;border-bottom-left-radius:8px;border-bottom-right-radius:8px;margin-top:1px">
<font color="#000000" size="3"><b>Uploaded Spares</b></font>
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
	$sql ="SELECT * FROM spares_main_stock as ms,spares as s where s.s_id=ms.s_id";
	
	//Create a PS_Pagination object
	$pager = new PS_Pagination($conn, $sql, 8, 3);

	//The paginate() function returns a mysql result set for the current page
	$rs = $pager->paginate();
?>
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
	while($row = mysql_fetch_assoc($rs)) {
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
<?php
	//Display the navigation
	//echo $pager->renderFullNav();
	echo '<div style="text-align:center">'.$pager->renderFullNav().'</div>';
?>
<center>
</body>
</html>