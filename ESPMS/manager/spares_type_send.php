<body bgcolor="#fff">
<?php
include('connection.php');
$name= $_POST['st_name'];
 $select=mysql_query("select * from  spares_type where st_name='$name'")or die(mysql_error());
if(mysql_num_rows($select))
{
$message="Spares Type already exist!!";
 print"<script>window.alert(' $message');window.location='spares_type.php';</script>";
 ?>
<?php
}
else{
mysql_query("INSERT INTO  spares_type(st_name)
 VALUES ('$name');")or die(mysql_error());
	$message="You successfully added new Spares Type!!";
 print"<script>window.alert(' $message');window.location='spares_type.php';</script>";
}
?>
</body>