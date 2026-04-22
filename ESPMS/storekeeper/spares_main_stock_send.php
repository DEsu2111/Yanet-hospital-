<html>
<head>
</head>
<body>
<?php
require_once('../connection.php');
$Quantity=$_POST['ss_Quantity'];
$sp_id=$_POST['s_id'];
$s=$_POST['supp_id'];
mysql_query("INSERT INTO  spares_main_stock (`ss_Quantity`,`ss_Date`,`s_id`,`supp_id`)
VALUES ('$Quantity',NOW(),'$sp_id','$s');")or die(mysql_error());
 $message="You successfully added Spares Quantity into database and Update available Spares Table!!!";
 print"<script>window.alert('$message');window.location='spares_main_stock.php';</script>";
 
$sql1=mysql_query("select * from  spares as sp,available_spares as rs
where sp.s_id=rs.s_id  AND rs.s_id='$sp_id'")
  or die(mysql_error());
$row=mysql_fetch_array($sql1);
$reQuantity=$row['as_Quantity'];
$add=$reQuantity+$Quantity;
if(mysql_num_rows($sql1))
{
mysql_query("UPDATE available_spares SET as_Quantity='$add' WHERE s_id='$sp_id'")or die(mysql_error());
 $message="You successfully added Spares Quantity into database and Update available spares!!!";
 print"<script>window.alert(' $message');window.location='spares_main_stock.php';</script>";
}
else
{
mysql_query("INSERT into available_spares(as_Quantity,s_id)VALUES('$Quantity','$sp_id')")or die(mysql_error());
$message="You successfully added Spares Quantity into database and Update available Spares Table!!!";
 print"<script>window.alert(' $message');window.location='spares_main_stock.php';</script>";
}
?>
</body>

</html>
