<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<title></title>
<link href="../storekeeper/css/report.css" type="text/css" rel="stylesheet">
<link href="tcal.css" type="text/css" rel="stylesheet">
<script type="text/javascript" src="tcal.js"></script> 
<script type="text/javascript">
function printF(printData)
{
	var a = window.open ('',  '',"status=1,scrollbars=1, width=760,height=800");
	a.document.write(document.getElementById(printData).innerHTML.replace(/<a\/?[^>]+>/gi, ''));
	a.document.close();
	a.focus();
	a.print();
	a.close();
}
</script>
</head>
<body>
<center>
<?php
 include('connection.php');
 $s=$_REQUEST['supp_id'];
 $re=mysql_query(" select * from supplier_records where supp_id='$s'")or die(mysql_error());
 $user=mysql_fetch_array($re);
$supp1=$user['supp_fname'];
$supp2=$user['supp_lname'];
if(isset($_REQUEST['between']))
{
  $one=$_REQUEST['date1'];
$two=$_REQUEST['date2'];
// get results from database
        $result = mysql_query("SELECT * from  spares as s,  spares_main_stock as sm,supplier_records as sr 
		where sm.s_id= s.s_id AND sr.supp_id=sm.supp_id AND sr.supp_id='$s' AND sm.ss_Date between '$one' and '$two'")
                or die(mysql_error());
?>
<a href="#"  onClick="printF('printData')" title="Print this page"><img src="../storekeeper/print_icon.JPG" width="40px" height="40"></a>
<div id="printData">
<b>Start Date:<?php print"$one"; ?>.....End Date:<?php print"$two";?>
<br/>
<font size="2">
<center>Ewsa Spare parts management system<br/>
Phone:0783744745/0722343210<br/>
Email:ewsa@yahoo.co.uk<br/>
Fax:37Kigali-Rwanda</b><br/></center>
<table width="900px" border="0"      bgcolor="#41a7c5"  >
 <tr class="tr_head"><th>Spares</th><th>Quantity</th><th>Unit Price</th><th>Total Price</th></tr>


<?php
        // connect to the database



     // loop through results of database query, displaying them in the table
while($row = mysql_fetch_array( $result )) {
$id = $row['s_id'];
$total=$row['price']*$row['ss_Quantity'];
			    ?><tr id="tr">
				<?php
              				echo '<td>'.' ' . $row['s_name'] . '</td>';
				 echo '<td>' . $row['ss_Quantity']. '</td>';
				 echo '<td>' . $row['price'] .'Rwf'. '</td>';
				echo '<td>' .$total .'Rwf' . '</td>';
								
                               echo "</tr>";
        }

        // close table>

?>
</table>
<?php
}
else
{
$message="Back!!";
print"<script>window.alert('$message');window.location='out_spares_bf_date.php';</script>";
?>
<?php
}?>
<br/>
<font size="2"><b>Supplied by:<?php print"$supp2";print"--";print"$supp1";?></b></font>
</center>
</body>
</head>