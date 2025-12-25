<?php
session_start();
if (isset($_SESSION['role']) && isset($_SESSION['id'])) {

 include "DB_connection.php";
 include "app/Model/Project.php";
 include "app/Model/User.php";

 if ($_SESSION['role'] == "admin"){
  $todaydue_projects = count_projects_due_today($conn); 
  $overdue_projects = count_projects_Overdue($conn); 
 $nodeadline_projects = count_projects_NoDeadline($conn); 
 $num_projects = count_projects($conn);
  $num_users = count_users($conn);
  $pending = count_pending_projects($conn);
  $in_progress = count_in_progress_projects($conn);
  $Completed = count_Completed_projects($conn);
}else {
      $num_my_projects =  count_my_projects($conn, $_SESSION['id']);
      $overdue_projects = count_my_projects_Overdue($conn, $_SESSION['id']); 
      $nodeadline_projects = count_my_projects_NoDeadline($conn, $_SESSION['id']); 
       $pending = count_my_pending_projects($conn, $_SESSION['id']);
        $in_progress = count_my_in_progress_projects($conn, $_SESSION['id']);
          $Completed = count_my_Completed_projects($conn, $_SESSION['id']);
}
 ?>   
 <!DOCTYPE html>
<html lang="en">
<head>

    <title>Dashboard</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="css/Style.css">
    </head>
<body>
    <input type="checkbox" id="checkbox">
    <?php include "inc/header.php" ?>
    <div class="body">
        <?php include "inc/nav.php" ?>
        <section class="section-1">
     
         <?php if ($_SESSION['role'] == "admin")  { ?>
           <div>
          <div class="dashboard">
          <div class="dashboard-item">
           <i class="fa fa-users"></i> 
           <span><?=$num_users?> Employee(s)</span> 
         </div>
           <div class="dashboard-item">
           <i class="fa fa-tasks"></i> 
           <span><?=$num_projects?> All Projects</span> 
         </div>

           <div class="dashboard-item">
           <i class="fa fa-window-close-o"></i> 
           <span><?=$overdue_projects?> Overdue</span> 
         </div>
         
           <div class="dashboard-item">
           <i class="fa fa-clock-o"></i> 
           <span><?=$nodeadline_projects?> No Deadline</span> 
         </div>
        
           <div class="dashboard-item">
           <i class="fa fa-calendar"></i> 
           <span><?=$todaydue_projects?> Due Today</span> 
         </div>
        
           <div class="dashboard-item">
           <i class="fa fa-bell"></i> 
           <span><?=$overdue_projects?>Notifications</span> 
         </div>
         <div class="dashboard-item">
           <i class="fa fa-square-o"></i> 
           <span><?=$pending?> pending</span> 
         </div>
          <div class="dashboard-item">
           <i class="fa fa-spinner"></i> 
           <span><?=$in_progress?> in progress</span> 
         </div>
          <div class="dashboard-item">
           <i class="fa fa-check-square-o"></i> 
           <span><?=$Completed?> Completed</span> 
         </div>
       </div>
       <?php  }else{ ?>
          <div class="dashboard">
          <div class="dashboard-item">
           <i class="fa fa-tasks"></i> 
           <span><?=$num_my_projects?> My Projects</span> 
         </div>

           <div class="dashboard-item">
           <i class="fa fa-window-close-o"></i> 
           <span><?=$overdue_projects?> Overdue</span> 
         </div>
         
           <div class="dashboard-item">
           <i class="fa fa-clock-o"></i> 
           <span><?=$nodeadline_projects?> No Deadline</span> 
         </div>
        <div class="dashboard-item">
           <i class="fa fa-square-o"></i> 
           <span><?=$pending?> pending</span> 
         </div>
          <div class="dashboard-item">
           <i class="fa fa-spinner"></i> 
           <span><?=$in_progress?> in progress</span> 
         </div>
          <div class="dashboard-item">
           <i class="fa fa-check-square-o"></i> 
           <span><?=$Completed?> Completed</span> 
         </div>
       </div>

       <?php } ?>
         </section>             
       </div>

       <script type="text/javascript">
        var active = document.querySelector("#navList li:nth-child(1)");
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