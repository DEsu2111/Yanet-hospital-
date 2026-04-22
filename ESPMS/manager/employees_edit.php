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
$fname=$rows['emp_fname'];$lname=$rows['emp_lname'];$phone=$rows['emp_phone'];$email=$rows['emp_email'];$gender=$rows['emp_gender'];
$dob=$rows['emp_dob'];
 if (isset($_POST['Submit']))
 { 
$fnam=$_REQUEST['fnam'];$lnam=$_REQUEST['lnam'];$phon=$_REQUEST['phon'];$emai=$_REQUEST['emai'];$gend=$_REQUEST['gend'];$do=$_REQUEST['do'];
mysql_query("UPDATE employees_records SET emp_fname='$fnam',emp_lname='$lnam',emp_phone='$phon',emp_email='$emai',
emp_gender='$gend',emp_dob='$do' WHERE  emp_id='$id';")or die(mysql_error());
include('view_employees.php');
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
<font color="#000000" size="3"><b>Edit Employees Records </b></font>
</div>
<form action="<?php $_PHP_SELF ?>" method="post">
<table>
<tr>
<th><label for="input-one"><strong>Firstname:</strong></label></th>
				<td><input  name="fnam" type="text" size="30" value="<?php print$fname ?>"></td>
			</tr>
<tr>
<th><label for="input-one"><strong>Lastname:</strong></label></th>
				<td><input  name="lnam" type="text" size="30" value="<?php print$lname ?>"></td>
			</tr>
			<tr>
<th><label for="input-one"><strong>Phone Number:</strong></label></th>
				<td><input  name="phon" type="text" size="30" value="<?php print$phone ?>"></td>
			</tr>
			<tr>
<th><label for="input-one"><strong>Email:</strong></label></th>
				<td><input  name="emai" type="text" size="30" value="<?php print$email ?>"></td>
						</tr>
			<tr>
<th><label for="input-one"><strong>Gender:</strong></label></th>
				<td><input  name="gend" type="text" size="30" value="<?php print$gender ?>"></td>
			</tr>
			<tr>
<th><label for="input-one"><strong>RegDate:</strong></label></th>
				<td><input  name="do" type="text" size="30" class="tcal" value="<?php print$dob ?>"></td>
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

