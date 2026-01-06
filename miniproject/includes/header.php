<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['user_name'])){
}

?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lost & Found Portal</title>
  
  
   <script src="https://cdn.tailwindcss.com"></script>
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css"
  />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap"
    rel="stylesheet"/>
    <link href="css/headerstyle.css" rel="stylesheet"/>
    </head>
<body class="bg-[#d3eaff]">
  <!-- Navbar -->
  <nav class="bg-[#192c47] text-white flex items-center justify-between px-8 py-4">
    <div class="flex items-center space-x-2">
      <div class="bg-[#4a90e2] rounded-md p-2 relative w-10 h-12 flex justify-center items-center">
        <i class="fas fa-search text-white text-lg"></i>
        <div class="absolute bottom-0 right-1 bg-white text-[#1a4ea0] text-[10px] font-bold rounded-sm px-[2px] leading-none select-none">
          <a href="index.php"></a>
        </div>
      </div>
      <span class="font-extrabold text-lg select-none">FindUrStuff</span>
    </div>
    <ul class="flex space-x-14 text-mm font-normal select-none">
      <li class="cursor-pointer  hover:text-[#4a90e2]"><a href="index.php">Home</a></li>
      <li class="cursor-pointer hover:text-[#4a90e2] "><a href="report_lost.php">Report Lost</a></li>
      <li class="cursor-pointer hover:text-[#4a90e2] "><a href="report_found.php">Report Found</a></li>
      <li class="cursor-pointer hover:text-[#4a90e2] "><a href="browse_items.php">Browse Items</a></li>
       <?php if(isset($_SESSION['user_id'])) { ?>
          
            <li class="dropdown">
              <button class="dropbtn">
                <div class="user-avatar">
                  <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                </div>
                <span><?php echo $_SESSION['user_name']; ?></span>
                <i class="fas fa-chevron-down"></i>
              </button>
         <?php     if($_SESSION['role']=='user')
         {?>
              <div class="dropdown-content">
                <a href="dashboard.php">
         
                  <i class="fas fa-user"></i>
                  <span>Dashboard</span>
                </a>
        <?php }
         else{?>
<div class="dropdown-content">
                <a href="admin_panel.php">
         
                  <i class="fas fa-user"></i>
                  <span>Dashboard</span>
                </a>

        <?php }?>
                <a href="logout.php" style="color: #dc3545;">
                  <i class="fas fa-sign-out-alt"></i>
                  <span>Logout</span>
                </a>
                 </div>
                </li>
            
        
    </ul>
    
     <?php } else { ?>
        <button class="bg-[#2a6adf] px-5 py-2 rounded-md text-white font-semibold text-sm hover:bg-[#1f4dbf] transition"> <a href="login.php" > 
     Login
     </a> </button>
    <button class="bg-[#2a6adf] px-5 py-2 rounded-md text-white font-semibold text-sm hover:bg-[#1f4dbf] transition">       
            <a href="signup.php" >Sign Up</a>
           </button>
            <?php } ?>
       
     
    
  </nav>
 
        </body>
        </html>
