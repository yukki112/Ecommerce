<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Clair de lune | Timeless Treasures, Secondhand Elegance</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800&family=Quicksand:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* ========== LANDING PAGE SPECIFIC STYLES ========== */
        .landing-page {
            position: relative;
            min-height: 100vh;
            background-color: #550000;
            overflow-x: hidden;
        }
        
        /* Elegant Background Overlay with Gradient */
        .landing-page::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('assets/images/background1.png');
            background-size: cover;
            background-repeat: no-repeat;
           
            opacity: 0.12;
            z-index: 0;
            pointer-events: none;
        }
        
        /* Subtle Noise Texture */
        .landing-page::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='1' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.03'/%3E%3C/svg%3E");
            background-repeat: repeat;
            opacity: 0.3;
            pointer-events: none;
            z-index: 0;
        }
        
        /* All content sits above the background */
        .landing-page > * {
            position: relative;
            z-index: 1;
        }
        
        /* ========== ELEGANT NAVIGATION ========== */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(255, 250, 245, 0.96);
            backdrop-filter: blur(12px);
            z-index: 1000;
            padding: 1rem 2rem;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            animation: slideDown 0.6s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .navbar.scrolled {
            padding: 0.7rem 2rem;
            background: rgba(255, 250, 245, 0.98);
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
        }
        
        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .nav-logo {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        
        .nav-logo:hover {
            transform: scale(1.02);
        }
        
        .nav-logo-img {
            width: 45px;
            height: 45px;
            object-fit: cover;
            border-radius: 50%;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .nav-logo:hover .nav-logo-img {
            box-shadow: 0 6px 15px rgba(31, 192, 218, 0.2);
        }
        
        .nav-logo-text {
            font-family: "Playfair Display", serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: #550000;
            letter-spacing: -0.3px;
        }
        
        .nav-logo-text span {
            color: #1fc0da;
        }
        
        .nav-links {
            display: flex;
            gap: 2.5rem;
            align-items: center;
        }
        
        .nav-links a {
            text-decoration: none;
            color: #2c1810;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            position: relative;
            letter-spacing: 0.3px;
        }
        
        .nav-links a::before {
            content: '';
            position: absolute;
            bottom: -6px;
            left: 50%;
            width: 0;
            height: 2px;
            background: #1fc0da;
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }
        
        .nav-links a:hover::before {
            width: 100%;
        }
        
        .nav-links a:hover {
            color: #1fc0da;
        }
        
        .auth-buttons {
            display: flex;
            gap: 1rem;
        }
        
        .btn-login {
            background: transparent;
            border: 1.5px solid #550000;
            color: #550000;
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-login:hover {
            background: #550000;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(85, 0, 0, 0.2);
        }
        
        .btn-register {
            background: #1fc0da;
            border: none;
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-block;
            position: relative;
            overflow: hidden;
        }
        
        .btn-register::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: #550000;
            transition: left 0.4s ease;
            z-index: 0;
        }
        
        .btn-register:hover::before {
            left: 0;
        }
        
        .btn-register span {
            position: relative;
            z-index: 1;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(31, 192, 218, 0.4);
        }
        
        /* ========== HERO SECTION ========== */
        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 8rem 2rem 4rem;
            position: relative;
            overflow: hidden;
        }
        
        .hero-content {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 5rem;
            align-items: center;
        }
        
        .hero-text {
            animation: settleIn 0.9s cubic-bezier(0.34, 1.2, 0.64, 1);
        }
        
        @keyframes settleIn {
            0% {
                opacity: 0;
                transform: translateY(-30px) scale(0.98);
            }
            40% {
                opacity: 0.8;
                transform: translateY(10px) scale(1.02);
            }
            70% {
                transform: translateY(-3px) scale(0.99);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(31, 192, 218, 0.15);
            backdrop-filter: blur(5px);
            padding: 0.6rem 1.2rem;
            border-radius: 50px;
            font-size: 0.75rem;
            color: #1fc0da;
            margin-bottom: 2rem;
            font-weight: 500;
            letter-spacing: 1px;
            border: 1px solid rgba(31, 192, 218, 0.2);
            animation: pulseGlow 2s ease-in-out infinite;
        }
        
        @keyframes pulseGlow {
            0%, 100% {
                box-shadow: 0 0 0 0 rgba(31, 192, 218, 0.2);
            }
            50% {
                box-shadow: 0 0 0 8px rgba(31, 192, 218, 0);
            }
        }
        
        .hero-text h1 {
            font-family: "Playfair Display", serif;
            font-size: 4rem;
            color: #fffaf5;
            line-height: 1.2;
            margin-bottom: 1.5rem;
            letter-spacing: -0.02em;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .hero-text h1 span {
            color: #1fc0da;
            display: inline-block;
            position: relative;
        }
        
        .hero-text h1 span::before,
        .hero-text h1 span::after {
            content: "✧";
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.2rem;
            color: #d4a5a5;
            opacity: 0.7;
        }
        
        .hero-text h1 span::before {
            left: -1.8rem;
        }
        
        .hero-text h1 span::after {
            right: -1.8rem;
        }
        
        .hero-text p {
            color: rgba(255, 250, 245, 0.85);
            font-size: 1.1rem;
            line-height: 1.7;
            margin-bottom: 2.5rem;
            font-weight: 400;
        }
        
        .hero-stats {
            display: flex;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1fc0da;
            font-family: "Playfair Display", serif;
        }
        
        .stat-label {
            font-size: 0.7rem;
            color: rgba(255, 250, 245, 0.7);
            letter-spacing: 1px;
        }
        
        .hero-buttons {
            display: flex;
            gap: 1.2rem;
        }
        
        .btn-primary {
            background: #1fc0da;
            color: white;
            padding: 1rem 2.2rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 1rem;
            position: relative;
            overflow: hidden;
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: #550000;
            transition: left 0.4s ease;
            z-index: 0;
        }
        
        .btn-primary:hover::before {
            left: 0;
        }
        
        .btn-primary span,
        .btn-primary i {
            position: relative;
            z-index: 1;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            gap: 1rem;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(31, 192, 218, 0.4);
        }
        
        .btn-secondary {
            background: transparent;
            border: 2px solid #fffaf5;
            color: #fffaf5;
            padding: 1rem 2.2rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
        }
        
        .btn-secondary:hover {
            background: #fffaf5;
            color: #550000;
            transform: translateY(-3px);
            gap: 1rem;
            border-color: #fffaf5;
        }
        
        .hero-image {
            animation: fadeInRight 0.9s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            text-align: center;
            position: relative;
        }
        
        @keyframes fadeInRight {
            from {
                opacity: 0;
                transform: translateX(50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .hero-image img {
            max-width: 100%;
            border-radius: 32px;
            box-shadow: 0 30px 50px rgba(0, 0, 0, 0.25);
            transition: transform 0.5s ease, box-shadow 0.5s ease;
        }
        
        .hero-image:hover img {
            transform: translateY(-10px);
            box-shadow: 0 40px 60px rgba(0, 0, 0, 0.3);
        }
        
        /* ========== FEATURES SECTION ========== */
        .features {
            padding: 6rem 2rem;
            background: #fffaf5;
            position: relative;
        }
        
        .section-container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 4rem;
            animation: fadeInUp 0.6s ease-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .section-header h2 {
            font-family: "Playfair Display", serif;
            font-size: 2.8rem;
            color: #550000;
            margin-bottom: 1rem;
            letter-spacing: -0.5px;
        }
        
        .decor-line {
            width: 70px;
            height: 2px;
            background: #1fc0da;
            margin: 1.2rem auto;
            position: relative;
            animation: expandWidth 0.8s ease-out;
        }
        
        @keyframes expandWidth {
            from {
                width: 0;
                opacity: 0;
            }
            to {
                width: 70px;
                opacity: 1;
            }
        }
        
        .decor-line::before,
        .decor-line::after {
            content: "✦";
            position: absolute;
            font-size: 12px;
            color: #1fc0da;
            top: 50%;
            transform: translateY(-50%);
            animation: starTwinkle 2s ease-in-out infinite;
        }
        
        @keyframes starTwinkle {
            0%, 100% {
                opacity: 0.5;
                transform: translateY(-50%) scale(1);
            }
            50% {
                opacity: 1;
                transform: translateY(-50%) scale(1.2);
            }
        }
        
        .decor-line::before {
            left: -25px;
        }
        
        .decor-line::after {
            right: -25px;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }
        
        .feature-card {
            background: white;
            padding: 2.5rem 2rem;
            border-radius: 28px;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            position: relative;
            overflow: hidden;
            animation: fadeSlideUp 0.6s ease-out forwards;
            opacity: 0;
        }
        
        .feature-card:nth-child(1) { animation-delay: 0.1s; }
        .feature-card:nth-child(2) { animation-delay: 0.2s; }
        .feature-card:nth-child(3) { animation-delay: 0.3s; }
        .feature-card:nth-child(4) { animation-delay: 0.4s; }
        
        @keyframes fadeSlideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #1fc0da, #550000);
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }
        
        .feature-card:hover::before {
            transform: scaleX(1);
        }
        
        .feature-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 20px 35px rgba(0, 0, 0, 0.1);
        }
        
        .feature-icon {
            width: 85px;
            height: 85px;
            background: rgba(31, 192, 218, 0.08);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            transition: all 0.3s ease;
        }
        
        .feature-card:hover .feature-icon {
            background: rgba(31, 192, 218, 0.15);
            transform: scale(1.05);
        }
        
        .feature-icon i {
            font-size: 2.2rem;
            color: #1fc0da;
        }
        
        .feature-card h3 {
            font-family: "Playfair Display", serif;
            font-size: 1.4rem;
            color: #550000;
            margin-bottom: 1rem;
        }
        
        .feature-card p {
            color: #8b6b6b;
            line-height: 1.6;
            font-size: 0.95rem;
        }
        
        /* ========== CATEGORIES SECTION ========== */
        .categories {
            padding: 6rem 2rem;
            background: #fef5f0;
        }
        
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }
        
        .category-card {
            position: relative;
            border-radius: 28px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.5s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            animation: fadeSlideUp 0.6s ease-out forwards;
            opacity: 0;
        }
        
        .category-card:nth-child(1) { animation-delay: 0.1s; }
        .category-card:nth-child(2) { animation-delay: 0.2s; }
        .category-card:nth-child(3) { animation-delay: 0.3s; }
        .category-card:nth-child(4) { animation-delay: 0.4s; }
        .category-card:nth-child(5) { animation-delay: 0.5s; }
        .category-card:nth-child(6) { animation-delay: 0.6s; }
        
        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 25px 40px rgba(0, 0, 0, 0.15);
        }
        
        .category-card img {
            width: 100%;
            height: 320px;
            object-fit: cover;
            transition: transform 0.7s cubic-bezier(0.2, 0.9, 0.4, 1.1);
        }
        
        .category-card:hover img {
            transform: scale(1.08);
        }
        
        .category-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(85, 0, 0, 0.9), transparent);
            padding: 2rem 1.5rem 1.8rem;
            text-align: center;
            transform: translateY(0);
            transition: transform 0.4s ease;
        }
        
        .category-card:hover .category-overlay {
            transform: translateY(-5px);
        }
        
        .category-overlay h3 {
            color: white;
            font-family: "Playfair Display", serif;
            font-size: 1.6rem;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .category-overlay p {
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.9rem;
        }
        
        /* ========== HOW IT WORKS SECTION ========== */
        .how-it-works {
            padding: 6rem 2rem;
            background: #fffaf5;
        }
        
        .steps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 3rem;
            text-align: center;
        }
        
        .step-item {
            position: relative;
            animation: fadeSlideUp 0.6s ease-out forwards;
            opacity: 0;
        }
        
        .step-item:nth-child(1) { animation-delay: 0.1s; }
        .step-item:nth-child(2) { animation-delay: 0.2s; }
        .step-item:nth-child(3) { animation-delay: 0.3s; }
        
        .step-number {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #1fc0da, #0da0b8);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            font-weight: bold;
            margin: 0 auto 1.2rem;
            font-family: "Playfair Display", serif;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(31, 192, 218, 0.3);
        }
        
        .step-item:hover .step-number {
            transform: scale(1.05);
            box-shadow: 0 8px 25px rgba(31, 192, 218, 0.4);
        }
        
        .step-item h3 {
            font-family: "Playfair Display", serif;
            font-size: 1.4rem;
            color: #550000;
            margin-bottom: 0.8rem;
        }
        
        .step-item p {
            color: #8b6b6b;
            line-height: 1.6;
        }
        
        /* ========== TESTIMONIALS SECTION ========== */
        .testimonials {
            padding: 6rem 2rem;
            background: #fef5f0;
            position: relative;
        }
        
        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
        }
        
        .testimonial-card {
            background: white;
            padding: 2rem;
            border-radius: 28px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            animation: fadeSlideUp 0.6s ease-out forwards;
            opacity: 0;
        }
        
        .testimonial-card:nth-child(1) { animation-delay: 0.1s; }
        .testimonial-card:nth-child(2) { animation-delay: 0.2s; }
        .testimonial-card:nth-child(3) { animation-delay: 0.3s; }
        
        .testimonial-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 35px rgba(0, 0, 0, 0.1);
        }
        
        .testimonial-rating {
            color: #ffb347;
            margin-bottom: 1rem;
            letter-spacing: 2px;
        }
        
        .testimonial-text {
            color: #2c1810;
            font-style: italic;
            line-height: 1.7;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
        }
        
        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .testimonial-author img {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #1fc0da;
        }
        
        .author-info h4 {
            color: #550000;
            margin-bottom: 0.25rem;
            font-weight: 600;
        }
        
        .author-info p {
            color: #8b6b6b;
            font-size: 0.8rem;
        }
        
        /* ========== CTA SECTION ========== */
        .cta {
            padding: 6rem 2rem;
            background: linear-gradient(135deg, #550000, #3a0000);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .cta::before {
            content: '✦';
            position: absolute;
            top: -50px;
            left: -50px;
            font-size: 200px;
            color: rgba(255, 255, 255, 0.02);
            transform: rotate(15deg);
        }
        
        .cta::after {
            content: '✦';
            position: absolute;
            bottom: -50px;
            right: -50px;
            font-size: 200px;
            color: rgba(255, 255, 255, 0.02);
            transform: rotate(-15deg);
        }
        
        .cta h2 {
            font-family: "Playfair Display", serif;
            font-size: 2.8rem;
            color: #fffaf5;
            margin-bottom: 1rem;
            animation: fadeInUp 0.6s ease-out;
        }
        
        .cta p {
            color: rgba(255, 250, 245, 0.85);
            margin-bottom: 2rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            font-size: 1.1rem;
            animation: fadeInUp 0.6s ease-out 0.1s backwards;
        }
        
        .cta .btn-primary {
            animation: fadeInUp 0.6s ease-out 0.2s backwards;
        }
        
        /* ========== FOOTER ========== */
        .footer {
            background: #2c1810;
            color: #fffaf5;
            padding: 4rem 2rem 2rem;
        }
        
        .footer-content {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 3rem;
        }
        
        .footer-section h3 {
            font-family: "Playfair Display", serif;
            margin-bottom: 1.2rem;
            color: #1fc0da;
            font-size: 1.2rem;
            position: relative;
            display: inline-block;
        }
        
        .footer-section h3::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 30px;
            height: 2px;
            background: #1fc0da;
        }
        
        .footer-section p {
            color: rgba(255, 250, 245, 0.7);
            line-height: 1.7;
            font-size: 0.9rem;
        }
        
        .footer-section ul {
            list-style: none;
            padding: 0;
        }
        
        .footer-section ul li {
            margin-bottom: 0.6rem;
        }
        
        .footer-section ul li a {
            color: rgba(255, 250, 245, 0.7);
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }
        
        .footer-section ul li a:hover {
            color: #1fc0da;
            padding-left: 5px;
        }
        
        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1.2rem;
        }
        
        .social-links a {
            width: 38px;
            height: 38px;
            background: rgba(255, 250, 245, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fffaf5;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }
        
        .social-links a:hover {
            background: #1fc0da;
            transform: translateY(-3px);
        }
        
        .input-group {
            margin-top: 1rem;
        }
        
        .input-icon {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .input-icon i {
            position: absolute;
            left: 1rem;
            color: #d4a5a5;
        }
        
        .input-icon input {
            width: 100%;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 0.8rem 1rem 0.8rem 2.5rem;
            border-radius: 50px;
            color: #fffaf5;
            font-family: "Quicksand", sans-serif;
            transition: all 0.3s ease;
        }
        
        .input-icon input:focus {
            outline: none;
            border-color: #1fc0da;
            background: rgba(255, 255, 255, 0.15);
        }
        
        .input-icon input::placeholder {
            color: rgba(255, 250, 245, 0.5);
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 3rem;
            margin-top: 3rem;
            border-top: 1px solid rgba(255, 250, 245, 0.1);
            color: rgba(255, 250, 245, 0.5);
            font-size: 0.8rem;
        }
        
        /* ========== RESPONSIVE ========== */
        @media (max-width: 968px) {
            .hero-content {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 3rem;
            }
            
            .hero-stats {
                justify-content: center;
            }
            
            .hero-buttons {
                justify-content: center;
            }
            
            .hero-text h1 span::before,
            .hero-text h1 span::after {
                display: none;
            }
            
            .navbar {
                padding: 0.8rem 1rem;
            }
            
            .nav-links {
                display: none;
            }
            
            .hero-text h1 {
                font-size: 2.8rem;
            }
            
            .section-header h2 {
                font-size: 2.2rem;
            }
            
            .features-grid,
            .categories-grid,
            .steps-grid,
            .testimonials-grid {
                grid-template-columns: 1fr;
            }
            
            .cta h2 {
                font-size: 2rem;
            }
        }
        
        @media (max-width: 640px) {
            .auth-buttons {
                gap: 0.5rem;
            }
            
            .btn-login,
            .btn-register {
                padding: 0.4rem 1rem;
                font-size: 0.8rem;
            }
            
            .hero-text h1 {
                font-size: 2rem;
            }
            
            .hero {
                padding: 6rem 1rem 3rem;
            }
            
            .features,
            .categories,
            .how-it-works,
            .testimonials,
            .cta {
                padding: 3rem 1rem;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .hero-stats {
                flex-direction: column;
                gap: 1rem;
            }
            
            .btn-primary,
            .btn-secondary {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body class="landing-page">
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <img src="assets/images/logo-transparent.png" alt="Clair de lune" class="nav-logo-img">
                <div class="nav-logo-text">Clair de <span>lune</span></div>
            </div>
            <div class="nav-links">
                <a href="#home">Home</a>
                <a href="#features">Features</a>
                <a href="#categories">Categories</a>
                <a href="#how-it-works">How It Works</a>
                <a href="#testimonials">Stories</a>
            </div>
            <div class="auth-buttons">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php" class="btn-register"><span>My Account</span></a>
                <?php else: ?>
                    <a href="login.php" class="btn-login">Sign In</a>
                    <a href="register.php" class="btn-register"><span>Join the Moonlight</span></a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    
    <!-- Hero Section -->
    <section id="home" class="hero">
        <div class="hero-content">
            <div class="hero-text">
                <div class="hero-badge">
                    <i class="fas fa-moon"></i> Est. 2026 <i class="fas fa-star"></i>
                </div>
                <h1>Discover Timeless<br>Treasures Under the <span>Moonlight</span></h1>
                <p>From vintage fashion to premium gadgets, find quality pre-loved items that tell their own unique story. Sustainable, curated, and waiting for you.</p>
                <div class="hero-stats">
                    <div class="stat-item">
                        <div class="stat-number">10K+</div>
                        <div class="stat-label">Happy Customers</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">5K+</div>
                        <div class="stat-label">Items Sold</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">98%</div>
                        <div class="stat-label">Satisfaction Rate</div>
                    </div>
                </div>
                <div class="hero-buttons">
                    <a href="register.php" class="btn-primary">
                        <span>Start Exploring</span> <i class="fas fa-arrow-right"></i>
                    </a>
                    <a href="#categories" class="btn-secondary">
                        Browse Collections <i class="fas fa-feather-alt"></i>
                    </a>
                </div>
            </div>
            <div class="hero-image">
                <img src="https://images.unsplash.com/photo-1441984904996-e0b6ba687e04?w=600&h=500&fit=crop" alt="Secondhand Treasures">
            </div>
        </div>
    </section>
    
    <!-- Features Section -->
    <section id="features" class="features">
        <div class="section-container">
            <div class="section-header">
                <h2>Why Choose Clair de lune?</h2>
                <div class="decor-line"></div>
                <p>Experience the magic of sustainable shopping</p>
            </div>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-leaf"></i>
                    </div>
                    <h3>Sustainable Living</h3>
                    <p>Give quality items a second life. Reduce waste and embrace a more conscious lifestyle.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-gem"></i>
                    </div>
                    <h3>Curated Quality</h3>
                    <p>Every item is carefully inspected for quality and authenticity. Only the finest pre-loved treasures.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-hand-holding-heart"></i>
                    </div>
                    <h3>Community First</h3>
                    <p>Join a community of mindful shoppers who value quality, story, and sustainability.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <h3>Nationwide Delivery</h3>
                    <p>Fast and secure shipping across the Philippines. Your treasures delivered with care.</p>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Categories Section - Expanded for Gadgets & More -->
    <section id="categories" class="categories">
        <div class="section-container">
            <div class="section-header">
                <h2>Our Collections</h2>
                <div class="decor-line"></div>
                <p>Discover treasures across fashion, tech, and lifestyle</p>
            </div>
            <div class="categories-grid">
                <div class="category-card">
                    <img src="https://images.unsplash.com/photo-1539109136881-3be0616acf4b?w=400&h=300&fit=crop" alt="Vintage Fashion">
                    <div class="category-overlay">
                        <h3>Vintage Fashion</h3>
                        <p>Timeless clothing & accessories</p>
                    </div>
                </div>
                <div class="category-card">
                    <img src="https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=400&h=300&fit=crop" alt="Smartphones & Gadgets">
                    <div class="category-overlay">
                        <h3>Smartphones & Gadgets</h3>
                        <p>Premium tech at great value</p>
                    </div>
                </div>
                <div class="category-card">
                    <img src="https://images.unsplash.com/photo-1487222477894-8243a3a4e6b5?w=400&h=300&fit=crop" alt="Designer Bags">
                    <div class="category-overlay">
                        <h3>Designer Bags</h3>
                        <p>Luxury at sustainable prices</p>
                    </div>
                </div>
                <div class="category-card">
                    <img src="https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=400&h=300&fit=crop" alt="Laptops & Tablets">
                    <div class="category-overlay">
                        <h3>Laptops & Tablets</h3>
                        <p>Powerful devices for work & play</p>
                    </div>
                </div>
                <div class="category-card">
                    <img src="https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=400&h=300&fit=crop" alt="Watches & Jewelry">
                    <div class="category-overlay">
                        <h3>Watches & Jewelry</h3>
                        <p>Timeless elegance on your wrist</p>
                    </div>
                </div>
                <div class="category-card">
                    <img src="https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=400&h=300&fit=crop" alt="Home & Living">
                    <div class="category-overlay">
                        <h3>Home & Living</h3>
                        <p>Beautiful finds for your space</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- How It Works Section -->
    <section id="how-it-works" class="how-it-works">
        <div class="section-container">
            <div class="section-header">
                <h2>How It Works</h2>
                <div class="decor-line"></div>
                <p>Three simple steps to your next treasure</p>
            </div>
            <div class="steps-grid">
                <div class="step-item">
                    <div class="step-number">1</div>
                    <h3>Create Your Account</h3>
                    <p>Join our moonlight community with a few simple details. Your treasure hunt begins here.</p>
                </div>
                <div class="step-item">
                    <div class="step-number">2</div>
                    <h3>Discover & Select</h3>
                    <p>Browse our curated collection of quality pre-loved items. Find pieces that speak to you.</p>
                </div>
                <div class="step-item">
                    <div class="step-number">3</div>
                    <h3>Secure & Receive</h3>
                    <p>Choose your payment method and receive your treasure with care and love.</p>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Testimonials Section -->
    <section id="testimonials" class="testimonials">
        <div class="section-container">
            <div class="section-header">
                <h2>Moonlight Stories</h2>
                <div class="decor-line"></div>
                <p>What our community says about us</p>
            </div>
            <div class="testimonials-grid">
                <div class="testimonial-card">
                    <div class="testimonial-rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text">"Found a like-new iPhone at an incredible price! The condition was exactly as described and shipping was super fast. Will definitely be back for more gadgets!"</p>
                    <div class="testimonial-author">
                        <img src="https://randomuser.me/api/portraits/men/1.jpg" alt="James Reyes">
                        <div class="author-info">
                            <h4>James Reyes</h4>
                            <p>Makati, Philippines</p>
                        </div>
                    </div>
                </div>
                <div class="testimonial-card">
                    <div class="testimonial-rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text">"The vintage dress I bought is absolutely stunning! Quality is amazing and the packaging was so elegant. Love supporting sustainable fashion!"</p>
                    <div class="testimonial-author">
                        <img src="https://randomuser.me/api/portraits/women/2.jpg" alt="Isabella Reyes">
                        <div class="author-info">
                            <h4>Isabella Reyes</h4>
                            <p>Cebu, Philippines</p>
                        </div>
                    </div>
                </div>
                <div class="testimonial-card">
                    <div class="testimonial-rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text">"Scored a premium laptop for half the price! The team was very responsive and the item came with all original accessories. Highly recommended!"</p>
                    <div class="testimonial-author">
                        <img src="https://randomuser.me/api/portraits/men/2.jpg" alt="Marcus Tan">
                        <div class="author-info">
                            <h4>Marcus Tan</h4>
                            <p>Davao, Philippines</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- CTA Section -->
    <section class="cta">
        <div class="section-container">
            <h2>Ready to Find Your Next Treasure?</h2>
            <p>Join the moonlight community today and discover quality pre-loved items that tell their own unique story.</p>
            <a href="register.php" class="btn-primary">
                <span>Join the Moonlight</span> <i class="fas fa-star"></i>
            </a>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>Clair de lune</h3>
                <p>Where every treasure tells a moonlight story. Quality pre-loved fashion, gadgets, and lifestyle items for the mindful shopper.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-pinterest"></i></a>
                </div>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="#home">Home</a></li>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#categories">Collections</a></li>
                    <li><a href="#how-it-works">How It Works</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Categories</h3>
                <ul>
                    <li><a href="#">Fashion & Accessories</a></li>
                    <li><a href="#">Smartphones & Gadgets</a></li>
                    <li><a href="#">Laptops & Tablets</a></li>
                    <li><a href="#">Home & Living</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Support</h3>
                <ul>
                    <li><a href="#">FAQ</a></li>
                    <li><a href="#">Shipping Information</a></li>
                    <li><a href="#">Returns & Exchanges</a></li>
                    <li><a href="#">Contact Us</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 Clair de lune. All rights reserved. Light of the Moon, Light of Your Story.</p>
        </div>
    </footer>
    
    <script>
        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Navbar background change on scroll
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
        
        // Intersection Observer for fade-in animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animation = 'fadeSlideUp 0.6s ease-out forwards';
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);
        
        // Observe all cards
        document.querySelectorAll('.feature-card, .category-card, .step-item, .testimonial-card').forEach(card => {
            card.style.opacity = '0';
            observer.observe(card);
        });
        
        // Counter animation for stats
        const counters = document.querySelectorAll('.stat-number');
        const speed = 200;
        
        const animateCounter = (counter) => {
            const target = parseInt(counter.innerText);
            let count = 0;
            const increment = target / speed;
            
            const updateCount = () => {
                if (count < target) {
                    count += increment;
                    counter.innerText = Math.ceil(count) + (counter.innerText.includes('+') ? '+' : '');
                    setTimeout(updateCount, 20);
                } else {
                    counter.innerText = target + (counter.innerText.includes('+') ? '+' : '');
                }
            };
            updateCount();
        };
        
        // Trigger counter animation when stats come into view
        const statsObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    counters.forEach(counter => animateCounter(counter));
                    statsObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        
        const statsSection = document.querySelector('.hero-stats');
        if (statsSection) statsObserver.observe(statsSection);
    </script>
</body>
</html>