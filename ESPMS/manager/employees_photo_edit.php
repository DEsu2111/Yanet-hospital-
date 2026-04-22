<center>
<?php
include('umutwe.php');
$id =$_REQUEST['emp_id'];
?>
<?php include('connection.php'); ?>
<div class="hero-unit-table">   
                            <?php
							
                            $query = mysql_query("select * from employees_records where emp_id='$id'") or die(mysql_error());
                            $row = mysql_fetch_array($query);
                            ?>
                         <b>UPDATE EMPLOYEES PHOTO</b>
                         <form class="form-horizontal" method="post" enctype="multipart/form-data">
                             
                                </div>
                                 <div class="control-group">
								 <?php '<td><img src="'.$row['location'].'" width="100" height="100" class="img-rounded"></td>';
								 $location='<td><img src="'.$row['location'].'" width="100" height="100" class="img-rounded"></td>';
								 print"$location";
								 ?>
                                    <label class="control-label" for="input01">Image:</label>
                                    <div class="controls">
                                        <input type="file" name="image" > 
                                    </div>
                                </div>


                                <div class="control-group">
                                    <div class="controls">

                                        <button type="submit" name="update" class="btn btn-success"><i class="icon-save icon-large">
										</i>&nbsp;Update</button>
                                    </div>
                                </div>
                            </form>

                            <?php
                            if (isset($_POST['update'])) {

                              $image = addslashes(file_get_contents($_FILES['image']['tmp_name']));
                                $image_name = addslashes($_FILES['image']['name']);
                                $image_size = getimagesize($_FILES['image']['tmp_name']);
//
                                move_uploaded_file($_FILES["image"]["tmp_name"], "photos/" . $_FILES["image"]["name"]);
                                $location = "photos/" . $_FILES["image"]["name"];

                                mysql_query(" update employees_records set location='$location' where emp_id ='$id'") or die(mysql_query());
                                header('location:view_employees_photo.php');
                            }
                            ?>
</div>
</center>