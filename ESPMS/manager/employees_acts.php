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
 $e=$_REQUEST['emp_id'];
 $re=mysql_query(" select * from employees_records where emp_id='$e'")or die(mysql_error());
 $user=mysql_fetch_array($re);
$emp1=$user['emp_fname'];
$emp2=$user['emp_lname'];
// get results from database
$result = mysql_query("SELECT * from  spares as s,  out_spares as ou,employees_records as em 
		where s.s_id= ou.s_id AND em.emp_id=ou.emp_id AND ou.emp_id='$e'")
                or die(mysql_error());
?>
<a href="#"  onClick="printF('printData')" title="Print this page"><img src="../storekeeper/print_icon.JPG" width="40px" height="40"></a>
<div id="printData">
<br/>
<font size="2">
<center>Ewsa Spare parts management system<br/>
Phone:0783744745/0722343210<br/>
Email:ewsa@yahoo.co.uk<br/>
Fax:37Kigali-Rwanda</b><br/></center>
<table width="700px" border="0"      bgcolor="#41a7c5"  >
 <tr class="tr_head"><th>Supplied Spares</th><th>Supplied Quantity</th><th>Unit Price</th><th>Total Price</th><th>Supplied Date</th></tr>


<?php
        // connect to the database



     // loop through results of database query, displaying them in the table
while($row = mysql_fetch_array( $result )) {
$id = $row['emp_id'];
$total=$row['price']*$row['outs_Quantity'];
			    ?><tr id="tr">
				<?php
              				echo '<td>'.' ' . $row['s_name'] . '</td>';
				 echo '<td>' . $row['outs_Quantity']. '</td>';
				 echo '<td>' . $row['price'] .'Rwf'. '</td>';
				echo '<td>' .$total .'Rwf' . '</td>';
				echo '<td>' . $row['outs_Date']. '</td>';
				
								
                               echo "</tr>";
        }

        // close table>

?>
</table>
<?php
?>
<br/>
<font size="2"><b>Taken by:<?php print"$emp2";print"--";print"$emp1";?></b></font>
</center>
</body>
</head>