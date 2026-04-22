<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog - Yanet Hospital</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }

        .post img {
            transition: transform 0.3s ease;
        }

        .post img:hover {
            transform: scale(1.05);
        }

        .read-more-content {
            display: none;
            transition: all 0.3s ease;
        }

        .post {
            transition: box-shadow 0.3s ease;
        }

        .post:hover {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        nav ul li a {
            transition: background-color 0.3s ease;
        }

        nav ul li a:hover {
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 5px;
        }
    </style>
</head>

<body class="bg-gray-100">
    <header class="bg-blue-600 text-white shadow-lg">
        <div class="container mx-auto px-4 py-4 flex flex-col items-center">
            <img src="images/logo.jpg" alt="Yanet Hospital Logo" height="120px" width="120px" class="mb-2">
            <div class="text-2xl font-bold">Yanet Hospital</div>
            <nav class="mt-4">
                <ul class="flex space-x-6">
                    <li><a href="index.php" class="px-2 py-1 font-semibold">Home</a></li>
                    <li><a href="services.php" class="px-2 py-1 font-semibold">Services</a></li>
                    <li><a href="contact.php" class="px-2 py-1 font-semibold">Contact</a></li>
                    <li><a href="blog.php" class="px-2 py-1 font-semibold">Blog</a></li>
                    <li><a href="login.php" class="px-2 py-1 font-semibold"><?php echo isset($_SESSION['user_id']) ? 'Logout' : 'Login'; ?></a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container mx-auto px-4 py-12">
        <section class="bg-white rounded-lg shadow-lg p-8">
            <h2 class="text-3xl font-semibold text-gray-800 mb-6">Latest Posts</h2>
            <article class="post bg-gray-50 rounded-lg p-6 mb-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4">5 Tips for Healthy Living</h3>
                <h2 class="text-lg font-semibold text-gray-700">images 1</h2>
                <a href="images/yanet1.jpg" data-lightbox="post-1" data-title="Healthy Living Image 1">
                    <img src="images/yanet1.jpg" alt="Specialists" class="w-full h-64 object-cover rounded-lg mb-4">
                </a>
                <h2 class="text-lg font-semibold text-gray-700">images 1</h2>
                <a href="images/yanet9.jpg" data-lightbox="post-1" data-title="Healthy Living Image 2">
                    <img src="images/yanet9.jpg" alt="Specialists" class="w-full h-64 object-cover rounded-lg mb-4">
                </a>
                <h2 class="text-lg font-semibold text-gray-700">images 1</h2>
                <a href="images/yanet6.jpg" data-lightbox="post-1" data-title="Healthy Living Image 3">
                    <img src="images/yanet6.jpg" alt="Specialists" class="w-full h-64 object-cover rounded-lg mb-4">
                </a>
                <p class="text-gray-600 mb-4">Lorem ipsum dolor sit amet consectetur adipisicing elit.
                    cessitatibus nostrum facere delectus est cumque culpa iusto earum, amet aliquam? Nesciunt?Lorem ipsum dolor sit amet consectetur adipisicing elit. Minima, ut corrupti. Nam cupiditate recusandae sapiente deserunt fugit quae necessitatibus nostrum facere delectus est cumque culpa iusto earum, amet aliquam? Nesciunt?</p>
                <a href="#" class="read-more-toggle text-blue-600 font-semibold hover:underline">Read more</a>
                <div class="read-more-content mt-4">
                    <a href="images/yanet16.jpg" data-lightbox="post-1" data-title="Healthy Living Image 4">
                        <img src="images/yanet16.jpg" alt="Specialists" class="w-full h-64 object-cover rounded-lg mb-4">
                    </a>
                    <h2 class="text-lg font-semibold text-gray-700">images 1</h2>
                    <a href="images/yanet15.jpg" data-lightbox="post-1" data-title="Healthy Living Image 5">
                        <img src="images/yanet15.jpg" alt="Specialists" class="w-full h-64 object-cover rounded-lg mb-4">
                    </a>
                    <h2 class="text-lg font-semibold text-gray-700">images 1</h2>
                    <a href="images/yanet11.jpg" data-lightbox="post-1" data-title="Healthy Living Image 6">
                        <img src="images/yanet11.jpg" alt="Specialists" class="w-full h-64 object-cover rounded-lg mb-4">
                    </a>
                    <p class="text-gray-600">Additional tips for maintaining a healthy lifestyle...Lorem ipsum dolor sit amet consectetur adipisicing elit.
                        Minima, ut corrupti. Nam cupiditate recusandae sapiente deseru
                        nt fugit quae necessitatibus
                        nostrum facere delectus est cumque culpa iusto earum,
                        amet aliquam? Nesciunt?
                        Lorem ipsum dolor sit amet consectetur adipisicing elit. Minima, ut corrupti. Nam cupiditate recusandae sapiente deserunt fugit quae necessitatibus nostrum facere delectus est cumque culpa iusto earum, amet aliquam? Nesciunt?Lorem ipsum dolor sit amet consectetur adipisicing elit. Minima, ut corrupti. Nam cupiditate recusandae sapiente deserunt fugit quae necessitatibus nostrum </p>
                </div>
            </article>
            <article class="post bg-gray-50 rounded-lg p-6 mb-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">How to Manage Your Appointments Effectively</h2>
                <p class="text-gray-600 mb-4">Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>
                <a href="#" class="read-more-toggle text-blue-600 font-semibold hover:underline">Read more</a>
                <div class="read-more-content mt-4">
                    <a href="images/yanet 4.jpg" data-lightbox="post-2" data-title="Appointment Management">
                        <img src="images/yanet 4.jpg" alt="Specialists" class="w-full h-64 object-cover rounded-lg mb-4">
                    </a>
                    <p class="text-gray-600">People Centerd
                        Yanet Internal Medical Cenetr is the flagship of the Liyana Healthcare . Our goal is to provide the community with access to quality and cost-effective healthcare services in a considerate, thoughtful setting.

                        As we seek to continuously improve quality, we take great pride in caring for the community as our family, which includes creating the best possible environment for everyone associated with Liyana Healthcare, including our patients and staff. As we are considered one of the main centres of referral for quality Healthcare in Ethiopia, we are devoted to giving our patients the best service to keep well and to seriously help them feel better.</p>
                </div>
            </article>
            <h1 class="text-3xl font-semibold text-gray-800 mb-6">Latest Posts</h1>
            <article class="post bg-gray-50 rounded-lg p-6 mb-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4">5 Tips for Healthy Living</h3>
                <a href="images/yanet1.jpg" data-lightbox="post-3" data-title="Healthy Living Image 1">
                    <img src="images/yanet1.jpg" alt="Specialists" class="w-full h-64 object-cover rounded-lg mb-4">
                </a>
                <h2 class="text-lg font-semibold text-gray-700">images 1</h2>
                <a href="images/yanet9.jpg" data-lightbox="post-3" data-title="Healthy Living Image 2">
                    <img src="images/yanet9.jpg" alt="Specialists" class="w-full h-64 object-cover rounded-lg mb-4">
                </a>
                <h2 class="text-lg font-semibold text-gray-700">images 1</h2>
                <a href="images/yanet6.jpg" data-lightbox="post-3" data-title="Healthy Living Image 3">
                    <img src="images/yanet6.jpg" alt="Specialists" class="w-full h-64 object-cover rounded-lg mb-4">
                </a>
                <h2 class="text-lg font-semibold text-gray-700">images 1</h2>
                <p class="text-gray-600 mb-4">Lorem ipsum dolor sit amet consectetur adipisicing elit.
                    cessitatibus nostrum facere delectus est cumque culpa iusto earum, amet aliquam? Nesciunt?Lorem ipsum dolor sit amet consectetur adipisicing elit. Minima, ut corrupti. Nam cupiditate recusandae sapiente deserunt fugit quae necessitatibus nostrum facere delectus est cumque culpa iusto earum, amet aliquam? Nesciunt?</p>
                <a href="#" class="read-more-toggle text-blue-600 font-semibold hover:underline">Read more</a>
                <div class="read-more-content mt-4">
                    <a href="images/yanet16.jpg" data-lightbox="post-3" data-title="Healthy Living Image 4">
                        <img src="images/yanet16.jpg" alt="Specialists" class="w-full h-64 object-cover rounded-lg mb-4">
                    </a>
                    <a href="images/yanet15.jpg" data-lightbox="post-3" data-title="Healthy Living Image 5">
                        <img src="images/yanet15.jpg" alt="Specialists" class="w-full h-64 object-cover rounded-lg mb-4">
                    </a>
                    <a href="images/yanet11.jpg" data-lightbox="post-3" data-title="Healthy Living Image 6">
                        <img src="images/yanet11.jpg" alt="Specialists" class="w-full h-64 object-cover rounded-lg mb-4">
                    </a>
                    <p class="text-gray-600">Efficient
                        All YIMSC physicians are certified by local universities and licensing authorities. Continued education and intensive trainings are the whole marks by which YIMSC uses to upgrade its professionals’ knowledge.

                        As we seek to continuously improve quality, we take great pride in caring for the community as our family, which includes creating the best possible environment for everyone associated with Yanet Internal Medical Center, including our patients and staff. As we are considered one of the main centres of referral for quality Healthcare in Ethiopia, we are devoted to giving our patients the best service to keep well and to seriously help them feel better.it quae necessitatibus nostrum </p>
                </div>
            </article>
            <article class="post bg-gray-50 rounded-lg p-6 mb-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4">How to Manage Your Appointments Effectively</h3>
                <p class="text-gray-600 mb-4">Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>
                <a href="#" class="read-more-toggle text-blue-600 font-semibold hover:underline">Read more</a>
                <div class="read-more-content mt-4">
                    <a href="images/yanet 4.jpg" data-lightbox="post-4" data-title="Appointment Management">
                        <img src="images/yanet 4.jpg" alt="Specialists" class="w-full h-64 object-cover rounded-lg mb-4">
                    </a>
                    <p class="text-gray-600">Learn how to schedule and manage appointments...Additional tips for maintaining a healthy lifestyle...Lorem ipsum dolor sit amet consectetur adipisicing elit. Minima, ut corrupti. Nam cupiditate recusandae sapiente deseru nt fugit quae necessitatibus nostrum facere delectus est cumque culpa iusto earum, amet aliquam? Nesciunt? Lorem ipsum dolor sit amet consectetur adipisicing elit. Minima, ut corrupti. Nam cupiditate
                        recusandae sapiente deserunt fugit quae<br>
                        necessitatibus nostrum facere delectus
                        est cumque culpa iusto earum, amet aliquam?<br>
                        Nesciunt?Lorem ipsum dolor sit amet consectetur
                        adipisicing elit. Minima, ut corrupti. Nam cupiditate<br>
                        recusandae sapiente deserunt fugit quae necessitatibus nostrum</p>
                </div>
            </article>
        </section>
    </main>

    <footer class="bg-blue-600 text-white text-center py-4">
        <p>© 2025 Yanet Hospital. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
    <script>
        document.querySelectorAll('.read-more-toggle').forEach(toggle => {
            toggle.addEventListener('click', (e) => {
                e.preventDefault();
                const content = toggle.nextElementSibling;
                const isVisible = content.style.display === 'block';
                content.style.display = isVisible ? 'none' : 'block';
                toggle.textContent = isVisible ? 'Read more' : 'Read less';
            });
        });
    </script>
</body>

</html>