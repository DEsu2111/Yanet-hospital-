<!DOCTYPE HTML>
<html>
<head>
<link href="css/button_design.css" type="text/css" rel="stylesheet">
</head>
<body>
<center>
<div style="width:300px;height:250px;border:1px #000 solid;margin-top:4px;margin-right:4px;margin-botton:4px;
border-top-left-radius:8px;
border-top-right-radius:8px;border-bottom-left-radius:8px;border-bottom-right-radius:8px;box-shadow: 0 0 8px  #000;
border:2px #099bc5 solid; background-color:#b2b0b0 ">
<br/>
<font size="4" color="#262525"><b>Fill Username and Password</b></font></font><br/>
<br/>
 <form method="post" action="login_exec.php">
 <table>
  <tr><td><font color="#262525"><b>Username:</b></font></td>
  <td> <input type="text" name="username"   placeholder="Username" style="background-color:#666666;border: 1px solid white;" required/>
  <img src="images/uname.png"></td>
  </tr>
  <tr><td><font color="#b2b0b0">ESPMS</font></td></tr>
 <tr><td><font color="#262525"><b>Password:</b></font></td>
 <td><input type="password" name="password" placeholder="Password" style="background-color:#666666;border: 1px solid white;" required/>
 <img src="images/passicon.png"></td>
 </tr>
</table>
<br/><br/>
<center><input id="gobutton" type="submit" value="Login" /></center>
</form>
</div>
</body>
</html>