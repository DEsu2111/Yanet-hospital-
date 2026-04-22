<html>
<head>
<link href="tcal.css" type="text/css" rel="stylesheet">
<script src="tcal.js"></script>
</head>
<body>
<?php
mysql_connect("localhost","root","")or die(mysql_error());
mysql_select_db('ewsa_spares_db')or die(mysql_error());
$id =$_REQUEST['emp_id'];
$result=mysql_query("select * from  employees_records where emp_id='$id'")or die(mysql_error());
$rows=mysql_fetch_array($result);
$status=$rows['emp_status'];
 if (isset($_POST['Submit']))
 { 
$s=$_REQUEST['s'];
mysql_query("UPDATE employees_records SET emp_status='$s' WHERE  emp_id='$id';")or die(mysql_error());
include('emp_status.php');
}
else
{
?>
<html >
<head>
 </head>
 <body >
<center>
<div style="width:190px;height:25px;background-color:#c8d384;border:1px #ebf5ac solid;border-top-left-radius:8px;
border-top-right-radius:8px;border-bottom-left-radius:8px;border-bottom-right-radius:8px;margin-top:1px">
<font color="#000000" size="3"><b>Change Employees Status</b></font>
</div>
<form action="<?php $_PHP_SELF ?>" method="post">
<table>
<tr>
<th><label for="input-one"><strong>Status:</strong></label></th>
				<td><select  name="s" type="text"  >
				<option value="<?php print$status ?>">
				<option>excluded
				<option>actif
				</select>
				</td>
			</tr>
			<tr>
<td  colspan="2" align="center"><button type="submit" name="Submit" ><img src="edit.PNG"></button></td>
			</tr>
		</table>
</form>
</div></div>
</body>
</html>
 <?php
 }
 ?>

