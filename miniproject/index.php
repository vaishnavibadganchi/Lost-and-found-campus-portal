<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Lost & Found Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <script src="https://cdn.tailwindcss.com"></script>
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css"
  />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap"
    rel="stylesheet"/>
<link href="css/homestyle.css"  rel="stylesheet"/>
</head>
<body class="bg-[#d3eaff]">
  <?php include("includes/header.php"); ?>
    
<main class="max-w-7xl mx-auto px-8 py-16 flex flex-col lg:flex-row items-center justify-between gap-12">
   
    <section class="max-w-xl flex flex-col gap-6">
      <h1 class="text-5xl font-extrabold text-[#192c47] leading-[1.1]">
        Lost Something?<br />
        Let's Help You <span class="text-[#2a6adf]">Trace It Back.</span>
      </h1>
      <p class="text-[#6b7280] text-lg font-normal leading-relaxed">
        A secure and efficient system to report and recover lost items on
        campus. Connect with fellow students and get your belongings back
        safely.
      </p>
      <div class="flex gap-6">
       <a href="report_lost.php">  <button
          class="bg-[#2a6adf] text-white font-semibold text-base rounded-md px-8 py-4 flex items-center gap-2 hover:bg-[#153d7a] transition"
        >
         <i class="fas fa-search"></i>
          Report Lost
        </button></a>
       <a href="report_found.php">  <button
          class="border border-[#1a4ea0] text-[#1a4ea0] font-semibold text-base rounded-md px-8 py-4 flex items-center gap-2 hover:bg-[#e6f0ff] transition"
        >
          <i class="fas fa-plus"></i>
          Report Found
        </button></a>
      </div>
      
        
      </div>
    </section>

    <section class="relative flex justify-center items-center ">
      
       <div class="Hero-img">
        <img height="430px" width="430px" src="img/Capture.PNG">
       </div>
    </section>
  </main>
 
