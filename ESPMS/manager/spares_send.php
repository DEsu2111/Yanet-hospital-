<body bgcolor="#fff">
<?php
include('connection.php');
$st= $_POST['st_id'];
$name= $_POST['s_name'];
 $select=mysql_query("select * from spares where s_name='$name'")or die(mysql_error());
if(mysql_num_rows($select))
{
$message="Spares Has been registered!!";
 print"<script>window.alert(' $message');window.location='spares.php';</script>";
 ?>
<?php
}
else{
mysql_query("INSERT INTO spares(s_name,st_id)
 VALUES ('$name','$st');")or die(mysql_error());
	$message="You successfully added new Spares Into DB!!";
 print"<script>window.alert(' $message');window.location='spares.php';</script>";
}
?>
</body>