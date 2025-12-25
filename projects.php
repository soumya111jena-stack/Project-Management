  <?php
session_start();
if (isset($_SESSION['role']) && isset($_SESSION['id']) && $_SESSION['role'] == "admin") {
 include "DB_connection.php";
 include "app/Model/Project.php";
 include "app/Model/User.php";

 $text = "All Project";
 if (isset($_GET['due_date']) &&  $_GET['due_date'] == "Due Today") {
    $text = "Due Today";
    $projects = get_all_projects_due_today($conn); 
    $num_projects = count_projects_due_today($conn); 


 }else if (isset($_GET['due_date']) && $_GET['due_date'] == "overdue"){
  $text = "Overdue";
  $projects = get_all_projects_Overdue($conn); 
  $num_projects = count_projects_Overdue($conn); 

  }else if (isset($_GET['due_date']) && $_GET['due_date'] == "No Deadline") {
  $text = "No Deadline";
  $projects = get_all_projects_NoDeadline($conn); 
  $num_projects = count_projects_NoDeadline($conn); 
  
  }else{
  $projects = get_all_projects($conn); 
  $num_projects = count_projects($conn); 
  
  }
  $users = get_all_users($conn);

  
?>   
 <!DOCTYPE html>
<html>
<head>

    <title>All Projects</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">

    <link rel="stylesheet" href="CSS/Style.css">
   
</head>
<body> 
    <input type="checkbox" id="checkbox">
    <?php include "inc/header.php" ?>
    <div class="body">
        <?php include "inc/nav.php" ?>
        <section class="section-1">
        <h4 class="title-4">
   
    <a href="projects.php?due_date=Due Today">Due Today</a>
    <a href="projects.php?due_date=Overdue">Overdue</a>
       <a href="projects.php?due_date=NoDeadline">NoDeadline</a>
    <a href="projects.php">All Projects</a>
        </h4>
          <h4 class="title-4"><?=$text?> (<?=$num_projects?>) </h4>
        <?php if (isset($_GET['success'])) {
            ?>
            <div classs="success" role="alert">
                <?php echo stripcslashes($_GET['success']); ?>
            </div>
        <?php } ?>
      <?php if ($projects !=0) {  ?>
      <table class="main-table">
            <tr>
                <th>#</th>
                <th>Title</th>
                <th>Description</th>
                <th>Assigned_to</th>
                 <th>Due date</th>
                 <th>Status</th>
                <th>Action</th>
            </tr>
            <?php $i=0 ; foreach ($projects as $project) { ?>
              <tr>
                <td><?=++$i?></td>  
                <td><?=$project['title']?></td>
                <td><?=$project['description']?></td>
                <td>
                    <?php 

                    foreach ($users as $user) {
                    if($user['id'] == $project['assigned_to']){
                    echo $user['full_name'];
                }} ?>
                </td>
                     <td><?php if($project['due_date'] == "") echo "No Deadline";
                       else echo $project['due_date'];
                 
                   
                     ?></td>
                    <td><?=$project['status']?></td>
                
                    <td>
                    <a href="edit-project.php?id=<?=$project['id']?>" class="edit-btn">Edit</a>
                    <a href="delete-project.php?id=<?=$project['id']?>" class="delete-btn">Delete</a>
                    
                </td>
                    
                </tr>
            <?php } ?>
        </table>  
         <?php }else { ?>
            <h3>Empty</h3>
         <?php }?>


     </section>
                          
       </div>

       <script type="text/javascript">
        var active = document.querySelector("#navList li:nth-child(4)");
        active.classList.add("active");
       </script>
</body>
</html>  
<?php }else{
   $em = "First login";
   header("Location: login.php?error=$em");
   exit();
}
?>   