<main class="max-w-7xl mx-auto px-8 py-16 flex flex-col lg:flex-row items-center justify-between gap-12">
   <section class="how-it-works">
        <h2 class="section-title">How It Works</h2>
        <div class="steps-container   ">
            <div class="step-card rounded-lg rounded-xl shadow-md p-8">
                <div class="step-number">1</div>
                <h3 class="feature-title">Report</h3>
                <p class="feature-description">Report your lost item or register an item you've found on campus.</p>
            </div>
            <div class="step-card rounded-lg rounded-xl shadow-md p-8">
                <div class="step-number">2</div>
                <h3 class="feature-title">Search</h3>
                <p class="feature-description">Browse through the items or wait for a match to be found.</p>
            </div>
            <div class="step-card rounded-lg rounded-xl shadow-md p-8">
                <div class="step-number">3</div>
                <h3 class="feature-title">Connect</h3>
                <p class="feature-description">Get in touch with the finder/owner and arrange to collect your item.</p>
      </div>
    </div>
  </section>
      </main>
 
  <!-- index4-->
  <main class="flex-grow px-6 sm:px-10 py-16 max-w-7xl mx-auto">
    <section class="text-center max-w-3xl mx-auto mb-16">
      <h1 class="text-[#1f2f4d] font-extrabold text-3xl sm:text-4xl mb-3 select-none">
        Why Choose FindUrStuff?
      </h1>
      <p class="text-[#5f6d7e] text-lg sm:text-xl font-normal leading-relaxed select-none">
        The most trusted and efficient lost &amp; found platform designed
        specifically for college campuses
      </p>
    </section>

    <section class="grid grid-cols-1 sm:grid-cols-3 gap-8">
      <!-- Card 1 -->
      <article
        class="bg-white rounded-xl shadow-md p-8 flex flex-col select-none"
        aria-label="Secure & Verified feature card"
      >
        <div class="w-12 h-12 bg-[#e8f1fc] rounded-lg flex items-center justify-center mb-6">
          <svg
            xmlns="http://www.w3.org/2000/svg"
            class="h-6 w-6 text-[#1f4ea8]"
            fill="currentColor"
            viewBox="0 0 24 20"
          >
            <path
              d="M12 2L4 5v6c0 5 3.8 9.7 8 11 4.2-1.3 8-6 8-11V5l-8-3z"
            />
          </svg>
        </div>
        <h2 class="text-[#1f2f4d] font-semibold text-lg mb-3">Secure & Verified</h2>
        <p class="text-[#5f6d7e] text-sm mb-6 leading-relaxed">
          All users are verified students with college admin for maximum security.
        </p>
       <hr class="border-t border-gray-200"/>
      </article>

      <!-- Card 2 -->
      <article
        class="bg-white rounded-xl shadow-md p-8 flex flex-col select-none"
        aria-label="Fast Matching feature card"
      >
        <div class="w-12 h-12 bg-[#e8f1fc] rounded-lg flex items-center justify-center mb-6">
          <svg
            xmlns="http://www.w3.org/2000/svg"
            class="h-6 w-6 text-[#1f4ea8]"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            viewBox="0 0 24 20"
          >
            <circle cx="12" cy="12" r="10" />
            <polyline points="12 6 12 12 16 14" />
            <path d="M8 12a4 4 0 0 1 8 0" />
          </svg>
        </div>
        <h2 class="text-[#1f2f4d] font-semibold text-lg mb-3">Community Driven</h2>
        <p class="text-[#5f6d7e] text-sm mb-6 leading-relaxed">
         We rely on our users to help build a trusted and connected community for lost and found items.
        </p>
       <hr class="border-[#eaeaea] mb-6" />
      </article>

      <!-- Card 3 -->
      <article
        class="bg-white rounded-xl shadow-md p-8 flex flex-col select-none"
        aria-label="High Success Rate feature card"
      >
        <div class="w-12 h-12 bg-[#e8f1fc] rounded-lg flex items-center justify-center mb-6">
          <svg
            xmlns="http://www.w3.org/2000/svg"
            class="h-6 w-6 text-[#1f4ea8]"
            fill="currentColor"
            viewBox="0 0 24 20"
          >
            <path
              d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"
            />
          </svg>
        </div>
        <h2 class="text-[#1f2f4d] font-semibold text-lg mb-3">High Success Rate</h2>
        <p class="text-[#5f6d7e] text-sm mb-6 leading-relaxed">
           reported items are successfully reunited with their owners by easy messging and conversation .
        </p>
        <hr class="border-[#eaeaea] mb-6" />
       
      </article>
    </section>
  </main>

 
   <main class="max-w-7xl mx-auto px-6 py-10 grid grid-cols-1 md:grid-cols-3 gap-8">
   <!-- Card 1 -->
   <section class="bg-white rounded-xl p-8 shadow-md flex flex-col space-y-4 max-w-md mx-auto md:mx-0">
    <div class="w-12 h-12 bg-[#e6f0fc] rounded-lg flex items-center justify-center">
     <i class="fas fa-envelope text-[#1e6de0] text-xl">
     </i>
    </div>
    <h3 class="font-semibold text-[#0f172a] text-lg">
     Smart Notifications
    </h3>
    <p class="text-[#475569] text-sm leading-relaxed">
     Get instant notifications when potential matches are found for your lost items.
    </p>
    <hr class="border-t border-gray-200"/>
    <div>
    
     
    </div>
   </section>
   <!-- Card 2 -->
   <section class="bg-white rounded-xl p-8 shadow-md flex flex-col space-y-4 max-w-md mx-auto md:mx-0">
    <div class="w-12 h-12 bg-[#e6f0fc] rounded-lg flex items-center justify-center">
     <i class="fas fa-check-circle text-[#1e6de0] text-xl">
     </i>
    </div>
    <h3 class="font-semibold text-[#0f172a] text-lg">
     Easy to Use
    </h3>
    <p class="text-[#475569] text-sm leading-relaxed">
     Simple, intuitive interface designed specifically for busy college students.
    </p>
    <hr class="border-t border-gray-200"/>
    
   </section>
   <!-- Card 3 -->
   <section class="bg-white rounded-xl p-8 shadow-md flex flex-col space-y-4 max-w-md mx-auto md:mx-0">
    <div class="w-12 h-12 bg-[#e6f0fc] rounded-lg flex items-center justify-center">
     <i class="fas fa-list-alt text-[#1e6de0] text-xl">
     </i>
    </div>
    <h3 class="font-semibold text-[#0f172a] text-lg">
     Detailed Reports
    </h3>
    <p class="text-[#475569] text-sm leading-relaxed">
     Comprehensive reporting system with photos, descriptions, and location tracking.
    </p>
    <hr class="border-t border-gray-200"/>
   
   </section>
  </main>
  <section class="max-w-4xl mx-auto bg-white rounded-xl p-10 mt-16 mb-20 shadow-md text-center">
   <h2 class="font-extrabold text-[#0f172a] text-xl mb-3">
    Ready to Get Started?
   </h2>
   <p class="text-[#475569] text-sm mb-8 max-w-md mx-auto">
    Join thousands of students who have successfully recovered their lost items through FindUrStuff.
   </p>
   <div class="flex flex-col sm:flex-row justify-center gap-4 max-w-md mx-auto">
    <a href="report_lost.php"> <button class="bg-[#1e6de0] text-white font-semibold rounded-md px-8 py-3 hover:bg-[#155abf] transition">
     Report Lost Item
    </button></a>
  <a href="browse_items.php">   <button class="border border-[#1e6de0] text-[#1e6de0] font-semibold rounded-md px-8 py-3 hover:bg-[#e6f0fc] transition">
     Browse Found Items
    </button></a>
   </div>
  </section>
  
  
 
  <div class="bg-[#cce6ff] h-12 w-full"></div>

  <!-- Footer Main -->
    <?php include("includes/footer.php"); ?>
</body>
</html>
