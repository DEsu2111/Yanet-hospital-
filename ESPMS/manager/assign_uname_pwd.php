<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<link href="tcal.css" type="text/css" rel="stylesheet">
<link href="css/button_design.css" type="text/css" rel="stylesheet">
<script src="tcal.js" type="text/javascript"></script>
<script>
function onlyNum(evt) {
  // Usage: onKeyPress="return onlyNum(event)"
  evt = (evt) ? evt : window.event;
  var charCode = (evt.which) ? evt.which : evt.keyCode;

  if (charCode > 31 && (charCode < 48 || charCode > 57)) {
    var status = 'This field accepts numbers only!';
    alert(status);
    return false;
  }
  var status = '';
  return true;
}
</script>
<script>
function validate(form1,email) {
 
   var reg = /^([A-Za-z0-9_\-\.])+\@([A-Za-z0-9_\-\.])+\.([A-Za-z]{2,4})$/;
   var address = document.forms[form1].elements[email].value;
   if(reg.test(address) == false) {
 
      alert('Invalid Email Address');
      return false;
   }
}
</script>
</head>
<body>
<?php
include('connection.php');
$emp=mysql_query("select * from employees_records")or die(mysql_error());
?>
<div style="width:220px;height:400px;border:1px #7a7b78 solid;float:left; overflow:scroll ">
<center>
<div style="width:200px;height:35px;background-color:#b0c248;border:1px #b0c248 solid;border-top-left-radius:8px;
border-top-right-radius:8px;border-bottom-left-radius:8px;border-bottom-right-radius:8px">
<div style="width:190px;height:30px;background-color:#c8d384;border:1px #ebf5ac solid;border-top-left-radius:8px;
border-top-right-radius:8px;border-bottom-left-radius:8px;border-bottom-right-radius:8px;margin-top:1px">
<font color="#435000" size="2" face="Arial, Helvetica, sans-serif">
<b>SYSTEM INFORMATION<br/>
<font color="#000000">----------------------</font>
</b>
</font>
</div>
<br/>
<?php include('system_information.php');?>
</div>
</center>
</div>
<div style="width:480px;height:400px;border:1px #7a7b78 solid;float:right;margin-right:20px ">
<br/>
<center>
<div style="width:460px; background-color:#b0c248;border:1px #b0c248 solid;border-top-right-radius:8px;border-top-left-radius:8px;
border-bottom-right-radius:8px;border-bottom-left-radius:8px">

<font color="#435000"><b>Assign UserName and PassWord</b></font>
<div style="width:400px;background-color:#c8d384;border:1px #ebf5ac solid;border-top-right-radius:8px;border-top-left-radius:8px;
border-bottom-right-radius:8px;border-bottom-left-radius:8px; ">
<form action="assign_uname_pwd_send.php" method="post">
<table>
<tr>
<td><font color="#212b00" size="2" ><b>Select Employees Name*</b></font></td>
		<td><select name="emp_id" style="width:340" required/><?php  while($row=mysql_fetch_array($emp))
{ ?>
<option value="<?php print$row['emp_id']; ?>"><?php print$row['emp_fname'].'--'.$row['emp_lname'];
?>
<?php
}?></td>
</tr>
<tr>
<td><font color="#212b00" size="2">Username*:</font></td><td><input type="text" name="username" placeholder="Username" required/> </td></tr>
<tr>
<td><font color="#212b00" size="2">Password*:</font></td><td><input type="password" name="password" placeholder="Password" required/>
<img  src="./images/passicon.png" alt=""> </td></tr>
<tr>
<td><font color="#212b00" size="2">Confirm Password*:</font></td><td><input type="password" name="confpassword" placeholder="Confirm Password" required/>
<img  src="./images/passicon.png" alt=""> </td></tr>
<tr>
<td><font color="#212b00" size="2">Function*:</font></td><td>
<select name="function" required/>
<option>manager
<option>storekeeper
</select> </td></tr>

</table>
<center><input id="gobutton" type="submit" name="Submit" value="Submit" />
</center>
</form>
</div>
<font color="#435000" size="1" face="Arial, Helvetica, sans-serif">
<b>---------------------------------------------<br/>
Ewsa Spare Parts Management System</b>
</font>
</center>
</div>

</div>
</body>
</html>
