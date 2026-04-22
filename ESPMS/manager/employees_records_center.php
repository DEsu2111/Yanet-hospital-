<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
</head>
<body>
<b>1.Number of Employees:&nbsp;
<font color="#CC0000"><b>
<b><?php
include('connection.php');
$qry = mysql_query("SELECT count(emp_id) FROM employees_records");
while($row = mysql_fetch_array($qry)) {
echo $row[0];}?>&nbsp;</b></font><br/>
<b>-Male:&nbsp;
<font color="#CC0000"><b>
<b><?php
include('connection.php');
$qry = mysql_query("SELECT count(emp_id) FROM employees_records where emp_gender='Male'");
while($row = mysql_fetch_array($qry)) {
echo $row[0];}?>&nbsp;</b></font><br/>
<b>-Female:&nbsp;
<font color="#CC0000"><b>
<b><?php
include('connection.php');
$qry = mysql_query("SELECT count(emp_id) FROM employees_records where emp_gender='Female'");
while($row = mysql_fetch_array($qry)) {
echo $row[0];}?>&nbsp;</b></font><br/>
<hr>
<b>2.System Users:&nbsp;
<font color="#CC0000"><b>
<b><?php
include('connection.php');
$qry = mysql_query("SELECT count(u_id) FROM users_records");
while($row = mysql_fetch_array($qry)) {
echo $row[0];}?>&nbsp;</b></font><br/>
<b>-Storekeeper:&nbsp;
<font color="#CC0000"><b>
<b><?php
include('connection.php');
$qry = mysql_query("SELECT count(u_id) FROM users_records where function='storekeeper'");
while($row = mysql_fetch_array($qry)) {
echo $row[0];}?>&nbsp;</b></font><br/>
<b>-Manager:&nbsp;
<font color="#CC0000"><b>
<b><?php
include('connection.php');
$qry = mysql_query("SELECT count(u_id) FROM users_records where function='manager'");
while($row = mysql_fetch_array($qry)) {
echo $row[0];}?>&nbsp;</b></font><br/>
<hr>
<b>3.Number of Suppliers:&nbsp;
<font color="#CC0000"><b>
<b><?php
include('connection.php');
$qry = mysql_query("SELECT count(emp_id) FROM employees_records where emp_gender='Female'");
while($row = mysql_fetch_array($qry)) {
echo $row[0];}?>&nbsp;</b></font><br/>
<hr/>
<font color="#CC0000"><b>Employees Records</b></font>
<br/>
<?php include('view_employees_center.php');?>

</body>
</html>
