<?php
mysql_connect("localhost","root","")or die(mysql_error());
mysql_select_db('ewsa_spares_db')or die(mysql_error());
$id =$_REQUEST['st_id'];
$result=mysql_query("select * from spares_type where st_id='$id'")or die(mysql_error());
$rows=mysql_fetch_array($result);
$sname=$rows['st_name'];
 if (isset($_POST['Submit']))
 { 
$name=$_REQUEST['name'];
mysql_query("UPDATE spares_type SET st_name='$name' WHERE  st_id='$id';")or die(mysql_error());
include('view_spares_type.php');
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
<font color="#000000" size="3"><b>Spares Type Edit</b></font>
</div>
<form action="<?php $_PHP_SELF ?>" method="post">
<table>
<tr>
<th><label for="input-one"><strong>Spares Type:</strong></label></th>
				<td><input  name="name" type="text" size="30" value="<?php print$sname ?>"></td>
			</tr>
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

