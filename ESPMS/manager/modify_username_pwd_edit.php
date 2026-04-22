<html>
<head>
<link href="tcal.css" type="text/css" rel="stylesheet">
<script src="tcal.js"></script>
</head>
<body>
<?php
mysql_connect("localhost","root","")or die(mysql_error());
mysql_select_db('ewsa_spares_db')or die(mysql_error());
$id =$_REQUEST['u_id'];
$result=mysql_query("select * from users_records where u_id='$id'")or die(mysql_error());
$rows=mysql_fetch_array($result);
$username=$rows['username'];$password=$rows['password'];
 if (isset($_POST['Submit']))
 { 
$uname=$_REQUEST['uname'];$pwd=$_REQUEST['pwd'];
mysql_query("UPDATE users_records SET username='$uname',password='$pwd' WHERE  u_id='$id';")or die(mysql_error());
include('modify_username_pwd.php');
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
<font color="#000000" size="3"><b>Modify Users Athentication </b></font>
</div>
<form action="<?php $_PHP_SELF ?>" method="post">
<table>
<tr>
<th><label for="input-one"><strong>Username:</strong></label></th>
				<td><input  name="uname" type="text" size="30" value="<?php print$username ?>"></td>
			</tr>
<tr>
<th><label for="input-one"><strong>Password:</strong></label></th>
				<td><input  name="pwd" type="text" size="30" value="<?php print$password ?>"></td>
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

