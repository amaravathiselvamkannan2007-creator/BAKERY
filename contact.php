<?php
// contact.php - Offline Bakery Contact Us Section
?>
<!DOCTYPE html>
<html lang="ta">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Bakery</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            background-color: #121212;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        /* Container with Local Background Image */
        .main-wrapper {
            width: 100%;
            max-width: 1000px;
            min-height: 550px;
            background: url('images/contact.png') no-repeat center center/cover;
            background-color: #2b2b2b; /* Fallback color if image is missing */
            display: flex;
            align-items: center;
            padding: 40px;
            border-radius: 4px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.6);
        }

        /* Dark Card Overlay */
        .contact-card {
            background-color: rgba(22, 22, 22, 0.92);
            width: 100%;
            max-width: 420px;
            padding: 35px 30px;
            border-radius: 4px;
            color: #d1d1d1;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.4);
        }

        .contact-card h2 {
            color: #d97724;
            font-size: 2rem;
            margin-bottom: 25px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .contact-card .hours-text {
            font-size: 0.88rem;
            line-height: 1.6;
            margin-bottom: 10px;
            color: #cccccc;
        }

        .contact-card .closed-text {
            font-size: 0.85rem;
            margin-bottom: 25px;
            color: #aaaaaa;
        }

        .contact-card .info-group {
            margin-bottom: 10px;
            font-size: 0.92rem;
        }

        .contact-card .info-group strong {
            color: #ffffff;
        }

        .contact-card .info-group a {
            color: #d97724;
            text-decoration: none;
        }

        .contact-card .address-section {
            margin-top: 25px;
            margin-bottom: 25px;
        }

        .contact-card .address-section strong {
            color: #d97724;
            display: block;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .contact-card .address-section p {
            font-size: 0.9rem;
            line-height: 1.4;
            color: #dddddd;
        }

        .contact-card .credit-text {
            font-size: 0.8rem;
            color: #777777;
            margin-bottom: 20px;
        }

        /* Back to Home Button Style */
        .back-btn {
            display: inline-block;
            background-color: #d97724;
            color: #ffffff;
            text-decoration: none;
            padding: 10px 22px;
            border-radius: 4px;
            font-size: 0.9rem;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }

        .back-btn:hover {
            background-color: #b85f1b;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .main-wrapper {
                justify-content: center;
                padding: 20px;
            }
            .contact-card {
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

    <div class="main-wrapper">
        <div class="contact-card">
            <h2>Contact Us</h2>

            <p class="hours-text">
                Monday - Friday 7:00 AM - 6:00 PM | Saturday 7:00 AM - 4:00 PM
            </p>
            
            <p class="closed-text">
                Closed Sunday to focus on faith and family
            </p>

            <div class="info-group">
                <strong>Phone:</strong> (678) 580-0734
            </div>
            
            <div class="info-group">
                <strong>Email:</strong> <a href="mailto:contactus@bakery.com">contactus@bakery.com</a>
            </div>

            <div class="address-section">
                <strong>Address:</strong>
                <p>Great Harvest Bread Company</p>
                <p>150 Athens Hwy Suite 700</p>
                <p>Loganville, GA 30052</p>
            </div>

            <p class="credit-text">Image from Freepik</p>

            <!-- Back to Home Button -->
            <a href="front.php" class="back-btn">← Back to Home</a>
        </div>
    </div>

</body>
</html>