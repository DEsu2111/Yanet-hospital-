<html>
<body bgcolor="#fff">
<?php
include('connection.php');
if (!isset($_FILES['image']['tmp_name'])) {
	echo "";
	}else{
	$file=$_FILES['image']['tmp_name'];
	$image= addslashes(file_get_contents($_FILES['image']['tmp_name']));
	$image_name= addslashes($_FILES['image']['name']);
			
			move_uploaded_file($_FILES["image"]["tmp_name"],"photos/" . $_FILES["image"]["name"]);
			$fname=$_POST['emp_fname'];
			$lname=$_POST['emp_lname'];
			$phone=$_POST['emp_phone'];
			$email=$_POST['emp_email'];
			$gender=$_POST['emp_gender'];
			$dob=$_POST['emp_dob'];
			$date1 = date("Y-m-d");
			$diff = abs(strtotime($date1) - strtotime($dob));
$years = floor($diff / (365*60*60*24));
			$location="photos/" . $_FILES["image"]["name"];
							if (!preg_match('/^([0]7)?[0-9]{8}$/i',$phone) ) {
$error=" you entered the invalid phone number, Please verify it, then try again!";
print"<script>window.alert('$error');window.location='employee_reg.php';</script>";
}
 else{
  $phone1="+25".$phone;
 $select=mysql_query("select * from  employees_records where emp_phone='$phone'")or die(mysql_error());
if(mysql_num_rows($select))
{
$message="Employee already exist!!";
 print"<script>window.alert(' $message');window.location='employee_reg.php';</script>";
 ?>
<?php
}
elseif($years>="18"){

			//$save=mysql_query("INSERT INTO criminal_record (location, caption) VALUES ('$location','$caption')");
			$save=mysql_query("INSERT INTO  employees_records(emp_fname,emp_lname,emp_phone,emp_email,emp_gender,
			emp_dob,emp_regdate,emp_status,location)
			VALUES ('$fname','$lname','$phone','$email','$gender','$dob',NOW(),'actif','$location')");
			$message="you successfully added new employee!!";
 print"<script>window.alert(' $message');window.location='employees_reg.php';</script>";
 }
else{
$message="You are not allowed to be registered as Employee to this System because your age is less than 18 Years old!!";
 print"<script>window.alert(' $message');window.location='employees_reg.php';</script>";
} 
 }
}
 ?>
 </body>
 </html>