<body bgcolor="#fff">
<?php
include('connection.php');
$fname= $_POST['supp_fname'];
$lname= $_POST['supp_lname'];
$phone= $_POST['supp_phone'];
$email= $_POST['supp_email'];
$gender= $_POST['supp_gender'];
 $select=mysql_query("select * from  supplier_records where supp_phone='$phone'")or die(mysql_error());
if(mysql_num_rows($select))
{
$message="Supplier has been registered!!";
 print"<script>window.alert(' $message');window.location='suppliers_records.php';</script>";
 ?>
<?php
}
else{
mysql_query("INSERT INTO supplier_records(supp_fname,supp_lname,supp_phone,supp_email,supp_gender,supp_regdate)
 VALUES ('$fname','$lname','$phone','$email','$gender',NOW());")or die(mysql_error());
	$message="You successfully added new Spares Type!!";
 print"<script>window.alert(' $message');window.location='suppliers_records.php';</script>";
}
?>
</body>