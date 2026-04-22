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

<font color="#435000"><b>Employees Registration</b></font>
<div style="width:400px;background-color:#c8d384;border:1px #ebf5ac solid;border-top-right-radius:8px;border-top-left-radius:8px;
border-bottom-right-radius:8px;border-bottom-left-radius:8px; ">
<form action="employee_reg_send.php" method="post" enctype="multipart/form-data" name="form1" id="form1" onsubmit="javascript:return validate('form1','emp_email');">

<table>
<tr>
<td><font color="#212b00" size="2">Firstname*:</font></td><td><input type="text" name="emp_fname" placeholder="firstname" required/> </td></tr>
<tr><td><font color="#212b00" size="2">Lastname*:</font></td><td><input type="text" name="emp_lname" placeholder="Lastname" required/> </td></tr>
<tr>
<td><font color="#212b00" size="2">PhoneNumber*:</font></td><td><input type="text" name="emp_phone" placeholder="Ex:0783744743" maxlength="12" onKeyPress="return onlyNum(event)" required/> </td></tr>
<tr><td><font color="#212b00" size="2">Email*:</font></td><td><input type="text" id="emp_email" name="emp_email" placeholder="espms@gmail.com" required/> </td></tr>
<tr><td><font color="#212b00" size="2">Gender*:</font></td><td>
Male:<input type="radio" name="emp_gender" value="Male" required/>
Female:<input type="radio" name="emp_gender" value="Female" required/>
</td></tr>
<tr><td><font color="#212b00" size="2">DateofBirth*:</font></td><td><input type="text" class="tcal" name="emp_dob" placeholder="S.1995,EX:1995-01-01" required/> </td></tr>
<tr><td><font color="#212b00" size="2">Add Photo*:</font></td><td><input type="file" name="image" class="font" required/> </td></tr>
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
