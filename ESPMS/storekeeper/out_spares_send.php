<html>
<head>
</head>
<body>
<?php
require_once('../connection.php');
$Quantity=$_POST['outs_Quantity'];
$st=$_POST['s_id'];
$em=$_POST['emp_id'];
$user=$_POST['u_id'];
$sql1=mysql_query("select * from  spares as sp,available_spares as rs
where sp.s_id=rs.s_id  AND rs.s_id='$st'")
or die(mysql_error());
$row=mysql_fetch_array($sql1);
$reQuantity=$row['as_Quantity'];
$rest=$reQuantity-$Quantity;
mysql_query("INSERT into out_spares(outs_Quantity,outs_Date,s_id,emp_id,u_id)VALUES
('$Quantity',NOW(),'$st','$em','$user')")or die(mysql_error());

mysql_query("UPDATE available_spares SET as_Quantity='$rest' WHERE s_id='$st'")or die(mysql_error());
$message="You successfully take spares out and avaible spares are updated!!!";
print"<script>window.alert(' $message');window.location='out_spares.php';</script>";
?>
</body>

</html>
