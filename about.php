<?php
// ==========================================
// BAKERY CONFIGURATION & DATA (PHP Variables)
// ==========================================
$bakery_name = "She Bakes";
$established_year = 1948;
$bg_image_path = "images/about.png"; // Save your uploaded photo here
$home_url = "index.php"; // Ungaloda main home page link

$banner_heading = "Our Bakery: Traditional Taste";
$story_title = "Our Story";
$story_content = "Our bakery has been providing trusted tastes since " . $established_year . ". We assure you will trust all of our fresh baked items and cookies, made using traditional methods and fresh ingredients. Without missing the traditional taste...";
?>

<!DOCTYPE html>
<html lang="ta">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $bakery_name; ?> - Story</title>
    
    <style>
        /* Offline System Fonts & CSS */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: #0a0a0a;
            color: #ffffff;
            font-family: 'Georgia', 'Times New Roman', serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        /* Main Image Banner Container */
        .story-container {
            width: 100%;
            max-width: 1000px;
            min-height: 550px;
            background: #111111 url('<?php echo $bg_image_path; ?>') no-repeat center center/cover;
            border-radius: 12px;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.9);
            position: relative;
        }

        /* Overlay Text Box */
        .story-content {
            max-width: 720px;
            text-align: center;
            padding: 30px;
            background: rgba(0, 0, 0, 0.5); /* Subtle shadow overlay for high legibility */
            border-radius: 8px;
            position: relative;
        }

        /* Back to Home Button Styling */
        .back-home-btn {
            display: inline-block;
            margin-bottom: 20px;
            padding: 8px 22px;
            color: #dfb76c;
            border: 1px solid #dfb76c;
            border-radius: 25px;
            text-decoration: none;
            font-size: 0.95rem;
            font-family: sans-serif;
            font-weight: bold;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            background: rgba(0, 0, 0, 0.4);
        }

        .back-home-btn:hover {
            background-color: #dfb76c;
            color: #0a0a0a;
            box-shadow: 0 0 12px rgba(223, 183, 108, 0.4);
            transform: translateY(-2px);
        }

        /* Gold Cursive Main Heading */
        .main-heading {
            color: #dfb76c;
            font-size: 2.8rem;
            font-weight: normal;
            font-style: italic;
            margin-bottom: 10px;
            text-shadow: 1px 2px 4px rgba(0,0,0,0.8);
            letter-spacing: 0.5px;
        }

        /* White Subheading with Flourishes */
        .sub-heading-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .flourish {
            color: #d4af37;
            font-size: 1.5rem;
            opacity: 0.8;
        }

        .sub-heading {
            color: #ffffff;
            font-size: 2.2rem;
            font-family: 'Georgia', 'Brush Script MT', cursive;
            font-weight: normal;
            font-style: italic;
        }

        /* Story Paragraph Box */
        .story-text {
            color: #f0f0f0;
            font-size: 1.25rem;
            line-height: 1.6;
            font-weight: 300;
            letter-spacing: 0.3px;
            margin: 0 auto;
            max-width: 650px;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.9);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .main-heading { font-size: 2rem; }
            .sub-heading { font-size: 1.7rem; }
            .story-text { font-size: 1rem; }
            .back-home-btn { font-size: 0.85rem; padding: 6px 16px; }
        }
    </style>
</head>
<body>

    <section class="story-container">
        <div class="story-content">
            
            <!-- Back to Home Button -->
            <a href="front.php" class="back-home-btn">← Back to Home</a>
            <!-- Main Gold Header -->
            <h1 class="main-heading"><?php echo $banner_heading; ?></h1>
            
            <!-- Subheading with Ornamental Flourishes -->
            <div class="sub-heading-wrapper">
                <span class="flourish">꧁</span>
                <h2 class="sub-heading"><?php echo $story_title; ?></h2>
                <span class="flourish">꧂</span>
            </div>
            
            <!-- Dynamic Story Content -->
            <p class="story-text">
                <?php echo $story_content; ?>
            </p>
        </div>
    </section>

</body>
</html>