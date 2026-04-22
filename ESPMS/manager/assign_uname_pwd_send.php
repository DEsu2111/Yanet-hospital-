<?php
require_once('connection.php');
$emp=$_POST['emp_id'];
$fct=$_POST['function'];
$username=$_POST['username'];
$newpassword=$_POST['password'];
$confpassword=$_POST['confpassword'];
if ($newpassword!=$confpassword)
 {
echo '<script>alert("Password not much. Retry");
				window.location.href="assign_uname_pwd.php"</script>';
 }
  $select=mysql_query("select * from  users_records where username='$username' AND password='$newpassword'")or die(mysql_error());
if(mysql_num_rows($select))
{
$message="PassWord you use is already exist.Try another one!!";
 print"<script>window.alert(' $message');window.location='assign_uname_pwd.php';</script>";
 ?>
<?php
}
  else
  {
   $save=mysql_query("INSERT INTO  users_records(username,password,function,emp_id)
			VALUES ('$username','$newpassword','$fct','$emp')");

                       echo '<script>alert("Your password has  been Created, now you can login using your new password");
				window.location.href="assign_uname_pwd.php"</script>';

}
?>

